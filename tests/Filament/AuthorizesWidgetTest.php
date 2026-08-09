<?php

declare(strict_types=1);

use ElPandaPe\FilamentPermission\Filament\AuthorizesWidget;
use ElPandaPe\FilamentPermission\Tests\Fixtures\Models\Security\User;
use ElPandaPe\FilamentPermission\Tests\TestCase;
use Spatie\Permission\Models\Permission;

use function Pest\Laravel\actingAs;

pest()->extend(TestCase::class);

test('it denies when nobody is authenticated', function (): void {
    $widget = new class extends Filament\Widgets\Widget
    {
        use AuthorizesWidget;
    };

    expect($widget::canView())->toBeFalse();
});

test('it grants to a user holding the widget permission', function (): void {
    $widget = new class extends Filament\Widgets\Widget
    {
        use AuthorizesWidget;
    };

    $name = Illuminate\Support\Str::of(class_basename($widget::class))->kebab()->replace('.', '-')->value().'.view';
    Permission::create(['name' => $name, 'guard_name' => 'web']);
    $user = User::factory()->create();
    $user->givePermissionTo($name);
    actingAs($user);

    expect($widget::canView())->toBeTrue();
});
