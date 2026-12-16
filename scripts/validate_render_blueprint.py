"""Validate render.yaml against Render's published JSON schema."""

import json
import sys
import urllib.request

import jsonschema
import yaml

SCHEMA_URL = "https://render.com/schema/render.yaml.json"
BLUEPRINT = "render.yaml"

with urllib.request.urlopen(SCHEMA_URL, timeout=60) as response:
    schema = json.load(response)

with open(BLUEPRINT, encoding="utf-8") as handle:
    document = yaml.safe_load(handle)

validator = jsonschema.Draft7Validator(schema)
errors = sorted(validator.iter_errors(document), key=lambda e: list(e.absolute_path))

if not errors:
    print("SCHEMA VALID against", SCHEMA_URL)
    sys.exit(0)

print(f"SCHEMA INVALID: {len(errors)} error(s)\n")
for error in errors:
    location = "/".join(str(part) for part in error.absolute_path) or "(root)"
    print(f"  at {location}: {error.message}")
sys.exit(1)
