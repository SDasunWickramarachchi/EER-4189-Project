<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model as EloquentModel;
use MongoDB\Laravel\Eloquent\Model as MongoModel;

/**
 * BaseMongoModel provides hybrid compatibility for MongoDB and SQL environments.
 * When the PHP MongoDB extension is loaded and DB_CONNECTION is 'mongodb',
 * it inherits from MongoDB\Laravel\Eloquent\Model.
 * Otherwise, it smoothly falls back to Illuminate\Database\Eloquent\Model.
 *
 * Backend Lead: Dasun
 */
$isMongo = extension_loaded('mongodb') && (
    env('DB_CONNECTION') === 'mongodb' ||
    (function_exists('app') && app()->bound('config') && config('database.default') === 'mongodb')
);

if ($isMongo) {
    abstract class BaseMongoModel extends MongoModel
    {
        protected $connection = 'mongodb';
        protected $primaryKey = '_id';
        protected $keyType = 'string';

        /**
         * Ensure id attribute is always accessible as a string for frontend/API compatibility.
         */
        public function getIdAttribute($value = null): string
        {
            return (string) ($this->attributes['_id'] ?? $value ?? '');
        }

        /**
         * Ensure _id attribute is always exposed as string.
         */
        public function get_IdAttribute($value = null): string
        {
            return (string) ($this->attributes['_id'] ?? $value ?? '');
        }
    }
} else {
    abstract class BaseMongoModel extends EloquentModel
    {
        /**
         * Ensure _id is exposed alongside id for frontend and MongoDB compatibility.
         */
        public function get_IdAttribute($value = null): string
        {
            return (string) ($value ?? $this->attributes['_id'] ?? $this->attributes['id'] ?? '');
        }

        /**
         * Ensure id is always stringified.
         */
        public function getIdAttribute($value = null): string
        {
            return (string) ($value ?? $this->attributes['id'] ?? $this->attributes['_id'] ?? '');
        }
    }
}

