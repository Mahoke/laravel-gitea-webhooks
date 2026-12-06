<?php

declare(strict_types=1);

namespace Mahoke\GiteaWebhooks\Events;

use Mahoke\GiteaWebhooks\Payloads\WireShapes;

/**
 * @phpstan-import-type CommitStatusPayloadData from WireShapes
 *
 * @extends WebhookReceived<CommitStatusPayloadData>
 */
final readonly class CommitStatusReceived extends WebhookReceived {}
