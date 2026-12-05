<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class Admin extends Model
{
    protected $connection = 'mongodb';
    protected $collection = 'admins';
    protected $fillable = ['email', 'name', 'last_login_at'];

    protected function casts(): array
    {
        return ['last_login_at' => 'datetime'];
    }

    public function toPayload(): array
    {
        return ['id' => (string) $this->_id, 'name' => $this->name, 'email' => $this->email];
    }
}