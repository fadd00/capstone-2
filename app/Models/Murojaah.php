<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/** Murojaah harian mandiri santri: tanggal + jumlah juz. */
class Murojaah extends Model
{
    use HasFactory;

    protected $table = 'murojaah';

    protected $fillable = ['santri_id', 'ustadz_id', 'tanggal', 'jumlah_juz'];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date:Y-m-d',
            'jumlah_juz' => 'integer',
        ];
    }

    public function santri()
    {
        return $this->belongsTo(Santri::class, 'santri_id');
    }

    public function ustadz()
    {
        return $this->belongsTo(User::class, 'ustadz_id');
    }
}
