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
output = root / "src/Payloads"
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


def emit(name, contents):
    path = output / f"{name}.php"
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
table = []
for name, fields in sorted(schemas.items()):
    if name == "Repository":
        # innerToRepo expands the fork parent exactly once.
        docs += shape(
            "ParentRepository", {k: v for k, v in fields.items() if k != "parent?"}
        )
        docs += shape("Repository", fields | {"parent?": "ParentRepository"})
    else:
        docs += shape(name, fields)
    table += [
        f"        '{name}' => [",
        *(f"            '{k}' => '{t}'," for k, t in fields.items()),
        "        ],",
    ]
emit(
    "WireShapes",
    header
    + "\n".join(
        docs
        + [
            " */",
            "final class WireShapes",
            "{",
            "    /** @var array<string, array<string, string>> */",
            "    public const array FIELDS = [",
            *table,
            "    ];",
            "}",
            "",
        ]
    ),
)

for name in payloads:
    fields = schemas[name]
    imports = {
        name,
        *(t.lstrip("?[]") for t in fields.values() if t.lstrip("?[]") in schemas),
    }
    lines = [
        "/**",
        *(
            f" * @phpstan-import-type {item}Data from WireShapes"
            for item in sorted(imports)
        ),
        " *",
        f" * @extends ShapedPayload<{name}Data>",
        " */",
        f"final readonly class {name} extends ShapedPayload",
        "{",
    ]
    for field, t in fields.items():
        key = field.rstrip("?")
        optional = key != field
        typed = php_type(t)
        if optional and not t.startswith("?"):
            typed += "|null"
        base = t.lstrip("?")
        native = base if base in ("int", "string", "bool") else "array"
        if lines[-1] != "{":
            lines.append("")
        if native == "array":
            lines.append(f"    /** @return {typed} */")
        method = re.sub(r"_(\w)", lambda m: m[1].upper(), key)
        lines += [
            f"    public function {method}(): {'?' if optional or t.startswith('?') else ''}{native}",
            "    {",
            f"        return $this->toArray()['{key}']{' ?? null' if optional else ''};",
            "    }",
        ]
    emit(name, header + "\n".join(lines + ["}", ""]))
print(
    f"{len(payloads)} payload shapes and {len(schemas) - len(payloads)} nested structs verified"
)
