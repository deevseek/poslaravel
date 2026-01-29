import os
import time
import uuid
import base64
import logging
import re
from typing import Optional, Tuple

import numpy as np
import cv2
from PIL import Image, ImageOps
from deepface import DeepFace
from fastapi import FastAPI
from fastapi.middleware.cors import CORSMiddleware
from fastapi.responses import JSONResponse
from pydantic import BaseModel

# ======================================================
# FORCE CPU ONLY
# ======================================================
os.environ["CUDA_VISIBLE_DEVICES"] = ""
os.environ["TF_CPP_MIN_LOG_LEVEL"] = "2"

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
MODEL_NAME = "Facenet512"
DETECTOR = "retinaface"
THRESHOLD = float(os.getenv("FACE_THRESHOLD", "0.60"))

BASE_DIR = "/www/wwwroot/poskomputer"
EMBED_DIR = f"{BASE_DIR}/storage/faces"
DEBUG_DIR = f"{BASE_DIR}/storage/face_debug"

os.makedirs(EMBED_DIR, exist_ok=True)
os.makedirs(DEBUG_DIR, exist_ok=True)

DATA_URL_RE = re.compile(r"^data:image/(png|jpeg|jpg|webp);base64,", re.I)

# ======================================================
# FASTAPI APP
# ======================================================
app = FastAPI(title="Face Recognition Service (BASE64 FINAL)")

app.add_middleware(
    CORSMiddleware,
    allow_origins=["*"],
    allow_methods=["*"],
    allow_headers=["*"],
)

# ======================================================
# REQUEST SCHEMA
# ======================================================
class FacePayload(BaseModel):
    image_base64: str
    user_id: Optional[str] = None
    employee_id: Optional[str] = None

# ======================================================
# UTILITIES
# ======================================================
def _now():
    return time.strftime("%Y%m%d_%H%M%S")

def _uid():
    return uuid.uuid4().hex[:10]

def _embedding_path(uid: str) -> str:
    return f"{EMBED_DIR}/{uid}.npy"

def _normalize(v: np.ndarray) -> np.ndarray:
    v = v.astype(np.float32).reshape(-1)
    return v / np.linalg.norm(v)

def _cosine(a: np.ndarray, b: np.ndarray) -> float:
    return float(np.dot(a, b))

def _read_base64_image(data_url: str) -> np.ndarray:
    if not DATA_URL_RE.match(data_url):
        raise ValueError("invalid base64 header")

    _, b64 = data_url.split(",", 1)
    raw = base64.b64decode(b64)

    tmp = f"/tmp/face_{_uid()}.jpg"
    with open(tmp, "wb") as f:
        f.write(raw)

    try:
        with Image.open(tmp) as im:
            im = ImageOps.exif_transpose(im)
            im = im.convert("RGB")
            rgb = np.array(im)
    finally:
        os.remove(tmp)

    if rgb.ndim != 3:
        raise ValueError("invalid image")

    logger.info("image read shape=%s", rgb.shape)
    return rgb

def _detect_face(image_rgb: np.ndarray) -> Optional[np.ndarray]:
    faces = DeepFace.extract_faces(
        img_path=image_rgb,
        detector_backend=DETECTOR,
        enforce_detection=True,
        align=True,
    )

    if not faces or len(faces) != 1:
        return None

    face = faces[0]["face"]
    if face.shape[0] < 80 or face.shape[1] < 80:
        return None

    return face

def _get_embedding(face_rgb: np.ndarray) -> np.ndarray:
    face = cv2.resize(face_rgb, (160, 160))
    face = cv2.cvtColor(face, cv2.COLOR_RGB2GRAY)
    face = cv2.cvtColor(face, cv2.COLOR_GRAY2RGB)

    rep = DeepFace.represent(
        img_path=face,
        model_name=MODEL_NAME,
        detector_backend="skip",
        enforce_detection=True,
    )

    emb = np.array(rep[0]["embedding"])
    return _normalize(emb)

# ======================================================
# STARTUP WARMUP
# ======================================================
@app.on_event("startup")
def warmup():
    dummy = np.zeros((160, 160, 3), dtype=np.uint8)
    DeepFace.represent(
        img_path=dummy,
        model_name=MODEL_NAME,
        detector_backend="skip",
        enforce_detection=False,
    )
    logger.warning("Model warmup OK")

# ======================================================
# ENDPOINTS
# ======================================================
@app.get("/health")
def health():
    return {
        "ok": True,
        "model": MODEL_NAME,
        "detector": DETECTOR,
        "threshold": THRESHOLD,
    }

@app.post("/register-face-base64")
def register_face(payload: FacePayload):
    uid = (payload.user_id or payload.employee_id or "").strip()
    if not uid:
        return JSONResponse(status_code=422, content={"error": "missing_id"})

    logger.warning("REGISTER id=%s", uid)

    try:
        image = _read_base64_image(payload.image_base64)
        face = _detect_face(image)
        if face is None:
            return {"status": "failed", "error": "invalid_face"}

        emb = _get_embedding(face)
        np.save(_embedding_path(uid), emb)

        return {"status": "registered", "id": uid}

    except Exception as e:
        logger.error("REGISTER ERROR: %s", e)
        return JSONResponse(status_code=500, content={"error": "register_failed"})

@app.post("/verify-face-base64")
def verify_face(payload: FacePayload):
    uid = (payload.user_id or payload.employee_id or "").strip()
    if not uid:
        return JSONResponse(status_code=422, content={"matched": False, "error": "missing_id"})

    logger.warning("VERIFY id=%s", uid)

    path = _embedding_path(uid)
    if not os.path.exists(path):
        return {"matched": False, "error": "not_registered"}

    try:
        stored = _normalize(np.load(path))
        image = _read_base64_image(payload.image_base64)
        face = _detect_face(image)

        if face is None:
            return {"matched": False, "error": "invalid_face"}

        emb = _get_embedding(face)
        similarity = _cosine(emb, stored)
        matched = similarity >= THRESHOLD

        logger.warning(
            "VERIFY RESULT id=%s similarity=%.4f matched=%s",
            uid, similarity, matched
        )

        return {
            "matched": matched,
            "confidence": round(similarity, 4),
            "threshold": THRESHOLD,
        }

    except Exception as e:
        logger.error("VERIFY ERROR: %s", e)
        return JSONResponse(status_code=500, content={"matched": False, "error": "verify_failed"})
