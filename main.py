import base64
import io
import logging
import os
import time
from typing import Optional, Tuple, List, Mapping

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
        raise RuntimeError("OpenCV face module not available. Use opencv-contrib-python.")
    return cv2.face.LBPHFaceRecognizer_create()


def detect_faces(gray: np.ndarray) -> Tuple[List[Tuple[int, int, int, int]], int]:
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
    return gray[y:y+h, x:x+w], count


def get_images_and_labels(path: str) -> Tuple[List[np.ndarray], List[int]]:
    image_paths = [os.path.join(path, f) for f in os.listdir(path)]
    face_samples: List[np.ndarray] = []
    ids: List[int] = []

    for image_path in image_paths:
        if not os.path.isfile(image_path):
            continue
        try:
            image_id = int(os.path.basename(image_path).split(".")[1])
        except Exception:
            continue

        try:
            pil_image = Image.open(image_path).convert("L")
        except Exception:
            continue

        image_np = np.array(pil_image, "uint8")
        faces, _ = detect_faces(image_np)

        for (x, y, w, h) in faces:
            face_samples.append(image_np[y:y+h, x:x+w])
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


def to_gray(rgb: np.ndarray) -> np.ndarray:
    return cv2.cvtColor(rgb, cv2.COLOR_RGB2GRAY)


async def load_image_payload(
    request: Request,
    image: Optional[UploadFile],
) -> Tuple[Optional[np.ndarray], Optional[JSONResponse], Mapping]:

    payload: Mapping = {}

    if image is not None:
        try:
            return image_from_upload(image), None, payload
        except Exception:
            return None, JSONResponse(400, {"error": "invalid_image"}), payload

    payload = await request.json()
    img = payload.get("image") or payload.get("image_base64")
    if not img:
        return None, JSONResponse(422, {"error": "image required"}), payload

    return image_from_base64(str(img)), None, payload


# ======================================================
# INIT
# ======================================================
detector = load_detector()

# ======================================================
# HEALTH
# ======================================================
@app.get("/health")
def health():
    return {"ok": True, "engine": "opencv-lbph", "threshold": LBPH_THRESHOLD}
