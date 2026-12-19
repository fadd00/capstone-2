<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PresensiKegiatan extends Model
{
    use HasFactory;

    protected $table = 'presensi_kegiatan';

    protected $fillable = [
        'kegiatan_pondok_id',
        'ustadz_id',
        'slot_presensi',
        'tanggal',
        'hari',
        'jam_mulai',
        'materi',
        'latitude',
        'longitude',
        'foto_bukti',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date:Y-m-d',
            'slot_presensi' => 'integer',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
        ];
    }

    public function kegiatanPondok()
    {
        return $this->belongsTo(KegiatanPondok::class, 'kegiatan_pondok_id');
    }

    public function ustadz()
    {
        return $this->belongsTo(User::class, 'ustadz_id');
    }

    /** Peserta sesi = santri binaan ustadz yang sesuai tingkatan dan kelas kegiatan (Dhuha khusus takhassus). */
    public function santriPeserta()
    {
        $tingkatan = $this->kegiatanPondok?->tingkatan;
        $kelas = $this->kegiatanPondok?->kelas;

        return Santri::whereHas('ustadzPembina', fn ($q) => $q->whereKey($this->ustadz_id))
            ->when($tingkatan && $tingkatan !== 'semua', fn ($q) => $q->where('tingkatan', $tingkatan))
            ->when($kelas, fn ($q) => $q->where('kelas', $kelas));
    }

    public function getActivityLabelAttribute(): string
    {
        return $this->kegiatanPondok?->nama_kegiatan ?? '-';
    }

    public function setoranHafalan()
    {
        return $this->hasMany(SetoranHafalan::class, 'presensi_kegiatan_id');
    }

    public function presensiSantri()
    {
        return $this->hasMany(PresensiSantri::class, 'presensi_kegiatan_id');
    }
}
