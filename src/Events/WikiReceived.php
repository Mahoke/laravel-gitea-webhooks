<?php

declare(strict_types=1);

namespace Mahoke\GiteaWebhooks\Events;

use Mahoke\GiteaWebhooks\Payloads\WireShapes;

/**
 * @phpstan-import-type WikiPayloadData from WireShapes
 *
 * @extends WebhookReceived<WikiPayloadData>
 */
final readonly class WikiReceived extends WebhookReceived {}
