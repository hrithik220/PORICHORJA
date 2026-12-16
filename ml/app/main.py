"""
Porichorja / Sheba — risk screening service (FastAPI).

This service exposes a stable HTTP contract for the Laravel application. Today
the contract is served by the rule-based threshold engine in
``app/screening.py``. When a real trained model exists, only the engine
implementation changes; the request and response shapes stay the same.

Security
--------
The service is authenticated with a shared bearer token supplied by the Laravel
backend (env var ``ML_SERVICE_TOKEN``). The Laravel side never exposes this
token to the browser.

Endpoints
---------
GET  /health                 liveness + engine metadata
GET  /parameters             the 7 parameters with units and reference ranges
POST /screen                 risk screening for one set of readings
"""

from __future__ import annotations

import os
from typing import Any

from fastapi import Depends, FastAPI, Header, HTTPException, status
from pydantic import BaseModel, Field, field_validator

from .parameters import PARAMETER_KEYS, describe_parameters
from .screening import ScreeningEngine, ThresholdScreeningEngine

# --------------------------------------------------------------------------
# Configuration
# --------------------------------------------------------------------------
ML_SERVICE_TOKEN = os.environ.get("ML_SERVICE_TOKEN", "")
ML_SERVICE_URL = os.environ.get("ML_SERVICE_URL", "http://127.0.0.1:8000")

# The engine instance. Swap this line to plug in a trained model later.
_engine: ScreeningEngine = ThresholdScreeningEngine()


class ScreeningRequest(BaseModel):
    """Payload sent by the Laravel backend for a single measurement session."""

    session_id: int = Field(..., ge=1, description="Measurement session id")
    readings: dict[str, float] = Field(..., description="The 7 measured values")

    @field_validator("readings")
    @classmethod
    def check_readings(cls, value: dict[str, float]) -> dict[str, float]:
        missing = [k for k in PARAMETER_KEYS if k not in value]
        if missing:
            raise ValueError(f"missing readings: {', '.join(missing)}")
        unknown = [k for k in value if k not in PARAMETER_KEYS]
        if unknown:
            raise ValueError(f"unknown readings: {', '.join(unknown)}")
        return value


class ScreeningResponse(BaseModel):
    """Response contract consumed by the Laravel application."""

    session_id: int
    outcome: str
    flagged_count: int
    results: list[dict[str, Any]]
    engine: str
    engine_version: str
    screening_type: str
    is_diagnosis: bool


# --------------------------------------------------------------------------
# App
# --------------------------------------------------------------------------
app = FastAPI(
    title="Porichorja Risk Screening API",
    description=(
        "Rule-based risk screening for the Sheba non-invasive community medical "
        "device. Provides screening signals only, never a diagnosis."
    ),
    version="1.0.0",
)


async def require_token(
    authorization: str | None = Header(default=None),
) -> None:
    """Validate the shared bearer token on protected routes."""
    if not ML_SERVICE_TOKEN:
        # Fail closed: without a configured token the service refuses requests
        # rather than serving unauthenticated predictions.
        raise HTTPException(
            status_code=status.HTTP_503_SERVICE_UNAVAILABLE,
            detail="ML_SERVICE_TOKEN is not configured on the screening service.",
        )

    if not authorization or not authorization.startswith("Bearer "):
        raise HTTPException(
            status_code=status.HTTP_401_UNAUTHORIZED,
            detail="Missing bearer token.",
        )

    supplied = authorization.removeprefix("Bearer ").strip()
    if supplied != ML_SERVICE_TOKEN:
        raise HTTPException(
            status_code=status.HTTP_403_FORBIDDEN,
            detail="Invalid bearer token.",
        )


@app.get("/health")
def health() -> dict[str, Any]:
    """Liveness probe and engine metadata."""
    return {
        "status": "ok",
        "service": "porichorja-risk-screening",
        "engine": _engine.name,
        "engine_version": _engine.version,
        "screening_type": "rule_based_threshold",
        "is_diagnosis": False,
        "token_configured": bool(ML_SERVICE_TOKEN),
    }


@app.get("/parameters")
def parameters() -> dict[str, Any]:
    """The 7 measured parameters with units and reference ranges."""
    return {"parameters": describe_parameters()}


@app.post("/screen", response_model=ScreeningResponse, dependencies=[Depends(require_token)])
def screen(payload: ScreeningRequest) -> ScreeningResponse:
    """Screen one set of readings and return per-parameter screening results."""
    result = _engine.screen(payload.readings)
    return ScreeningResponse(session_id=payload.session_id, **result)
