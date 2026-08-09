<?php

declare(strict_types=1);

use ElPandaPe\FilamentPermission\Catalog\Ability;
use ElPandaPe\FilamentPermission\Catalog\Entity;
use ElPandaPe\FilamentPermission\Contracts\DefinesPermissions;
use ElPandaPe\FilamentPermission\Filament\AuthorizesPage;
use ElPandaPe\FilamentPermission\Tests\Fixtures\Filament\Resources\Security\Users\Pages\ListUsers;
use ElPandaPe\FilamentPermission\Tests\Fixtures\Filament\Resources\Security\Users\UserResource;
use ElPandaPe\FilamentPermission\Tests\Fixtures\Models\Security\User;
use ElPandaPe\FilamentPermission\Tests\TestCase;
use Spatie\Permission\Exceptions\PermissionDoesNotExist;
use Spatie\Permission\Models\Permission;

use function Pest\Laravel\actingAs;

pest()->extend(TestCase::class);

test('the trait composes onto a resource page, whose signature is wider', function (): void {
    $reflection = new ReflectionMethod(ListUsers::class, 'canAccess');

    expect($reflection->getNumberOfParameters())->toBe(1);

    $page = new class extends Filament\Resources\Pages\ListRecords
    {
        use AuthorizesPage;

        protected static string $resource = UserResource::class;
    };

    expect($page::canAccess(['record' => 1]))->toBeFalse();
});

test('it denies when nobody is authenticated', function (): void {
    $page = new class extends Filament\Pages\Page
    {
        use AuthorizesPage;
    };

    expect($page::canAccess())->toBeFalse();
});

test('it grants to a user holding the page permission', function (): void {
    $page = new class extends Filament\Pages\Page
    {
        use AuthorizesPage;
    };

    $name = Illuminate\Support\Str::of(class_basename($page::class))->kebab()->replace('.', '-')->value().'.view';
    Permission::create(['name' => $name, 'guard_name' => 'web']);
    $user = User::factory()->create();
    $user->givePermissionTo($name);
    actingAs($user);

    expect($page::canAccess())->toBeTrue();
});

test('it denies when the authenticated model does not use HasRoles', function (): void {
    $page = new class extends Filament\Pages\Page
    {
        use AuthorizesPage;
    };

    actingAs(new class extends Illuminate\Foundation\Auth\User {});

    expect($page::canAccess())->toBeFalse();
});

test('an unseeded permission throws outside production so a typo is loud', function (): void {
    $page = new class extends Filament\Pages\Page
    {
        use AuthorizesPage;
    };

    actingAs(User::factory()->create());

    $page::canAccess();
})->throws(PermissionDoesNotExist::class);

test('an unseeded permission denies in production instead of throwing', function (): void {
    $this->app->detectEnvironment(fn (): string => 'production');
    $page = new class extends Filament\Pages\Page
    {
        use AuthorizesPage;
    };

    actingAs(User::factory()->create());

    expect($page::canAccess())->toBeFalse();
});

test('it checks the permission the component declares for itself, not the one derived from its class name', function (): void {
    $page = new class extends Filament\Pages\Page implements DefinesPermissions
    {
        use AuthorizesPage;

        public static function permissionEntity(): Entity
        {
            return new Entity('self-describing-guard', 'Self describing guard');
        }

        /** @return array<int, Ability> */
        public static function permissionAbilities(): array
        {
            return [new Ability('open')];
        }
    };

    Permission::create(['name' => 'self-describing-guard.open', 'guard_name' => 'web']);
    $user = User::factory()->create();
    $user->givePermissionTo('self-describing-guard.open');
    actingAs($user);

    expect($page::canAccess())->toBeTrue();
});

test('a component declaring an entity it cannot have is loud outside production', function (): void {
    $page = new class extends Filament\Pages\Page implements DefinesPermissions
    {
        use AuthorizesPage;

        public static function permissionEntity(): Entity
        {
            return new Entity('shop.orders', 'Orders');
        }

        /** @return array<int, Ability> */
        public static function permissionAbilities(): array
        {
            return [new Ability('view')];
        }
    };

    actingAs(User::factory()->create());

    $page::canAccess();
})->throws(InvalidArgumentException::class, 'The entity key [shop.orders] cannot contain a dot.');

test('a component declaring an entity it cannot have closes its own door in production', function (): void {
    $this->app->detectEnvironment(fn (): string => 'production');

    $page = new class extends Filament\Pages\Page implements DefinesPermissions
    {
        use AuthorizesPage;

        public static function permissionEntity(): Entity
        {
            return new Entity('shop.orders', 'Orders');
        }

        /** @return array<int, Ability> */
        public static function permissionAbilities(): array
        {
            return [new Ability('view')];
        }
    };

    actingAs(User::factory()->create());

    expect($page::canAccess())->toBeFalse();
});
