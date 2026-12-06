<?php

declare(strict_types=1);

namespace Mahoke\GiteaWebhooks\Events;

use Mahoke\GiteaWebhooks\Payloads\WireShapes;

/**
 * @phpstan-import-type ForkPayloadData from WireShapes
 *
 * @extends WebhookReceived<ForkPayloadData>
 */
final readonly class ForkReceived extends WebhookReceived {}
