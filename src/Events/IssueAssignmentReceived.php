<?php

declare(strict_types=1);

namespace Mahoke\GiteaWebhooks\Events;

use Mahoke\GiteaWebhooks\Payloads\WireShapes;

/**
 * @phpstan-import-type IssuePayloadData from WireShapes
 *
 * @extends WebhookReceived<IssuePayloadData>
 */
final readonly class IssueAssignmentReceived extends WebhookReceived {}
