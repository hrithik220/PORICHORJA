"""
Risk screening engine.

The engine evaluates a set of 7 readings and returns a risk *screening* result.
It is NOT a diagnosis and contains NO trained model. The thresholds live in
``parameters.py`` and are plain clinical reference ranges.

The `ScreeningEngine` protocol is the seam that a future real model plugs into:
the FastAPI layer only talks to this interface, so swapping
``ThresholdScreeningEngine`` for a model-backed implementation is a local change
in ``app/main.py`` with no change to the request/response contract.
"""

from __future__ import annotations

from typing import Protocol, runtime_checkable

from .parameters import PARAMETERS, REFERENCE_RANGES, Parameter

# Overall screening outcome labels.
OUTCOME_NORMAL = "normal"
OUTCOME_BORDERLINE = "borderline"
OUTCOME_HIGH_RISK = "high_risk"

# Escalation ordering for comparing two outcomes.
_OUTCOME_RANK = {
    OUTCOME_NORMAL: 0,
    OUTCOME_BORDERLINE: 1,
    OUTCOME_HIGH_RISK: 2,
}


@runtime_checkable
class ScreeningEngine(Protocol):
    """Contract every screening implementation must satisfy."""

    name: str
    version: str

    def screen(self, readings: dict[str, float]) -> dict:
        """Return a screening result for the given readings."""
        ...


class ThresholdScreeningEngine:
    """
    Rule-based screening using fixed reference ranges.

    Each parameter contributes:
      - a per-parameter status: normal | borderline | high_risk
      - a flag when the value is outside the physiological validity bounds
    """

    name = "threshold-rules"
    version = "1.0.0"

    def screen(self, readings: dict[str, float]) -> dict:
        results: list[dict] = []
        overall = OUTCOME_NORMAL
        flagged = 0

        for key, param in PARAMETERS.items():
            if key not in readings:
                continue

            value = float(readings[key])
            ref = REFERENCE_RANGES[key]
            status = self._classify(param, value)
            out_of_range = not (param.min_valid <= value <= param.max_valid)

            if status != OUTCOME_NORMAL:
                flagged += 1
            if _OUTCOME_RANK[status] > _OUTCOME_RANK[overall]:
                overall = status

            results.append(
                {
                    "parameter": key,
                    "label_en": param.label_en,
                    "label_bn": param.label_bn,
                    "unit": param.unit,
                    "value": round(value, param.precision),
                    "normal_low": ref["low"],
                    "normal_high": ref["high"],
                    "status": status,
                    "out_of_valid_range": out_of_range,
                }
            )

        return {
            "outcome": overall,
            "flagged_count": flagged,
            "results": results,
            "engine": self.name,
            "engine_version": self.version,
            # Explicitly no accuracy/precision numbers are emitted: no trained
            # model and no validated dataset exist for Sheba yet.
            "screening_type": "rule_based_threshold",
            "is_diagnosis": False,
        }

    @staticmethod
    def _classify(param: Parameter, value: float) -> str:
        """
        Map a value onto a screening band for one parameter.

        Band semantics (per parameter):
          - `low_risk_max` is the inclusive UPPER bound of the normal range.
          - `high_risk_min` is the value at or beyond which the reading is
            high risk (for SpO2 the risk direction is inverted: it is the
            LOWER bound below which the reading is high risk).
        """
        if not (param.min_valid <= value <= param.max_valid):
            return OUTCOME_HIGH_RISK

        # SpO2 is the only parameter where *low* values are the risk direction.
        if param.key == "spo2":
            if value < param.high_risk_min:
                return OUTCOME_HIGH_RISK
            if value <= param.low_risk_max:
                return OUTCOME_BORDERLINE
            return OUTCOME_NORMAL

        # Risk direction is "high" for every other parameter.
        if value >= param.high_risk_min:
            return OUTCOME_HIGH_RISK

        # Above the normal upper bound but below the high-risk threshold.
        if value > param.low_risk_max:
            return OUTCOME_BORDERLINE

        # Below the normal lower bound.
        if value < ref_low(param):
            return OUTCOME_BORDERLINE

        return OUTCOME_NORMAL


def ref_low(param: Parameter) -> float:
    return REFERENCE_RANGES[param.key]["low"]


def ref_high(param: Parameter) -> float:
    return REFERENCE_RANGES[param.key]["high"]
