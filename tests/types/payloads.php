<?php

declare(strict_types=1);

namespace Mahoke\GiteaWebhooks\Tests\Types;

use Mahoke\GiteaWebhooks\Events\PushReceived;
use Mahoke\GiteaWebhooks\Events\WorkflowJobReceived;

use function PHPStan\Testing\assertType;

function pushListener(PushReceived $event): void
{
    $push = $event->typedPayload();
    $repository = $push->repository();
    if ($repository !== null) {
        ['owner' => $owner, 'parent' => $parent, 'permissions' => $permissions] =
            $repository + ['parent' => null, 'permissions' => null];
        assertType('int|null', $owner['id'] ?? null);
        assertType('string|null', $parent['full_name'] ?? null);
        assertType('bool|null', $permissions['push'] ?? null);
    }
    assertType('string|null', $push->toArray()['sender']['username'] ?? null);
    foreach ($push->commits() ?? [] as $commit) {
        if ($commit !== null) {
            assertType('list<string>|null', $commit['added']);
            assertType('string|null', $commit['author']['username'] ?? null);
        }
    }
}

function jobListener(WorkflowJobReceived $event): void
{
    $job = $event->typedPayload()->workflowJob();
    assertType('string|null', $job['conclusion'] ?? null);
    assertType('int|null', $job['steps'][0]['number'] ?? null);
}
