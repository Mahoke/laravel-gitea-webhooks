<?php

declare(strict_types=1);

namespace Mahoke\GiteaWebhooks\Events;

use Mahoke\GiteaWebhooks\Payloads\WireShapes;

/**
 * @phpstan-import-type CreatePayloadData from WireShapes
 *
 * @extends WebhookReceived<CreatePayloadData>
 */
final readonly class CreateReceived extends WebhookReceived {}
