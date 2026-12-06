<?php

declare(strict_types=1);

namespace Mahoke\GiteaWebhooks\Tests;

use Mahoke\GiteaWebhooks\GiteaEventResolver;
use Mahoke\GiteaWebhooks\GiteaWebhookCall;
use Mahoke\GiteaWebhooks\Payloads\JsonList;
use Mahoke\GiteaWebhooks\Payloads\JsonObject;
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
        $json = json_encode($wire, JSON_THROW_ON_ERROR);
        $delivery = new GiteaWebhookCall(['event_type' => $type, 'payload' => $wire, 'signed_body' => $json]);
        $event = (new GiteaEventResolver)->resolve($delivery);
        $payload = $event->typedPayload();

        self::assertSame('Mahoke\\GiteaWebhooks\\Payloads\\'.$contract['struct'], $payload::class);
        self::assertSame($json, json_encode($payload->fields(), JSON_THROW_ON_ERROR));
        self::assertSame($wire, $event->payload());

        foreach (array_keys($contract['fields']) as $field) {
            $accessor = lcfirst(str_replace(' ', '', ucwords(str_replace('_', ' ', $field))));
            self::assertSame(
                json_encode($wire[$field] ?? null, JSON_THROW_ON_ERROR),
                json_encode($payload->{$accessor}(), JSON_THROW_ON_ERROR),
                $field,
            );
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
        $json = json_encode($wire, JSON_THROW_ON_ERROR);
        $call = new GiteaWebhookCall(['event_type' => 'unknown', 'payload' => $wire, 'signed_body' => $json]);

        $payload = (new GiteaEventResolver)->resolve($call)->typedPayload();

        self::assertSame(Payload::class, $payload::class);
        self::assertSame($json, json_encode($payload->fields(), JSON_THROW_ON_ERROR));
    }

    public function test_nil_commit_slice_and_null_entries_follow_go_types(): void
    {
        self::assertNull(PushPayload::fromJson('{"commits":null}')->commits());
        self::assertSame([], PushPayload::fromJson('{"commits":[]}')->commits());

        $commits = PushPayload::fromJson('{"commits":[null,{"id":"abc"}]}')->commits();
        self::assertNull($commits[0]);
        self::assertInstanceOf(JsonObject::class, $commits[1]);
        self::assertSame('abc', $commits[1]->get('id'));
    }

    public function test_nested_json_preserves_object_keys_list_boundaries_and_scalars(): void
    {
        $json = '{"0":{},"list":[[],{"active":true},42,1.25,false,"text",null]}';
        $fields = Payload::fromJson($json)->fields();
        $list = $fields->get('list');

        self::assertInstanceOf(JsonObject::class, $fields->get('0'));
        self::assertInstanceOf(JsonList::class, $list);
        self::assertInstanceOf(JsonList::class, $list->items[0]);
        self::assertSame(1.25, $list->items[3]);
        self::assertNull($fields->get('missing'));
        self::assertSame($json, json_encode($fields, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION));
    }

    public function test_non_object_json_cannot_be_a_payload(): void
    {
        $this->expectException(UnexpectedValueException::class);
        Payload::fromJson('[]');
    }

    #[DataProvider('malformedPayloads')]
    public function test_malformed_known_fields_fail_when_read(array $wire, string $method, string $message): void
    {
        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessage($message);

        $json = json_encode((object) $wire, JSON_THROW_ON_ERROR);
        PushPayload::fromJson($json)->{$method}();
    }

    public static function malformedPayloads(): iterable
    {
        yield 'missing required ref' => [[], 'ref', 'ref must be of type string'];
        yield 'invalid optional head commit' => [['head_commit' => 'abc'], 'headCommit', 'head_commit must be of type object'];
        yield 'float instead of integer' => [['total_commits' => 1.25], 'totalCommits', 'total_commits must be of type int'];
        yield 'list instead of object' => [['head_commit' => []], 'headCommit', 'head_commit must be of type object'];
        yield 'non-list commits' => [['commits' => ['first' => []]], 'commits', 'commits must be of type list'];
        yield 'non-object commit' => [['commits' => ['abc']], 'commits', 'commits must contain objects or null'];
    }
}
