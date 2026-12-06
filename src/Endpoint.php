<?php

declare(strict_types=1);

namespace Mahoke\GiteaWebhooks;

use Spatie\WebhookClient\WebhookConfig;

final readonly class Endpoint
{
    /** @param array<string, mixed> $settings */
    private function __construct(private string $name, private array $settings) {}

    public static function named(string $name): self
    {
        $endpoint = config('gitea-webhooks.endpoints.'.$name);
        abort_unless(is_array($endpoint), 404);

        /** @var array<string, mixed> $settings */
        $settings = array_replace(config()->array('gitea-webhooks.defaults'), $endpoint);

        return new self($name, $settings);
    }

    public function webhookConfig(): WebhookConfig
    {
        return new WebhookConfig(array_replace($this->settings, [
            'name' => $this->name,
            'store_attachments' => false,
        ]));
    }

    public function resolver(): EventResolver
    {
        /** @var class-string<EventResolver> $class */
        $class = $this->settings['event_resolver'];

        return app($class);
    }
}
