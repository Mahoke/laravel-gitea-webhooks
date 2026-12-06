<?php

declare(strict_types=1);

namespace Mahoke\GiteaWebhooks\Tests;

use Mahoke\GiteaWebhooks\GiteaEventResolver;
use Mahoke\GiteaWebhooks\GiteaWebhookCall;
use Mahoke\GiteaWebhooks\Payloads\Payload;
use Mahoke\GiteaWebhooks\Payloads\PushPayload;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use UnexpectedValueException;

final class TypedPayloadTest extends TestCase
{
    #[DataProvider('giteaPayloads')]
    public function test_typed_payload_matches_every_source_field(string $type, array $contract, array $wire): void
    {
        $delivery = new GiteaWebhookCall(['event_type' => $type, 'payload' => $wire]);
        $event = (new GiteaEventResolver)->resolve($delivery);
        $payload = $event->typedPayload();

        self::assertSame('Mahoke\\GiteaWebhooks\\Payloads\\'.$contract['struct'], $payload::class);
        self::assertSame($wire, $payload->toArray());

        foreach (array_keys($contract['fields']) as $field) {
            $accessor = lcfirst(str_replace(' ', '', ucwords(str_replace('_', ' ', $field))));
            self::assertSame($wire[$field] ?? null, $payload->{$accessor}(), $field);
        }
    }

    public static function giteaPayloads(): iterable
    {
        $manifest = json_decode(file_get_contents(__DIR__.'/fixtures/gitea-v28.4.0.json'), true, flags: JSON_THROW_ON_ERROR);
        $fixtures = json_decode(file_get_contents(__DIR__.'/fixtures/payloads.json'), true, flags: JSON_THROW_ON_ERROR);

        foreach ($manifest['events'] as $type => $contract) {
            $wire = $fixtures[$contract['struct']];
            foreach ($contract['fields'] as $name => $field) {
                if (! array_key_exists($name, $wire) && ! $field['omittable']) {
                    $wire[$name] = match ($field['go_type']) {
                        'int', 'int64' => 42,
                        'bool' => false,
                        default => str_starts_with($field['go_type'], '*') ? null : 'fixture',
                    };
                }
            }

            yield $type => [$type, $contract, $wire + ['future_field' => ['retained' => true]]];
        }
    }

    public function test_unknown_event_preserves_its_data(): void
    {
        $wire = ['new' => ['event' => true]];
        $call = new GiteaWebhookCall(['event_type' => 'unknown', 'payload' => $wire]);

        $payload = (new GiteaEventResolver)->resolve($call)->typedPayload();

        self::assertSame(Payload::class, $payload::class);
        self::assertSame($wire, $payload->toArray());
    }

    public function test_nil_commit_slice_and_null_entries_follow_go_types(): void
    {
        self::assertNull((new PushPayload(['commits' => null]))->commits());
        self::assertSame([], (new PushPayload(['commits' => []]))->commits());
        self::assertSame([null, ['id' => 'abc']], (new PushPayload(['commits' => [null, ['id' => 'abc']]]))->commits());
    }

    #[DataProvider('malformedPayloads')]
    public function test_malformed_known_fields_fail_when_read(array $wire, string $method, string $message): void
    {
        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessage($message);

        (new PushPayload($wire))->{$method}();
    }

    public static function malformedPayloads(): iterable
    {
        yield 'missing required ref' => [[], 'ref', 'ref must be of type string'];
        yield 'invalid optional head commit' => [['head_commit' => 'abc'], 'headCommit', 'head_commit must be of type array'];
        yield 'non-list commits' => [['commits' => ['first' => []]], 'commits', 'commits must be a list'];
        yield 'non-object commit' => [['commits' => ['abc']], 'commits', 'commits must contain objects or null'];
    }
}
