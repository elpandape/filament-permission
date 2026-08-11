<?php

declare(strict_types=1);

namespace ElPandaPe\FilamentPermission\Tests;

use BladeUI\Heroicons\BladeHeroiconsServiceProvider;
use BladeUI\Icons\BladeIconsServiceProvider;
use ElPandaPe\FilamentPermission\FilamentPermissionServiceProvider;
use ElPandaPe\FilamentPermission\Tests\Fixtures\Models\Security\User;
use ElPandaPe\FilamentPermission\Tests\Fixtures\Providers\Filament\AdminPanelProvider;
use Filament\Actions\ActionsServiceProvider;
use Filament\FilamentServiceProvider;
use Filament\Forms\FormsServiceProvider;
use Filament\Infolists\InfolistsServiceProvider;
use Filament\Notifications\NotificationsServiceProvider;
use Filament\Pages\Dashboard;
use Filament\QueryBuilder\QueryBuilderServiceProvider;
use Filament\Schemas\SchemasServiceProvider;
use Filament\Support\SupportServiceProvider;
use Filament\Tables\TablesServiceProvider;
use Filament\Widgets\WidgetsServiceProvider;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Lang;
use Livewire\LivewireServiceProvider;
use Orchestra\Testbench\TestCase as ApplicationTestCase;
use Spatie\Permission\PermissionRegistrar;
use Spatie\Permission\PermissionServiceProvider;

abstract class TestCase extends ApplicationTestCase
{
    use RefreshDatabase;

    /** @var Application */
    protected $app;

    /** @var array<string, mixed>|null */
    private static ?array $packagedConfig = null;

    /** @var array<string, mixed>|null */
    private static ?array $packagedTranslations = null;

    private ?string $environment = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->environment = $this->app->environment();

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        config()->set('filament-permissions.labels', $this->packagedConfig()['labels']);

        Lang::addLines(Arr::dot(['roles' => $this->packagedTranslations()]), 'en', 'filament-permissions');

    }

    /**
     * Tests that exercise the production branch leave the environment switched. Testbench's
     * teardown then runs a migrate command, and `ConfirmableTrait` prompts for confirmation in
     * production against a mock `OutputStyle`, killing the test with `BadMethodCallException`.
     */
    protected function tearDown(): void
    {
        if ($this->environment !== null) {
            $environment = $this->environment;

            $this->app->detectEnvironment(static fn (): string => $environment);
        }

        parent::tearDown();
    }

    /**
     * Order matters: Filament must register before Livewire. `SupportServiceProvider` binds
     * `DataStore` with a non-shared `bind()` that overwrites Livewire's own instance, so every
     * `store($component)->set(...)` is lost and rendering dies on a null error bag.
     *
     * @param  Application  $app
     * @return array<int, class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [
            BladeHeroiconsServiceProvider::class,
            BladeIconsServiceProvider::class,
            FilamentPermissionServiceProvider::class,
            ActionsServiceProvider::class,
            FilamentServiceProvider::class,
            FormsServiceProvider::class,
            InfolistsServiceProvider::class,
            NotificationsServiceProvider::class,
            QueryBuilderServiceProvider::class,
            SchemasServiceProvider::class,
            SupportServiceProvider::class,
            TablesServiceProvider::class,
            WidgetsServiceProvider::class,
            LivewireServiceProvider::class,
            PermissionServiceProvider::class,
            AdminPanelProvider::class,
        ];
    }

    /** @param  Application  $app */
    protected function getEnvironmentSetUp($app): void
    {
        /** @var Repository $config */
        $config = $app['config'];

        $config->set('app.key', 'base64:AckfSECXIvnK5r28GVIWUAxmbBSjTsmF/0kOO7HH+Z8=');

        $config->set('app.locale', 'en');
        $config->set('app.fallback_locale', 'en');

        $config->set('cache.default', 'array');
        $config->set('session.driver', 'array');
        $config->set('queue.default', 'sync');

        $config->set('database.default', 'testing');
        $config->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ]);

        $config->set('auth.defaults.guard', 'web');
        $config->set('auth.guards.web', ['driver' => 'session', 'provider' => 'users']);
        $config->set('auth.providers.users', ['driver' => 'eloquent', 'model' => User::class]);

        $config->set('filament-permissions.discovery.exclude', [Dashboard::class]);

        // `app_path()` is deliberately left pointing at the testbench skeleton. Moving it with
        // `useAppPath()` makes `Application::getNamespace()` throw `Unable to detect application
        // namespace`, which the Blade compiler hits while resolving `<x-filament::…>` tags.
    }

    /**
     * Not `defineDatabaseMigrations()`: testbench calls that hook before it refreshes the
     * database, and with sqlite in memory the refresh brings up an empty one, dropping everything
     * created there. The symptom is a `no such table` halfway through the suite.
     */
    protected function defineDatabaseMigrationsAfterDatabaseRefreshed(): void
    {
        $this->loadLaravelMigrations();

        /** @var Migration $migration */
        $migration = require dirname(__DIR__).'/vendor/spatie/laravel-permission/database/migrations/create_permission_tables.php.stub';

        $migration->up(); // @phpstan-ignore method.notFound
    }

    /** @return array<string, mixed> */
    private function packagedConfig(): array
    {
        if (self::$packagedConfig !== null) {
            return self::$packagedConfig;
        }

        /** @var array<string, mixed> $config */
        $config = require __DIR__.'/../config/filament-permissions.php';

        return self::$packagedConfig = $config;
    }

    /** @return array<string, mixed> */
    private function packagedTranslations(): array
    {
        if (self::$packagedTranslations !== null) {
            return self::$packagedTranslations;
        }

        /** @var array<string, mixed> $translations */
        $translations = require __DIR__.'/../resources/lang/en/roles.php';

        return self::$packagedTranslations = $translations;
    }
}
