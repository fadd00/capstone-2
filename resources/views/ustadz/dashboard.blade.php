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
                        <h3 class="font-semibold text-gray-900">1. Presensi Tahfidz</h3>
                        <p class="text-xs text-gray-600 mt-1">Check-in sesi tahfidz dengan lokasi dan foto.</p>
                    </a>
                    <a href="{{ route('ustadz.presensi-kegiatan.index') }}" class="dashboard-card dashboard-accent-teal p-4 bg-white border border-gray-200 rounded-lg hover:border-gray-400 transition">
                        <h3 class="font-semibold text-gray-900">2. Presensi Santri</h3>
                        <p class="text-xs text-gray-600 mt-1">Absen santri pada sesi tahfidz yang sudah check-in.</p>
                    </a>
                    <a href="{{ route('ustadz.setoran-hafalan.create') }}" class="dashboard-card dashboard-accent-gold p-4 bg-white border border-gray-200 rounded-lg hover:border-gray-400 transition">
                        <h3 class="font-semibold text-gray-900">3. Setoran Hafalan</h3>
                        <p class="text-xs text-gray-600 mt-1">Ziyadah atau murojaah sabaqi santri yang hadir.</p>
                    </a>
                    <a href="{{ route('ustadz.murojaah.index') }}" class="dashboard-card dashboard-accent-blue p-4 bg-white border border-gray-200 rounded-lg hover:border-gray-400 transition">
                        <h3 class="font-semibold text-gray-900">Murojaah Harian Mandiri</h3>
                        <p class="text-xs text-gray-600 mt-1">Catat jumlah juz murojaah mandiri santri binaan.</p>
                    </a>
                </div>
            </section>

            <section class="dashboard-panel bg-white border border-gray-200 rounded-lg p-5">
                <h2 class="text-sm font-semibold text-gray-900 mb-1">Sesi Tahfidz Hari Ini</h2>
                <p class="mb-3 text-xs text-gray-600">Presensi bisa kapan saja, tetapi setiap sesi hanya sekali per hari. Waktu check-in tercatat otomatis.</p>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    @foreach($kegiatanList as $kegiatan)
                        @php($sesi = $kegiatan->today_attendance)
                        <a href="{{ route('ustadz.kegiatan.show', $kegiatan->id) }}" class="dashboard-record block rounded-lg p-4 transition hover:-translate-y-0.5 hover:shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 {{ $sesi ? '!bg-emerald-50 !border-emerald-400 border-s-4 !border-s-emerald-600' : '!bg-white !border-slate-200 border-s-4 !border-s-blue-600' }}">
                            @if($sesi)
                                <span class="dashboard-status-complete mb-2 inline-flex items-center gap-1 rounded-full border bg-emerald-600 px-2.5 py-1 text-xs font-semibold text-white">✓ Presensi {{ substr($sesi->jam_mulai, 0, 5) }}</span>
                            @else
                                <span class="dashboard-status-waiting mb-2 inline-flex items-center gap-1 rounded-full border border-slate-300 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700">⏳ Belum presensi</span>
                            @endif
                            <h3 class="font-semibold text-gray-900 text-sm">{{ $kegiatan->nama_kegiatan }}</h3>
                            <p class="text-xs text-gray-600 mt-1">{{ $kegiatan->deskripsi ?? '-' }}</p>
                            <span class="mt-3 inline-block text-xs font-semibold text-blue-700">{{ $sesi ? 'Buka sesi' : 'Presensi sekarang' }} &rarr;</span>
                        </a>
                    @endforeach
                </div>
                @if($kegiatanList->isEmpty())
                    <p class="dashboard-empty p-4 text-sm text-gray-600">Belum ada kegiatan tahfidz.</p>
                @endif
            </section>
        </div>
    </div>
</x-app-layout>
