import os
import io
import time
import uuid
import base64
import logging
from collections.abc import Mapping
from typing import Optional, Tuple

import cv2
import numpy as np
from fastapi import FastAPI, UploadFile, File, Form, Request
from fastapi.responses import JSONResponse
from fastapi.middleware.cors import CORSMiddleware
from pydantic import BaseModel, Field, root_validator
from PIL import Image, ImageOps
from deepface import DeepFace

# ======================================================
# CPU ONLY (AMAN SERVER)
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
MODEL_NAME = os.getenv("FACE_MODEL_NAME", "Facenet512")
DETECTOR = os.getenv("FACE_DETECTOR", "retinaface")
THRESHOLD = float(os.getenv("FACE_THRESHOLD", "0.60"))

EMBED_DIR = os.getenv("FACE_EMBED_DIR", "/www/wwwroot/poskomputer/storage/faces")
DEBUG_DIR = os.getenv("FACE_DEBUG_DIR", "/www/wwwroot/poskomputer/storage/face_debug")
MAX_SIDE = int(os.getenv("FACE_MAX_SIDE", "1280"))
FACE_SIZE = int(os.getenv("FACE_SIZE", "160"))
ENABLE_DEBUG = os.getenv("FACE_DEBUG", "0") == "1"

os.makedirs(EMBED_DIR, exist_ok=True)
os.makedirs(DEBUG_DIR, exist_ok=True)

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
def now_tag():
    return time.strftime("%Y%m%d_%H%M%S")

def normalize(v: np.ndarray) -> np.ndarray:
    v = v.astype(np.float32).reshape(-1)
    return v / np.linalg.norm(v)

def cosine(a, b):
    return float(np.dot(a, b))

def resize_max(rgb):
    h, w = rgb.shape[:2]
    m = max(h, w)
    if m <= MAX_SIDE:
        return rgb
    scale = MAX_SIDE / m
    return cv2.resize(rgb, (int(w * scale), int(h * scale)))

def save_debug(name, img):
    if ENABLE_DEBUG:
        cv2.imwrite(os.path.join(DEBUG_DIR, name), cv2.cvtColor(img, cv2.COLOR_RGB2BGR))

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

async def parse_base64_payload(request: Request) -> Mapping:
    data: Mapping = {}
    content_type = request.headers.get("content-type", "")

    if "application/json" in content_type:
        try:
            data = await request.json()
        except Exception:
            logger.exception("Invalid JSON payload")
            data = {}
    else:
        try:
            form = await request.form()
            data = dict(form)
        except Exception:
            logger.exception("Invalid form payload")
            data = {}
        if not data:
            try:
                data = await request.json()
            except Exception:
                data = {}

    if not isinstance(data, Mapping):
        return {}
    return data

def detect_face(rgb) -> Optional[np.ndarray]:
    try:
        faces = DeepFace.extract_faces(
            img_path=rgb,
            detector_backend=DETECTOR,
            enforce_detection=True,
            align=True,
        )
    except Exception:
        logger.exception("Face detection failed")
        return None
    if len(faces) != 1:
        return None
    return faces[0]["face"]

def ensure_uint8_rgb(face: np.ndarray) -> np.ndarray:
    if face.dtype.kind in {"f", "c"}:
        max_val = float(np.max(face)) if face.size else 0.0
        if max_val <= 1.0:
            face = face * 255.0
        face = np.clip(face, 0, 255)
        face = face.astype(np.uint8)
    elif face.dtype != np.uint8:
        face = np.clip(face, 0, 255).astype(np.uint8)
    if face.ndim == 2:
        face = cv2.cvtColor(face, cv2.COLOR_GRAY2RGB)
    elif face.shape[2] == 4:
        face = cv2.cvtColor(face, cv2.COLOR_RGBA2RGB)
    return face

def embed(face):
    face = ensure_uint8_rgb(face)
    face = cv2.resize(face, (FACE_SIZE, FACE_SIZE))
    gray = cv2.cvtColor(face, cv2.COLOR_RGB2GRAY)
    face = cv2.cvtColor(gray, cv2.COLOR_GRAY2RGB)

    rep = DeepFace.represent(
        img_path=face,
        model_name=MODEL_NAME,
        detector_backend="skip",
        enforce_detection=True,
    )
    return normalize(np.array(rep[0]["embedding"]))

def emb_path(uid):
    return os.path.join(EMBED_DIR, f"{uid}.npy")

# ======================================================
# HEALTH
# ======================================================
@app.get("/health")
def health():
    return {"ok": True, "model": MODEL_NAME}

# ======================================================
# BASE64 SCHEMA
# ======================================================
class FaceBase64(BaseModel):
    image: str = Field(..., alias="image_base64")
    user_id: Optional[str] = None
    employee_id: Optional[str] = None

    class Config:
        allow_population_by_field_name = True

    @root_validator(pre=True)
    def allow_image_field(cls, values):
        if not isinstance(values, Mapping):
            return values
        if "image" not in values and "image_base64" in values:
            values = dict(values)
            values["image"] = values["image_base64"]
        return values

# ======================================================
# REGISTER (MULTIPART)
# ======================================================
@app.post("/register-face")
def register_face(image: UploadFile = File(...), user_id: str = Form(...)):
    try:
        rgb = image_from_upload(image)
    except Exception:
        logger.exception("Invalid image upload")
        return JSONResponse(400, {"error": "invalid_image"})
    face = detect_face(rgb)
    if face is None:
        return JSONResponse(400, {"error": "no_face_detected"})

    emb = embed(face)
    np.save(emb_path(user_id), emb)

    logger.info("REGISTER id=%s", user_id)
    return {"status": "registered", "id": user_id}

# ======================================================
# VERIFY (MULTIPART)
# ======================================================
@app.post("/verify-face")
def verify_face(image: UploadFile = File(...), user_id: str = Form(...)):
    path = emb_path(user_id)
    if not os.path.exists(path):
        return JSONResponse(404, {"matched": False})

    stored = normalize(np.load(path))
    try:
        rgb = image_from_upload(image)
    except Exception:
        logger.exception("Invalid image upload")
        return JSONResponse(400, {"matched": False, "error": "invalid_image"})
    face = detect_face(rgb)
    if face is None:
        return JSONResponse(400, {"matched": False, "error": "no_face_detected"})

    emb = embed(face)
    sim = cosine(emb, stored)
    matched = sim >= THRESHOLD

    logger.info("VERIFY id=%s sim=%.4f matched=%s", user_id, sim, matched)
    return {"matched": matched, "confidence": round(sim, 4)}

# ======================================================
# REGISTER BASE64
# ======================================================
@app.post("/register-face-base64")
async def register_face_base64(request: Request):
    payload = await parse_base64_payload(request)
    image_value = payload.get("image") or payload.get("image_base64")
    uid = payload.get("user_id") or payload.get("employee_id")
    if not uid:
        return JSONResponse(422, {"error": "user_id required"})
    if not image_value:
        return JSONResponse(422, {"error": "image required"})

    try:
        rgb = image_from_base64(str(image_value))
    except Exception:
        logger.exception("Invalid base64 image")
        return JSONResponse(400, {"error": "invalid_image"})
    face = detect_face(rgb)
    if face is None:
        return JSONResponse(400, {"error": "no_face_detected"})

    emb = embed(face)
    np.save(emb_path(uid), emb)

    logger.info("REGISTER BASE64 id=%s", uid)
    return {"status": "registered", "id": uid}

# ======================================================
# VERIFY BASE64
# ======================================================
@app.post("/verify-face-base64")
async def verify_face_base64(request: Request):
    payload = await parse_base64_payload(request)
    image_value = payload.get("image") or payload.get("image_base64")
    uid = payload.get("user_id") or payload.get("employee_id")
    if not uid:
        return JSONResponse(422, {"matched": False})
    if not image_value:
        return JSONResponse(422, {"matched": False, "error": "image required"})

    path = emb_path(uid)
    if not os.path.exists(path):
        return JSONResponse(404, {"matched": False})

    stored = normalize(np.load(path))
    try:
        rgb = image_from_base64(str(image_value))
    except Exception:
        logger.exception("Invalid base64 image")
        return JSONResponse(400, {"matched": False, "error": "invalid_image"})
    face = detect_face(rgb)
    if face is None:
        return JSONResponse(400, {"matched": False, "error": "no_face_detected"})

    emb = embed(face)
    sim = cosine(emb, stored)
    matched = sim >= THRESHOLD

    logger.info("VERIFY BASE64 id=%s sim=%.4f matched=%s", uid, sim, matched)
    return {"matched": matched, "confidence": round(sim, 4)}

# ======================================================
# IDENTIFY BASE64
# ======================================================
@app.post("/identify-face-base64")
def identify_face_base64(p: FaceBase64):
    try:
        rgb = image_from_base64(p.image)
    except Exception:
        logger.exception("Invalid base64 image")
        return JSONResponse(400, {"matched": False, "error": "invalid_image", "faces_detected": 0})
    face = detect_face(rgb)
    if face is None:
        return JSONResponse(400, {"matched": False, "error": "no_face_detected", "faces_detected": 0})

    emb = embed(face)
    best_id = None
    best_sim = -1.0

    for filename in os.listdir(EMBED_DIR):
        if not filename.endswith(".npy"):
            continue
        uid = filename[:-4]
        stored = normalize(np.load(emb_path(uid)))
        sim = cosine(emb, stored)
        if sim > best_sim:
            best_sim = sim
            best_id = uid

    if best_id is None:
        return {"matched": False, "confidence": 0, "faces_detected": 1}

    matched = best_sim >= THRESHOLD
    response = {
        "matched": matched,
        "confidence": round(best_sim, 4),
        "faces_detected": 1,
    }
    if matched:
        response["user_id"] = best_id

    logger.info("IDENTIFY BASE64 id=%s sim=%.4f matched=%s", best_id, best_sim, matched)
    return response
