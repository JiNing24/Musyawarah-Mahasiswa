<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Calon extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'prodi_id', 'nama_panggilan', 'visi', 'misi', 'jenis_calon', 'photo_url'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function prodi()
    {
        return $this->belongsTo(Prodi::class);
    }

    public function suaras()
    {
        return $this->hasMany(Suara::class);
    }

    public function getTakeImageAttribute()
    {
        return '/storage/'.$this->photo_url;
    }
}
