<?php

declare(strict_types=1);

namespace Mahoke\GiteaWebhooks;

use Illuminate\Http\Request;
use Spatie\WebhookClient\Exceptions\InvalidWebhookSignature;
use Spatie\WebhookClient\WebhookProcessor;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

final class ReceiveGiteaWebhook
{
    public function __invoke(Request $request, string $endpoint): Response
    {
        $config = Endpoint::named($endpoint)->webhookConfig();

        try {
            return (new WebhookProcessor($request, $config))->process();
        } catch (InvalidWebhookSignature) {
            return new JsonResponse(['message' => 'Invalid webhook signature.'], 401);
        }
    }
}
