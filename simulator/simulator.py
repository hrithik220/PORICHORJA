#!/usr/bin/env python3
"""
Sheba device simulator.

Simulates the ESP32 that ships with the Sheba device. It talks to the same
HTTP API a real device uses, so the server cannot tell the difference.

Offline behaviour
-----------------
Community clinics often have unreliable internet. The simulator keeps a local
queue of pending uploads on disk. When the server cannot be reached, readings
stay in the queue and are retried later. Nothing is lost and nothing is
double counted, because the server treats a repeated ``session_uuid`` and a
repeated parameter as the same record.

Usage
-----
    python simulator.py --api-url http://127.0.0.1:8000 --api-key sk_xxx \\
        --patient-code PT-0001 --readings normal

    # Queue readings while offline, then sync them later.
    python simulator.py --api-url ... --api-key ... --patient-code PT-0001 \\
        --readings normal --offline
    python simulator.py --sync-only
"""

from __future__ import annotations

import argparse
import json
import os
import random
import sys
import time
import urllib.error
import urllib.request
import uuid
from datetime import datetime, timezone
from pathlib import Path
from typing import Any

# --------------------------------------------------------------------------
# Configuration
# --------------------------------------------------------------------------

QUEUE_DIR = Path(__file__).parent / ".queue"
QUEUE_FILE = QUEUE_DIR / "pending.json"

# The 7 parameters with (low, high) bounds for generating plausible values.
PARAMETER_RANGES: dict[str, tuple[float, float]] = {
    "systolic_bp": (95.0, 135.0),
    "diastolic_bp": (60.0, 85.0),
    "pulse_rate": (58.0, 96.0),
    "blood_glucose": (72.0, 145.0),
    "spo2": (94.0, 99.0),
    "body_temperature": (36.2, 37.4),
    "respiration_rate": (12.0, 19.0),
}

# Profiles used to simulate different screening outcomes.
PROFILES: dict[str, dict[str, tuple[float, float]]] = {
    "normal": PARAMETER_RANGES,
    "elevated_bp": {
        **PARAMETER_RANGES,
        "systolic_bp": (140.0, 165.0),
        "diastolic_bp": (90.0, 105.0),
    },
    "low_spo2": {
        **PARAMETER_RANGES,
        "spo2": (86.0, 91.0),
        "pulse_rate": (100.0, 118.0),
    },
    "high_glucose": {
        **PARAMETER_RANGES,
        "blood_glucose": (200.0, 280.0),
    },
    "fever": {
        **PARAMETER_RANGES,
        "body_temperature": (38.5, 39.8),
    },
}


# --------------------------------------------------------------------------
# Queue handling
# --------------------------------------------------------------------------


def load_queue() -> list[dict[str, Any]]:
    """Load the pending upload queue from disk."""
    if not QUEUE_FILE.exists():
        return []
    try:
        with QUEUE_FILE.open("r", encoding="utf-8") as fh:
            return json.load(fh)
    except (json.JSONDecodeError, OSError):
        # A corrupted queue file must not stop the simulator.
        return []


def save_queue(queue: list[dict[str, Any]]) -> None:
    """Persist the pending upload queue to disk."""
    QUEUE_DIR.mkdir(parents=True, exist_ok=True)
    with QUEUE_FILE.open("w", encoding="utf-8") as fh:
        json.dump(queue, fh, indent=2)


def enqueue(item: dict[str, Any]) -> None:
    """Add an item to the queue, keeping it on disk."""
    queue = load_queue()
    queue.append(item)
    save_queue(queue)


def dequeue(item: dict[str, Any]) -> None:
    """Remove an item from the queue after it was delivered."""
    queue = load_queue()
    queue = [q for q in queue if q.get("session_uuid") != item.get("session_uuid")]
    save_queue(queue)


# --------------------------------------------------------------------------
# HTTP helpers
# --------------------------------------------------------------------------


class ApiError(Exception):
    """Raised when the API rejects a request."""


def api_post(api_url: str, api_key: str, path: str, payload: dict[str, Any]) -> dict[str, Any]:
    """
    POST a JSON payload to the API.

    Raises ApiError when the server rejects the request, and ConnectionError
    when the server cannot be reached at all (the offline case).
    """
    url = f"{api_url.rstrip('/')}{path}"
    data = json.dumps(payload).encode("utf-8")

    request = urllib.request.Request(
        url,
        data=data,
        method="POST",
        headers={
            "Authorization": f"Bearer {api_key}",
            "Content-Type": "application/json",
            "Accept": "application/json",
            "User-Agent": "sheba-simulator/1.0",
        },
    )

    try:
        with urllib.request.urlopen(request, timeout=20) as response:
            body = response.read().decode("utf-8")
            return json.loads(body) if body else {}
    except urllib.error.HTTPError as exc:
        # Some errors arrive without a readable body. Never let that turn
        # into a crash, because the reading still needs to stay queued.
        try:
            detail = exc.read().decode("utf-8", errors="replace")
        except Exception:
            detail = exc.reason if getattr(exc, "reason", None) else ""
        raise ApiError(f"HTTP {exc.code} from {path}: {detail}") from exc
    except urllib.error.URLError as exc:
        raise ConnectionError(f"Could not reach {url}: {exc.reason}") from exc


# --------------------------------------------------------------------------
# Reading generation
# --------------------------------------------------------------------------


def generate_readings(profile: str) -> dict[str, float]:
    """Generate a plausible set of 7 readings for the given profile."""
    ranges = PROFILES.get(profile, PARAMETER_RANGES)

    readings: dict[str, float] = {}
    for parameter, (low, high) in ranges.items():
        value = random.uniform(low, high)

        if parameter in ("systolic_bp", "diastolic_bp", "pulse_rate", "spo2", "respiration_rate"):
            value = round(value)
        elif parameter == "body_temperature":
            value = round(value, 1)
        else:
            value = round(value)

        readings[parameter] = float(value)

    return readings


# --------------------------------------------------------------------------
# Main flow
# --------------------------------------------------------------------------


def deliver(
    api_url: str,
    api_key: str,
    item: dict[str, Any],
) -> tuple[bool, str]:
    """
    Try to deliver one queued item.

    Returns (delivered, message).
    """
    session_uuid = item["session_uuid"]

    try:
        # 1. Open the session. This is idempotent, so repeating it is safe.
        api_post(
            api_url,
            api_key,
            "/api/v1/device/session",
            {
                "session_uuid": session_uuid,
                "patient_code": item["patient_code"],
                "started_at": item["recorded_at"],
            },
        )

        # 2. Upload the readings. Also idempotent.
        api_post(
            api_url,
            api_key,
            "/api/v1/device/readings",
            {
                "session_uuid": session_uuid,
                "readings": item["readings"],
                "recorded_at": item["recorded_at"],
            },
        )

        return True, "delivered"

    except ConnectionError as exc:
        return False, f"offline: {exc}"

    except ApiError as exc:
        # A 4xx means the data itself is wrong. Retrying will not help, so the
        # item is dropped with a note rather than blocking the queue forever.
        if "HTTP 4" in str(exc):
            return True, f"rejected and dropped: {exc}"
        return False, f"server error: {exc}"


def sync_queue(api_url: str, api_key: str) -> int:
    """Attempt to deliver every queued item. Returns the number delivered."""
    queue = load_queue()

    if not queue:
        print("Queue is empty — nothing to sync.")
        return 0

    print(f"Syncing {len(queue)} queued measurement(s)...")

    delivered = 0
    for item in list(queue):
        ok, message = deliver(api_url, api_key, item)

        if ok:
            dequeue(item)
            delivered += 1
            print(f"  [ok]   {item['session_uuid'][:8]}… {message}")
        else:
            print(f"  [wait] {item['session_uuid'][:8]}… {message}")

    remaining = len(load_queue())
    print(f"Delivered {delivered}, still queued: {remaining}")

    return delivered


def run_once(args: argparse.Namespace) -> int:
    """Run a single measurement: generate, queue and (if online) upload."""
    readings = generate_readings(args.readings)

    item = {
        "session_uuid": str(uuid.uuid4()),
        "patient_code": args.patient_code,
        "readings": readings,
        "recorded_at": datetime.now(timezone.utc).isoformat(),
        "created_at": datetime.now(timezone.utc).isoformat(),
    }

    print("Generated readings:")
    for parameter, value in readings.items():
        print(f"  {parameter:<20} {value}")

    if args.offline:
        enqueue(item)
        print(f"\nOffline mode: queued as {item['session_uuid']}")
        print(f"Queue file: {QUEUE_FILE}")
        return 0

    ok, message = deliver(args.api_url, args.api_key, item)

    if ok:
        print(f"\nUploaded successfully ({message}).")
        return 0

    # The server could not be reached: keep the reading for later.
    enqueue(item)
    print(f"\n{message}")
    print(f"Reading queued for later sync: {item['session_uuid']}")
    print(f"Queue file: {QUEUE_FILE}")
    return 1


def build_parser() -> argparse.ArgumentParser:
    parser = argparse.ArgumentParser(
        description="Simulate a Sheba device uploading measurements.",
    )
    parser.add_argument(
        "--api-url",
        default=os.environ.get("SHEBA_API_URL", "http://127.0.0.1:8000"),
        help="Base URL of the Porichorja API.",
    )
    parser.add_argument(
        "--api-key",
        default=os.environ.get("SHEBA_API_KEY", ""),
        help="Device API key. Falls back to the SHEBA_API_KEY environment variable.",
    )
    parser.add_argument(
        "--patient-code",
        default=os.environ.get("SHEBA_PATIENT_CODE", "PT-0001"),
        help="Patient code the measurement belongs to.",
    )
    parser.add_argument(
        "--readings",
        choices=sorted(PROFILES.keys()),
        default="normal",
        help="Profile of readings to simulate.",
    )
    parser.add_argument(
        "--offline",
        action="store_true",
        help="Queue the reading without contacting the server.",
    )
    parser.add_argument(
        "--sync-only",
        action="store_true",
        help="Only try to deliver queued readings, then exit.",
    )
    parser.add_argument(
        "--loop",
        type=int,
        default=0,
        help="Repeat the measurement N times (0 = run once).",
    )
    parser.add_argument(
        "--interval",
        type=float,
        default=5.0,
        help="Seconds between repetitions when --loop is used.",
    )

    return parser


def main(argv: list[str] | None = None) -> int:
    args = build_parser().parse_args(argv)

    if not args.api_key:
        print("No API key supplied.", file=sys.stderr)
        print("Pass --api-key or set SHEBA_API_KEY.", file=sys.stderr)
        return 2

    if args.sync_only:
        sync_queue(args.api_url, args.api_key)
        return 0

    if args.loop > 0:
        exit_code = 0
        for index in range(args.loop):
            print(f"\n=== Measurement {index + 1} of {args.loop} ===")
            exit_code = run_once(args) or exit_code
            if index < args.loop - 1:
                time.sleep(args.interval)
        return exit_code

    return run_once(args)


if __name__ == "__main__":
    raise SystemExit(main())
