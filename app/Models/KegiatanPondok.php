<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class KegiatanPondok extends Model
{
    use HasFactory;

    protected $table = 'kegiatan_pondok';

    protected $fillable = [
        'nama_kegiatan',
        'deskripsi',
        'tingkatan',
        'kelas',
    ];

    public function presensiKegiatan()
    {
        return $this->hasMany(PresensiKegiatan::class, 'kegiatan_pondok_id');
    }

    /** Sesi presensi ter-cascade saat kegiatan dihapus, jadi kegiatan dengan riwayat ditolak. */
    public function deletionBlockedReason(): ?string
    {
        return $this->presensiKegiatan()->exists()
            ? 'Kegiatan ini sudah memiliki riwayat presensi sehingga tidak dapat dihapus.'
            : null;
    }
}
