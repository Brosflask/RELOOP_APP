<?php

use App\Providers\AppServiceProvider;
use App\Providers\InventoryServiceProvider;

return [
    AppServiceProvider::class,
    InventoryServiceProvider::class, // Developer 3: binds App\Contracts\InventoryReservations
];
