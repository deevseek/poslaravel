import logging
import os
import tempfile
import time
from typing import Optional

import cv2
import numpy as np
from deepface import DeepFace
from fastapi import FastAPI, File, Form, UploadFile
from fastapi.middleware.cors import CORSMiddleware
from fastapi.responses import JSONResponse

# ======================================================
# LOGGING
# ======================================================
logging.basicConfig(level=os.getenv("LOG_LEVEL", "INFO"))
logger = logging.getLogger("face_recognition_service")

# ======================================================
# CONFIG
# ======================================================
DEFAULT_MODEL_NAME = "Facenet512"
DEFAULT_DETECTOR = "opencv"   # cpu friendly
DEFAULT_THRESHOLD = 0.8
BASE_DIR = os.path.dirname(os.path.abspath(__file__))

# ======================================================
# EMBEDDING STORAGE
# ======================================================
def _resolve_embedding_storage_dir() -> str:
    env_dir = os.getenv("FACE_EMBEDDING_DIR")
    candidates = [env_dir] if env_dir else []
    candidates.append(os.path.join(BASE_DIR, "storage", "faces"))
    candidates.append(os.path.join(tempfile.gettempdir(), "poskomputer", "faces"))

    for candidate in candidates:
        if not candidate:
            continue
        try:
            os.makedirs(candidate, exist_ok=True)
        except PermissionError:
            logger.warning("embedding storage permission denied: %s", candidate)
            continue
        if os.access(candidate, os.W_OK):
            return candidate
        logger.warning("embedding storage not writable: %s", candidate)

    return os.path.join(tempfile.gettempdir(), "poskomputer", "faces")


EMBEDDING_STORAGE_DIR = _resolve_embedding_storage_dir()

# ======================================================
# FASTAPI APP
# ======================================================
app = FastAPI()
app.add_middleware(
    CORSMiddleware,
    allow_origins=["http://127.0.0.1:8000"],
    allow_credentials=True,
    allow_methods=["*"],
    allow_headers=["*"],
)

# ======================================================
# UTILITIES
# ======================================================
def _get_threshold() -> float:
    try:
        value = float(os.getenv("FACE_MATCH_THRESHOLD", DEFAULT_THRESHOLD))
        return value if 0 < value <= 1 else DEFAULT_THRESHOLD
    except ValueError:
        return DEFAULT_THRESHOLD


def _read_image(upload: UploadFile) -> np.ndarray:
    data = upload.file.read()
    img_array = np.frombuffer(data, np.uint8)
    bgr = cv2.imdecode(img_array, cv2.IMREAD_COLOR)
    if bgr is None:
        raise ValueError("invalid image data")
    rgb = cv2.cvtColor(bgr, cv2.COLOR_BGR2RGB)
    logger.info("image shape=%s dtype=%s", rgb.shape, rgb.dtype)
    return rgb


def _detect_faces(image_rgb: np.ndarray) -> list[dict]:
    """
    DETECTION HARUS TOLERAN
    VALIDASI JUMLAH WAJAH TETAP KETAT
    """
    try:
        faces = DeepFace.extract_faces(
            img_path=image_rgb,
            detector_backend=DEFAULT_DETECTOR,
            enforce_detection=False,   # ✅ FIX UTAMA
            align=True,
        )
        return faces or []
    except Exception as exc:
        logger.warning("face detection error: %s", exc)
        return []


def _normalize_embedding(embedding: np.ndarray) -> np.ndarray:
    embedding = embedding.reshape(-1)
    norm = np.linalg.norm(embedding)
    if norm == 0:
        raise ValueError("embedding norm is zero")
    return embedding / norm


def _embedding_from_face(face_rgb: np.ndarray) -> np.ndarray:
    model_name = os.getenv("FACE_MODEL_NAME", DEFAULT_MODEL_NAME)
    result = DeepFace.represent(
        img_path=face_rgb,
        model_name=model_name,
        detector_backend="skip",
        enforce_detection=False,
    )
    if not result:
        raise ValueError("embedding failed")
    embedding = result[0].get("embedding")
    if embedding is None:
        raise ValueError("embedding missing")
    return _normalize_embedding(np.array(embedding, dtype=np.float32))


def _cosine_similarity(a: np.ndarray, b: np.ndarray) -> float:
    return float(np.dot(a, b) / (np.linalg.norm(a) * np.linalg.norm(b)))


def _embedding_path(user_id: str) -> str:
    return os.path.join(EMBEDDING_STORAGE_DIR, f"{user_id}.npy")


def _load_embedding(user_id: str) -> Optional[np.ndarray]:
    path = _embedding_path(user_id)
    if not os.path.exists(path):
        return None
    try:
        return _normalize_embedding(np.load(path))
    except Exception:
        logger.warning("failed to load embedding for %s", user_id)
        return None


def _error(
    code: str,
    faces_detected: Optional[int],
    detail: str,
    confidence: float = 0.0,
    status: int = 422,
):
    return JSONResponse(
        status_code=status,
        content={
            "matched": False,
            "faces_detected": faces_detected,
            "confidence": confidence,
            "error": code,
            "detail": detail,
        },
    )


# ======================================================
# ENDPOINTS
# ======================================================
@app.get("/health")
def health():
    return {"ok": True}


@app.post("/register-face")
def register_face(
    image: UploadFile = File(...),
    user_id: Optional[str] = Form(None),
    employee_id: Optional[str] = Form(None),
):
    lookup_id = user_id or employee_id
    if not lookup_id:
        return _error("invalid_request", None, "user_id atau employee_id wajib")

    try:
        image_rgb = _read_image(image)
        faces = _detect_faces(image_rgb)
        count = len(faces)
        logger.info("register-face faces_detected=%s", count)

        if count == 0:
            return _error(
                "no_face_detected",
                0,
                "Pastikan wajah terlihat jelas, terang, dan menghadap kamera",
            )
        if count > 1:
            return _error(
                "multiple_faces_detected",
                count,
                "Hanya boleh satu wajah dalam frame",
            )

        face_rgb = faces[0]["face"]
        embedding = _embedding_from_face(face_rgb)

        os.makedirs(EMBEDDING_STORAGE_DIR, exist_ok=True)
        np.save(_embedding_path(lookup_id), embedding)

        return {
            "status": "registered",
            "user_id": lookup_id,
            "faces_detected": 1,
        }
    except Exception as exc:
        logger.exception("register-face failed")
        return _error("internal_error", None, str(exc), status=500)


@app.post("/verify-face")
def verify_face(
    image: Optional[UploadFile] = File(None),
    file: Optional[UploadFile] = File(None),
    user_id: Optional[str] = Form(None),
    employee_id: Optional[str] = Form(None),
):
    upload = image or file
    lookup_id = user_id or employee_id

    if upload is None:
        return _error("invalid_request", None, "image wajib dikirim")

    started = time.perf_counter()

    try:
        image_rgb = _read_image(upload)
        faces = _detect_faces(image_rgb)
        count = len(faces)
        logger.info("verify-face faces_detected=%s", count)

        if count == 0:
            return _error(
                "no_face_detected",
                0,
                "Pastikan wajah terlihat jelas dan tidak blur",
            )
        if count > 1:
            return _error(
                "multiple_faces_detected",
                count,
                "Hanya satu wajah yang diizinkan",
            )

        face_rgb = faces[0]["face"]
        embedding = _embedding_from_face(face_rgb)

        stored = _load_embedding(lookup_id) if lookup_id else None
        if stored is None:
            return JSONResponse(
                status_code=200,
                content={
                    "matched": False,
                    "faces_detected": 1,
                    "confidence": 0.0,
                    "error": "not_registered",
                },
            )

        similarity = _cosine_similarity(embedding, stored)
        confidence = float(np.clip(similarity, 0.0, 1.0))
        matched = confidence >= _get_threshold()

        return {
            "matched": matched,
            "faces_detected": 1,
            "confidence": confidence,
        }
    except Exception as exc:
        logger.exception("verify-face failed")
        return _error("internal_error", None, str(exc), status=500)
    finally:
        logger.info(
            "verify-face processing_ms=%.2f",
            (time.perf_counter() - started) * 1000,
        )
