"""
Canonical definition of the 7 health parameters measured by the Sheba device.

IMPORTANT
---------
These reference ranges are *clinical reference ranges* used for risk screening.
They are NOT a trained model and NOT a diagnosis. They follow commonly used
adult non-invasive reference intervals. Each threshold is deliberately kept in
one place so that:
  1. a clinician can review/adjust them, and
  2. a real trained model can later replace this module behind the same API
     without changing the contract used by the Laravel application.

The ranges below were derived from the standard adult reference intervals for
non-invasive community screening. They have not been validated against a
Sheba-specific dataset, because no such dataset exists yet.
"""

from __future__ import annotations

from dataclasses import dataclass
from typing import Literal

Severity = Literal["normal", "borderline", "high_risk"]


@dataclass(frozen=True)
class Parameter:
    """One measured physiological parameter."""

    key: str
    label_en: str
    label_bn: str
    unit: str
    # Physiological bounds accepted by the device (plausibility / safety limits).
    min_valid: float
    max_valid: float
    # Screening bands.
    low_risk_max: float
    high_risk_min: float
    # Decimal places used when rounding stored values.
    precision: int = 1

    def severity(self, value: float) -> Severity:
        """Classify a single reading into a screening band."""
        if value <= self.low_risk_max or value >= self.high_risk_min:
            return "normal"
        # Between the two screening thresholds => borderline.
        return "borderline"


# The 7 parameters measured by Sheba.
PARAMETERS: dict[str, Parameter] = {
    "systolic_bp": Parameter(
        key="systolic_bp",
        label_en="Systolic blood pressure",
        label_bn="সিস্টোলিক রক্তচাপ",
        unit="mmHg",
        min_valid=50.0,
        max_valid=300.0,
        low_risk_max=120.0,
        high_risk_min=140.0,
        precision=0,
    ),
    "diastolic_bp": Parameter(
        key="diastolic_bp",
        label_en="Diastolic blood pressure",
        label_bn="ডায়াস্টোলিক রক্তচাপ",
        unit="mmHg",
        min_valid=30.0,
        max_valid=200.0,
        low_risk_max=80.0,
        high_risk_min=90.0,
        precision=0,
    ),
    "pulse_rate": Parameter(
        key="pulse_rate",
        label_en="Pulse rate",
        label_bn="হার্টবিট / নাড়ির হার",
        unit="bpm",
        min_valid=30.0,
        max_valid=220.0,
        low_risk_max=100.0,
        high_risk_min=120.0,
        precision=0,
    ),
    "blood_glucose": Parameter(
        key="blood_glucose",
        label_en="Blood glucose",
        label_bn="রক্তে গ্লুকোজ",
        unit="mg/dL",
        min_valid=20.0,
        max_valid=600.0,
        low_risk_max=140.0,
        high_risk_min=200.0,
        precision=0,
    ),
    "spo2": Parameter(
        key="spo2",
        label_en="Blood oxygen saturation (SpO2)",
        label_bn="রক্তে অক্সিজেন স্যাচুরেশন",
        unit="%",
        min_valid=70.0,
        max_valid=100.0,
        # Inverted bands: lower SpO2 is worse.
        low_risk_max=94.0,
        high_risk_min=90.0,
        precision=0,
    ),
    "body_temperature": Parameter(
        key="body_temperature",
        label_en="Body temperature",
        label_bn="শরীরের তাপমাত্রা",
        unit="°C",
        min_valid=30.0,
        max_valid=45.0,
        low_risk_max=37.5,
        high_risk_min=38.5,
        precision=1,
    ),
    "respiration_rate": Parameter(
        key="respiration_rate",
        label_en="Respiration rate",
        label_bn="শ্বাসের হার",
        unit="breaths/min",
        min_valid=5.0,
        max_valid=80.0,
        low_risk_max=20.0,
        high_risk_min=24.0,
        precision=0,
    ),
}

PARAMETER_KEYS: list[str] = list(PARAMETERS.keys())

# Reference ranges rendered for the UI and the downloadable report.
# "low" / "high" are the inclusive normal bounds shown to users.
REFERENCE_RANGES: dict[str, dict[str, float]] = {
    "systolic_bp": {"low": 90.0, "high": 120.0},
    "diastolic_bp": {"low": 60.0, "high": 80.0},
    "pulse_rate": {"low": 60.0, "high": 100.0},
    "blood_glucose": {"low": 70.0, "high": 140.0},
    "spo2": {"low": 95.0, "high": 100.0},
    "body_temperature": {"low": 36.1, "high": 37.5},
    "respiration_rate": {"low": 12.0, "high": 20.0},
}


def describe_parameters() -> list[dict]:
    """Serialisable description of every parameter, for UI and API clients."""
    out: list[dict] = []
    for key in PARAMETER_KEYS:
        p = PARAMETERS[key]
        ref = REFERENCE_RANGES[key]
        out.append(
            {
                "key": p.key,
                "label_en": p.label_en,
                "label_bn": p.label_bn,
                "unit": p.unit,
                "normal_low": ref["low"],
                "normal_high": ref["high"],
                "min_valid": p.min_valid,
                "max_valid": p.max_valid,
                "precision": p.precision,
            }
        )
    return out
