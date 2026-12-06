<?php

declare(strict_types=1);

namespace Mahoke\GiteaWebhooks;

use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

final class GiteaRequest
{
    public static function signedBody(Request $request): string
    {
        // Gitea v28.4.0 signs the JSON inside the transport envelope.
        if ($request->isMethod('GET')) {
            return self::unwrap($request->server->getString('QUERY_STRING'));
        }

        return match ($request->getContentTypeFormat()) {
            'json' => $request->getContent(),
            'form' => self::unwrap($request->getContent()),
            default => throw new HttpException(415, 'Use a native Gitea webhook transport.'),
        };
    }

    private static function unwrap(string $encoded): string
    {
        // Avoid Laravel's input trimming and empty string conversion when verifying.
        parse_str($encoded, $fields);
        $payload = $fields['payload'] ?? null;
        if (! is_string($payload)) {
            throw new HttpException(400, 'Missing JSON payload.');
        }

        return $payload;
    }

    /** @return array<array-key, mixed> */
    public static function payload(string $json): array
    {
        if (! \str_starts_with(ltrim($json), '{')) {
            throw new HttpException(400, 'Expected a JSON object.');
        }

        $payload = json_decode($json, true, flags: JSON_BIGINT_AS_STRING);
        if (! is_array($payload)) {
            throw new HttpException(400, 'Invalid JSON payload.');
        }

        return $payload;
    }

    public static function requiredHeader(Request $request, string $name): string
    {
        $value = (string) $request->headers->get($name);
        if (\preg_match('/\A[a-zA-Z0-9_-]{1,100}\z/', $value) !== 1) {
            throw new HttpException(400, 'Invalid '.$name.'.');
        }

        return $value;
    }
}
