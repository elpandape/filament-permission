<?php

declare(strict_types=1);

use ElPandaPe\FilamentPermission\Authorization\PermissionGrant;
use ElPandaPe\FilamentPermission\Tests\TestCase;

pest()->extend(TestCase::class);

test('it grants what the screen offered and the browser chose', function (): void {
    expect(PermissionGrant::reconcile(
        ['users.view', 'users.update'],
        ['users.view'],
        [],
    ))->toBe(['users.view']);
});

test('it drops anything the screen never offered', function (): void {
    expect(PermissionGrant::reconcile(
        ['users.view'],
        ['users.view', 'users.forceDeleteAny'],
        [],
    ))->toBe(['users.view']);
});

test('it keeps what the role holds and the screen never showed', function (): void {
    expect(PermissionGrant::reconcile(
        ['users.view'],
        [],
        ['users.forceDeleteAny'],
    ))->toBe(['users.forceDeleteAny']);
});

test('it lets the screen clear a permission it did show', function (): void {
    expect(PermissionGrant::reconcile(
        ['users.view'],
        [],
        ['users.view'],
    ))->toBeEmpty();
});

test('it refuses a smuggled name even when the role already holds it', function (): void {
    expect(PermissionGrant::reconcile(
        ['users.view'],
        ['smuggled.everything'],
        [],
    ))->toBeEmpty();
});

test('it reads the checkboxes of every group as one list', function (): void {
    expect(PermissionGrant::submitted([
        'users' => ['users.view', 'users.update'],
        'reports' => ['reports.view'],
    ]))->toBe(['users.view', 'users.update', 'reports.view']);
});

test('it reads a group nested deeper than one level just the same', function (): void {
    expect(PermissionGrant::submitted([
        'blog' => ['posts' => ['blog.posts.view']],
    ]))->toBe(['blog.posts.view']);
});

test('it reads a flat list too, so a screen with a single group needs no special case', function (): void {
    expect(PermissionGrant::submitted(['users.view']))->toBe(['users.view']);
});

test('it drops anything that is not a permission name', function (): void {
    expect(PermissionGrant::submitted(['users' => ['users.view', 7, null, true]]))
        ->toBe(['users.view']);
});

test('a payload that is not an array at all reads as nothing chosen', function (): void {
    expect(PermissionGrant::submitted('users.view'))->toBeEmpty()
        ->and(PermissionGrant::submitted(null))->toBeEmpty();
});
