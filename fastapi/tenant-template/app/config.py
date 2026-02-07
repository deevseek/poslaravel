from functools import lru_cache
from pathlib import Path

from pydantic import BaseSettings, Field


class Settings(BaseSettings):
    tenant_id: str = Field(..., env="TENANT_ID")
    api_key: str = Field(..., env="API_KEY")
    port: int = Field(8000, env="PORT")

    @property
    def base_dir(self) -> Path:
        return Path(__file__).resolve().parents[1]

    @property
    def storage_root(self) -> Path:
        return self.base_dir / "storage" / self.tenant_id

    @property
    def dataset_dir(self) -> Path:
        return self.storage_root / "dataset"

    @property
    def embeddings_dir(self) -> Path:
        return self.storage_root / "embeddings"

    def ensure_directories(self) -> None:
        self.dataset_dir.mkdir(parents=True, exist_ok=True)
        self.embeddings_dir.mkdir(parents=True, exist_ok=True)

    class Config:
        env_file = ".env"
        case_sensitive = False


@lru_cache
def get_settings() -> Settings:
    settings = Settings()
    settings.ensure_directories()
    return settings
