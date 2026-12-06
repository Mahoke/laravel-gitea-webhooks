<?php

declare(strict_types=1);

namespace Mahoke\GiteaWebhooks\Tests;

use Mahoke\GiteaWebhooks\GiteaEventResolver;
use Mahoke\GiteaWebhooks\GiteaWebhookCall;
use Mahoke\GiteaWebhooks\Payloads\Payload;
use Mahoke\GiteaWebhooks\Payloads\PushPayload;
use Mahoke\GiteaWebhooks\Payloads\WireShapes;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use stdClass;
use UnexpectedValueException;

final class TypedPayloadTest extends TestCase
{
    #[DataProvider('giteaPayloads')]
    public function test_typed_payload_matches_every_source_field(string $type, array $contract, stdClass $object): void
    {
        $json = json_encode($object, JSON_THROW_ON_ERROR);
        $wire = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
        $delivery = new GiteaWebhookCall(['event_type' => $type, 'payload' => $wire, 'signed_body' => $json]);
        $event = (new GiteaEventResolver)->resolve($delivery);
        $payload = $event->typedPayload();

        self::assertSame('Mahoke\\GiteaWebhooks\\Payloads\\'.$contract['struct'], $payload::class);
        self::assertSame($wire, $payload->toArray());
        self::assertSame($wire, $event->payload());

        foreach (array_keys($contract['fields']) as $field) {
            $accessor = lcfirst(str_replace(' ', '', ucwords(str_replace('_', ' ', $field))));
            self::assertSame($wire[$field] ?? null, $payload->{$accessor}(), $field);
        }
    }

    public static function giteaPayloads(): iterable
    {
        $manifest = json_decode(file_get_contents(__DIR__.'/fixtures/gitea-v28.4.0.json'), true, flags: JSON_THROW_ON_ERROR);
        foreach ($manifest['events'] as $type => $contract) {
            foreach ([true, false] as $populated) {
                $wire = self::sampleObject($contract['struct'], $populated);
                $wire->future_field = (object) ['retained' => true];
                yield $type.' '.($populated ? 'populated' : 'minimal') => [$type, $contract, $wire];
            }
        }
    }

    public function test_unknown_event_preserves_its_data(): void
    {
        $json = '{"new":{"0":{},"list":[[],null,1.25]}}';
        $call = new GiteaWebhookCall(['event_type' => 'unknown', 'signed_body' => $json]);
        $payload = (new GiteaEventResolver)->resolve($call)->typedPayload();
        self::assertSame(Payload::class, $payload::class);
        self::assertSame($json, $payload->signedBody);
    }

    public function test_commit_shape_preserves_nullable_entries_and_typed_nested_values(): void
    {
        $wire = self::sampleObject('PushPayload', false);
        $commit = self::sampleObject('PayloadCommit', false);
        $commit->author = (object) ['name' => 'Alice', 'email' => 'a@example.test', 'username' => 'alice'];
        $commit->added = [];
        $wire->commits = [null, $commit];
        $payload = PushPayload::fromJson(json_encode($wire, JSON_THROW_ON_ERROR));

        self::assertNull($payload->commits()[0]);
        self::assertSame('alice', $payload->commits()[1]['author']['username']);
        self::assertSame([], $payload->commits()[1]['added']);
        self::assertNull($payload->commits()[1]['removed']);
    }

    public function test_non_object_json_cannot_be_a_payload(): void
    {
        $this->expectException(UnexpectedValueException::class);
        Payload::fromJson('[]');
    }

    #[DataProvider('malformedPayloads')]
    public function test_malformed_known_fields_report_the_path(callable $change, string $message): void
    {
        $wire = self::sampleObject('PushPayload', true);
        $change($wire);

        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessage($message);
        PushPayload::fromJson(json_encode($wire, JSON_THROW_ON_ERROR));
    }

    public static function malformedPayloads(): iterable
    {
        yield 'missing nested key' => [static function ($wire) {
            unset($wire->commits[0]->id);
        }, 'Missing PushPayload.commits[0].id'];
        yield 'integer expected' => [static fn ($wire) => $wire->repository->owner->id = '1', 'Expected int at PushPayload.repository.owner.id'];
        yield 'list expected' => [static fn ($wire) => $wire->commits = (object) ['0' => null], 'Expected a list at PushPayload.commits'];
        yield 'object expected' => [static fn ($wire) => $wire->sender = [], 'Expected an object at PushPayload.sender'];
        yield 'typed map value' => [static fn ($wire) => $wire->repository->repo_transfer->teams[0]->units_map = (object) ['repo.code' => 42], 'Expected string at PushPayload.repository.repo_transfer.teams[0].units_map.repo.code'];
    }

    private static function sampleObject(string $type, bool $populated, bool $parent = false): stdClass
    {
        $object = new stdClass;
        foreach (WireShapes::FIELDS[$type] as $field => $fieldType) {
            $name = rtrim($field, '?');
            if ($field !== $name && (! $populated || ($parent && $name === 'parent'))) {
                continue;
            }

            $object->{$name} = self::sampleValue($fieldType, $populated, $name === 'parent');
        }

        return $object;
    }

    private static function sampleValue(string $type, bool $populated, bool $parent = false): mixed
    {
        if (str_starts_with($type, '?')) {
            return $populated ? self::sampleValue(substr($type, 1), true, $parent) : null;
        }
        if (str_starts_with($type, '[]')) {
            return [self::sampleValue(substr($type, 2), $populated)];
        }

        return match ($type) {
            'map' => (object) ['repo.code' => 'write'],
            'string' => 'fixture',
            'int' => 42,
            'bool' => true,
            default => self::sampleObject($type, $populated, $parent),
        };
    }
}
