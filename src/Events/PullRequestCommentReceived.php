<?php

declare(strict_types=1);

namespace Mahoke\GiteaWebhooks\Events;

use Mahoke\GiteaWebhooks\Payloads\WireShapes;

/**
 * @phpstan-import-type IssueCommentPayloadData from WireShapes
 *
 * @extends WebhookReceived<IssueCommentPayloadData>
 */
final readonly class PullRequestCommentReceived extends WebhookReceived {}
