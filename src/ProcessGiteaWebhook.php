<?php

declare(strict_types=1);

namespace Mahoke\GiteaWebhooks;

use Illuminate\Contracts\Events\Dispatcher;
use Spatie\WebhookClient\Jobs\ProcessWebhookJob;

class ProcessGiteaWebhook extends ProcessWebhookJob
{
    public function handle(Dispatcher $events): void
    {
        $call = $this->webhookCall;

        $call->getConnection()->transaction(function () use ($call, $events): void {
            // Claim and complete in one transaction. A thrown listener rolls back the claim.
            $claimed = $call->newQueryWithoutScopes()->whereKey($call->getKey())->whereNull('processed_at')
                ->update(['processed_at' => now()]);

            if ($claimed === 1) {
                /** @var GiteaWebhookCall $call */
                $events->dispatch(Endpoint::named($call->name)->resolver()->resolve($call));
            }
        });
    }
}
