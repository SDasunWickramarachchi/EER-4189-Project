<?php

use App\Providers\AppServiceProvider;
use MongoDB\Laravel\MongoDBServiceProvider;

return [
    AppServiceProvider::class,
    MongoDB\Laravel\MongoDBServiceProvider::class,
];
