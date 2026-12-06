<?php

declare(strict_types=1);

namespace Mahoke\GiteaWebhooks\Events;

use Mahoke\GiteaWebhooks\Payloads\WireShapes;

/**
 * @phpstan-import-type PullRequestPayloadData from WireShapes
 *
 * @extends WebhookReceived<PullRequestPayloadData>
 */
final readonly class PullRequestReviewApprovedReceived extends WebhookReceived {}
