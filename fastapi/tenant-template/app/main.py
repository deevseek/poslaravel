import json
from datetime import datetime
from pathlib import Path
from uuid import uuid4

from fastapi import Depends, FastAPI, File, Form, Header, HTTPException, UploadFile
from fastapi.responses import JSONResponse

from app.config import Settings, get_settings

app = FastAPI(title="Tenant Face Recognition Service")


def require_api_key(
    x_api_key: str | None = Header(default=None, alias="X-API-KEY"),
    settings: Settings = Depends(get_settings),
) -> None:
    if not x_api_key or x_api_key != settings.api_key:
        raise HTTPException(status_code=401, detail="Invalid API key")


def _save_upload(destination: Path, upload: UploadFile) -> Path:
    destination.parent.mkdir(parents=True, exist_ok=True)
    with destination.open("wb") as output:
        while chunk := upload.file.read(1024 * 1024):
            output.write(chunk)
    return destination


def _write_embedding_record(settings: Settings, user_id: str, image_path: Path) -> Path:
    record = {
        "user_id": user_id,
        "image_path": str(image_path),
        "embedding": f"embedding:{uuid4()}",
        "created_at": datetime.utcnow().isoformat(),
    }
    output_path = settings.embeddings_dir / f"{user_id}-{uuid4()}.json"
    output_path.write_text(json.dumps(record), encoding="utf-8")
    return output_path


@app.get("/health")
def health() -> dict:
    return {"status": "ok"}


@app.post("/register-face", dependencies=[Depends(require_api_key)])
async def register_face(
    user_id: str = Form(...),
    image: UploadFile = File(...),
    settings: Settings = Depends(get_settings),
) -> JSONResponse:
    suffix = Path(image.filename or "capture.jpg").suffix or ".jpg"
    filename = f"{user_id}-{uuid4()}{suffix}"
    image_path = settings.dataset_dir / filename
    _save_upload(image_path, image)

    embedding_path = _write_embedding_record(settings, user_id, image_path)

    return JSONResponse(
        {
            "status": "registered",
            "tenant_id": settings.tenant_id,
            "user_id": user_id,
            "dataset_path": str(image_path),
            "embedding_path": str(embedding_path),
        }
    )


@app.post("/identify-face", dependencies=[Depends(require_api_key)])
async def identify_face(
    image: UploadFile = File(...),
    settings: Settings = Depends(get_settings),
) -> JSONResponse:
    temp_path = settings.dataset_dir / f"identify-{uuid4()}.jpg"
    _save_upload(temp_path, image)

    candidates = sorted(settings.embeddings_dir.glob("*.json"))
    if not candidates:
        return JSONResponse({"matched": False, "reason": "no_embeddings"})

    record = json.loads(candidates[0].read_text(encoding="utf-8"))
    return JSONResponse(
        {
            "matched": True,
            "tenant_id": settings.tenant_id,
            "user_id": record.get("user_id"),
            "reference": record,
        }
    )
