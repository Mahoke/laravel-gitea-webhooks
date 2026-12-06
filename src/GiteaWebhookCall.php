<?php

declare(strict_types=1);

namespace Mahoke\GiteaWebhooks;

use Illuminate\Http\Request;
use Spatie\WebhookClient\Models\WebhookCall;
use Spatie\WebhookClient\WebhookConfig;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * @template TPayload of array = array<array-key, mixed>
 *
 * @phpstan-consistent-constructor
 *
 * @property string $delivery_id
 * @property string $event_name
 * @property string $event_type
 * @property string|null $action
 * @property string $signed_body
 * @property TPayload $payload
 */
class GiteaWebhookCall extends WebhookCall
{
    protected $table = 'gitea_webhook_calls';

    public static function storeWebhook(WebhookConfig $config, Request $request): WebhookCall
    {
        $body = GiteaRequest::signedBody($request);
        $payload = GiteaRequest::payload($body);
        $event = GiteaRequest::requiredHeader($request, 'X-Gitea-Event');
        $type = $request->headers->has('X-Gitea-Event-Type')
            ? GiteaRequest::requiredHeader($request, 'X-Gitea-Event-Type')
            : $event;

        $call = (new static)->newQueryWithoutScopes()->firstOrCreate([
            'name' => $config->name,
            'delivery_id' => GiteaRequest::requiredHeader($request, 'X-Gitea-Delivery'),
        ], [
            'url' => $request->url(),
            'event_name' => $event,
            'event_type' => $type,
            'action' => self::action($payload),
            'headers' => static::headersToStore($config, $request),
            'payload' => $payload,
            'signed_body' => $body,
        ]);

        if ([$call->signed_body, $call->event_name, $call->event_type] !== [$body, $event, $type]) {
            throw new HttpException(409, 'Delivery ID already used.');
        }

        return $call;
    }

    /** @param array<array-key, mixed> $payload */
    private static function action(array $payload): ?string
    {
        $action = $payload['action'] ?? null;

        return is_string($action) ? $action : null;
    }
}
