# Webhook event coverage

Live tests against Gitea 28.4.0 verified all **26 event types** and **57 event/action combinations** listed in the [source manifest](../tests/fixtures/gitea-v28.4.0.json). The run exercised JSON POST, form POST and GET. For each delivery, the receiver compared the typed payload and the raw array with the signed JSON.

Each row lists the actions observed for the event named in the `X-Gitea-Event-Type` header. A delivery without an `action` field counts as one combination.

| Event type | Verified actions |
| --- | --- |
| `create` | No action field |
| `delete` | No action field |
| `fork` | No action field |
| `issue_assign` | `assigned`, `unassigned` |
| `issue_comment` | `created`, `deleted`, `edited` |
| `issue_label` | `label_cleared`, `label_updated` |
| `issue_milestone` | `demilestoned`, `milestoned` |
| `issues` | `closed`, `deleted`, `edited`, `opened`, `reopened` |
| `package` | `created`, `deleted` |
| `pull_request` | `closed`, `deleted`, `edited`, `opened`, `reopened` |
| `pull_request_assign` | `assigned`, `unassigned` |
| `pull_request_comment` | `created`, `deleted`, `edited` |
| `pull_request_label` | `label_cleared`, `label_updated` |
| `pull_request_milestone` | `demilestoned`, `milestoned` |
| `pull_request_review_approved` | `reviewed` |
| `pull_request_review_comment` | `reviewed` |
| `pull_request_review_rejected` | `reviewed` |
| `pull_request_review_request` | `review_request_removed`, `review_requested` |
| `pull_request_sync` | `synchronized` |
| `push` | No action field |
| `release` | `deleted`, `published`, `updated` |
| `repository` | `created`, `deleted`, `renamed` |
| `status` | No action field |
| `wiki` | `created`, `deleted`, `edited` |
| `workflow_job` | `completed`, `in_progress`, `queued`, `waiting` |
| `workflow_run` | `completed`, `in_progress`, `requested` |

See the [live test runbook](../tools/live/README.md) to reproduce the checks.
