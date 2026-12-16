#!/usr/bin/env python3
"""
Tests for the Sheba device simulator.

These cover the offline queue behaviour, which is the part that matters for
clinics with unreliable internet.
"""

from __future__ import annotations

import importlib.util
import json
import sys
import tempfile
import unittest
from pathlib import Path
from unittest import mock

# Load the simulator module from its path.
SIMULATOR_PATH = Path(__file__).resolve().parent.parent / "simulator.py"

spec = importlib.util.spec_from_file_location("simulator", SIMULATOR_PATH)
simulator = importlib.util.module_from_spec(spec)
sys.modules["simulator"] = simulator
spec.loader.exec_module(simulator)


class QueueTestCase(unittest.TestCase):
    """Base class that points the simulator queue at a temporary directory."""

    def setUp(self) -> None:
        self._tmp = tempfile.TemporaryDirectory()
        self.queue_file = Path(self._tmp.name) / "pending.json"

        patcher = mock.patch.object(simulator, "QUEUE_FILE", self.queue_file)
        patcher.start()
        self.addCleanup(patcher.stop)

        self.addCleanup(self._tmp.cleanup)

    def make_item(self, session_uuid: str = "test-uuid-1") -> dict:
        return {
            "session_uuid": session_uuid,
            "patient_code": "PT-0001",
            "readings": {
                "systolic_bp": 118.0,
                "diastolic_bp": 76.0,
                "pulse_rate": 70.0,
                "blood_glucose": 95.0,
                "spo2": 98.0,
                "body_temperature": 36.8,
                "respiration_rate": 15.0,
            },
            "recorded_at": "2026-01-01T00:00:00+00:00",
            "created_at": "2026-01-01T00:00:00+00:00",
        }


class testQueueOperations(QueueTestCase):
    def test_empty_queue_returns_empty_list(self) -> None:
        self.assertEqual(simulator.load_queue(), [])

    def test_enqueue_persists_to_disk(self) -> None:
        simulator.enqueue(self.make_item())

        self.assertTrue(self.queue_file.exists())
        queued = simulator.load_queue()
        self.assertEqual(len(queued), 1)
        self.assertEqual(queued[0]["patient_code"], "PT-0001")

    def test_dequeue_removes_matching_item(self) -> None:
        simulator.enqueue(self.make_item("uuid-a"))
        simulator.enqueue(self.make_item("uuid-b"))

        simulator.dequeue(self.make_item("uuid-a"))

        remaining = simulator.load_queue()
        self.assertEqual(len(remaining), 1)
        self.assertEqual(remaining[0]["session_uuid"], "uuid-b")

    def test_corrupted_queue_file_does_not_raise(self) -> None:
        self.queue_file.write_text("{not valid json", encoding="utf-8")

        # A corrupt queue must not stop the simulator from running.
        self.assertEqual(simulator.load_queue(), [])


class testReadingGeneration(unittest.TestCase):
    def test_normal_profile_produces_all_seven_parameters(self) -> None:
        readings = simulator.generate_readings("normal")

        self.assertEqual(len(readings), 7)
        self.assertEqual(
            set(readings.keys()),
            {
                "systolic_bp",
                "diastolic_bp",
                "pulse_rate",
                "blood_glucose",
                "spo2",
                "body_temperature",
                "respiration_rate",
            },
        )

    def test_elevated_bp_profile_raises_blood_pressure(self) -> None:
        readings = simulator.generate_readings("elevated_bp")

        self.assertGreaterEqual(readings["systolic_bp"], 140.0)
        self.assertGreaterEqual(readings["diastolic_bp"], 90.0)

    def test_low_spo2_profile_produces_low_saturation(self) -> None:
        readings = simulator.generate_readings("low_spo2")

        self.assertLessEqual(readings["spo2"], 91.0)

    def test_unknown_profile_falls_back_to_normal_ranges(self) -> None:
        readings = simulator.generate_readings("does-not-exist")

        self.assertEqual(len(readings), 7)


class testDelivery(QueueTestCase):
    def test_connection_error_keeps_item_queued(self) -> None:
        item = self.make_item()
        simulator.enqueue(item)

        with mock.patch.object(
            simulator,
            "api_post",
            side_effect=ConnectionError("network down"),
        ):
            ok, message = simulator.deliver("http://localhost", "key", item)

        self.assertFalse(ok)
        self.assertIn("offline", message)
        # The item must still be in the queue.
        self.assertEqual(len(simulator.load_queue()), 1)

    def test_client_error_drops_item_with_a_note(self) -> None:
        item = self.make_item()
        simulator.enqueue(item)

        with mock.patch.object(
            simulator,
            "api_post",
            side_effect=simulator.ApiError("HTTP 422 from /x: bad data"),
        ):
            ok, message = simulator.deliver("http://localhost", "key", item)

        # A rejected payload will never succeed on retry, so it is dropped.
        self.assertTrue(ok)
        self.assertIn("dropped", message)

    def test_successful_delivery_reports_ok(self) -> None:
        item = self.make_item()

        with mock.patch.object(simulator, "api_post", return_value={}):
            ok, message = simulator.deliver("http://localhost", "key", item)

        self.assertTrue(ok)
        self.assertEqual(message, "delivered")

    def test_sync_queue_delivers_and_drains(self) -> None:
        simulator.enqueue(self.make_item("uuid-a"))
        simulator.enqueue(self.make_item("uuid-b"))

        with mock.patch.object(simulator, "api_post", return_value={}):
            delivered = simulator.sync_queue("http://localhost", "key")

        self.assertEqual(delivered, 2)
        self.assertEqual(simulator.load_queue(), [])

    def test_sync_queue_leaves_items_when_offline(self) -> None:
        simulator.enqueue(self.make_item())

        with mock.patch.object(
            simulator,
            "api_post",
            side_effect=ConnectionError("network down"),
        ):
            delivered = simulator.sync_queue("http://localhost", "key")

        self.assertEqual(delivered, 0)
        self.assertEqual(len(simulator.load_queue()), 1)


class testApiPost(QueueTestCase):
    def test_sends_bearer_token_and_json_body(self) -> None:
        captured = {}

        class FakeResponse:
            def read(self) -> bytes:
                return b'{"ok": true}'

            def __enter__(self):
                return self

            def __exit__(self, *args):
                return False

        def fake_urlopen(request, timeout=None):
            captured["url"] = request.full_url
            captured["headers"] = request.headers
            captured["body"] = request.data
            return FakeResponse()

        with mock.patch.object(simulator.urllib.request, "urlopen", fake_urlopen):
            result = simulator.api_post(
                "http://example.test",
                "secret-key",
                "/api/v1/device/session",
                {"session_uuid": "abc"},
            )

        self.assertEqual(result, {"ok": True})
        self.assertEqual(captured["url"], "http://example.test/api/v1/device/session")
        self.assertIn("secret-key", str(captured["headers"]))
        self.assertEqual(json.loads(captured["body"]), {"session_uuid": "abc"})

    def test_http_error_is_raised_as_api_error(self) -> None:
        import urllib.error

        def fake_urlopen(request, timeout=None):
            raise urllib.error.HTTPError(
                request.full_url, 401, "Unauthorized", {}, None
            )

        with mock.patch.object(simulator.urllib.request, "urlopen", fake_urlopen):
            with self.assertRaises(simulator.ApiError):
                simulator.api_post("http://example.test", "k", "/x", {})

    def test_unreachable_server_raises_connection_error(self) -> None:
        import urllib.error

        def fake_urlopen(request, timeout=None):
            raise urllib.error.URLError("refused")

        with mock.patch.object(simulator.urllib.request, "urlopen", fake_urlopen):
            with self.assertRaises(ConnectionError):
                simulator.api_post("http://example.test", "k", "/x", {})


if __name__ == "__main__":
    unittest.main()
