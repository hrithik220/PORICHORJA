"""Tests for the FastAPI screening service HTTP contract."""

from __future__ import annotations

import importlib

import pytest
from fastapi.testclient import TestClient


@pytest.fixture()
def client(monkeypatch: pytest.MonkeyPatch):
    """Build a TestClient with a known shared token."""
    import app.main as main

    monkeypatch.setenv("ML_SERVICE_TOKEN", "unit-test-token")
    module = importlib.reload(main)
    with TestClient(module.app) as test_client:
        yield test_client


VALID_READINGS = {
    "systolic_bp": 118.0,
    "diastolic_bp": 76.0,
    "pulse_rate": 70.0,
    "blood_glucose": 100.0,
    "spo2": 98.0,
    "body_temperature": 36.9,
    "respiration_rate": 15.0,
}


class testHealth:
    def test_health_is_public(self, client) -> None:
        response = client.get("/health")
        assert response.status_code == 200
        assert response.json()["status"] == "ok"

    def test_health_reports_engine_metadata(self, client) -> None:
        body = client.get("/health").json()
        assert body["engine"] == "threshold-rules"
        assert body["is_diagnosis"] is False


class testParameters:
    def test_returns_seven_parameters(self, client) -> None:
        params = client.get("/parameters").json()["parameters"]
        assert len(params) == 7

    def test_every_parameter_has_units_and_range(self, client) -> None:
        params = client.get("/parameters").json()["parameters"]
        for p in params:
            assert p["unit"], f"{p['key']} missing unit"
            assert p["normal_low"] < p["normal_high"]
            assert p["label_en"] and p["label_bn"]


class testScreenAuthentication:
    def test_rejects_request_without_token(self, client) -> None:
        response = client.post("/screen", json={"session_id": 1, "readings": VALID_READINGS})
        assert response.status_code == 401

    def test_rejects_request_with_wrong_token(self, client) -> None:
        response = client.post(
            "/screen",
            json={"session_id": 1, "readings": VALID_READINGS},
            headers={"Authorization": "Bearer wrong-token"},
        )
        assert response.status_code == 403

    def test_accepts_request_with_valid_token(self, client) -> None:
        response = client.post(
            "/screen",
            json={"session_id": 1, "readings": VALID_READINGS},
            headers={"Authorization": "Bearer unit-test-token"},
        )
        assert response.status_code == 200


class testScreenContract:
    def test_response_shape(self, client) -> None:
        response = client.post(
            "/screen",
            json={"session_id": 42, "readings": VALID_READINGS},
            headers={"Authorization": "Bearer unit-test-token"},
        )
        body = response.json()
        assert body["session_id"] == 42
        assert body["outcome"] == "normal"
        assert body["flagged_count"] == 0
        assert len(body["results"]) == 7
        assert body["is_diagnosis"] is False
        assert body["screening_type"] == "rule_based_threshold"

    def test_flagged_readings_are_reported(self, client) -> None:
        readings = {**VALID_READINGS, "spo2": 90.0, "systolic_bp": 155.0}
        response = client.post(
            "/screen",
            json={"session_id": 7, "readings": readings},
            headers={"Authorization": "Bearer unit-test-token"},
        )
        body = response.json()
        assert body["outcome"] == "high_risk"
        assert body["flagged_count"] == 2

    def test_missing_reading_is_rejected(self, client) -> None:
        incomplete = {k: v for k, v in VALID_READINGS.items() if k != "spo2"}
        response = client.post(
            "/screen",
            json={"session_id": 1, "readings": incomplete},
            headers={"Authorization": "Bearer unit-test-token"},
        )
        assert response.status_code == 422

    def test_unknown_reading_is_rejected(self, client) -> None:
        response = client.post(
            "/screen",
            json={"session_id": 1, "readings": {**VALID_READINGS, "blood_type": "A+"}},
            headers={"Authorization": "Bearer unit-test-token"},
        )
        assert response.status_code == 422
