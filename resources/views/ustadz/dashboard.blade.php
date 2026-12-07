<x-app-layout title="Dashboard Ustadz">
    <x-slot name="header">
        <h1 class="font-semibold text-lg text-gray-900 leading-tight">
            {{ __('Dashboard Ustadz') }}
        </h1>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <section aria-labelledby="quick-actions-heading">
                <h2 id="quick-actions-heading" class="sr-only">Aksi Cepat</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <a href="{{ route('ustadz.presensi-kegiatan.create') }}" class="dashboard-card dashboard-accent-blue p-4 bg-white border border-gray-200 rounded-lg hover:border-gray-400 transition">
                        <h3 class="font-semibold text-gray-900">Presensi Ustadz</h3>
                        <p class="text-xs text-gray-600 mt-1">Catat kehadiran kegiatan dengan geolokasi pesantren.</p>
                    </a>
                    <a href="{{ route('ustadz.presensi-kegiatan.index') }}" class="dashboard-card dashboard-accent-teal p-4 bg-white border border-gray-200 rounded-lg hover:border-gray-400 transition">
                        <h3 class="font-semibold text-gray-900">Riwayat Presensi</h3>
                        <p class="text-xs text-gray-600 mt-1">Lihat rekap dan input kehadiran massal santri.</p>
                    </a>
                    <a href="{{ route('ustadz.setoran-hafalan.index') }}" class="dashboard-card dashboard-accent-gold p-4 bg-white border border-gray-200 rounded-lg hover:border-gray-400 transition">
                        <h3 class="font-semibold text-gray-900">Setoran Hafalan (Ziyadah)</h3>
                        <p class="text-xs text-gray-600 mt-1">Catat setoran hafalan baru santri binaan.</p>
                    </a>
                    <a href="{{ route('ustadz.murojaah.index') }}" class="dashboard-card dashboard-accent-blue p-4 bg-white border border-gray-200 rounded-lg hover:border-gray-400 transition">
                        <h3 class="font-semibold text-gray-900">Murojaah Hafalan</h3>
                        <p class="text-xs text-gray-600 mt-1">Catat pengulangan hafalan santri binaan.</p>
                    </a>
                </div>
            </section>

            <section class="dashboard-panel bg-white border border-gray-200 rounded-lg p-5">
                <h2 class="text-sm font-semibold text-gray-900 mb-3">Jadwal dan Penugasan</h2>
                @if($kegiatanList->isNotEmpty())
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        @foreach($kegiatanList as $kegiatan)
                            @php($isComplete = $kegiatan->execution_status === 'terlaksana')
                            @php($isOverdue = $kegiatan->execution_status === 'tidak_terlaksana')
                            @php($isScheduled = $kegiatan->execution_status === 'terjadwal')
                            <a href="{{ route('ustadz.kegiatan.show', $kegiatan->attendance_route_parameters) }}" class="dashboard-record block rounded-lg p-4 transition hover:-translate-y-0.5 hover:shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 {{ $isComplete ? '!bg-emerald-50 !border-emerald-400 border-s-4 !border-s-emerald-600' : ($isOverdue ? '!bg-rose-50 !border-rose-400 border-s-4 !border-s-rose-600' : '!bg-white !border-slate-200 border-s-4 !border-s-blue-600') }}">
                                @if($isComplete)
                                    <span class="dashboard-status-complete mb-2 inline-flex items-center gap-1 rounded-full border bg-emerald-600 px-2.5 py-1 text-xs font-semibold text-white">✓ Terlaksana</span>
                                @elseif($isOverdue)
                                    <span class="dashboard-status-incomplete mb-2 inline-flex items-center gap-1 rounded-full border bg-rose-600 px-2.5 py-1 text-xs font-semibold text-white">✕ Tidak Terlaksana</span>
                                @elseif($isScheduled)
                                    <span class="dashboard-status-scheduled mb-2 inline-flex items-center gap-1 rounded-full border border-blue-200 bg-blue-50 px-2.5 py-1 text-xs font-semibold text-blue-800">🕒 Terjadwal ({{ $kegiatan->waktu_mulai->format('d M Y, H:i') }})</span>
                                @else
                                    <span class="dashboard-status-waiting mb-2 inline-flex items-center gap-1 rounded-full border border-slate-300 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700">⏳ Menunggu</span>
                                @endif
                                <h3 class="font-semibold text-gray-900 text-sm">{{ $kegiatan->nama_kegiatan }}</h3>
                                @if($kegiatan->jadwal)
                                    <p class="mt-1 text-xs font-semibold text-gray-700">{{ $kegiatan->waktu_mulai->format('H:i') }}–{{ $kegiatan->waktu_selesai->format('H:i') }} WIB</p>
                                    @if($kegiatan->jadwal->peserta === 'binaan')
                                        <p class="mt-1 text-xs text-gray-600">Santri Binaan {{ \App\Models\Santri::JENIS_KELAMIN[$kegiatan->jadwal->jenis_kelamin] ?? '' }}</p>
                                    @endif
                                @endif
                                @if($kegiatan->jadwal?->peserta !== 'binaan')
                                <p class="text-xs text-gray-600 mt-1">Tingkatan: {{ strtoupper($kegiatan->tingkatan) }} | Kelas: {{ $kegiatan->kelas ?? 'Semua' }} {{ \App\Models\Santri::JENIS_KELAMIN[$kegiatan->jadwal?->jenis_kelamin] ?? '' }}</p>
                                @endif
                                <p class="text-xs text-gray-600 mt-2 line-clamp-2">{{ $kegiatan->deskripsi ?? 'Tidak ada deskripsi.' }}</p>
                                @if($kegiatan->waktu_mulai && $kegiatan->waktu_selesai)
                                    @php($formatWaktuSelesai = $kegiatan->waktu_mulai->toDateString() === $kegiatan->waktu_selesai->toDateString() ? 'H:i' : 'd M Y, H:i')
                                    <p class="mt-2 inline-flex items-center gap-1 text-xs font-medium text-slate-700">
                                        <span aria-hidden="true">🗓</span>
                                        Jadwal: {{ $kegiatan->waktu_mulai->format('d M Y, H:i') }} – {{ $kegiatan->waktu_selesai->format($formatWaktuSelesai) }} WIB
                                    </p>
                                @elseif($kegiatan->assignment_date)
                                    <p class="mt-2 inline-flex items-center gap-1 text-xs font-medium text-slate-700">
                                        <span aria-hidden="true">🗓</span>
                                        Jadwal: {{ $kegiatan->assignment_date->format('d M Y') }}
                                    </p>
                                @endif
                                <span class="mt-3 inline-block text-xs font-semibold text-blue-700">Buka / Tinjau Kegiatan &rarr;</span>
                            </a>
                        @endforeach
                    </div>
                @else
                    <p class="dashboard-empty p-4 text-sm text-gray-600">Belum ada jadwal hari ini atau penugasan manual.</p>
                @endif
            </section>
        </div>
    </div>
</x-app-layout>
