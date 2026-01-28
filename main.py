import logging
import os
import time
from typing import Optional

import cv2
import numpy as np
from deepface import DeepFace
from fastapi import FastAPI, File, Form, UploadFile
from fastapi.middleware.cors import CORSMiddleware
from fastapi.responses import JSONResponse

# ======================================================
# FORCE CPU ONLY (AMAN DI SERVER TANPA GPU)
# ======================================================
os.environ["CUDA_VISIBLE_DEVICES"] = ""

# ======================================================
# LOGGING
# ======================================================
logging.basicConfig(
    level="INFO",
    format="%(asctime)s [%(levelname)s] %(name)s: %(message)s",
)
logger = logging.getLogger("face_recognition_service")

# ======================================================
# CONFIG
# ======================================================
DEFAULT_MODEL_NAME = "Facenet512"
DEFAULT_DETECTOR = "opencv"
DEFAULT_THRESHOLD = 0.80

BASE_DIR = os.path.dirname(os.path.abspath(__file__))

# ======================================================
# 🔥 FIXED EMBEDDING STORAGE (WAJIB)
# ======================================================
EMBEDDING_STORAGE_DIR = os.getenv(
    "FACE_EMBEDDING_DIR",
    "/www/wwwroot/poskomputer/storage/faces"
)

os.makedirs(EMBEDDING_STORAGE_DIR, exist_ok=True)

logger.warning("USING EMBEDDING STORAGE DIR = %s", EMBEDDING_STORAGE_DIR)

# ======================================================
# FASTAPI APP
# ======================================================
app = FastAPI(title="Face Recognition Service")

app.add_middleware(
    CORSMiddleware,
    allow_origins=["*"],  # produksi bisa diketatkan
    allow_credentials=True,
    allow_methods=["*"],
    allow_headers=["*"],
)

# ======================================================
# UTILITIES
# ======================================================
def _read_image(upload: UploadFile) -> np.ndarray:
    data = upload.file.read()
    if not data:
        raise ValueError("empty image")

    img_array = np.frombuffer(data, np.uint8)
    bgr = cv2.imdecode(img_array, cv2.IMREAD_COLOR)
    if bgr is None:
        raise ValueError("invalid image data")

    rgb = cv2.cvtColor(bgr, cv2.COLOR_BGR2RGB)
    logger.info("image read shape=%s", rgb.shape)
    return rgb


def _detect_faces(image_rgb: np.ndarray):
    faces = DeepFace.extract_faces(
        img_path=image_rgb,
        detector_backend=DEFAULT_DETECTOR,
        enforce_detection=False,
        align=True,
    )
    logger.info("faces detected=%d", len(faces or []))
    return faces or []


def _normalize(emb: np.ndarray) -> np.ndarray:
    emb = emb.reshape(-1)
    norm = np.linalg.norm(emb)
    if norm == 0:
        raise ValueError("embedding norm zero")
    return emb / norm


def _embedding_from_face(face_rgb: np.ndarray) -> np.ndarray:
    logger.info("using model=%s", DEFAULT_MODEL_NAME)

    result = DeepFace.represent(
        img_path=face_rgb,
        model_name=DEFAULT_MODEL_NAME,
        detector_backend="skip",
        enforce_detection=False,
    )

    if not result:
        raise ValueError("embedding failed")

    embedding = result[0].get("embedding")
    if embedding is None:
        raise ValueError("embedding missing")

    return _normalize(np.array(embedding, dtype=np.float32))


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


def _cosine(a: np.ndarray, b: np.ndarray) -> float:
    return float(np.dot(a, b))


# ======================================================
# ENDPOINTS
# ======================================================
@app.get("/health")
def health():
    logger.info("health check")
    return {
        "ok": True,
        "embedding_dir": EMBEDDING_STORAGE_DIR,
    }


@app.post("/register-face")
def register_face(
    image: UploadFile = File(...),
    user_id: Optional[str] = Form(None),
    employee_id: Optional[str] = Form(None),
):
    lookup_id = user_id or employee_id
    logger.warning("REGISTER FACE user_id=%s", lookup_id)

    if not lookup_id:
        return JSONResponse(
            status_code=422,
            content={"error": "user_id or employee_id required"},
        )

    image_rgb = _read_image(image)
    faces = _detect_faces(image_rgb)

    if len(faces) != 1:
        return {
            "status": "failed",
            "faces_detected": len(faces),
        }

    emb = _embedding_from_face(faces[0]["face"])
    _save_embedding(lookup_id, emb)

    return {
        "status": "registered",
        "user_id": lookup_id,
    }


@app.post("/verify-face")
def verify_face(
    image: UploadFile = File(...),
    user_id: Optional[str] = Form(None),
    employee_id: Optional[str] = Form(None),
):
    lookup_id = user_id or employee_id
    logger.warning("VERIFY FACE user_id=%s", lookup_id)

    image_rgb = _read_image(image)
    faces = _detect_faces(image_rgb)

    if len(faces) != 1:
        return {"matched": False}

    emb = _embedding_from_face(faces[0]["face"])
    stored = _load_embedding(lookup_id)

    if stored is None:
        return {"matched": False, "error": "not_registered"}

    similarity = _cosine(emb, stored)
    matched = similarity >= DEFAULT_THRESHOLD

    logger.warning(
        "VERIFY RESULT similarity=%.4f threshold=%.2f matched=%s",
        similarity,
        DEFAULT_THRESHOLD,
        matched,
    )

    return {
        "matched": matched,
        "confidence": similarity,
    }
