<?php

declare(strict_types=1);

namespace Mahoke\GiteaWebhooks\Events;

use Mahoke\GiteaWebhooks\Payloads\WireShapes;

/**
 * @phpstan-import-type ReleasePayloadData from WireShapes
 *
 * @extends WebhookReceived<ReleasePayloadData>
 */
final readonly class ReleaseReceived extends WebhookReceived {}
