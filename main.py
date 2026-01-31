import base64
import io
import logging
import os
import time
from collections.abc import Mapping
from typing import Optional, Tuple

import cv2
import numpy as np
from fastapi import FastAPI, File, Form, Request, UploadFile
from fastapi.middleware.cors import CORSMiddleware
from fastapi.responses import JSONResponse
from PIL import Image, ImageOps
from pydantic import BaseModel, Field, root_validator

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
TRAINER_PATH = os.getenv(
    "FACE_TRAINER_PATH",
    os.path.join(STORAGE_ROOT, "face_recognizer", "trainner.yml"),
)
CASCADE_PATH = os.getenv("FACE_CASCADE_PATH", "faceclassifier.xml")
LBPH_THRESHOLD = float(os.getenv("FACE_LBPH_THRESHOLD", "70"))
MAX_SIDE = int(os.getenv("FACE_MAX_SIDE", "1280"))
MIN_FACE_SIZE = int(os.getenv("FACE_MIN_SIZE", "80"))

os.makedirs(DATASET_DIR, exist_ok=True)
os.makedirs(os.path.dirname(TRAINER_PATH), exist_ok=True)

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
    return cv2.resize(rgb, (int(width * scale), int(height * scale)))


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


def load_detector() -> cv2.CascadeClassifier:
    cascade_path = CASCADE_PATH
    if not os.path.isfile(cascade_path):
        default_path = os.path.join(cv2.data.haarcascades, "haarcascade_frontalface_default.xml")
        cascade_path = default_path if os.path.isfile(default_path) else cascade_path

    detector = cv2.CascadeClassifier(cascade_path)
    if detector.empty():
        raise RuntimeError(f"Face cascade not found or invalid: {cascade_path}")

    logger.info("Using cascade classifier: %s", cascade_path)
    return detector


def build_recognizer():
    if not hasattr(cv2, "face"):
        raise RuntimeError("OpenCV face module not available. Use opencv-contrib-python(-headless).")
    if hasattr(cv2.face, "LBPHFaceRecognizer_create"):
        return cv2.face.LBPHFaceRecognizer_create()
    if hasattr(cv2.face, "createLBPHFaceRecognizer"):
        return cv2.face.createLBPHFaceRecognizer()
    raise RuntimeError("LBPHFaceRecognizer is not available in this OpenCV build.")


def detect_faces(gray: np.ndarray) -> Tuple[list[Tuple[int, int, int, int]], int]:
    faces = detector.detectMultiScale(
        gray,
        scaleFactor=1.2,
        minNeighbors=5,
        minSize=(MIN_FACE_SIZE, MIN_FACE_SIZE),
    )
    return list(faces), len(faces)


def extract_single_face(gray: np.ndarray) -> Tuple[Optional[np.ndarray], int]:
    faces, count = detect_faces(gray)
    if count != 1:
        return None, count
    x, y, w, h = faces[0]
    return gray[y : y + h, x : x + w], count


def parse_employee_id(image_path: str) -> Optional[int]:
    base = os.path.basename(image_path)
    parts = base.split(".")
    if len(parts) >= 2 and parts[1].isdigit():
        return int(parts[1])
    stem = os.path.splitext(base)[0]
    if stem.isdigit():
        return int(stem)
    for part in parts:
        if part.isdigit():
            return int(part)
    return None


def get_images_and_labels(path: str) -> Tuple[list[np.ndarray], list[int]]:
    image_paths = [os.path.join(path, f) for f in os.listdir(path)]
    face_samples: list[np.ndarray] = []
    ids: list[int] = []

    for image_path in image_paths:
        if not os.path.isfile(image_path):
            continue
        image_id = parse_employee_id(image_path)
        if image_id is None:
            continue
        try:
            pil_image = Image.open(image_path).convert("L")
        except Exception:
            logger.exception("Failed to read image: %s", image_path)
            continue
        image_np = np.array(pil_image, "uint8")
        faces, _ = detect_faces(image_np)
        for (x, y, w, h) in faces:
            face_samples.append(image_np[y : y + h, x : x + w])
            ids.append(image_id)

    return face_samples, ids


def train_recognizer() -> bool:
    faces, ids = get_images_and_labels(DATASET_DIR)
    if not faces:
        return False
    recognizer = build_recognizer()
    recognizer.train(faces, np.array(ids))
    recognizer.save(TRAINER_PATH)
    return True


def load_recognizer():
    if not os.path.isfile(TRAINER_PATH):
        return None
    recognizer = build_recognizer()
    recognizer.read(TRAINER_PATH)
    return recognizer


def save_face_sample(face: np.ndarray, user_id: str) -> str:
    filename = f"User.{user_id}.{now_tag()}.jpg"
    path = os.path.join(DATASET_DIR, filename)
    cv2.imwrite(path, face)
    return path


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


def to_gray(rgb: np.ndarray) -> np.ndarray:
    return cv2.cvtColor(rgb, cv2.COLOR_RGB2GRAY)


def parse_user_id(raw_id: Optional[str]) -> Optional[int]:
    if raw_id is None:
        return None
    try:
        return int(raw_id)
    except ValueError:
        return None


def get_client_host(request: Request) -> str:
    if request.client:
        return request.client.host
    return "unknown"


# ======================================================
# DETECTOR/RECOGNIZER INIT
# ======================================================

detector = load_detector()

# ======================================================
# HEALTH
# ======================================================

@app.get("/health")
def health():
    return {
        "ok": True,
        "engine": "opencv-lbph",
        "threshold": LBPH_THRESHOLD,
    }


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
        return JSONResponse(400, {"error": "invalid_image", "faces_detected": 0})

    gray = to_gray(rgb)
    face, face_count = extract_single_face(gray)
    if face_count == 0:
        return JSONResponse(400, {"error": "no_face_detected", "faces_detected": 0})
    if face_count > 1:
        return JSONResponse(400, {"error": "multiple_faces_detected", "faces_detected": face_count})

    save_face_sample(face, user_id)
    if not train_recognizer():
        return JSONResponse(500, {"error": "training_failed", "faces_detected": 1})

    logger.info("REGISTER id=%s", user_id)
    return {"status": "registered", "id": user_id, "faces_detected": 1}


# ======================================================
# VERIFY (MULTIPART)
# ======================================================

@app.post("/verify-face")
def verify_face(image: UploadFile = File(...), user_id: str = Form(...)):
    recognizer = load_recognizer()
    if recognizer is None:
        return JSONResponse(404, {"matched": False, "faces_detected": 0})

    try:
        rgb = image_from_upload(image)
    except Exception:
        logger.exception("Invalid image upload")
        return JSONResponse(400, {"matched": False, "error": "invalid_image", "faces_detected": 0})

    gray = to_gray(rgb)
    face, face_count = extract_single_face(gray)
    if face_count == 0:
        return JSONResponse(400, {"matched": False, "error": "no_face_detected", "faces_detected": 0})
    if face_count > 1:
        return JSONResponse(400, {"matched": False, "error": "multiple_faces_detected", "faces_detected": face_count})

    predicted_id, confidence = recognizer.predict(face)
    requested_id = parse_user_id(user_id)
    matched = requested_id is not None and predicted_id == requested_id and confidence <= LBPH_THRESHOLD

    response = {
        "matched": matched,
        "confidence": round(float(confidence), 4),
        "faces_detected": 1,
    }
    if not matched:
        response["error"] = "face_not_matched"

    logger.info("VERIFY id=%s predicted=%s conf=%.4f matched=%s", user_id, predicted_id, confidence, matched)
    return response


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
        return JSONResponse(400, {"error": "invalid_image", "faces_detected": 0})

    gray = to_gray(rgb)
    face, face_count = extract_single_face(gray)
    if face_count == 0:
        return JSONResponse(400, {"error": "no_face_detected", "faces_detected": 0})
    if face_count > 1:
        return JSONResponse(400, {"error": "multiple_faces_detected", "faces_detected": face_count})

    save_face_sample(face, str(uid))
    if not train_recognizer():
        return JSONResponse(500, {"error": "training_failed", "faces_detected": 1})

    logger.info("REGISTER BASE64 id=%s", uid)
    return {"status": "registered", "id": uid, "faces_detected": 1}


# ======================================================
# VERIFY BASE64
# ======================================================

@app.post("/verify-face-base64")
async def verify_face_base64(request: Request):
    payload = await parse_base64_payload(request)
    image_value = payload.get("image") or payload.get("image_base64")
    uid = payload.get("user_id") or payload.get("employee_id")
    if not uid:
        logger.info("VERIFY BASE64 missing user_id from %s", get_client_host(request))
        return JSONResponse(422, {"matched": False})
    if not image_value:
        logger.info("VERIFY BASE64 missing image from %s for id=%s", get_client_host(request), uid)
        return JSONResponse(422, {"matched": False, "error": "image required"})

    recognizer = load_recognizer()
    if recognizer is None:
        logger.info("VERIFY BASE64 recognizer not ready for id=%s", uid)
        return JSONResponse(404, {"matched": False, "faces_detected": 0})

    try:
        rgb = image_from_base64(str(image_value))
    except Exception:
        logger.exception("Invalid base64 image")
        return JSONResponse(400, {"matched": False, "error": "invalid_image", "faces_detected": 0})

    gray = to_gray(rgb)
    face, face_count = extract_single_face(gray)
    if face_count == 0:
        logger.info("VERIFY BASE64 no face detected for id=%s", uid)
        return JSONResponse(400, {"matched": False, "error": "no_face_detected", "faces_detected": 0})
    if face_count > 1:
        logger.info("VERIFY BASE64 multiple faces=%s for id=%s", face_count, uid)
        return JSONResponse(400, {"matched": False, "error": "multiple_faces_detected", "faces_detected": face_count})

    predicted_id, confidence = recognizer.predict(face)
    requested_id = parse_user_id(str(uid))
    matched = requested_id is not None and predicted_id == requested_id and confidence <= LBPH_THRESHOLD

    response = {
        "matched": matched,
        "confidence": round(float(confidence), 4),
        "faces_detected": 1,
    }
    if not matched:
        response["error"] = "face_not_matched"

    logger.info("VERIFY BASE64 id=%s predicted=%s conf=%.4f matched=%s", uid, predicted_id, confidence, matched)
    return response


# ======================================================
# IDENTIFY BASE64
# ======================================================

@app.post("/identify-face-base64")
def identify_face_base64(payload: FaceBase64, request: Request):
    recognizer = load_recognizer()
    if recognizer is None:
        logger.info("IDENTIFY BASE64 recognizer not ready from %s", get_client_host(request))
        return JSONResponse(404, {"matched": False, "faces_detected": 0})

    try:
        rgb = image_from_base64(payload.image)
    except Exception:
        logger.exception("Invalid base64 image")
        return JSONResponse(400, {"matched": False, "error": "invalid_image", "faces_detected": 0})

    gray = to_gray(rgb)
    face, face_count = extract_single_face(gray)
    if face_count == 0:
        logger.info("IDENTIFY BASE64 no face detected from %s", get_client_host(request))
        return JSONResponse(400, {"matched": False, "error": "no_face_detected", "faces_detected": 0})
    if face_count > 1:
        logger.info("IDENTIFY BASE64 multiple faces=%s from %s", face_count, get_client_host(request))
        return JSONResponse(400, {"matched": False, "error": "multiple_faces_detected", "faces_detected": face_count})

    predicted_id, confidence = recognizer.predict(face)
    matched = confidence <= LBPH_THRESHOLD

    response = {
        "matched": matched,
        "confidence": round(float(confidence), 4),
        "faces_detected": 1,
    }

    if matched:
        response["user_id"] = str(predicted_id)
    else:
        response["error"] = "face_not_matched"

    logger.info(
        "IDENTIFY BASE64 predicted=%s conf=%.4f matched=%s from %s",
        predicted_id,
        confidence,
        matched,
        get_client_host(request),
    )
    return response
