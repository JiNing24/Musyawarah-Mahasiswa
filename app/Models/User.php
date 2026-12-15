<?php

namespace App\Models;

use App\Models\Concerns\HasRoles;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable, HasRoles;

    protected $fillable = ['prodi_id', 'nim', 'name', 'password'];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = ['email_verified_at' => 'datetime'];

    public function mahasiswa()
    {
        return $this->hasOne(Mahasiswa::class);
    }

    public function calon()
    {
        return $this->hasOne(Calon::class);
    }

    public function prodi()
    {
        return $this->belongsTo(Prodi::class);
    }
}
