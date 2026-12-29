<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Mahasiswa extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'status', 'verified_at'];

    protected $casts = ['ditolak_at' => 'datetime'];

    /** Ditolak = masih "terdaftar" tetapi punya alasan penolakan; menunggu unggah ulang dokumen. */
    public function getDitolakAttribute(): bool
    {
        return $this->status === 'terdaftar' && $this->alasan_tolak !== null;
    }

    /** Impor NIM hanya memverifikasi pendaftar yang belum dicek dan tidak sedang ditolak. */
    public function bisaDiverifikasiOtomatis(): bool
    {
        return $this->status === 'terdaftar' && $this->alasan_tolak === null;
    }

    /** Satu aturan untuk Verif satuan, verifikasi massal, dan impor NIM. */
    public function tandaiTerverifikasi(): void
    {
        $this->status = 'terverifikasi';
        $this->verified_at = date('Y-m-d');
        $this->alasan_tolak = null;
        $this->ditolak_at = null;
        $this->save();
    }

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
        // ?v= berubah saat dokumen diunggah ulang, agar browser panitia tidak menampilkan gambar lama.
        return url('admin/mahasiswa/berkas/'.$this->id).'?v='.optional($this->updated_at)->timestamp;
    }
}
