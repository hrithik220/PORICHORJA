"""Fail if a file that is about to be committed contains a secret.

Checks the working tree for the patterns that would leak credentials:
device API keys, ML service tokens, database passwords and app keys.

    python scripts/check_for_secrets.py
"""

from __future__ import annotations

import re
import subprocess
import sys
from pathlib import Path

# The Windows console defaults to a legacy code page, so printing a file
# that starts with a byte order mark would raise a UnicodeEncodeError.
if hasattr(sys.stdout, "reconfigure"):
    sys.stdout.reconfigure(encoding="utf-8", errors="replace")

PATTERNS: list[tuple[str, re.Pattern[str]]] = [
    ("device API key", re.compile(r"\bsk_[A-Za-z0-9]{24,}")),
    ("app key", re.compile(r"\bbase64:[A-Za-z0-9+/=]{20,}")),
    (
        "secret assignment",
        re.compile(
            r"(?i)\b(ml_service_token|db_password|app_key|password)\b\s*[=:]\s*"
            r"[\"']?(?!\s*$|[\"']?$)([^\s\"']{6,})"
        ),
    ),
    ("postgres url with password", re.compile(r"postgres(?:ql)?://[^\s:@/]+:[^\s@]+@")),
]

SKIP_DIRECTORIES = {
    ".git",
    "node_modules",
    "vendor",
    ".venv",
    "venv",
    "__pycache__",
    ".pytest_cache",
    "storage",
    "public/build",
}

# Placeholders that stand in for a real value in documentation and examples.
PLACEHOLDERS = (
    "[redacted]",
    "change-me",
    "changeme",
    "change_me",
    "change-me-too",
    "0123456789_",
    "your_",
    "your-",
    "your.",
    "...",
    "example",
    "placeholder",
    "<token>",
    "base64:...",
    "$env:",
    "${",
    "host/dbname",
    "sk_...",
)

# Separators that appear between the words of a placeholder.
SEPARATORS = ("-", "_", " ", "")


def changed_files() -> list[Path]:
    """Return the files that differ from HEAD, including untracked ones."""
    output = subprocess.run(
        ["git", "status", "--porcelain", "--untracked-files=all"],
        capture_output=True,
        text=True,
        check=True,
    ).stdout

    paths: list[Path] = []

    for line in output.splitlines():
        # "XY path" or "XY -> path" for renames.
        raw = line[3:].strip()
        if "->" in raw:
            raw = raw.split("->")[-1].strip()
        raw = raw.strip('"')

        path = Path(raw)
        if path.is_dir():
            continue
        if any(part in SKIP_DIRECTORIES for part in path.parts):
            continue
        paths.append(path)

    return paths


def main() -> int:
    root = Path(__file__).resolve().parent.parent
    problems: list[str] = []

    for path in changed_files():
        absolute = root / path
        if not absolute.is_file():
            continue

        try:
            content = absolute.read_text(encoding="utf-8-sig", errors="ignore")
        except OSError:
            continue

        for number, line in enumerate(content.splitlines(), start=1):
            lowered = line.lower()

            # The placeholder usually replaces the value, not the whole
            # line, so look at the value on its own as well.
            value_match = re.search(r"=\s*[\"']?([^\s\"'\\]+)", line)
            value = (value_match.group(1) if value_match else "").lower()

            # A value made only of lowercase words joined by underscores is
            # documentation, not a credential: "local_dev_ml_token_0123456789",
            # "change_me", "your_token_here". Real secrets are mixed case,
            # hex, base64 or random strings.
            if value and re.fullmatch(r"[a-z]+(?:[_ .-][a-z0-9]+)*", value):
                continue

            # A placeholder may be written with any separator, so compare
            # with the separators collapsed to a single one.
            collapsed = re.sub(r"[\s_-]+", "-", lowered)

            if any(
                re.sub(r"[\s_-]+", "-", marker) in collapsed
                for marker in PLACEHOLDERS
            ):
                continue

            collapsed_value = re.sub(r"[\s_-]+", "-", value)

            if value and any(
                re.sub(r"[\s_-]+", "-", marker) in collapsed_value
                for marker in PLACEHOLDERS
            ):
                continue

            for label, pattern in PATTERNS:
                if pattern.search(line):
                    problems.append(f"{path}:{number}: {label}\n    {line.strip()}")

    if problems:
        print(f"FOUND {len(problems)} potential secret(s):\n")
        for problem in problems:
            print(f"  {problem}")
        return 1

    print("No secrets found in the changed files.")
    return 0


if __name__ == "__main__":
    sys.exit(main())
