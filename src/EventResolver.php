<?php

declare(strict_types=1);

namespace Mahoke\GiteaWebhooks;

interface EventResolver
{
    public function resolve(GiteaWebhookCall $call): object;
}
