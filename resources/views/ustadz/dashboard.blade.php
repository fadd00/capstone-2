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
                        <h3 class="font-semibold text-gray-900">Check-in Presensi GPS</h3>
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
                <h2 class="text-sm font-semibold text-gray-900 mb-3">Kegiatan yang Ditugaskan</h2>
                @if($kegiatanList->isNotEmpty())
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        @foreach($kegiatanList as $kegiatan)
                            @php($todayAttendance = $kegiatan->today_attendance)
                            @php($isValidAttendance = $todayAttendance?->status === 'valid')
                            @php($hasAttendance = $todayAttendance !== null)
                                    @if($kegiatan->assignment_locked)
                                        <div class="dashboard-record block rounded-lg border border-s-4 border-s-rose-500 bg-slate-50 p-4 opacity-80">
                                            <span class="mb-2 inline-flex items-center gap-1 rounded-full border border-rose-300 bg-rose-100 px-2.5 py-1 text-xs font-semibold text-rose-800">
                                                <span aria-hidden="true">🔒</span> Terkunci • Melewati Tanggal Penugasan ({{ $kegiatan->assignment_date->format('d M Y') }})
                                            </span>
                                    @else
                                        <a href="{{ route('ustadz.kegiatan.show', $kegiatan->id) }}" class="dashboard-record block rounded-lg border border-gray-200 bg-gray-50 p-4 transition hover:-translate-y-0.5 hover:border-blue-400 hover:bg-blue-50 hover:shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 {{ $isValidAttendance ? 'border-s-4 border-s-emerald-600' : ($hasAttendance ? 'border-s-4 border-s-amber-500' : 'border-s-4 border-s-blue-500') }}">
                                    @endif
                                            <span class="mb-2 inline-flex items-center gap-1 rounded-full border px-2.5 py-1 text-xs font-semibold {{ $isValidAttendance ? 'border-emerald-300 bg-emerald-600 text-white' : ($hasAttendance ? 'border-amber-300 bg-amber-100 text-amber-900' : 'border-amber-300 bg-amber-100 text-amber-900') }}">
                                                @if($isValidAttendance)
                                                    <span aria-hidden="true">✓</span> Sudah Presensi • {{ substr($todayAttendance->jam_mulai, 0, 5) }} WIB
                                                @elseif($hasAttendance)
                                                    <span aria-hidden="true">!</span> Presensi Tercatat • Luar Radius
                                                @else
                                                    <span aria-hidden="true">◷</span> Belum Check-in Hari Ini
                                                @endif
                                            </span>
                                <h3 class="font-semibold text-gray-900 text-sm">{{ $kegiatan->nama_kegiatan }}</h3>
                                <p class="text-xs text-gray-600 mt-1">Tingkatan: {{ strtoupper($kegiatan->tingkatan) }} | Kelas: {{ $kegiatan->kelas ?? 'Semua' }}</p>
                                <p class="text-xs text-gray-600 mt-2 line-clamp-2">{{ $kegiatan->deskripsi ?? 'Tidak ada deskripsi.' }}</p>
                                        @if($kegiatan->assignment_locked)
                                            <span class="mt-3 inline-flex min-h-[38px] items-center rounded-lg border border-rose-200 bg-rose-50 px-3 text-xs font-semibold text-rose-800">Penugasan Terkunci</span>
                                        @else
                                            <span class="mt-3 inline-block text-xs font-semibold text-blue-700">Buka kegiatan &rarr;</span>
                                        @endif
                                    @if($kegiatan->assignment_locked)
                                        </div>
                                    @else
                                        </a>
                                    @endif
                        @endforeach
                    </div>
                @else
                    <p class="dashboard-empty p-4 text-sm text-gray-600">Belum ada kegiatan pondok yang ditugaskan kepada Anda.</p>
                @endif
            </section>
        </div>
    </div>
</x-app-layout>
