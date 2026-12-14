<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SetoranHafalan extends Model
{
    use HasFactory;

    protected $table = 'setoran_hafalan';

    protected $fillable = [
        'santri_id',
        'ustadz_id',
        'presensi_kegiatan_id',
        'jenis',
        'tanggal',
        'juz',
        'surat',
        'ayat',
        'nilai',
        'catatan',
    ];

    public const JENIS = ['ziyadah' => 'Ziyadah', 'murojaah_sabaqi' => 'Murojaah Sabaqi'];

    public const NILAI = ['A', 'B', 'C'];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date:Y-m-d',
            'juz' => 'integer',
        ];
    }

    public function santri()
    {
        return $this->belongsTo(Santri::class, 'santri_id');
    }

    public function presensiKegiatan()
    {
        return $this->belongsTo(PresensiKegiatan::class, 'presensi_kegiatan_id');
    }

    public function getJenisLabelAttribute(): string
    {
        return self::JENIS[$this->jenis] ?? '-';
    }

    public function ustadz()
    {
        return $this->belongsTo(User::class, 'ustadz_id');
    }
}
