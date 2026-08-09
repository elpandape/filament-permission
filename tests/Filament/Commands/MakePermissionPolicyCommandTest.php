<?php

declare(strict_types=1);

use ElPandaPe\FilamentPermission\Tests\Fixtures\Filament\Resources\Security\Users\UserResource;
use ElPandaPe\FilamentPermission\Tests\TestCase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;

pest()->extend(TestCase::class);

afterEach(function (): void {
    File::delete(app_path('Policies/Tests/Fixtures/Models/Security/UserPolicy.php'));
});

test('it writes a thin policy that mirrors the model namespace', function (): void {
    expect(Artisan::call('make:permission-policy', ['resource' => UserResource::class]))->toBe(0)
        ->and(File::exists(app_path('Policies/Tests/Fixtures/Models/Security/UserPolicy.php')))->toBeTrue();

    $contents = File::get(app_path('Policies/Tests/Fixtures/Models/Security/UserPolicy.php'));

    expect($contents)
        ->toContain('namespace App\Policies\Tests\Fixtures\Models\Security;')
        ->toContain('extends ResourcePolicy')
        ->toContain("new Entity('security/users'")
        ->toContain('declare(strict_types=1);');
});

test('it refuses to overwrite an existing policy', function (): void {
    Artisan::call('make:permission-policy', ['resource' => UserResource::class]);
    File::append(app_path('Policies/Tests/Fixtures/Models/Security/UserPolicy.php'), '// mio');

    expect(Artisan::call('make:permission-policy', ['resource' => UserResource::class]))->toBe(1)
        ->and(File::get(app_path('Policies/Tests/Fixtures/Models/Security/UserPolicy.php')))->toContain('// mio');
});

test('force overwrites it and says so', function (): void {
    Artisan::call('make:permission-policy', ['resource' => UserResource::class]);
    File::append(app_path('Policies/Tests/Fixtures/Models/Security/UserPolicy.php'), '// mio');

    expect(Artisan::call('make:permission-policy', ['resource' => UserResource::class, '--force' => true]))->toBe(0)
        ->and(File::get(app_path('Policies/Tests/Fixtures/Models/Security/UserPolicy.php')))->not->toContain('// mio');
});

test('an unknown resource fails loudly', function (): void {
    expect(Artisan::call('make:permission-policy', ['resource' => 'App\Nope']))->toBe(1);
});
