#!/usr/bin/env python3
"""Verify (or regenerate with --write) the PHP payload contracts from Gitea."""

import argparse
import json
import re
import subprocess
from pathlib import Path

parser = argparse.ArgumentParser(description=__doc__)
parser.add_argument("gitea", type=Path)
parser.add_argument("--write", action="store_true")
args = parser.parse_args()
root = Path(__file__).resolve().parents[1]
manifest = json.loads((root / "tests/fixtures/gitea-v28.4.0.json").read_text())
revision = subprocess.check_output(
    ["git", "-C", args.gitea, "rev-parse", "HEAD"], text=True
).strip()
if revision != manifest["revision"]:
    raise SystemExit(f"Expected {manifest['revision']}, got {revision}")
source = "\n".join(
    p.read_text(encoding="utf-8") for p in (args.gitea / "modules/structs").glob("*.go")
)
structs = dict(re.findall(r"^type (\w+) struct \{(.*?)^\}", source, re.M | re.S))
string_types = set(re.findall(r"^type (\w+) string$", source, re.M))
schemas = {}
payloads = sorted({entry["struct"] for entry in manifest["events"].values()})
header = """<?php

declare(strict_types=1);

namespace Mahoke\\GiteaWebhooks\\Payloads;

"""


def emit(relative_path, contents):
    path = root / relative_path
    if args.write:
        path.write_text(contents, encoding="utf-8", newline="\n")
    elif path.read_text(encoding="utf-8") != contents:
        raise SystemExit(f"{path.name} differs from Gitea")


def wire_type(go):
    if go.startswith("*"):
        return "?" + wire_type(go[1:])
    if go.startswith("[]"):
        return "?[]" + wire_type(go[2:])
    if go == "map[string]string":
        return "?map"
    if go in string_types or go in ("string", "time.Time"):
        return "string"
    if go in ("int", "int64"):
        return "int"
    if go == "bool":
        return go
    visit(go)
    return go


def visit(name):
    if name in schemas:
        return
    fields = schemas[name] = {}
    lines = structs[name].splitlines()
    if name == "User":
        # User.MarshalJSON embeds User and appends the compatibility username.
        lines += re.findall(
            r'^\s*CompatUserName\s+string\s+`json:"username"`', source, re.M
        )
    for line in lines:
        line = line.split("//", 1)[0]
        if not line.strip():
            continue
        field = re.fullmatch(
            r'\s*\w+\s+(\S+)\s+`json:"([\w]+)(,omitempty)?"[^\x60]*`\s*', line
        )
        if not field:
            raise ValueError(f"Unrecognized field in {name}: {line}")
        go, key, optional = field.groups()
        t = wire_type(go)
        fields[key + ("?" if optional else "")] = t.removeprefix("?") if optional else t


def php_type(t):
    if t.startswith("?"):
        return php_type(t[1:]) + "|null"
    if t.startswith("[]"):
        return f"list<{php_type(t[2:])}>"
    if t == "map":
        # PHP converts numeric JSON object keys to integer array keys.
        return "array<int|string, string>"
    return t + "Data" if t in schemas or t == "ParentRepository" else t


def shape(name, fields):
    return [
        f" * @phpstan-type {name}Data array{{",
        *(f" *     {key}: {php_type(t)}," for key, t in fields.items()),
        " * }",
    ]


for name in payloads:
    visit(name)

docs = [
    "/**",
    " * Wire contracts generated from Gitea by tools/payload-shapes.py.",
    " *",
]
for name, fields in sorted(schemas.items()):
    if name == "Repository":
        # innerToRepo expands the fork parent exactly once.
        docs += shape(
            "ParentRepository", {k: v for k, v in fields.items() if k != "parent?"}
        )
        docs += shape("Repository", fields | {"parent?": "ParentRepository"})
    else:
        docs += shape(name, fields)
emit(
    "src/Payloads/WireShapes.php",
    header + "\n".join(docs + [" */", "final class WireShapes {}", ""]),
)
emit(
    "tests/fixtures/webhook-structs.json",
    json.dumps(schemas, indent=2, sort_keys=True) + "\n",
)

for contract in manifest["events"].values():
    event = contract["class"]
    shape_name = contract["struct"] + "Data"
    emit(
        f"src/Events/{event}.php",
        header.replace("Payloads;", "Events;")
        + "use Mahoke\\GiteaWebhooks\\Payloads\\WireShapes;\n\n"
        + f"/**\n * @phpstan-import-type {shape_name} from WireShapes\n *\n"
        + f" * @extends WebhookReceived<{shape_name}>\n */\n"
        + f"final readonly class {event} extends WebhookReceived {{}}\n",
    )
print(
    f"{len(payloads)} payload shapes and {len(schemas) - len(payloads)} nested structs verified"
)
