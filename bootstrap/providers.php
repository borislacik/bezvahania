<?php

use App\Providers\AppServiceProvider;
use App\Providers\Filament\AdminPanelProvider;
use App\Providers\Filament\MobilePanelProvider;

return [
    AppServiceProvider::class,
    AdminPanelProvider::class,
    MobilePanelProvider::class,
];
