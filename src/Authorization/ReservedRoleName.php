<?php

declare(strict_types=1);

namespace ElPandaPe\FilamentPermission\Authorization;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

final class ReservedRoleName implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_string($value) && PrivilegedRole::is($value)) {
            $fail(trans('filament-permissions::roles.validation.reserved_role_name'));
        }
    }
}
