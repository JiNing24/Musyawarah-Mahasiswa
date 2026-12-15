<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Mahasiswa extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'status', 'verified_at'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function suaras()
    {
        return $this->hasMany(Suara::class);
    }

    /** Berkas dokumen disimpan di disk privat; ditampilkan lewat rute admin (bukan /storage publik). */
    public function getTakeImageAttribute()
    {
        return url('admin/mahasiswa/berkas/'.$this->id);
    }
}
