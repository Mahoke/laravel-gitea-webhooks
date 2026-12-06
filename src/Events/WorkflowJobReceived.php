<?php

declare(strict_types=1);

namespace Mahoke\GiteaWebhooks\Events;

use Mahoke\GiteaWebhooks\Payloads\WireShapes;

/**
 * @phpstan-import-type WorkflowJobPayloadData from WireShapes
 *
 * @extends WebhookReceived<WorkflowJobPayloadData>
 */
final readonly class WorkflowJobReceived extends WebhookReceived {}
