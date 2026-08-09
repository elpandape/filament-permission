<?php

declare(strict_types=1);

namespace ElPandaPe\FilamentPermission\Filament\Commands;

use Filament\Resources\Resource;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Symfony\Component\Console\Attribute\AsCommand;

#[AsCommand(name: 'make:permission-policy', description: 'Generates a thin Policy for a Filament Resource')]
final class MakePermissionPolicyCommand extends Command
{
    protected $signature = 'make:permission-policy
        {resource : FQCN of the Filament Resource}
        {--force : Overwrites the existing Policy}';

    public function handle(): int
    {
        /** @var string $resource */
        $resource = $this->argument('resource');

        if (! is_a($resource, Resource::class, allow_string: true)) {
            $this->components->error(sprintf('[%s] is not a Filament Resource.', $resource));

            return self::FAILURE;
        }

        $model = $resource::getModel();
        $class = class_basename($model).'Policy';

        $segments = array_slice(explode('\\', $model), 2, -1);

        $namespace = implode('\\', ['App', 'Policies', ...$segments]);
        $path = app_path(implode('/', ['Policies', ...$segments, $class]).'.php');

        if (File::exists($path) && ! $this->option('force')) {
            $this->components->error(sprintf('[%s] already exists. Use --force to overwrite it.', $path));

            return self::FAILURE;
        }

        File::ensureDirectoryExists(dirname($path));

        File::put($path, str_replace(
            ['{{ namespace }}', '{{ class }}', '{{ entity }}', '{{ label }}'],
            [$namespace, $class, $resource::getSlug(), $resource::getBreadcrumb()],
            File::get(__DIR__.'/stubs/policy.stub'),
        ));

        $this->components->info(sprintf('Policy created at [%s].', $path));

        return self::SUCCESS;
    }
}
