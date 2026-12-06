<?php

declare(strict_types=1);

namespace Mahoke\GiteaWebhooks\Events;

use Mahoke\GiteaWebhooks\Payloads\WireShapes;

/**
 * @phpstan-import-type DeletePayloadData from WireShapes
 *
 * @extends WebhookReceived<DeletePayloadData>
 */
final readonly class DeleteReceived extends WebhookReceived {}
