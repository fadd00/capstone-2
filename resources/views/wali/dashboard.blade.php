@php
    $formatNilai = static fn ($nilai): string => $nilai !== null
        ? rtrim(rtrim(number_format((float) $nilai, 2, '.', ''), '0'), '.')
        : '-';

    $statusBadgeClass = static fn (?string $status): string => match (strtolower((string) $status)) {
        'hadir' => 'wali-badge-hadir',
        'izin' => 'wali-badge-izin',
        'sakit' => 'wali-badge-sakit',
        'alpha' => 'wali-badge-alpha',
        default => 'bg-slate-100 text-slate-700 border border-slate-300',
    };

    $statusLabel = static fn (?string $status): string => $status ? ucfirst(strtolower($status)) : '-';
    $childRouteParams = $selectedChild ? ['santri_id' => $selectedChild->id] : [];
@endphp

<x-app-layout title="Dashboard Wali Murid">
    <x-slot name="header">
        <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
            <h1 class="font-semibold text-lg text-gray-900 leading-tight">
                {{ __('Dashboard Wali Murid') }}
            </h1>
            <p class="text-sm font-medium text-slate-600">
                {{ Auth::user()->name }} · {{ $todayLabel }}
            </p>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            {{-- 1. Pilih Santri (nama anak saja) --}}
            @if ($children->count() > 1)
                <section aria-label="Pilih santri" class="dashboard-panel bg-white border border-gray-200 rounded-lg p-5">
                    <p class="text-sm font-semibold text-gray-900 mb-3">Pilih Santri:</p>
                    <div class="flex flex-wrap gap-2.5">
                        @foreach ($children as $child)
                            @php $isSelected = $selectedChild?->id === $child->id; @endphp
                            <a href="{{ route('wali-murid.dashboard', ['santri_id' => $child->id]) }}"
                               @if ($isSelected) aria-current="page" @endif
                               class="inline-flex min-h-[44px] items-center justify-center gap-1.5 rounded-xl px-4 py-2 text-sm font-semibold shadow-2xs transition-all duration-150 {{ $isSelected ? 'bg-blue-700 text-white border border-blue-700 shadow-xs' : 'border border-blue-200/90 bg-blue-50 text-blue-800 hover:border-blue-600 hover:bg-blue-600 hover:text-white' }}">
                                @if ($isSelected)<span aria-hidden="true">✓</span>@endif
                                {{ $child->nama }}
                            </a>
                        @endforeach
                    </div>
                </section>
            @elseif ($children->isEmpty())
                <div class="dashboard-empty p-5 bg-gray-50 border border-gray-200 rounded-lg text-gray-700 text-base">
                    Belum ada data santri yang terhubung dengan akun Wali Murid Anda. Silakan hubungi bagian administrasi pesantren.
                </div>
            @endif

            {{-- 2. Ringkasan Perkembangan Santri (tepat di bawah Pilih Santri) --}}
            @if ($selectedChild)
                @php
                    $latestSetoran = $selectedChild->setoranHafalan->first();
                    $latestMurojaah = $selectedChild->murojaah->first();
                    $latestPresensi = $selectedChild->presensiSantri->first();
                @endphp
                <section aria-labelledby="heading-ringkasan-santri" class="dashboard-panel bg-white border border-gray-200 rounded-lg p-5 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-200">
                        <div>
                            <h2 id="heading-ringkasan-santri" class="text-base font-semibold text-gray-900">
                                Ringkasan Perkembangan Santri
                            </h2>
                            <p class="text-lg font-bold text-slate-900 mt-0.5">{{ $selectedChild->nama }}</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 text-sm text-gray-600">
                            <span class="inline-flex items-center rounded-md border border-blue-200 bg-blue-50 px-2.5 py-0.5 font-mono text-xs font-semibold text-blue-800">
                                NIS: {{ $selectedChild->nis }}
                            </span>
                            <span class="font-medium text-slate-700">
                                {{ \App\Models\Santri::TINGKATAN[$selectedChild->tingkatan] ?? strtoupper($selectedChild->tingkatan) }} · {{ $selectedChild->kelas_label }}
                            </span>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div class="p-4 rounded-lg border border-gray-200 {{ $latestSetoran ? 'dashboard-record' : 'dashboard-empty' }}">
                            <p class="text-xs font-semibold text-slate-600 uppercase tracking-wider">Hafalan Terakhir (Ziyadah)</p>
                            @if ($latestSetoran)
                                <p class="text-base font-semibold text-gray-900 mt-1.5">
                                    {{ $latestSetoran->surat }} (Juz {{ $latestSetoran->juz }}, Ayat {{ $latestSetoran->ayat }})
                                </p>
                                <p class="text-sm text-gray-600 mt-1">
                                    Nilai: <span class="font-bold text-blue-800">{{ $formatNilai($latestSetoran->nilai) }}</span> · {{ $latestSetoran->tanggal ? \Carbon\Carbon::parse($latestSetoran->tanggal)->format('d/m/Y') : '-' }}
                                </p>
                            @else
                                <p class="text-sm text-gray-600 mt-1.5">Belum ada catatan setoran hafalan.</p>
                            @endif
                        </div>

                        <div class="p-4 rounded-lg border border-gray-200 {{ $latestMurojaah ? 'dashboard-record' : 'dashboard-empty' }}">
                            <p class="text-xs font-semibold text-slate-600 uppercase tracking-wider">Murojaah Terakhir</p>
                            @if ($latestMurojaah)
                                <p class="text-base font-semibold text-gray-900 mt-1.5">
                                    {{ $latestMurojaah->surat }} (Juz {{ $latestMurojaah->juz }}, Ayat {{ $latestMurojaah->ayat }})
                                </p>
                                <p class="text-sm text-gray-600 mt-1">
                                    Nilai: <span class="font-bold text-teal-800">{{ $formatNilai($latestMurojaah->nilai) }}</span> · {{ $latestMurojaah->tanggal ? \Carbon\Carbon::parse($latestMurojaah->tanggal)->format('d/m/Y') : '-' }}
                                </p>
                            @else
                                <p class="text-sm text-gray-600 mt-1.5">Belum ada catatan murojaah.</p>
                            @endif
                        </div>

                        <div class="p-4 rounded-lg border border-gray-200 {{ $latestPresensi ? 'dashboard-record' : 'dashboard-empty' }}">
                            <p class="text-xs font-semibold text-slate-600 uppercase tracking-wider">Kehadiran Terakhir</p>
                            @if ($latestPresensi)
                                <p class="text-base font-semibold text-gray-900 mt-1.5">
                                    {{ $latestPresensi->presensiKegiatan?->activity_label ?? '-' }}
                                </p>
                                <div class="flex flex-wrap items-center gap-2 mt-2">
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $statusBadgeClass($latestPresensi->status) }}">
                                        {{ $statusLabel($latestPresensi->status) }}
                                    </span>
                                    <span class="text-sm text-gray-600">
                                        {{ $latestPresensi->presensiKegiatan?->tanggal ? \Carbon\Carbon::parse($latestPresensi->presensiKegiatan->tanggal)->format('d/m/Y') : '-' }}
                                    </span>
                                </div>
                            @else
                                <p class="text-sm text-gray-600 mt-1.5">Belum ada catatan kehadiran.</p>
                            @endif
                        </div>
                    </div>
                </section>
            @endif

            {{-- 3. Menu Monitoring (gaya dashboard-card Admin & Ustadz + tombol CTA jelas) --}}
            <section aria-labelledby="wali-menu-heading">
                <h2 id="wali-menu-heading" class="text-sm font-medium text-gray-500 uppercase tracking-wider mb-3">
                    Menu Laporan &amp; Riwayat
                </h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <a href="{{ route('wali-murid.laporan-mingguan.index', $childRouteParams) }}"
                       class="dashboard-card dashboard-accent-blue p-5 bg-white border border-gray-200 rounded-lg hover:border-blue-400 transition flex flex-col justify-between gap-4">
                        <div>
                            <h3 class="text-base font-semibold text-gray-900">Laporan Mingguan Tahfidz</h3>
                            <p class="text-sm text-gray-600 mt-1">Rekap mingguan setoran ziyadah dan murojaah santri.</p>
                        </div>
                        <div>
                            <span class="inline-flex min-h-[42px] items-center justify-center gap-1.5 rounded-xl bg-blue-700 px-4 py-2 text-sm font-semibold text-white shadow-xs">
                                Buka Laporan Mingguan &rarr;
                            </span>
                        </div>
                    </a>

                    <a href="{{ route('wali-murid.riwayat-kegiatan.index', $childRouteParams) }}"
                       class="dashboard-card dashboard-accent-teal p-5 bg-white border border-gray-200 rounded-lg hover:border-teal-500 transition flex flex-col justify-between gap-4">
                        <div>
                            <h3 class="text-base font-semibold text-gray-900">Riwayat Kehadiran Santri</h3>
                            <p class="text-sm text-gray-600 mt-1">Rekap presensi kegiatan harian santri bersama ustadz pengampu.</p>
                        </div>
                        <div>
                            <span class="inline-flex min-h-[42px] items-center justify-center gap-1.5 rounded-xl bg-teal-700 px-4 py-2 text-sm font-semibold text-white shadow-xs">
                                Buka Riwayat Kehadiran &rarr;
                            </span>
                        </div>
                    </a>
                </div>
            </section>

            {{-- 4. Perkembangan Harian (Rekap Hari Ini, gaya dashboard-panel & dashboard-record Ustadz) --}}
            <section id="rekap-hari-ini" aria-labelledby="heading-rekap-hari-ini" class="dashboard-panel bg-white border border-gray-200 rounded-lg p-5 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 id="heading-rekap-hari-ini" class="text-base font-semibold text-gray-900">
                        Perkembangan Harian (Hari Ini)
                    </h2>
                    <span class="inline-flex items-center rounded-full border border-blue-200 bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-800">
                        {{ $todayLabel }}
                    </span>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    {{-- Hafalan Hari Ini --}}
                    <article class="dashboard-record rounded-lg p-4 border-s-4 {{ $todaySetoran->isNotEmpty() ? '!bg-emerald-50 !border-emerald-400 !border-s-emerald-600' : '!bg-white !border-slate-200 !border-s-blue-600' }} space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-sm font-semibold text-gray-900">Hafalan Hari Ini</h3>
                            @if ($todaySetoran->isNotEmpty())
                                <span class="dashboard-status-complete inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 text-xs font-semibold">✓ Sudah Setor</span>
                            @else
                                <span class="dashboard-status-waiting inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 text-xs font-semibold">⏳ Belum Ada</span>
                            @endif
                        </div>

                        @if ($todaySetoran->isNotEmpty())
                            <p class="text-2xl font-bold text-gray-900">{{ $todaySetoran->count() }} Setoran</p>
                            <ul class="space-y-2 border-t border-emerald-200/80 pt-3">
                                @foreach ($todaySetoran as $item)
                                    <li class="rounded-lg bg-white/90 border border-slate-200 p-3 text-sm text-gray-800">
                                        <span class="block font-semibold text-gray-900">{{ $item->surat }} · Ayat {{ $item->ayat }} (Juz {{ $item->juz }})</span>
                                        @if ($item->nilai !== null)
                                            <span class="block text-xs text-gray-600 mt-0.5">Nilai: {{ $formatNilai($item->nilai) }}</span>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        @else
                            <p class="text-sm text-gray-600">Belum ada setoran hafalan dicatat hari ini.</p>
                        @endif
                    </article>

                    {{-- Murojaah Hari Ini --}}
                    <article class="dashboard-record rounded-lg p-4 border-s-4 {{ $todayMurojaah->isNotEmpty() ? '!bg-emerald-50 !border-emerald-400 !border-s-emerald-600' : '!bg-white !border-slate-200 !border-s-blue-600' }} space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-sm font-semibold text-gray-900">Murojaah Hari Ini</h3>
                            @if ($todayMurojaah->isNotEmpty())
                                <span class="dashboard-status-complete inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 text-xs font-semibold">✓ Sudah Murojaah</span>
                            @else
                                <span class="dashboard-status-waiting inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 text-xs font-semibold">⏳ Belum Ada</span>
                            @endif
                        </div>

                        @if ($todayMurojaah->isNotEmpty())
                            <p class="text-2xl font-bold text-gray-900">{{ $todayMurojaah->count() }} Murojaah</p>
                            <ul class="space-y-2 border-t border-emerald-200/80 pt-3">
                                @foreach ($todayMurojaah as $item)
                                    <li class="rounded-lg bg-white/90 border border-slate-200 p-3 text-sm text-gray-800">
                                        <span class="block font-semibold text-gray-900">{{ $item->surat }} · Ayat {{ $item->ayat }} (Juz {{ $item->juz }})</span>
                                        @if ($item->nilai !== null)
                                            <span class="block text-xs text-gray-600 mt-0.5">Nilai: {{ $formatNilai($item->nilai) }}</span>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        @else
                            <p class="text-sm text-gray-600">Belum ada murojaah dicatat hari ini.</p>
                        @endif
                    </article>

                    {{-- Kehadiran Hari Ini --}}
                    <article class="dashboard-record rounded-lg p-4 border-s-4 {{ $todayPresensi->isNotEmpty() ? '!bg-emerald-50 !border-emerald-400 !border-s-emerald-600' : '!bg-white !border-slate-200 !border-s-blue-600' }} space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-sm font-semibold text-gray-900">Kehadiran Hari Ini</h3>
                            @if ($todayPresensi->isNotEmpty())
                                <span class="dashboard-status-complete inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 text-xs font-semibold">✓ Tercatat</span>
                            @else
                                <span class="dashboard-status-waiting inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 text-xs font-semibold">⏳ Belum Ada</span>
                            @endif
                        </div>

                        @if ($todayPresensi->isNotEmpty())
                            <div>
                                <p class="text-2xl font-bold text-gray-900">{{ $todayAttendanceCounts['hadir'] }} Hadir</p>
                                <p class="text-xs text-gray-600">dari {{ $todayPresensi->count() }} kegiatan hari ini</p>
                            </div>

                            <div class="flex flex-wrap gap-1.5">
                                @foreach (['hadir' => 'Hadir', 'izin' => 'Izin', 'sakit' => 'Sakit', 'alpha' => 'Alpha'] as $key => $label)
                                    @if ($todayAttendanceCounts[$key] > 0)
                                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $statusBadgeClass($key) }}">
                                            {{ $label }}: {{ $todayAttendanceCounts[$key] }}
                                        </span>
                                    @endif
                                @endforeach
                            </div>

                            <ul class="space-y-2 border-t border-emerald-200/80 pt-3">
                                @foreach ($todayPresensi as $item)
                                    <li class="rounded-lg bg-white/90 border border-slate-200 p-3 text-sm text-gray-800 flex items-start justify-between gap-2">
                                        <span class="font-semibold text-gray-900 min-w-0">
                                            {{ $item->presensiKegiatan?->activity_label ?? '-' }}
                                        </span>
                                        <span class="shrink-0 px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $statusBadgeClass($item->status) }}">
                                            {{ $statusLabel($item->status) }}
                                        </span>
                                    </li>
                                @endforeach
                            </ul>
                        @else
                            <p class="text-sm text-gray-600">Belum ada presensi kegiatan dicatat hari ini.</p>
                        @endif
                    </article>
                </div>
            </section>
        </div>
    </div>
</x-app-layout>
