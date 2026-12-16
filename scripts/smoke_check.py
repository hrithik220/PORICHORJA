#!/usr/bin/env python3
"""
Smoke check for the Porichorja web platform.

Logs in as each demo role and requests every page that role can reach,
reporting the HTTP status. Run it while the dev server is running:

    py -3 scripts/smoke_check.py --base-url http://127.0.0.1:8000
"""

from __future__ import annotations

import argparse
import http.cookiejar
import re
import sys
import urllib.error
import urllib.parse
import urllib.request

# Demo accounts created by the seeders. Password is "password".
ACCOUNTS = {
    "admin": "admin@porichorja.test",
    "doctor": "doctor@porichorja.test",
    "operator": "operator@porichorja.test",
    "patient": "patient@porichorja.test",
}

PAGES = {
    "admin": [
        "/dashboard",
        "/admin/users",
        "/admin/clinics",
        "/admin/devices",
        "/admin/usage",
        "/billing",
    ],
    "doctor": [
        "/dashboard",
        "/doctor/patients",
        "/doctor/flagged",
        "/doctor/notes",
    ],
    "operator": [
        "/dashboard",
        "/operator/patients",
        "/billing",
    ],
    "patient": [
        "/dashboard",
        "/patient",
        "/patient/sessions",
    ],
}


class Session:
    """A tiny cookie-aware HTTP client."""

    def __init__(self, base_url: str) -> None:
        self.base_url = base_url.rstrip("/")
        self.jar = http.cookiejar.CookieJar()
        self.opener = urllib.request.build_opener(
            urllib.request.HTTPCookieProcessor(self.jar),
            urllib.request.HTTPRedirectHandler(),
        )

    def get(self, path: str) -> tuple[int, str]:
        request = urllib.request.Request(self.base_url + path)
        try:
            with self.opener.open(request, timeout=20) as response:
                return response.status, response.read().decode("utf-8", errors="replace")
        except urllib.error.HTTPError as exc:
            return exc.code, exc.read().decode("utf-8", errors="replace")

    def post(self, path: str, data: dict[str, str], token: str = "") -> tuple[int, str]:
        encoded = urllib.parse.urlencode(data).encode("utf-8")
        request = urllib.request.Request(self.base_url + path, data=encoded, method="POST")
        request.add_header("Content-Type", "application/x-www-form-urlencoded")
        if token:
            request.add_header("X-CSRF-TOKEN", token)
            request.add_header("X-Requested-With", "XMLHttpRequest")
        try:
            with self.opener.open(request, timeout=20) as response:
                return response.status, response.read().decode("utf-8", errors="replace")
        except urllib.error.HTTPError as exc:
            return exc.code, exc.read().decode("utf-8", errors="replace")

    def login(self, email: str, password: str) -> tuple[int, str]:
        """Sign in using the CSRF token from the login page."""
        status, body = self.get("/login")

        # The token is published in the meta tag by the Inertia root view.
        match = re.search(r'<meta name="csrf-token" content="([^"]+)"', body)
        if not match:
            return 0, "no csrf token found on the login page"

        return self.post(
            "/login",
            {"email": email, "password": password},
            token=match.group(1),
        )


def main(argv: list[str] | None = None) -> int:
    parser = argparse.ArgumentParser(description="Smoke check the Porichorja web pages.")
    parser.add_argument("--base-url", default="http://127.0.0.1:8000")
    parser.add_argument("--password", default="password")
    args = parser.parse_args(argv)

    failures = 0
    checked = 0

    for role, email in ACCOUNTS.items():
        print(f"\n=== {role} ({email}) ===")

        session = Session(args.base_url)
        status, body = session.login(email, args.password)

        if status != 200 or "Dashboard" not in body and "Sign in" in body:
            print(f"  [FAIL] login returned {status}")
            failures += 1
            continue

        print("  [ok]   login")

        for path in PAGES[role]:
            checked += 1
            status, body = session.get(path)

            if status == 200:
                # The Inertia app must have mounted, not just returned the shell.
                mounted = 'data-page' in body
                print(f"  [{'ok' if mounted else 'WARN'}]   {path} -> {status}")
                if not mounted:
                    failures += 1
            else:
                print(f"  [FAIL] {path} -> {status}")
                failures += 1

    print(f"\nChecked {checked} pages, {failures} problem(s).")

    return 1 if failures else 0


if __name__ == "__main__":
    raise SystemExit(main())
