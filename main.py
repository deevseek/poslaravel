# ==========================================================
# main.py — Face Recognition Service
# ArcFace (InsightFace) + GPU CUDA + Multi-Embedding (AVG/KNN)
# Laravel-compatible contract (Employee + Attendance)
# ==========================================================

import os
import re
import time
import json
import base64
import threading
from typing import Dict, List, Optional, Tuple

import numpy as np
import cv2
from fastapi import FastAPI, Request
from fastapi.middleware.cors import CORSMiddleware
from pydantic import BaseModel

# ==========================================================
# CONFIG (ENV)
# ==========================================================
FACE_EMBED_DIR = "./storage/face_embeddings"

FACE_MODEL_NAME = "buffalo_l"   # ArcFace backbone
INSIGHTFACE_CTX_ID = int(os.getenv("FACE_INSIGHT_CTX_ID", "0"))  # 0 = GPU, -1 = CPU
DET_SIZE = (640, 640)

MATCH_MODE = os.getenv("FACE_MATCH_MODE", "avg")  # avg | knn
KNN_K = int(os.getenv("FACE_KNN_K", "3"))

SIM_THRESHOLD = float(os.getenv("FACE_SIM_THRESHOLD", "0.30"))  # lebih longgar agar matching wajah borderline tetap lolos
MAX_FACES = 1

LIVENESS_MIN_FACE_SIZE = int(os.getenv("FACE_LIVENESS_MIN_FACE_SIZE", "110"))
LIVENESS_MIN_FACE_AREA_RATIO = float(os.getenv("FACE_LIVENESS_MIN_FACE_AREA_RATIO", "0.05"))
LIVENESS_MIN_SHARPNESS = float(os.getenv("FACE_LIVENESS_MIN_SHARPNESS", "20.0"))
LIVENESS_MIN_EDGE_DENSITY = float(os.getenv("FACE_LIVENESS_MIN_EDGE_DENSITY", "0.014"))
LIVENESS_MAX_OVEREXPOSURE_RATIO = float(os.getenv("FACE_LIVENESS_MAX_OVEREXPOSURE_RATIO", "0.70"))
LIVENESS_MIN_BRIGHTNESS_STD = float(os.getenv("FACE_LIVENESS_MIN_BRIGHTNESS_STD", "28.0"))
LIVENESS_MIN_MICRO_TEXTURE = float(os.getenv("FACE_LIVENESS_MIN_MICRO_TEXTURE", "6.0"))
LIVENESS_MAX_LOW_SAT_BRIGHT_RATIO = float(os.getenv("FACE_LIVENESS_MAX_LOW_SAT_BRIGHT_RATIO", "0.42"))
LIVENESS_FAIL_SCORE = int(os.getenv("FACE_LIVENESS_FAIL_SCORE", "3"))

CACHE_MAX_EMB = 30
CACHE_REFRESH_SEC = 10

RATE_LIMIT_WINDOW = 2.0   # seconds
RATE_LIMIT_MAX = 1        # req / window

os.makedirs(FACE_EMBED_DIR, exist_ok=True)

# ==========================================================
# FASTAPI
# ==========================================================
app = FastAPI(title="face_recognition_service")

app.add_middleware(
    CORSMiddleware,
    allow_origins=["*"],
    allow_methods=["*"],
    allow_headers=["*"],
)

# ==========================================================
# LOAD INSIGHTFACE (ARCFACE + GPU)
# ==========================================================
INSIGHTFACE_READY = True
FACE_APP_LOCK = threading.Lock()
CURRENT_CTX_ID = INSIGHTFACE_CTX_ID


def create_face_app(ctx_id: int):
    app_instance = FaceAnalysis(
        name=FACE_MODEL_NAME,
        providers=["CUDAExecutionProvider", "CPUExecutionProvider"]
    )
    app_instance.prepare(ctx_id=ctx_id, det_size=DET_SIZE)
    return app_instance


try:
    from insightface.app import FaceAnalysis
    face_app = create_face_app(INSIGHTFACE_CTX_ID)
except Exception as e:
    INSIGHTFACE_READY = False
    face_app = None
    INIT_ERROR = str(e)


def should_fallback_to_cpu(error: Exception) -> bool:
    msg = str(error).lower()
    return any(
        key in msg
        for key in [
            "cuda",
            "cudnn",
            "execution provider",
            "onnxruntimeerror",
        ]
    )


def detect_faces(img: np.ndarray):
    global face_app, CURRENT_CTX_ID

    if face_app is None:
        raise RuntimeError("insightface_not_ready")

    try:
        return face_app.get(img)
    except Exception as e:
        if CURRENT_CTX_ID != 0 or not should_fallback_to_cpu(e):
            raise

        with FACE_APP_LOCK:
            if CURRENT_CTX_ID == -1:
                return face_app.get(img)

            face_app = create_face_app(-1)
            CURRENT_CTX_ID = -1

        return face_app.get(img)

# ==========================================================
# UTILS
# ==========================================================
DATA_URL_RE = re.compile(r"^data:image\/(png|jpeg|jpg|webp);base64,")

def decode_image(data_url: str) -> np.ndarray:
    if not DATA_URL_RE.match(data_url):
        raise ValueError("invalid_image")
    raw = base64.b64decode(data_url.split(",")[1])
    img = cv2.imdecode(np.frombuffer(raw, np.uint8), cv2.IMREAD_COLOR)
    if img is None:
        raise ValueError("invalid_image")
    return img

def cosine_sim(a: np.ndarray, b: np.ndarray) -> float:
    a = a / np.linalg.norm(a)
    b = b / np.linalg.norm(b)
    return max(0.0, min(float(np.dot(a, b)), 1.0))

def emp_dir(emp_id: int) -> str:
    d = os.path.join(FACE_EMBED_DIR, str(emp_id))
    os.makedirs(d, exist_ok=True)
    return d

def evaluate_liveness(img: np.ndarray, face) -> Tuple[bool, Optional[str]]:
    bbox = getattr(face, "bbox", None)
    if bbox is None or len(bbox) != 4:
        return False, "liveness_failed"

    x1, y1, x2, y2 = [int(v) for v in bbox]
    h, w = img.shape[:2]

    x1 = max(0, min(x1, w - 1))
    x2 = max(1, min(x2, w))
    y1 = max(0, min(y1, h - 1))
    y2 = max(1, min(y2, h))

    if x2 <= x1 or y2 <= y1:
        return False, "liveness_failed"

    face_w = x2 - x1
    face_h = y2 - y1
    face_area_ratio = (face_w * face_h) / float(w * h)
    fail_score = 0

    if face_w < LIVENESS_MIN_FACE_SIZE or face_h < LIVENESS_MIN_FACE_SIZE:
        fail_score += 1

    if face_area_ratio < LIVENESS_MIN_FACE_AREA_RATIO:
        fail_score += 1

    face_crop = img[y1:y2, x1:x2]
    if face_crop.size == 0:
        return False, "liveness_failed"

    gray = cv2.cvtColor(face_crop, cv2.COLOR_BGR2GRAY)
    sharpness = float(cv2.Laplacian(gray, cv2.CV_64F).var())
    if sharpness < LIVENESS_MIN_SHARPNESS:
        fail_score += 1

    edges = cv2.Canny(gray, 80, 180)
    edge_density = float(np.count_nonzero(edges)) / float(edges.size)
    if edge_density < LIVENESS_MIN_EDGE_DENSITY:
        fail_score += 1

    overexposed_ratio = float(np.count_nonzero(gray >= 245)) / float(gray.size)
    if overexposed_ratio > LIVENESS_MAX_OVEREXPOSURE_RATIO:
        fail_score += 1

    brightness_std = float(gray.std())
    if brightness_std < LIVENESS_MIN_BRIGHTNESS_STD:
        fail_score += 1

    micro_texture = float(np.mean(np.abs(cv2.Laplacian(gray, cv2.CV_32F))))
    if micro_texture < LIVENESS_MIN_MICRO_TEXTURE:
        fail_score += 1

    hsv = cv2.cvtColor(face_crop, cv2.COLOR_BGR2HSV)
    low_sat_bright_ratio = float(
        np.count_nonzero((hsv[:, :, 1] <= 22) & (hsv[:, :, 2] >= 210))
    ) / float(hsv.shape[0] * hsv.shape[1])
    if low_sat_bright_ratio > LIVENESS_MAX_LOW_SAT_BRIGHT_RATIO:
        fail_score += 1

    if fail_score >= LIVENESS_FAIL_SCORE:
        return False, "liveness_failed"

    return True, None

# ==========================================================
# CACHE
# ==========================================================
EMBED_CACHE: Dict[int, List[np.ndarray]] = {}
CACHE_LOCK = threading.Lock()
LAST_REFRESH = 0.0

def refresh_cache(force=False):
    global LAST_REFRESH
    now = time.time()
    if not force and now - LAST_REFRESH < CACHE_REFRESH_SEC:
        return

    with CACHE_LOCK:
        EMBED_CACHE.clear()
        for emp_id in os.listdir(FACE_EMBED_DIR):
            if not emp_id.isdigit():
                continue
            path = os.path.join(FACE_EMBED_DIR, emp_id)
            embs = []
            for f in sorted(os.listdir(path), reverse=True):
                if f.endswith(".npy"):
                    embs.append(np.load(os.path.join(path, f)))
                if len(embs) >= CACHE_MAX_EMB:
                    break
            if embs:
                EMBED_CACHE[int(emp_id)] = embs
        LAST_REFRESH = now

refresh_cache(force=True)

# ==========================================================
# RATE LIMIT
# ==========================================================
RATE_BUCKET: Dict[str, List[float]] = {}
RATE_LOCK = threading.Lock()

def rate_limit(request: Request):
    ip = request.client.host if request.client else "unknown"
    now = time.time()
    with RATE_LOCK:
        arr = [t for t in RATE_BUCKET.get(ip, []) if now - t < RATE_LIMIT_WINDOW]
        if len(arr) >= RATE_LIMIT_MAX:
            return True
        arr.append(now)
        RATE_BUCKET[ip] = arr
    return False

# ==========================================================
# REQUEST MODELS
# ==========================================================
class FacePayload(BaseModel):
    face_recognition_snapshot: Optional[str] = None
    image: Optional[str] = None

class RegisterPayload(FacePayload):
    user_id: int   # employee.id

# ==========================================================
# ENDPOINTS
# ==========================================================
@app.get("/health")
def health():
    return {
        "ok": INSIGHTFACE_READY,
        "model": FACE_MODEL_NAME,
        "gpu": CURRENT_CTX_ID == 0,
        "ctx_id": CURRENT_CTX_ID,
        "match_mode": MATCH_MODE,
        "cached_users": len(EMBED_CACHE),
        "liveness": {
            "min_face_size": LIVENESS_MIN_FACE_SIZE,
            "min_face_area_ratio": LIVENESS_MIN_FACE_AREA_RATIO,
            "min_sharpness": LIVENESS_MIN_SHARPNESS,
            "min_edge_density": LIVENESS_MIN_EDGE_DENSITY,
            "max_overexposure_ratio": LIVENESS_MAX_OVEREXPOSURE_RATIO,
            "min_brightness_std": LIVENESS_MIN_BRIGHTNESS_STD,
            "min_micro_texture": LIVENESS_MIN_MICRO_TEXTURE,
            "max_low_sat_bright_ratio": LIVENESS_MAX_LOW_SAT_BRIGHT_RATIO,
            "fail_score": LIVENESS_FAIL_SCORE,
        },
    }

# ===== REGISTER FACE =====
@app.post("/register-face")
@app.post("/register-face-base64")  # ⬅️ TAMBAHKAN INI
def register_face(payload: RegisterPayload, request: Request):
    if rate_limit(request):
        return {"registered": False, "error": "unavailable"}

    if not INSIGHTFACE_READY:
        return {"registered": False, "error": "unavailable"}

    data = payload.face_recognition_snapshot or payload.image
    try:
        img = decode_image(data)
    except Exception:
        return {"registered": False, "error": "invalid_image"}

    try:
        faces = detect_faces(img)
    except Exception:
        return {"registered": False, "error": "unavailable"}

    if len(faces) == 0:
        return {"registered": False, "faces_detected": 0, "error": "no_face_detected"}
    if len(faces) > MAX_FACES:
        return {"registered": False, "faces_detected": len(faces), "error": "multiple_faces_detected"}

    is_live, liveness_error = evaluate_liveness(img, faces[0])
    if not is_live:
        return {"registered": False, "faces_detected": 1, "error": liveness_error}

    emb = faces[0].embedding
    np.save(os.path.join(emp_dir(payload.user_id), f"emb_{int(time.time())}.npy"), emb)

    refresh_cache(force=True)

    return {
        "registered": True,
        "faces_detected": 1
    }


@app.post("/identify-face")
@app.post("/identify-face-base64")
def identify_face(payload: FacePayload, request: Request):
    if rate_limit(request):
        return {"matched": False, "error": "unavailable"}

    if not INSIGHTFACE_READY:
        return {"matched": False, "error": "unavailable"}

    data = payload.face_recognition_snapshot or payload.image
    try:
        img = decode_image(data)
    except Exception:
        return {"matched": False, "error": "invalid_image"}

    try:
        faces = detect_faces(img)
    except Exception:
        return {"matched": False, "error": "unavailable"}
    if len(faces) == 0:
        return {"matched": False, "faces_detected": 0, "error": "no_face_detected"}
    if len(faces) > MAX_FACES:
        return {"matched": False, "faces_detected": len(faces), "error": "multiple_faces_detected"}

    is_live, liveness_error = evaluate_liveness(img, faces[0])
    if not is_live:
        return {"matched": False, "faces_detected": 1, "error": liveness_error}

    probe = faces[0].embedding

    best_id = None
    best_score = 0.0

    refresh_cache()

    for emp_id, embs in EMBED_CACHE.items():
        scores = [cosine_sim(probe, e) for e in embs]
        score = (
            sum(sorted(scores, reverse=True)[:KNN_K]) / min(len(scores), KNN_K)
            if MATCH_MODE == "knn"
            else sum(scores) / len(scores)
        )
        if score > best_score:
            best_score = score
            best_id = emp_id

    if best_id is None or best_score < SIM_THRESHOLD:
        return {
            "matched": False,
            "faces_detected": 1,
            "confidence": best_score,
            "error": "not_matched",
        }

    return {
        "matched": True,
        "faces_detected": 1,
        "user_id": best_id,
        "confidence": best_score,
    }
