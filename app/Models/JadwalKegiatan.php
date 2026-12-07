<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class JadwalKegiatan extends Model
{
    use SoftDeletes;

    public const HARI = [1 => 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];

    protected $table = 'jadwal_kegiatan';

    protected $fillable = [
        'ustadz_id', 'kegiatan_pondok_id', 'hari', 'tanggal_mulai', 'tanggal_selesai',
        'jam_mulai', 'jam_selesai', 'peserta', 'jenis_kelamin',
    ];

    protected function casts(): array
    {
        return [
            'hari' => 'array',
        ];
    }

    protected function tanggalMulai(): Attribute
    {
        return $this->tanggalJadwal();
    }

    protected function tanggalSelesai(): Attribute
    {
        return $this->tanggalJadwal();
    }

    private function tanggalJadwal(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => $value === null ? null : CarbonImmutable::parse($value),
            set: fn (string $value) => CarbonImmutable::parse($value)->toDateString(),
        );
    }

    public function ustadz()
    {
        return $this->belongsTo(User::class, 'ustadz_id');
    }

    public function kegiatanPondok()
    {
        return $this->belongsTo(KegiatanPondok::class, 'kegiatan_pondok_id');
    }

    public function presensiKegiatan()
    {
        return $this->hasMany(PresensiKegiatan::class, 'slot_presensi');
    }

    public function berlangsungPada(CarbonImmutable $date): bool
    {
        return $date->startOfDay()->betweenIncluded($this->tanggal_mulai, $this->tanggal_selesai)
            && in_array($date->dayOfWeekIso, $this->hari, true);
    }

    public function santriPeserta(): Builder
    {
        $peserta = $this->peserta === 'binaan'
            ? Santri::whereHas('ustadzPembina', fn ($query) => $query->whereKey($this->ustadz_id))
            : $this->kegiatanPondok->santriPeserta();

        return $peserta->when($this->jenis_kelamin, fn ($query, $gender) => $query->where('jenis_kelamin', $gender));
    }
}
