#!/usr/bin/env python3
"""Exercise native deliveries on a running, disposable Gitea fixture instance."""

import argparse
import base64
import json
import secrets
import sqlite3
import time
import urllib.error
import urllib.parse
import urllib.request
from pathlib import Path

parser = argparse.ArgumentParser(description=__doc__)
parser.add_argument("gitea_state", type=Path)
parser.add_argument("receiver_state", type=Path)
parser.add_argument("receiver_url")
args = parser.parse_args()
state = json.loads(args.gitea_state.read_text())
base = state["base_url"].rstrip("/")
secret = (args.receiver_state / "secret").read_text().strip()
manifest = json.loads(
    (
        Path(__file__).resolve().parents[2] / "tests/fixtures/gitea-v28.4.0.json"
    ).read_text()
)
org = "webhooks-" + secrets.token_hex(4)
reviewer = org + "-reviewer"
errors = []


def request(method, path, body=None, raw=None, sudo=None, api=True):
    headers = {"Authorization": "token " + state["token"], "Accept": "application/json"}
    if sudo:
        headers["Sudo"] = sudo
    if raw is not None:
        headers["Content-Type"] = "application/octet-stream"
    if body is not None:
        raw = json.dumps(body).encode()
        headers["Content-Type"] = "application/json"
    url = base + ("/api/v1" if api else "") + path
    req = urllib.request.Request(url, data=raw, headers=headers, method=method)
    try:
        with urllib.request.urlopen(req, timeout=30) as response:
            data = response.read()
            return json.loads(data) if data else None
    except urllib.error.HTTPError as error:
        # Keep payloads, response bodies and credentials out of evidence.
        raise RuntimeError(f"{method} {path}: HTTP {error.code}") from None


def attempt(label, operation):
    try:
        return operation()
    except (RuntimeError, urllib.error.URLError, KeyError) as error:
        errors.append({"step": label, "error": str(error)})
        print(f"{label}: {error}", flush=True)
        return None


def repo_call(method, path="", body=None, sudo=None):
    return request(method, repo + path, body, sudo=sudo)


def add_hook(path, method="POST", content="json", events=None, endpoint="default"):
    return request(
        "POST",
        path,
        {
            "type": "gitea",
            "active": True,
            "events": events or list(manifest["events"]),
            "config": {
                "url": args.receiver_url.rsplit("/", 1)[0] + "/" + endpoint,
                "content_type": content,
                "http_method": method,
                "secret": secret,
            },
        },
    )


def add_file(branch, name, content, sudo=None, target=None):
    path = (target or repo) + "/contents/" + urllib.parse.quote(name, safe="/")
    return request(
        "POST",
        path,
        {
            "content": base64.b64encode(content.encode()).decode(),
            "branch": branch,
            "message": f"Add {name}",
        },
        sudo=sudo,
    )


def lifecycle(path):
    for action, update in [
        ("edited", {"title": "Edited: " + path}),
        ("closed", {"state": "closed"}),
        ("reopened", {"state": "open"}),
    ]:
        attempt(action + path, lambda: repo_call("PATCH", path, update))

    issue_path = path.replace("/pulls/", "/issues/")
    for action, update in [
        ("assign", {"assignees": [reviewer]}),
        ("unassign", {"assignees": []}),
        ("milestone", {"milestone": milestone["id"]}),
        ("clear milestone", {"milestone": 0}),
    ]:
        attempt(action + path, lambda: repo_call("PATCH", issue_path, update))

    attempt(
        "label " + path,
        lambda: repo_call("POST", issue_path + "/labels", {"labels": [label["id"]]}),
    )
    attempt("clear labels " + path, lambda: repo_call("DELETE", issue_path + "/labels"))
    comment = attempt(
        "comment " + path,
        lambda: repo_call(
            "POST", issue_path + "/comments", {"body": "Fixture comment"}
        ),
    )
    if comment:
        comment_path = "/issues/comments/" + str(comment["id"])
        attempt(
            "edit " + comment_path,
            lambda: repo_call("PATCH", comment_path, {"body": "Updated"}),
        )
        attempt("delete " + comment_path, lambda: repo_call("DELETE", comment_path))


version = request("GET", "/version")["version"]
if version != manifest["tag"][1:]:
    raise SystemExit(f"Expected {manifest['tag']}, got {version}")

print(f"Gitea {version}, isolated organization {org}", flush=True)
request("POST", "/orgs", {"username": org, "visibility": "private"})
add_hook(f"/orgs/{org}/hooks")
request(
    "POST",
    "/admin/users",
    {
        "username": reviewer,
        "email": f"{reviewer}@example.test",
        "password": secrets.token_hex(24),
        "must_change_password": False,
    },
)
repo = f"/repos/{org}/delivery"
request(
    "POST",
    f"/orgs/{org}/repos",
    {
        "name": "delivery",
        "private": True,
        "auto_init": True,
        "default_branch": "main",
    },
)
repo_call("PATCH", body={"has_actions": True, "has_wiki": True})
repo_call("PUT", f"/collaborators/{reviewer}", {"permission": "write"})

for method, content in [("POST", "form"), ("GET", "json")]:
    hook = attempt(
        "register " + method + "/" + content,
        lambda: add_hook(
            repo + "/hooks",
            method,
            content,
            ["push"],
            "get" if method == "GET" else "form",
        ),
    )
    if hook:
        attempt(
            "test " + method + "/" + content,
            lambda: repo_call("POST", f"/hooks/{hook['id']}/tests"),
        )

label = repo_call("POST", "/labels", {"name": "coverage", "color": "aabbcc"})
milestone = repo_call("POST", "/milestones", {"title": "coverage"})
issue = repo_call("POST", "/issues", {"title": "Fixture issue"})
issue_path = "/issues/" + str(issue["number"])
lifecycle(issue_path)
attempt("delete issue", lambda: repo_call("DELETE", issue_path))

repo_call("POST", "/branches", {"new_branch_name": "topic", "old_ref_name": "main"})
add_file("topic", "topic.txt", "original")
pr = repo_call(
    "POST", "/pulls", {"head": "topic", "base": "main", "title": "Fixture pull request"}
)
pr_path = "/pulls/" + str(pr["number"])
lifecycle(pr_path)
attempt("synchronize PR", lambda: add_file("topic", "extra.txt", "updated"))
attempt(
    "request review",
    lambda: repo_call(
        "POST", pr_path + "/requested_reviewers", {"reviewers": [reviewer]}
    ),
)
attempt(
    "remove review request",
    lambda: repo_call(
        "DELETE", pr_path + "/requested_reviewers", {"reviewers": [reviewer]}
    ),
)
for review in ["COMMENT", "APPROVED", "REQUEST_CHANGES"]:
    attempt(
        "review " + review,
        lambda: repo_call(
            "POST",
            pr_path + "/reviews",
            {
                "event": review,
                "body": "Fixture review " + review,
            },
            sudo=reviewer,
        ),
    )
# Gitea models pull requests as issues and emits the PR deletion from that route.
attempt(
    "delete PR", lambda: repo_call("DELETE", pr_path.replace("/pulls/", "/issues/"))
)
attempt("delete branch", lambda: repo_call("DELETE", "/branches/topic"))
attempt(
    "fork",
    lambda: repo_call("POST", "/forks", {"name": "delivery-fork"}, sudo=reviewer),
)

wiki_body = {
    "title": "Coverage",
    "content_base64": "SGVsbG8=",
    "message": "Fixture wiki",
}
attempt("create wiki page", lambda: repo_call("POST", "/wiki/new", wiki_body))
attempt(
    "edit wiki page",
    lambda: repo_call(
        "PATCH", "/wiki/page/Coverage", wiki_body | {"content_base64": "VXBkYXRlZA=="}
    ),
)
attempt("delete wiki page", lambda: repo_call("DELETE", "/wiki/page/Coverage"))

release = attempt(
    "publish release",
    lambda: repo_call(
        "POST",
        "/releases",
        {"tag_name": "v1.0", "target_commitish": "main", "name": "Coverage"},
    ),
)
if release:
    release_path = "/releases/" + str(release["id"])
    attempt(
        "update release", lambda: repo_call("PATCH", release_path, {"name": "Updated"})
    )
    attempt("delete release", lambda: repo_call("DELETE", release_path))

sha = repo_call("GET", "/branches/main")["commit"]["id"]
attempt(
    "commit status",
    lambda: repo_call(
        "POST", f"/statuses/{sha}", {"state": "success", "context": "coverage"}
    ),
)
attempt(
    "publish package",
    lambda: request(
        "PUT",
        f"/api/packages/{org}/generic/webhook-fixture/1.0/example.txt",
        raw=b"fixture",
        api=False,
    ),
)
attempt(
    "delete package",
    lambda: request("DELETE", f"/packages/{org}/generic/webhook-fixture/1.0"),
)

workflow = """name: Webhook coverage
on:
  workflow_dispatch:
  pull_request:
jobs:
  verify:
    runs-on: linux
    steps:
      - run: echo webhook
        shell: sh
"""
attempt(
    "publish workflow",
    lambda: add_file("main", ".gitea/workflows/coverage.yml", workflow),
)
attempt(
    "dispatch workflow",
    lambda: repo_call(
        "POST", "/actions/workflows/coverage.yml/dispatches", {"ref": "main"}
    ),
)


def workflow_approval():
    approval_repo = f"/repos/{org}/approval"
    request(
        "POST",
        f"/orgs/{org}/repos",
        {
            "name": "approval",
            "private": True,
            "auto_init": True,
            "default_branch": "main",
        },
    )
    request("PATCH", approval_repo, {"has_actions": True})
    request("PUT", approval_repo + f"/collaborators/{reviewer}", {"permission": "read"})
    add_file("main", ".gitea/workflows/coverage.yml", workflow, target=approval_repo)
    request("POST", approval_repo + "/forks", {"name": "approval-fork"}, sudo=reviewer)
    fork = f"/repos/{reviewer}/approval-fork"
    for _ in range(20):
        if request("GET", fork + "/branches", sudo=reviewer):
            break
        time.sleep(1)
    add_file("main", "contribution.txt", "Contribution", sudo=reviewer, target=fork)
    request(
        "POST",
        approval_repo + "/pulls",
        {
            "head": reviewer + ":main",
            "base": "main",
            "title": "First-time contribution",
        },
        sudo=reviewer,
    )
    for _ in range(20):
        runs = request("GET", approval_repo + "/actions/workflows/coverage.yml/runs")[
            "workflow_runs"
        ]
        if runs:
            request("POST", approval_repo + f"/actions/runs/{runs[0]['id']}/approve")
            return
        time.sleep(1)
    raise RuntimeError("Approval workflow did not create a run")


attempt("approval-gated fork workflow", workflow_approval)

request(
    "POST",
    f"/orgs/{org}/repos",
    {"name": "lifecycle", "private": True, "auto_init": True},
)
attempt(
    "rename repository",
    lambda: request("PATCH", f"/repos/{org}/lifecycle", {"name": "renamed"}),
)
attempt("delete repository", lambda: request("DELETE", f"/repos/{org}/renamed"))

print("Collecting delivered events", flush=True)
db = sqlite3.connect(args.receiver_state / "receiver.sqlite")
expected = {
    (kind, action)
    for kind, schema in manifest["events"].items()
    for action in schema["actions"]
}


def evidence():
    rows = db.execute("""
        SELECT c.delivery_id, c.event_name, c.event_type, c.action, d.event_class, c.signed_body, c.name,
               d.payload_class, d.verified_fields
        FROM gitea_webhook_calls c
        JOIN live_dispatches d ON d.delivery_id = c.delivery_id
        WHERE c.processed_at IS NOT NULL
    """).fetchall()
    result, transports = {}, set()
    for (
        delivery,
        event,
        kind,
        action,
        event_class,
        body,
        endpoint,
        payload_class,
        verified,
    ) in rows:
        payload = json.loads(body)
        repo_name = (payload.get("repository") or {}).get("full_name", "")
        forkee = (payload.get("forkee") or {}).get("full_name", "")
        organization = (payload.get("organization") or {}).get("username", "")
        key = (kind, action)
        if not (
            repo_name.startswith(org + "/")
            or forkee.startswith(org + "/")
            or organization == org
        ):
            continue
        if key not in expected:
            continue
        contract = manifest["events"][kind]
        required_fields = {
            name
            for name, metadata in contract["fields"].items()
            if not metadata["omittable"]
        }
        if (
            contract["header"] != event
            or event_class.rsplit("\\", 1)[-1] != contract["class"]
            or payload_class.rsplit("\\", 1)[-1] != contract["struct"]
            or set(json.loads(verified)) != set(contract["fields"])
            or not required_fields.issubset(payload)
            or not all(
                matches_wire_type(payload[name], field["go_type"])
                for name, field in contract["fields"].items()
                if name in payload
            )
        ):
            continue
        transports.add(endpoint)
        result[key] = {
            "event_type": kind,
            "action": action,
            "delivery_id": delivery,
            "event_class": event_class,
            "payload_class": payload_class,
            "payload_fields": sorted(payload),
            "verified_accessors": json.loads(verified),
        }
    return result, transports


def matches_wire_type(value, go_type):
    if go_type.startswith("[]"):
        return value is None or (
            isinstance(value, list)
            and all(matches_wire_type(item, go_type[2:]) for item in value)
        )
    if go_type.startswith("*"):
        expected = str if go_type == "*time.Time" else dict
        return value is None or isinstance(value, expected)
    if go_type == "bool":
        return type(value) is bool
    if go_type.startswith("int"):
        return type(value) is int
    return isinstance(value, str)


deadline = time.monotonic() + 50
while True:
    seen, transports = evidence()
    if (
        seen.keys() == expected and transports == {"default", "form", "get"}
    ) or time.monotonic() >= deadline:
        break
    time.sleep(2)

report = {
    "gitea_version": version,
    "fixture_org": org,
    "event_type_total": len(manifest["events"]),
    "event_types_seen": len({kind for kind, _ in seen}),
    "combinations_total": len(expected),
    "combinations_seen": len(seen),
    "missing": [
        {"event_type": kind, "action": action}
        for kind, action in sorted(expected - seen.keys())
    ],
    "observed": sorted(
        seen.values(), key=lambda row: (row["event_type"], row["action"] or "")
    ),
    "transports_seen": sorted(transports),
    "scenario_errors": errors,
}
(args.receiver_state / "report.json").write_text(json.dumps(report, indent=2) + "\n")
print(
    json.dumps(
        {key: value for key, value in report.items() if key != "observed"}, indent=2
    ),
    flush=True,
)
raise SystemExit(
    bool(report["missing"] or errors) or transports != {"default", "form", "get"}
)
