<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name', 'email', 'password', 'role', 'phone', 'address', 'preferred_locale',
    ];

    protected $hidden = [
        'password', 'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function reports()
    {
        return $this->hasMany(Report::class);
    }

    public function collections()
    {
        return $this->hasMany(Collection::class, 'collector_id');
    }

    public function isAdmin()
    {
        return $this->role === 'admin';
    }

    public function isCollector()
    {
        return $this->role === 'collector';
    }

    public function isResident(): bool
    {
        return $this->role === 'resident';
    }
}
