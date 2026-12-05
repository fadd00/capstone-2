<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiwayatPenugasanKegiatan extends Model
{
    public const ACTION_ASSIGNED = 'ditugaskan';
    public const ACTION_UPDATED = 'diperbarui';
    public const ACTION_REVOKED = 'ditarik';

    public const STATUS_ACTIVE = 'aktif';
    public const STATUS_REVOKED = 'ditarik';

    protected $table = 'riwayat_penugasan_kegiatan';

    protected $fillable = [
        'ustadz_id',
        'kegiatan_pondok_id',
        'admin_id',
        'aksi',
        'status',
        'catatan',
        'waktu_mulai',
        'waktu_selesai',
    ];

    protected function casts(): array
    {
        return [
            'waktu_mulai' => 'immutable_datetime',
            'waktu_selesai' => 'immutable_datetime',
        ];
    }

    public function ustadz(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ustadz_id');
    }

    public function kegiatanPondok(): BelongsTo
    {
        return $this->belongsTo(KegiatanPondok::class, 'kegiatan_pondok_id');
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }
}
