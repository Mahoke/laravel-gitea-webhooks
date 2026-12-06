<?php

declare(strict_types=1);

namespace Mahoke\GiteaWebhooks;

use Illuminate\Console\Command;
use Illuminate\Contracts\Bus\Dispatcher;
use Spatie\WebhookClient\Jobs\ProcessWebhookJob;

final class ReplayGiteaWebhook extends Command
{
    protected $signature = 'gitea-webhooks:replay {endpoint} {delivery} {--force : Reprocess a completed delivery}';

    protected $description = 'Queue a stored Gitea webhook delivery again';

    public function handle(Dispatcher $bus): int
    {
        $endpoint = (string) $this->input->getArgument('endpoint');
        $config = Endpoint::named($endpoint)->webhookConfig();

        /** @var class-string<GiteaWebhookCall> $model */
        $model = $config->webhookModel;
        $call = (new $model)->newQueryWithoutScopes()->where('name', $config->name)
            ->where('delivery_id', $this->argument('delivery'))->first();

        if ($call === null) {
            $this->error('Delivery not found.');

            return self::FAILURE;
        }

        if ($this->option('force')) {
            $call->update(['processed_at' => null]);
        }

        /** @var class-string<ProcessWebhookJob> $job */
        $job = $config->processWebhookJobClass;
        $bus->dispatch(new $job($call));
        $this->info('Delivery queued.');

        return self::SUCCESS;
    }
}
