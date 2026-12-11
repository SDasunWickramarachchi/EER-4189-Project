<?php

use App\Providers\AppServiceProvider;
use App\Providers\AshanIntegrationServiceProvider;
use MongoDB\Laravel\MongoDBServiceProvider;

return [
    AppServiceProvider::class,
    MongoDBServiceProvider::class,
    AshanIntegrationServiceProvider::class,
];