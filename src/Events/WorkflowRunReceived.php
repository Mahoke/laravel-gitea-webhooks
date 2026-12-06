<?php

declare(strict_types=1);

namespace Mahoke\GiteaWebhooks\Events;

use Mahoke\GiteaWebhooks\Payloads\WireShapes;

/**
 * @phpstan-import-type WorkflowRunPayloadData from WireShapes
 *
 * @extends WebhookReceived<WorkflowRunPayloadData>
 */
final readonly class WorkflowRunReceived extends WebhookReceived {}
