"""Tests for the rule-based risk screening engine."""

from __future__ import annotations

import pytest

from app.parameters import PARAMETER_KEYS
from app.screening import (
    OUTCOME_BORDERLINE,
    OUTCOME_HIGH_RISK,
    OUTCOME_NORMAL,
    ThresholdScreeningEngine,
)

# A set of readings that sits comfortably inside every normal range.
NORMAL_READINGS = {
    "systolic_bp": 115.0,
    "diastolic_bp": 75.0,
    "pulse_rate": 72.0,
    "blood_glucose": 95.0,
    "spo2": 98.0,
    "body_temperature": 36.8,
    "respiration_rate": 16.0,
}


def engine() -> ThresholdScreeningEngine:
    return ThresholdScreeningEngine()


def status_for(readings: dict[str, float], parameter: str) -> str:
    result = engine().screen(readings)
    for row in result["results"]:
        if row["parameter"] == parameter:
            return row["status"]
    raise AssertionError(f"parameter {parameter} missing from screening result")


class testNormalReadings:
    def test_fully_normal_set_is_not_flagged(self) -> None:
        result = engine().screen(NORMAL_READINGS)
        assert result["outcome"] == OUTCOME_NORMAL
        assert result["flagged_count"] == 0

    @pytest.mark.parametrize("parameter", PARAMETER_KEYS)
    def test_each_normal_value_is_normal(self, parameter: str) -> None:
        assert status_for(NORMAL_READINGS, parameter) == OUTCOME_NORMAL

    def test_result_never_claims_diagnosis(self) -> None:
        result = engine().screen(NORMAL_READINGS)
        assert result["is_diagnosis"] is False
        assert result["screening_type"] == "rule_based_threshold"

    def test_all_seven_parameters_are_returned(self) -> None:
        result = engine().screen(NORMAL_READINGS)
        assert len(result["results"]) == 7

    def test_no_accuracy_figures_are_emitted(self) -> None:
        """No trained model exists, so no accuracy metric may be reported."""
        result = engine().screen(NORMAL_READINGS)
        blob = str(result).lower()
        for forbidden in ("accuracy", "precision_score", "auc", "confidence_score"):
            assert forbidden not in blob


class testHighRiskReadings:
    def test_high_systolic_is_high_risk(self) -> None:
        readings = {**NORMAL_READINGS, "systolic_bp": 160.0}
        assert status_for(readings, "systolic_bp") == OUTCOME_HIGH_RISK

    def test_high_diastolic_is_high_risk(self) -> None:
        readings = {**NORMAL_READINGS, "diastolic_bp": 100.0}
        assert status_for(readings, "diastolic_bp") == OUTCOME_HIGH_RISK

    def test_low_spo2_is_high_risk(self) -> None:
        """SpO2 risk direction is inverted: low values are the risk."""
        readings = {**NORMAL_READINGS, "spo2": 88.0}
        assert status_for(readings, "spo2") == OUTCOME_HIGH_RISK

    def test_high_fever_is_high_risk(self) -> None:
        readings = {**NORMAL_READINGS, "body_temperature": 39.5}
        assert status_for(readings, "body_temperature") == OUTCOME_HIGH_RISK

    def test_high_glucose_is_high_risk(self) -> None:
        readings = {**NORMAL_READINGS, "blood_glucose": 250.0}
        assert status_for(readings, "blood_glucose") == OUTCOME_HIGH_RISK

    def test_overall_outcome_escalates_to_high_risk(self) -> None:
        readings = {**NORMAL_READINGS, "systolic_bp": 160.0}
        result = engine().screen(readings)
        assert result["outcome"] == OUTCOME_HIGH_RISK
        assert result["flagged_count"] == 1


class testBorderlineReadings:
    def test_systolic_just_above_normal_is_borderline(self) -> None:
        readings = {**NORMAL_READINGS, "systolic_bp": 130.0}
        assert status_for(readings, "systolic_bp") == OUTCOME_BORDERLINE

    def test_borderline_still_counts_as_flagged(self) -> None:
        readings = {**NORMAL_READINGS, "systolic_bp": 130.0}
        result = engine().screen(readings)
        assert result["outcome"] == OUTCOME_BORDERLINE
        assert result["flagged_count"] == 1

    def test_spo2_just_below_normal_is_borderline(self) -> None:
        readings = {**NORMAL_READINGS, "spo2": 93.0}
        assert status_for(readings, "spo2") == OUTCOME_BORDERLINE


class testValidityBounds:
    def test_implausible_value_is_high_risk_and_flagged_out_of_range(self) -> None:
        readings = {**NORMAL_READINGS, "pulse_rate": 400.0}
        result = engine().screen(readings)
        row = next(r for r in result["results"] if r["parameter"] == "pulse_rate")
        assert row["out_of_valid_range"] is True
        assert row["status"] == OUTCOME_HIGH_RISK

    def test_negative_value_is_out_of_range(self) -> None:
        readings = {**NORMAL_READINGS, "blood_glucose": -5.0}
        result = engine().screen(readings)
        row = next(r for r in result["results"] if r["parameter"] == "blood_glucose")
        assert row["out_of_valid_range"] is True
