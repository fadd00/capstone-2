<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Log Penugasan</title>
    <style>
        body { font-family: sans-serif; font-size: 10px; color: #1f2937; }
        h1 { text-align: center; font-size: 16px; }
        p { text-align: center; color: #4b5563; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #d1d5db; padding: 6px; text-align: left; }
        th { background: #f3f4f6; }
        .center { text-align: center; }
    </style>
</head>
<body>
    <h1>Log Penugasan Kegiatan</h1>
    <p>Dicetak pada {{ now()->format('d-m-Y H:i') }}</p>
    <table>
        <thead>
            <tr>
                <th>Waktu Mulai</th>
                <th>Waktu Selesai</th>
                <th>Ustadz</th>
                <th>Kegiatan</th>
                <th>Status Penugasan</th>
                <th>Pelaksanaan</th>
            </tr>
        </thead>
        <tbody>
            @forelse($records as $record)
                <tr>
                    <td>{{ $record->execution_start?->format('d-m-Y H:i') ?? '-' }}</td>
                    <td>{{ $record->execution_end?->format('d-m-Y H:i') ?? '-' }}</td>
                    <td>{{ $record->ustadz?->name ?? '-' }}</td>
                    <td>{{ $record->kegiatanPondok?->nama_kegiatan ?? '-' }}</td>
                    <td>{{ $record->status === \App\Models\RiwayatPenugasanKegiatan::STATUS_ACTIVE ? 'Aktif' : 'Ditarik' }}</td>
                    <td>{{ $record->execution_status }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="center">Tidak ada data yang sesuai filter.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
    <p>Total Rekaman: {{ $records->count() }}</p>
</body>
</html>
