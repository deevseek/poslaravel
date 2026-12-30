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
# Embedding root: FACE_EMBED_DIR wins. Absolute paths are used as-is; relative
# paths are resolved against this file's directory so tenant/employee isolation
# does not depend on the process WorkingDirectory. When unset, keep the legacy
# "./storage/face_embeddings" default (relative to CWD) for old deployments.
_FACE_EMBED_DIR_ENV = os.getenv("FACE_EMBED_DIR")
if _FACE_EMBED_DIR_ENV:
    _embed_dir = os.path.expanduser(_FACE_EMBED_DIR_ENV)
    if not os.path.isabs(_embed_dir):
        _embed_dir = os.path.join(os.path.dirname(os.path.abspath(__file__)), _embed_dir)
    FACE_EMBED_DIR = os.path.abspath(_embed_dir)
else:
    FACE_EMBED_DIR = "./storage/face_embeddings"
    print(
        "[face] FACE_EMBED_DIR not set; using legacy default relative to CWD. "
        "Set FACE_EMBED_DIR to an absolute path to isolate tenants and avoid "
        "WorkingDirectory dependence.",
        flush=True,
    )

FACE_MODEL_NAME = "buffalo_l"   # ArcFace backbone
INSIGHTFACE_CTX_ID = int(os.getenv("FACE_INSIGHT_CTX_ID", "0"))  # 0 = GPU, -1 = CPU
DET_SIZE = (640, 640)

MATCH_MODE = os.getenv("FACE_MATCH_MODE", "avg")  # avg | knn
KNN_K = int(os.getenv("FACE_KNN_K", "3"))

SIM_THRESHOLD = float(os.getenv("FACE_SIM_THRESHOLD", "0.45"))
MATCH_MARGIN = float(os.getenv("FACE_MATCH_MARGIN", "0.10"))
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

RATE_LIMIT_WINDOW = float(os.getenv("FACE_RATE_LIMIT_WINDOW", "60"))   # seconds
RATE_LIMIT_MAX = int(os.getenv("FACE_RATE_LIMIT_MAX", "30"))        # req / window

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

def _tenant_scope(tenant_id) -> str:
    if tenant_id is None or str(tenant_id).strip() == "":
        return "legacy"
    return "tenant_" + re.sub(r"[^A-Za-z0-9_.-]", "_", str(tenant_id))


def _tenant_root(tenant_id) -> str:
    scope = _tenant_scope(tenant_id)
    if scope == "legacy":
        return FACE_EMBED_DIR
    return os.path.join(FACE_EMBED_DIR, "tenants", scope)


def emp_dir(tenant_id, emp_id: int) -> str:
    d = os.path.join(_tenant_root(tenant_id), str(emp_id))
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
# Cache is scoped per tenant. Tenant IDs come from Laravel and are sanitized
# into a directory name so a request can never escape the embedding root.
EMBED_CACHE: Dict[str, Dict[int, List[np.ndarray]]] = {}
CACHE_LOCK = threading.Lock()
LAST_REFRESH: Dict[str, float] = {}


def get_embeddings(tenant_id, force=False):
    scope = _tenant_scope(tenant_id)
    now = time.time()

    with CACHE_LOCK:
        cached = EMBED_CACHE.get(scope)
        if not force and cached is not None and now - LAST_REFRESH.get(scope, 0.0) < CACHE_REFRESH_SEC:
            return cached

    root = _tenant_root(tenant_id)
    embs: Dict[int, List[np.ndarray]] = {}

    if os.path.isdir(root):
        for emp_id in os.listdir(root):
            if not emp_id.isdigit():
                continue
            path = os.path.join(root, emp_id)
            if not os.path.isdir(path):
                continue
            files = [f for f in sorted(os.listdir(path), reverse=True) if f.endswith(".npy")]
            if not files:
                continue
            embs[int(emp_id)] = [np.load(os.path.join(path, f)) for f in files[:CACHE_MAX_EMB]]

    with CACHE_LOCK:
        EMBED_CACHE[scope] = embs
        LAST_REFRESH[scope] = time.time()

    return embs


def refresh_cache(tenant_id=None, force=False):
    return get_embeddings(tenant_id, force=force)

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
    tenant_id: Optional[int] = None
    threshold: Optional[float] = None
    margin: Optional[float] = None

class RegisterPayload(FacePayload):
    user_id: int   # employee.id
    employee_id: Optional[int] = None

class VerifyPayload(FacePayload):
    employee_id: Optional[int] = None
    user_id: Optional[int] = None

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
        "threshold": SIM_THRESHOLD,
        "match_margin": MATCH_MARGIN,
        "embed_dir": FACE_EMBED_DIR,
        "cached_users": sum(len(v) for v in EMBED_CACHE.values()),
        "cached_scopes": len(EMBED_CACHE),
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
    employee_id = int(payload.user_id or payload.employee_id)
    np.save(os.path.join(emp_dir(payload.tenant_id, employee_id), f"emb_{int(time.time())}.npy"), emb)

    refresh_cache(payload.tenant_id, force=True)

    return {
        "registered": True,
        "faces_detected": 1,
        "tenant_id": payload.tenant_id,
        "employee_id": employee_id,
    }


def _employee_score(probe, embs, mode, knn_k):
    scores = [cosine_sim(probe, e) for e in embs]
    if mode == "knn":
        k = min(len(scores), knn_k)
        return sum(sorted(scores, reverse=True)[:k]) / k
    return sum(scores) / len(scores)


def _best_match(probe, embs_by_emp, mode, knn_k):
    best_id = None
    best_score = 0.0
    second_score = 0.0

    for emp_id, embs in embs_by_emp.items():
        score = _employee_score(probe, embs, mode, knn_k)
        if score > best_score:
            second_score = best_score
            best_score = score
            best_id = emp_id
        elif score > second_score:
            second_score = score

    return best_id, best_score, second_score


def _rate_limited():
    return {
        "matched": False,
        "registered": False,
        "error": "rate_limited",
        "retry_after_seconds": int(RATE_LIMIT_WINDOW),
    }


@app.post("/verify-face-base64")
@app.post("/verify-face")
def verify_face(payload: VerifyPayload, request: Request):
    if rate_limit(request):
        return _rate_limited()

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

    employee_id = payload.employee_id or payload.user_id
    if employee_id is None:
        return {"matched": False, "error": "missing_employee_id", "faces_detected": 1}

    employee_id = int(employee_id)
    threshold = payload.threshold if payload.threshold is not None else SIM_THRESHOLD

    # 1:1 verification: only the authenticated employee's embeddings are
    # compared, so another employee's face cannot match this account.
    embs = get_embeddings(payload.tenant_id).get(employee_id)
    if not embs:
        return {
            "matched": False,
            "error": "not_enrolled",
            "faces_detected": 1,
            "employee_id": employee_id,
            "threshold": threshold,
        }

    probe = faces[0].embedding
    score = _employee_score(probe, embs, MATCH_MODE, KNN_K)

    if score < threshold:
        return {
            "matched": False,
            "error": "not_matched",
            "faces_detected": 1,
            "employee_id": employee_id,
            "confidence": score,
            "threshold": threshold,
            "embeddings": len(embs),
        }

    return {
        "matched": True,
        "faces_detected": 1,
        "user_id": employee_id,
        "employee_id": employee_id,
        "confidence": score,
        "threshold": threshold,
        "embeddings": len(embs),
    }


@app.post("/identify-face")
@app.post("/identify-face-base64")
def identify_face(payload: FacePayload, request: Request):
    if rate_limit(request):
        return _rate_limited()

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

    threshold = payload.threshold if payload.threshold is not None else SIM_THRESHOLD
    margin = payload.margin if payload.margin is not None else MATCH_MARGIN

    probe = faces[0].embedding
    best_id, best_score, second_score = _best_match(
        probe, get_embeddings(payload.tenant_id), MATCH_MODE, KNN_K
    )

    if best_id is None or best_score < threshold:
        return {
            "matched": False,
            "faces_detected": 1,
            "confidence": best_score,
            "second_best": second_score,
            "margin": best_score - second_score,
            "threshold": threshold,
            "error": "not_matched",
        }

    if best_score - second_score < margin:
        return {
            "matched": False,
            "faces_detected": 1,
            "confidence": best_score,
            "second_best": second_score,
            "margin": best_score - second_score,
            "threshold": threshold,
            "candidate_user_id": best_id,
            "error": "ambiguous_match",
        }

    return {
        "matched": True,
        "faces_detected": 1,
        "user_id": best_id,
        "confidence": best_score,
        "second_best": second_score,
        "margin": best_score - second_score,
        "threshold": threshold,
    }
