<?php

declare(strict_types=1);

namespace ElPandaPe\FilamentPermission\Filament;

use ElPandaPe\FilamentPermission\Contracts\DiscoversPermissions;
use ElPandaPe\FilamentPermission\Contracts\DiscoveryNotFound;
use ElPandaPe\FilamentPermission\Contracts\LocatesDiscovery;
use Filament\FilamentManager;

final readonly class PanelDiscoveryLocator implements LocatesDiscovery
{
    public function __construct(private FilamentManager $filament) {}

    public function locate(?string $identifier): DiscoversPermissions
    {
        if ($identifier === null) {
            return new PanelDiscovery($this->filament->getDefaultPanel());
        }

        $panel = $this->filament->getPanel($identifier);

        if (! $panel instanceof \Filament\Panel) {
            throw DiscoveryNotFound::forIdentifier($identifier);
        }

        return new PanelDiscovery($panel);
    }
}
