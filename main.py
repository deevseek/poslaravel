import base64
import importlib
import importlib.util
import io
import logging
import os
import time
from typing import List, Mapping, Optional, Tuple

import numpy as np
from fastapi import FastAPI, File, Form, Request, UploadFile
from fastapi.middleware.cors import CORSMiddleware
from fastapi.responses import JSONResponse
from PIL import Image, ImageOps

# ======================================================
# LOGGING
# ======================================================
logging.basicConfig(
    level=logging.INFO,
    format="%(asctime)s [%(levelname)s] %(name)s: %(message)s",
)
logger = logging.getLogger("face_recognition_service")

# ======================================================
# CONFIG
# ======================================================
PROJECT_ROOT = os.getenv("FACE_PROJECT_ROOT", os.getcwd())
STORAGE_ROOT = os.path.join(PROJECT_ROOT, "storage")
DATASET_DIR = os.getenv("FACE_DATASET_DIR", os.path.join(STORAGE_ROOT, "face_dataset"))
EMBEDDINGS_DIR = os.getenv("FACE_EMBEDDINGS_DIR", os.path.join(STORAGE_ROOT, "face_embeddings"))
INSIGHTFACE_MODEL = os.getenv("FACE_MODEL_NAME", "buffalo_l")
SIMILARITY_THRESHOLD = float(os.getenv("FACE_SIM_THRESHOLD", "0.5"))
MAX_SIDE = int(os.getenv("FACE_MAX_SIDE", "1280"))
MIN_FACE_SIZE = int(os.getenv("FACE_MIN_SIZE", "80"))
USE_GPU_ENV = os.getenv("FACE_USE_GPU", "auto").lower()
USE_GPU = USE_GPU_ENV in {"1", "true", "yes", "on", "auto"}

os.makedirs(DATASET_DIR, exist_ok=True)
os.makedirs(EMBEDDINGS_DIR, exist_ok=True)

# ======================================================
# FASTAPI
# ======================================================
app = FastAPI(title="Face Recognition Service")

app.add_middleware(
    CORSMiddleware,
    allow_origins=["*"],
    allow_methods=["*"],
    allow_headers=["*"],
)

# ======================================================
# UTIL
# ======================================================

def now_tag() -> str:
    return time.strftime("%Y%m%d_%H%M%S")


def resize_max(rgb: np.ndarray) -> np.ndarray:
    height, width = rgb.shape[:2]
    max_side = max(height, width)
    if max_side <= MAX_SIDE:
        return rgb
    scale = MAX_SIDE / max_side
    return np.array(Image.fromarray(rgb).resize((int(width * scale), int(height * scale))))


def image_from_upload(upload: UploadFile) -> np.ndarray:
    raw = upload.file.read()
    img = Image.open(io.BytesIO(raw))
    img = ImageOps.exif_transpose(img).convert("RGB")
    return resize_max(np.array(img))


def image_from_base64(b64: str) -> np.ndarray:
    if "," in b64:
        b64 = b64.split(",", 1)[1]
    data = base64.b64decode(b64)
    img = Image.open(io.BytesIO(data))
    img = ImageOps.exif_transpose(img).convert("RGB")
    return resize_max(np.array(img))


def load_face_analysis():
    if importlib.util.find_spec("insightface.app") is None:
        return None
    module = importlib.import_module("insightface.app")
    return module.FaceAnalysis


def init_face_app() -> Tuple[Optional[object], List[str], Optional[str]]:
    face_analysis_cls = load_face_analysis()
    if face_analysis_cls is None:
        return (
            None,
            [],
            "InsightFace module not found. Install with: pip install insightface",
        )

    providers = ["CPUExecutionProvider"]
    if USE_GPU:
        providers = ["CUDAExecutionProvider", "CPUExecutionProvider"]

    try:
        app = face_analysis_cls(name=INSIGHTFACE_MODEL, providers=providers)
        app.prepare(ctx_id=0 if USE_GPU else -1, det_size=(640, 640))
    except Exception as exc:
        if not USE_GPU:
            raise
        logger.warning("Failed to init GPU providers for InsightFace: %s", exc)
        app = face_analysis_cls(name=INSIGHTFACE_MODEL, providers=["CPUExecutionProvider"])
        app.prepare(ctx_id=-1, det_size=(640, 640))

    active_providers: List[str] = []
    detection_model = app.models.get("detection")
    if detection_model is not None and hasattr(detection_model, "session"):
        try:
            active_providers = list(detection_model.session.get_providers())
        except Exception:
            active_providers = []
    return app, active_providers, None


def ensure_face_engine() -> Optional[JSONResponse]:
    if face_app is not None:
        return None
    return JSONResponse(
        {
            "error": "insightface_unavailable",
            "message": face_app_error or "InsightFace is not available.",
        },
        status_code=503,
    )


def detect_faces(rgb: np.ndarray) -> List:
    faces = face_app.get(rgb)
    filtered = []
    for face in faces:
        bbox = face.bbox.astype(int)
        width = bbox[2] - bbox[0]
        height = bbox[3] - bbox[1]
        if width >= MIN_FACE_SIZE and height >= MIN_FACE_SIZE:
            filtered.append(face)
    return filtered


def extract_single_face(rgb: np.ndarray) -> Tuple[Optional[np.ndarray], int]:
    faces = detect_faces(rgb)
    if len(faces) != 1:
        return None, len(faces)
    face = faces[0]
    embedding = np.array(face.embedding, dtype=np.float32)
    return normalize_embedding(embedding), 1


def crop_face(rgb: np.ndarray, face) -> Image.Image:
    bbox = face.bbox.astype(int)
    x1, y1, x2, y2 = bbox
    x1 = max(x1, 0)
    y1 = max(y1, 0)
    x2 = min(x2, rgb.shape[1])
    y2 = min(y2, rgb.shape[0])
    cropped = rgb[y1:y2, x1:x2]
    return Image.fromarray(cropped)


def normalize_embedding(embedding: np.ndarray) -> np.ndarray:
    norm = np.linalg.norm(embedding)
    if norm == 0:
        return embedding
    return embedding / norm


def user_embedding_path(user_id: int) -> str:
    return os.path.join(EMBEDDINGS_DIR, f"user_{user_id}.npz")


def load_user_embeddings(user_id: int) -> np.ndarray:
    path = user_embedding_path(user_id)
    if not os.path.isfile(path):
        return np.empty((0, 0), dtype=np.float32)
    data = np.load(path)
    embeddings = data.get("embeddings")
    if embeddings is None:
        return np.empty((0, 0), dtype=np.float32)
    return embeddings.astype(np.float32)


def save_user_embeddings(user_id: int, embeddings: np.ndarray) -> None:
    path = user_embedding_path(user_id)
    np.savez_compressed(path, embeddings=embeddings)


def best_similarity(embedding: np.ndarray, candidates: np.ndarray) -> float:
    if candidates.size == 0:
        return -1.0
    candidate_norms = np.linalg.norm(candidates, axis=1, keepdims=True)
    candidate_norms[candidate_norms == 0] = 1.0
    normalized = candidates / candidate_norms
    return float(np.max(normalized @ embedding))


async def load_image_payload(
    request: Request,
    image: Optional[UploadFile],
) -> Tuple[Optional[np.ndarray], Optional[JSONResponse], Mapping]:

    payload: Mapping = {}

    if image is not None:
        try:
            return image_from_upload(image), None, payload
        except Exception:
            return (
                None,
                JSONResponse({"error": "invalid_image"}, status_code=400),
                payload,
            )

    try:
        content_type = request.headers.get("content-type", "")
        if content_type.startswith("application/json"):
            payload = await request.json()
        else:
            form = await request.form()
            payload = dict(form)
    except Exception:
        try:
            payload = await request.json()
        except Exception:
            payload = {}
    img = payload.get("image") or payload.get("image_base64")
    if not img:
        return None, JSONResponse({"error": "image required"}, status_code=422), payload

    try:
        return image_from_base64(str(img)), None, payload
    except Exception:
        return None, JSONResponse({"error": "invalid_image"}, status_code=400), payload


def resolve_employee_id(
    payload: Mapping,
    employee_id: Optional[str],
    user_id: Optional[str],
) -> Tuple[Optional[int], Optional[JSONResponse]]:
    raw_id = employee_id or user_id or payload.get("employee_id") or payload.get("user_id")
    if raw_id is None:
        return None, JSONResponse({"error": "employee_id required"}, status_code=422)

    try:
        return int(str(raw_id)), None
    except (TypeError, ValueError):
        return None, JSONResponse({"error": "employee_id must be numeric"}, status_code=422)


# ======================================================
# INIT
# ======================================================
face_app, active_providers, face_app_error = init_face_app()
if face_app is None:
    logger.error("InsightFace unavailable: %s", face_app_error)
else:
    logger.info(
        "InsightFace ready - model: %s, providers: %s",
        INSIGHTFACE_MODEL,
        active_providers or ["unknown"],
    )

# ======================================================
# HEALTH
# ======================================================
@app.get("/health")
def health():
    return {
        "ok": True,
        "engine": "insightface",
        "available": face_app is not None,
        "model": INSIGHTFACE_MODEL,
        "threshold": SIMILARITY_THRESHOLD,
        "providers": active_providers or ["unknown"],
        "gpu": {
            "enabled": USE_GPU,
        },
        "error": face_app_error,
    }


@app.post("/register-face-base64")
@app.post("/register-face")
async def register_face(
    request: Request,
    image: Optional[UploadFile] = File(None),
    employee_id: Optional[str] = Form(None),
    user_id: Optional[str] = Form(None),
):
    error = ensure_face_engine()
    if error is not None:
        return error
    rgb, error, payload = await load_image_payload(request, image)
    if error is not None:
        return error

    resolved_id, error = resolve_employee_id(payload, employee_id, user_id)
    if error is not None:
        return error

    faces = detect_faces(rgb)
    if len(faces) != 1:
        return JSONResponse(
            {
                "error": "face_not_found",
                "faces_detected": len(faces),
                "message": "Pastikan foto hanya berisi satu wajah.",
            },
            status_code=422,
        )

    face = faces[0]
    embedding = normalize_embedding(np.array(face.embedding, dtype=np.float32))
    filename = f"User.{resolved_id}.{now_tag()}.jpg"
    filepath = os.path.join(DATASET_DIR, filename)
    crop_face(rgb, face).save(filepath)

    existing_embeddings = load_user_embeddings(resolved_id)
    if existing_embeddings.size == 0:
        embeddings = embedding.reshape(1, -1)
    else:
        embeddings = np.vstack([existing_embeddings, embedding])
    save_user_embeddings(resolved_id, embeddings)

    return {
        "success": True,
        "registered": True,
        "user_id": str(resolved_id),
        "faces_detected": len(faces),
    }


@app.get("/register-face-base64")
@app.get("/register-face")
def register_face_help():
    return {
        "success": False,
        "error": "method_not_allowed",
        "message": "Gunakan metode POST dengan payload gambar untuk /register-face.",
        "required_fields": ["image (file or base64)", "employee_id"],
    }


@app.post("/verify-face-base64")
@app.post("/verify-face")
async def verify_face(
    request: Request,
    image: Optional[UploadFile] = File(None),
    employee_id: Optional[str] = Form(None),
    user_id: Optional[str] = Form(None),
):
    error = ensure_face_engine()
    if error is not None:
        return error
    rgb, error, payload = await load_image_payload(request, image)
    if error is not None:
        return error

    resolved_id, id_error = resolve_employee_id(payload, employee_id, user_id)
    if id_error is not None:
        return id_error

    embedding, count = extract_single_face(rgb)
    if embedding is None:
        return JSONResponse(
            {
                "error": "face_not_found",
                "faces_detected": count,
                "message": "Pastikan foto hanya berisi satu wajah.",
            },
            status_code=422,
        )

    user_embeddings = load_user_embeddings(resolved_id)
    if user_embeddings.size == 0:
        return JSONResponse({"error": "model_not_trained"}, status_code=503)

    similarity = best_similarity(embedding, user_embeddings)
    within_threshold = similarity >= SIMILARITY_THRESHOLD
    same_person = within_threshold
    matched = within_threshold and same_person

    if not matched:
        return JSONResponse(
            {
                "success": False,
                "matched": False,
                "error": "face_not_matched",
                "confidence": float(similarity),
                "user_id": str(resolved_id),
                "requested_user_id": str(resolved_id),
                "faces_detected": count,
            },
            status_code=401,
        )

    return {
        "success": True,
        "matched": True,
        "confidence": float(similarity),
        "user_id": str(resolved_id),
        "requested_user_id": str(resolved_id),
        "faces_detected": count,
    }


@app.post("/identify-face-base64")
@app.post("/identify-face")
async def identify_face(
    request: Request,
    image: Optional[UploadFile] = File(None),
):
    error = ensure_face_engine()
    if error is not None:
        return error
    rgb, error, payload = await load_image_payload(request, image)
    if error is not None:
        return error

    embedding, count = extract_single_face(rgb)
    if embedding is None:
        return JSONResponse(
            {
                "error": "face_not_found",
                "faces_detected": count,
                "message": "Pastikan foto hanya berisi satu wajah.",
            },
            status_code=422,
        )

    user_files = [f for f in os.listdir(EMBEDDINGS_DIR) if f.startswith("user_") and f.endswith(".npz")]
    if not user_files:
        return JSONResponse({"error": "model_not_trained"}, status_code=503)

    best_user_id: Optional[int] = None
    best_score = -1.0
    for file_name in user_files:
        try:
            user_id = int(file_name.split("_", 1)[1].split(".", 1)[0])
        except (IndexError, ValueError):
            continue
        user_embeddings = load_user_embeddings(user_id)
        if user_embeddings.size == 0:
            continue
        score = best_similarity(embedding, user_embeddings)
        if score > best_score:
            best_score = score
            best_user_id = user_id

    matched = best_user_id is not None and best_score >= SIMILARITY_THRESHOLD

    return {
        "success": True,
        "matched": matched,
        "confidence": float(best_score if best_score >= 0 else 0.0),
        "user_id": str(best_user_id) if best_user_id is not None else None,
        "faces_detected": count,
    }
