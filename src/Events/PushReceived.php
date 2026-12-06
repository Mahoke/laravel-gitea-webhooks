<?php

declare(strict_types=1);

namespace Mahoke\GiteaWebhooks\Events;

use Mahoke\GiteaWebhooks\Payloads\WireShapes;

/**
 * @phpstan-import-type PushPayloadData from WireShapes
 *
 * @extends WebhookReceived<PushPayloadData>
 */
final readonly class PushReceived extends WebhookReceived {}
