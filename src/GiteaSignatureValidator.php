<?php

declare(strict_types=1);

namespace Mahoke\GiteaWebhooks;

use Illuminate\Http\Request;
use Spatie\WebhookClient\SignatureValidator\SignatureValidator;
use Spatie\WebhookClient\WebhookConfig;

class GiteaSignatureValidator implements SignatureValidator
{
    public function isValid(Request $request, WebhookConfig $config): bool
    {
        $signature = (string) $request->headers->get($config->signatureHeaderName);

        if ($config->signingSecret === '') {
            return false;
        }

        return hash_equals(hash_hmac('sha256', GiteaRequest::signedBody($request), $config->signingSecret), $signature);
    }
}
