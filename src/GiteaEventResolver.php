<?php

declare(strict_types=1);

namespace Mahoke\GiteaWebhooks;

class GiteaEventResolver implements EventResolver
{
    /** @var array<string, class-string<Events\WebhookReceived>> */
    public const array TYPES = [
        'create' => Events\CreateReceived::class,
        'delete' => Events\DeleteReceived::class,
        'fork' => Events\ForkReceived::class,
        'push' => Events\PushReceived::class,
        'issues' => Events\IssueReceived::class,
        'issue_assign' => Events\IssueAssignmentReceived::class,
        'issue_label' => Events\IssueLabelReceived::class,
        'issue_milestone' => Events\IssueMilestoneReceived::class,
        'issue_comment' => Events\IssueCommentReceived::class,
        'pull_request' => Events\PullRequestReceived::class,
        'pull_request_assign' => Events\PullRequestAssignmentReceived::class,
        'pull_request_label' => Events\PullRequestLabelReceived::class,
        'pull_request_milestone' => Events\PullRequestMilestoneReceived::class,
        'pull_request_comment' => Events\PullRequestCommentReceived::class,
        'pull_request_review_approved' => Events\PullRequestReviewApprovedReceived::class,
        'pull_request_review_rejected' => Events\PullRequestReviewRejectedReceived::class,
        'pull_request_review_comment' => Events\PullRequestReviewCommentReceived::class,
        'pull_request_sync' => Events\PullRequestSyncReceived::class,
        'pull_request_review_request' => Events\PullRequestReviewRequestReceived::class,
        'wiki' => Events\WikiReceived::class,
        'repository' => Events\RepositoryReceived::class,
        'release' => Events\ReleaseReceived::class,
        'package' => Events\PackageReceived::class,
        'status' => Events\CommitStatusReceived::class,
        'workflow_run' => Events\WorkflowRunReceived::class,
        'workflow_job' => Events\WorkflowJobReceived::class,
    ];

    public function resolve(GiteaWebhookCall $call): Events\WebhookReceived
    {
        $class = self::TYPES[$call->event_type] ?? Events\UnknownWebhookReceived::class;

        return new $class($call);
    }
}
