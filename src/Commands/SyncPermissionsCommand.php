<?php

declare(strict_types=1);

namespace ElPandaPe\FilamentPermission\Commands;

use ElPandaPe\FilamentPermission\Authorization\PrivilegedRole;
use ElPandaPe\FilamentPermission\Catalog\PermissionCatalog;
use ElPandaPe\FilamentPermission\Contracts\DiscoveryNotFound;
use ElPandaPe\FilamentPermission\Contracts\LocatesDiscovery;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Guard;
use Spatie\Permission\PermissionRegistrar;
use Symfony\Component\Console\Attribute\AsCommand;

#[AsCommand(name: 'filament-permission:sync', description: 'Syncs the declared permissions with the database')]
final class SyncPermissionsCommand extends Command
{
    protected $signature = 'filament-permission:sync
        {--prune : Deletes the permissions no entity declares anymore}
        {--check : Writes nothing; exits with 1 if the database has diverged}
        {--panel= : Syncs the panel with this id; the default panel, by default}';

    public function handle(LocatesDiscovery $locator, PermissionRegistrar $registrar): int
    {
        /** @var ?string $identifier */
        $identifier = $this->option('panel');

        try {
            $discovery = $locator->locate($identifier);
        } catch (DiscoveryNotFound $discoveryNotFound) {
            $this->components->error(sprintf('No panel is registered with the id [%s].', $discoveryNotFound->identifier));

            return self::FAILURE;
        }

        $catalog = new PermissionCatalog;
        $discovery->discover($catalog);

        /** @var class-string<\Spatie\Permission\Contracts\Permission> $permissionModel */
        $permissionModel = $registrar->getPermissionClass();

        $table = $this->permissionsTable($permissionModel);
        $guard = Guard::getDefaultName($permissionModel);

        $declared = $catalog->names();

        /** @var array<int, string> $stored */
        $stored = DB::table($table)
            ->where('guard_name', $guard)
            ->pluck('name')
            ->all();

        /** @var array<int, string> $missing */
        $missing = array_values(array_diff($declared, $stored));

        /** @var array<int, string> $orphans */
        $orphans = array_values(array_diff($stored, $declared));

        if ($this->option('check')) {
            return $this->report($missing, $orphans) === 0 ? self::SUCCESS : self::FAILURE;
        }

        $this->createMissing($missing, $guard, $table);
        $this->handleOrphans($orphans, $guard, $table);

        PrivilegedRole::sync($registrar);

        $registrar->forgetCachedPermissions();

        return self::SUCCESS;
    }

    /**
     * @param  array<int, string>  $missing
     * @param  array<int, string>  $orphans
     */
    private function report(array $missing, array $orphans): int
    {
        foreach ($missing as $name) {
            $this->components->warn(sprintf('Missing permission [%s].', $name));
        }

        foreach ($orphans as $name) {
            $this->components->warn(sprintf('Orphaned permission [%s].', $name));
        }

        return count($missing) + count($orphans);
    }

    /** @param  array<int, string>  $missing */
    private function createMissing(array $missing, string $guard, string $table): void
    {
        if ($missing === []) {
            $this->components->info('No new permissions to create.');

            return;
        }

        $now = now();

        DB::table($table)->insert(array_map(
            fn (string $name): array => [
                'name' => $name,
                'guard_name' => $guard,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            $missing,
        ));

        $this->components->info(sprintf('Created %d permissions.', count($missing)));
    }

    /** @param  array<int, string>  $orphans */
    private function handleOrphans(array $orphans, string $guard, string $table): void
    {
        if ($orphans === []) {
            return;
        }

        if (! $this->option('prune')) {
            foreach ($orphans as $name) {
                $this->components->warn(sprintf('Orphaned permission [%s]. Use --prune to delete it.', $name));
            }

            return;
        }

        DB::table($table)
            ->where('guard_name', $guard)
            ->whereIn('name', $orphans)
            ->delete();

        $this->components->info(sprintf('Deleted %d orphaned permissions.', count($orphans)));
    }

    /** @param  class-string<\Spatie\Permission\Contracts\Permission>  $permissionModel */
    private function permissionsTable(string $permissionModel): string
    {
        return (new $permissionModel)->getTable();
    }
}
