import logging
import os
import time
import uuid
from typing import Optional, Tuple, List

import cv2
import numpy as np
from deepface import DeepFace
from fastapi import FastAPI, File, Form, UploadFile
from fastapi.middleware.cors import CORSMiddleware
from fastapi.responses import JSONResponse

# Pillow untuk EXIF transpose (WAJIB di Linux untuk foto HP)
from PIL import Image, ImageOps

# ======================================================
# FORCE CPU ONLY (AMAN DI SERVER TANPA GPU)
# ======================================================
os.environ["CUDA_VISIBLE_DEVICES"] = ""
os.environ["TF_CPP_MIN_LOG_LEVEL"] = "2"  # kurangi noise tensorflow

# ======================================================
# LOGGING
# ======================================================
logging.basicConfig(
    level=os.getenv("LOG_LEVEL", "INFO"),
    format="%(asctime)s [%(levelname)s] %(name)s: %(message)s",
)
logger = logging.getLogger("face_recognition_service")

# ======================================================
# CONFIG
# ======================================================
DEFAULT_MODEL_NAME = os.getenv("FACE_MODEL", "Facenet512")

# detector utama + fallback
PRIMARY_DETECTOR = os.getenv("FACE_DETECTOR", "retinaface")  # rekomendasi
FALLBACK_DETECTOR = os.getenv("FACE_DETECTOR_FALLBACK", "opencv")

# Threshold realistis produksi (absensi)
DEFAULT_THRESHOLD = float(os.getenv("FACE_THRESHOLD", "0.60"))

# Direktori embedding
EMBEDDING_STORAGE_DIR = os.getenv(
    "FACE_EMBEDDING_DIR",
    "/www/wwwroot/poskomputer/storage/faces"
)

# Debug: simpan gambar input/face crop untuk forensik
DEBUG_SAVE = os.getenv("FACE_DEBUG_SAVE", "1") == "1"
DEBUG_DIR = os.getenv("FACE_DEBUG_DIR", "/www/wwwroot/poskomputer/storage/face_debug")

# Ukuran normalisasi image sebelum deteksi
INPUT_MAX_SIDE = int(os.getenv("FACE_INPUT_MAX_SIDE", "1280"))  # 1280 aman
# Ukuran face untuk embedding (facenet umumnya 160x160)
EMBED_FACE_SIZE = int(os.getenv("FACE_EMBED_SIZE", "160"))

os.makedirs(EMBEDDING_STORAGE_DIR, exist_ok=True)
if DEBUG_SAVE:
    os.makedirs(DEBUG_DIR, exist_ok=True)

logger.warning("USING EMBEDDING STORAGE DIR = %s", EMBEDDING_STORAGE_DIR)
logger.warning("MODEL=%s PRIMARY_DETECTOR=%s THRESHOLD=%.2f DEBUG_SAVE=%s",
               DEFAULT_MODEL_NAME, PRIMARY_DETECTOR, DEFAULT_THRESHOLD, DEBUG_SAVE)

# ======================================================
# FASTAPI APP
# ======================================================
app = FastAPI(title="Face Recognition Service (Production-Fixed)")

app.add_middleware(
    CORSMiddleware,
    allow_origins=["*"],  # produksi sebaiknya spesifik
    allow_credentials=True,
    allow_methods=["*"],
    allow_headers=["*"],
)

# ======================================================
# UTILITIES
# ======================================================
def _now_tag() -> str:
    return time.strftime("%Y%m%d_%H%M%S")


def _safe_id() -> str:
    return uuid.uuid4().hex[:12]


def _save_debug_image(path: str, rgb: np.ndarray):
    if not DEBUG_SAVE:
        return
    try:
        bgr = cv2.cvtColor(rgb, cv2.COLOR_RGB2BGR)
        cv2.imwrite(path, bgr)
    except Exception as e:
        logger.warning("debug save failed %s: %s", path, e)


def _resize_max_side(rgb: np.ndarray, max_side: int) -> np.ndarray:
    h, w = rgb.shape[:2]
    m = max(h, w)
    if m <= max_side:
        return rgb
    scale = max_side / float(m)
    new_w = max(1, int(w * scale))
    new_h = max(1, int(h * scale))
    resized = cv2.resize(rgb, (new_w, new_h), interpolation=cv2.INTER_AREA)
    return resized


def _read_image_to_disk_then_decode(upload: UploadFile) -> np.ndarray:
    """
    FIX PRODUKSI:
    - simpan dulu ke disk (menghindari masalah buffer/proxy)
    - baca pakai PIL -> ImageOps.exif_transpose() (fix rotasi EXIF)
    - convert RGB np.array
    """
    raw = upload.file.read()
    if not raw:
        raise ValueError("empty image")

    tmp_path = f"/tmp/face_{_now_tag()}_{_safe_id()}.bin"
    with open(tmp_path, "wb") as f:
        f.write(raw)

    try:
        # Buka via PIL supaya EXIF orientation kebaca
        with Image.open(tmp_path) as im:
            im = ImageOps.exif_transpose(im)   # INI KUNCI DI LINUX
            im = im.convert("RGB")
            rgb = np.array(im, dtype=np.uint8)
    finally:
        try:
            os.remove(tmp_path)
        except Exception:
            pass

    if rgb.ndim != 3 or rgb.shape[2] != 3:
        raise ValueError("invalid image shape")

    rgb = _resize_max_side(rgb, INPUT_MAX_SIDE)
    logger.info("image read shape=%s", rgb.shape)
    return rgb


def _normalize(emb: np.ndarray) -> np.ndarray:
    emb = emb.reshape(-1).astype(np.float32)
    norm = np.linalg.norm(emb)
    if norm == 0:
        raise ValueError("embedding norm zero")
    return emb / norm


def _cosine(a: np.ndarray, b: np.ndarray) -> float:
    # kedua embedding sudah normalized
    return float(np.dot(a, b))


def _embedding_path(user_id: str) -> str:
    return os.path.join(EMBEDDING_STORAGE_DIR, f"{user_id}.npy")


def _save_embedding(user_id: str, emb: np.ndarray):
    path = _embedding_path(user_id)
    np.save(path, emb)
    logger.warning("embedding saved -> %s", path)


def _load_embedding(user_id: str) -> Optional[np.ndarray]:
    path = _embedding_path(user_id)
    if not os.path.exists(path):
        logger.warning("embedding NOT FOUND -> %s", path)
        return None
    emb = np.load(path)
    logger.warning("embedding loaded -> %s", path)
    return _normalize(emb)


def _extract_faces_with_backend(image_rgb: np.ndarray, backend: str) -> List[np.ndarray]:
    """
    Return list of face RGB arrays.
    enforce_detection=True: kalau gagal, biar jelas gagal (bukan silent bad crop).
    """
    faces = DeepFace.extract_faces(
        img_path=image_rgb,
        detector_backend=backend,
        enforce_detection=True,
        align=True,
    )
    out = []
    for f in faces or []:
        face = f.get("face")
        if face is None:
            continue
        if face.ndim != 3 or face.shape[2] != 3:
            continue

        # filter wajah terlalu kecil (biasanya noise)
        h, w = face.shape[:2]
        if h < 80 or w < 80:
            continue
        out.append(face.astype(np.uint8))
    return out


def _detect_one_face(image_rgb: np.ndarray) -> Tuple[Optional[np.ndarray], str]:
    """
    Coba detector utama, kalau error coba fallback.
    Return: (face_rgb or None, used_backend)
    """
    # PRIMARY
    try:
        faces = _extract_faces_with_backend(image_rgb, PRIMARY_DETECTOR)
        logger.info("faces detected primary=%s count=%d", PRIMARY_DETECTOR, len(faces))
        if len(faces) == 1:
            return faces[0], PRIMARY_DETECTOR
        return None, PRIMARY_DETECTOR
    except Exception as e:
        logger.warning("primary detector failed (%s): %s", PRIMARY_DETECTOR, e)

    # FALLBACK
    try:
        faces = _extract_faces_with_backend(image_rgb, FALLBACK_DETECTOR)
        logger.info("faces detected fallback=%s count=%d", FALLBACK_DETECTOR, len(faces))
        if len(faces) == 1:
            return faces[0], FALLBACK_DETECTOR
        return None, FALLBACK_DETECTOR
    except Exception as e:
        logger.warning("fallback detector failed (%s): %s", FALLBACK_DETECTOR, e)

    return None, "none"


def _prepare_face_for_embedding(face_rgb: np.ndarray) -> np.ndarray:
    """
    NORMALISASI KERAS supaya register & verify konsisten:
    - resize tetap
    - convert ke grayscale lalu balik ke RGB (mengurangi pengaruh warna/lighting)
    """
    face = cv2.resize(face_rgb, (EMBED_FACE_SIZE, EMBED_FACE_SIZE), interpolation=cv2.INTER_AREA)
    gray = cv2.cvtColor(face, cv2.COLOR_RGB2GRAY)
    face_norm = cv2.cvtColor(gray, cv2.COLOR_GRAY2RGB)
    return face_norm


def _embedding_from_face(face_rgb: np.ndarray) -> np.ndarray:
    face_norm = _prepare_face_for_embedding(face_rgb)

    result = DeepFace.represent(
        img_path=face_norm,
        model_name=DEFAULT_MODEL_NAME,
        detector_backend="skip",
        enforce_detection=True,
    )

    if not result or "embedding" not in result[0]:
        raise ValueError("embedding failed")

    emb = np.array(result[0]["embedding"], dtype=np.float32)
    return _normalize(emb)


# ======================================================
# STARTUP: warmup model (hindari lambat + kadang error cold-start)
# ======================================================
@app.on_event("startup")
def _startup():
    try:
        dummy = np.zeros((EMBED_FACE_SIZE, EMBED_FACE_SIZE, 3), dtype=np.uint8)
        _ = DeepFace.represent(
            img_path=dummy,
            model_name=DEFAULT_MODEL_NAME,
            detector_backend="skip",
            enforce_detection=False,
        )
        logger.warning("model warmup ok: %s", DEFAULT_MODEL_NAME)
    except Exception as e:
        logger.warning("model warmup failed: %s", e)


# ======================================================
# ENDPOINTS
# ======================================================
@app.get("/health")
def health():
    return {
        "ok": True,
        "model": DEFAULT_MODEL_NAME,
        "primary_detector": PRIMARY_DETECTOR,
        "fallback_detector": FALLBACK_DETECTOR,
        "threshold": DEFAULT_THRESHOLD,
        "embedding_dir": EMBEDDING_STORAGE_DIR,
        "debug_save": DEBUG_SAVE,
        "debug_dir": DEBUG_DIR if DEBUG_SAVE else None,
    }


@app.post("/register-face")
def register_face(
    image: UploadFile = File(...),
    user_id: Optional[str] = Form(None),
    employee_id: Optional[str] = Form(None),
):
    lookup_id = (user_id or employee_id or "").strip()
    if not lookup_id:
        return JSONResponse(status_code=422, content={"error": "user_id or employee_id required"})

    logger.warning("REGISTER FACE id=%s filename=%s", lookup_id, image.filename)

    try:
        image_rgb = _read_image_to_disk_then_decode(image)
    except Exception as e:
        logger.warning("read image failed: %s", e)
        return JSONResponse(status_code=400, content={"status": "failed", "reason": "invalid_image"})

    tag = f"{_now_tag()}_{lookup_id}_{_safe_id()}"
    _save_debug_image(os.path.join(DEBUG_DIR, f"{tag}_input.jpg"), image_rgb)

    face_rgb, backend = _detect_one_face(image_rgb)
    if face_rgb is None:
        return JSONResponse(
            status_code=400,
            content={"status": "failed", "reason": "exactly_one_face_required", "detector": backend},
        )

    _save_debug_image(os.path.join(DEBUG_DIR, f"{tag}_face.jpg"), face_rgb)

    try:
        emb = _embedding_from_face(face_rgb)
    except Exception as e:
        logger.warning("embedding failed: %s", e)
        return JSONResponse(status_code=500, content={"status": "failed", "reason": "embedding_failed"})

    _save_embedding(lookup_id, emb)

    return {"status": "registered", "id": lookup_id, "detector": backend}


@app.post("/verify-face")
def verify_face(
    image: UploadFile = File(...),
    user_id: Optional[str] = Form(None),
    employee_id: Optional[str] = Form(None),
):
    lookup_id = (user_id or employee_id or "").strip()
    if not lookup_id:
        return JSONResponse(status_code=422, content={"matched": False, "error": "missing_user_id"})

    logger.warning("VERIFY FACE id=%s filename=%s", lookup_id, image.filename)

    stored = _load_embedding(lookup_id)
    if stored is None:
        return JSONResponse(status_code=404, content={"matched": False, "error": "not_registered"})

    try:
        image_rgb = _read_image_to_disk_then_decode(image)
    except Exception as e:
        logger.warning("read image failed: %s", e)
        return JSONResponse(status_code=400, content={"matched": False, "error": "invalid_image"})

    tag = f"{_now_tag()}_{lookup_id}_{_safe_id()}"
    _save_debug_image(os.path.join(DEBUG_DIR, f"{tag}_verify_input.jpg"), image_rgb)

    face_rgb, backend = _detect_one_face(image_rgb)
    if face_rgb is None:
        return JSONResponse(
            status_code=400,
            content={"matched": False, "reason": "invalid_face", "detector": backend},
        )

    _save_debug_image(os.path.join(DEBUG_DIR, f"{tag}_verify_face.jpg"), face_rgb)

    try:
        emb = _embedding_from_face(face_rgb)
    except Exception as e:
        logger.warning("embedding failed: %s", e)
        return JSONResponse(status_code=500, content={"matched": False, "error": "embedding_failed"})

    similarity = _cosine(emb, stored)
    matched = similarity >= DEFAULT_THRESHOLD

    # log forensik
    logger.warning(
        "VERIFY RESULT id=%s detector=%s similarity=%.4f threshold=%.2f matched=%s",
        lookup_id, backend, similarity, DEFAULT_THRESHOLD, matched
    )

    # output
    return {
        "matched": matched,
        "confidence": round(similarity, 4),
        "threshold": DEFAULT_THRESHOLD,
        "detector": backend,
    }
