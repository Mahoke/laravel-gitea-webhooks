<?php

declare(strict_types=1);

namespace Mahoke\GiteaWebhooks\Tests;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Application;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mahoke\GiteaWebhooks\GiteaWebhookServiceProvider;
use Orchestra\Testbench\TestCase;

final class MigrationPublishingTest extends TestCase
{
    private const string LEGACY = '2026_12_06_000000_create_gitea_webhook_calls';

    private string $databasePath;

    private string $time = '2040-01-02 03:04:05';

    protected function getPackageProviders($app): array
    {
        return [GiteaWebhookServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        /** @var Application $app */
        $this->databasePath ??= sys_get_temp_dir().DIRECTORY_SEPARATOR.'gitea-publish-'.bin2hex(random_bytes(8));
        $files = new Filesystem;
        $files->ensureDirectoryExists($this->databasePath.'/migrations');
        $database = $this->databasePath.'/test.sqlite';
        if (! $files->exists($database)) {
            $files->put($database, '');
        }

        $app->useDatabasePath($this->databasePath);
        $app['config']->set('database.default', 'sqlite');
        $app['config']->set('database.connections.sqlite', ['driver' => 'sqlite', 'database' => $database]);
        Carbon::setTestNow($this->time);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        DB::disconnect();
        parent::tearDown();
        (new Filesystem)->deleteDirectory($this->databasePath);
    }

    public function test_publishes_to_today_and_reuses_the_filename_even_on_a_later_date(): void
    {
        $migration = '2040_01_02_030405_create_gitea_webhook_calls';
        $this->artisan('vendor:publish', ['--tag' => 'gitea-webhooks-migrations'])->assertSuccessful();
        $migrationPath = $this->databasePath.'/migrations/'.$migration.'.php';
        self::assertFileEquals(__DIR__.'/../database/migrations/create_gitea_webhook_calls.php.stub', $migrationPath);

        $this->time = '2041-02-03 04:05:06';
        $this->refreshApplication();
        $this->artisan('vendor:publish', ['--tag' => 'gitea-webhooks-migrations', '--force' => true])->assertSuccessful();
        self::assertSame([$migrationPath], glob($this->databasePath.'/migrations/*.php'));

        $this->artisan('migrate')->assertSuccessful();
        self::assertTrue(Schema::hasTable('gitea_webhook_calls'));
        self::assertSame([$migration], DB::table('migrations')->pluck('migration')->all());

        $this->artisan('migrate:rollback')->assertSuccessful();
        self::assertFalse(Schema::hasTable('gitea_webhook_calls'));
    }

    public function test_bundled_migration_can_still_be_rolled_back_without_publishing(): void
    {
        $this->artisan('migrate')->assertSuccessful();
        self::assertTrue(Schema::hasTable('gitea_webhook_calls'));

        $this->artisan('migrate:rollback')->assertSuccessful();
        self::assertFalse(Schema::hasTable('gitea_webhook_calls'));
    }

    public function test_already_migrated_app_keeps_its_table_if_the_copy_is_applied_and_rolled_back(): void
    {
        $this->artisan('migrate')->assertSuccessful();
        self::assertSame([self::LEGACY], DB::table('migrations')->pluck('migration')->all());

        $this->artisan('vendor:publish', ['--tag' => 'gitea-webhooks-migrations'])->assertSuccessful();
        $this->refreshApplication();
        $this->artisan('migrate')->assertSuccessful();
        $this->artisan('migrate:rollback')->assertSuccessful();

        self::assertTrue(Schema::hasTable('gitea_webhook_calls'));
        self::assertSame([self::LEGACY], DB::table('migrations')->pluck('migration')->all());
    }
}
