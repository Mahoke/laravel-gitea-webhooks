#!/usr/bin/env python3
"""Check the package's event and top-level payload inventory against a Gitea checkout."""

import argparse
import json
import re
import subprocess
from pathlib import Path

parser = argparse.ArgumentParser(description=__doc__)
parser.add_argument("gitea", type=Path)
parser.add_argument(
    "--update-fields",
    action="store_true",
    help="Refresh fields after reviewing the upstream structs",
)
args = parser.parse_args()
manifest_path = (
    Path(__file__).resolve().parents[1] / "tests/fixtures/gitea-v28.4.0.json"
)
manifest = json.loads(manifest_path.read_text(encoding="utf-8"))
revision = subprocess.check_output(
    ["git", "-C", str(args.gitea), "rev-parse", "HEAD"], text=True
).strip()
if revision != manifest["revision"]:
    raise SystemExit(f"Expected {manifest['revision']}, got {revision}")

event_source = (args.gitea / "modules/webhook/type.go").read_text(encoding="utf-8")
struct_source = (args.gitea / "modules/structs/hook.go").read_text(encoding="utf-8")
constants = dict(
    re.findall(r'(HookEvent\w+)\s+HookEventType\s+=\s+"([^"]+)"', event_source)
)
all_events = re.search(r"func AllEvents\(\).*?\{(.*?)^\}", event_source, re.S | re.M)[1]
external = [
    constants[name] for name in re.findall(r"\bHookEvent(?!Type\b)\w+\b", all_events)
]
if external != list(manifest["events"]):
    raise SystemExit("AllEvents() differs from the event manifest")

normalized = {event: event for event in external}
event_method = re.search(
    r"func \(h HookEventType\) Event\(\).*?\{(.*?)^\}", event_source, re.S | re.M
)[1]
for cases, header in re.findall(r'case ([^:]+):\s+return "([^"]+)"', event_method):
    for name in re.findall(r"\bHookEvent\w+\b", cases):
        normalized[constants[name]] = header

for event, contract in manifest["events"].items():
    if contract["header"] != normalized[event]:
        raise SystemExit(f"Normalized header differs for {event}")
    struct = re.search(
        r"^type " + contract["struct"] + r" struct \{(.*?)^\}",
        struct_source,
        re.S | re.M,
    )[1]
    fields = {}
    for field in re.finditer(
        r'^\s*\w+\s+([^\x60]+?)\s+\x60json:"([^"]+)"\x60', struct, re.M
    ):
        go_type = field[1].strip()
        name, *options = field[2].split(",")
        fields[name] = {"go_type": go_type, "omittable": "omitempty" in options}
    if args.update_fields:
        contract["fields"] = fields
    elif contract["fields"] != fields:
        raise SystemExit(f"Top-level payload fields differ for {event}")

if args.update_fields:
    manifest_path.write_text(json.dumps(manifest, indent=2) + "\n", encoding="utf-8")
print(
    f"{manifest['tag']} {revision}: {len(external)} event types, headers and top-level payload fields verified"
)
