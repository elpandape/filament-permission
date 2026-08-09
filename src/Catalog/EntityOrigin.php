<?php

declare(strict_types=1);

namespace ElPandaPe\FilamentPermission\Catalog;

enum EntityOrigin: string
{
    case Resource = 'resource';

    case Page = 'page';

    case Widget = 'widget';

    case Custom = 'custom';
}
