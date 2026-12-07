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

    public function ustadz()
    {
        return $this->belongsToMany(User::class, 'ustadz_kegiatan', 'kegiatan_pondok_id', 'user_id')
            ->withPivot('id', 'created_at');
    }

    public function presensiKegiatan()
    {
        return $this->hasMany(PresensiKegiatan::class, 'kegiatan_pondok_id');
    }

    public function getAttendanceSelectionAttribute(): string
    {
        return $this->jadwal
            ? 'jadwal:'.$this->jadwal->id.':'.$this->waktu_mulai->toDateString()
            : ($this->has_multiple_active_assignments && $this->assignment_history_id
                ? 'penugasan:'.$this->assignment_history_id
                : (string) $this->id);
    }

    public function getAttendanceRouteParametersAttribute(): array
    {
        if ($this->jadwal) {
            return ['id' => $this->id, 'jadwal' => $this->jadwal->id];
        }

        return $this->has_multiple_active_assignments && $this->assignment_history_id
            ? ['id' => $this->id, 'penugasan' => $this->assignment_history_id]
            : ['id' => $this->id];
    }

    /** Sesi presensi ter-cascade saat kegiatan dihapus, jadi kegiatan dengan riwayat ditolak. */
    public function deletionBlockedReason(): ?string
    {
        return $this->presensiKegiatan()->exists()
            ? 'Kegiatan ini sudah memiliki riwayat presensi sehingga tidak dapat dihapus.'
            : null;
    }

    /** Santri yang menjadi peserta kegiatan ini (sesuai tingkatan dan kelas). */
    public function santriPeserta()
    {
        return Santri::query()
            ->when($this->tingkatan && $this->tingkatan !== 'semua', fn ($q) => $q->where('tingkatan', $this->tingkatan))
            ->when($this->kelas, fn ($q) => $q->where('kelas', $this->kelas));
    }
}
