<?php

declare(strict_types=1);

namespace Mahoke\GiteaWebhooks\Tests;

use Mahoke\GiteaWebhooks\GiteaWebhookServiceProvider;
use Orchestra\Testbench\TestCase;

final class DefaultRouteTest extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [GiteaWebhookServiceProvider::class];
    }

    public function test_get_requires_opt_in(): void
    {
        $this->getJson('/webhooks/gitea/default')->assertMethodNotAllowed();
        $this->postJson('/webhooks/gitea/default')->assertUnauthorized();
    }
}
