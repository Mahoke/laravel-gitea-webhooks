<?php

declare(strict_types=1);

namespace Mahoke\GiteaWebhooks\Events;

use Mahoke\GiteaWebhooks\Payloads\WireShapes;

/**
 * @phpstan-import-type RepositoryPayloadData from WireShapes
 *
 * @extends WebhookReceived<RepositoryPayloadData>
 */
final readonly class RepositoryReceived extends WebhookReceived {}
