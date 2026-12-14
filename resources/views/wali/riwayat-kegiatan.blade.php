@php
    $statusBadgeClass = static fn (?string $status): string => match (strtolower((string) $status)) {
        'hadir' => 'wali-badge-hadir',
        'izin' => 'wali-badge-izin',
        'sakit' => 'wali-badge-sakit',
        'alpha' => 'wali-badge-alpha',
        default => 'bg-slate-100 text-slate-700 border border-slate-300',
    };
@endphp

<x-app-layout title="Riwayat Kehadiran Santri">
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="font-semibold text-xl text-gray-800 leading-tight">
                    {{ __('Riwayat Kehadiran Santri') }}
                </h1>
                <p class="text-sm text-gray-600 mt-0.5">
                    Catatan kehadiran kegiatan harian santri bersama ustadz pengampu.
                </p>
            </div>
            <a href="{{ route('wali-murid.dashboard', $selectedChild ? ['santri_id' => $selectedChild->id] : []) }}"
               class="inline-flex min-h-[42px] w-full items-center justify-center rounded-xl border border-blue-200/90 bg-blue-50 px-4 py-2 text-center text-sm font-semibold text-blue-800 shadow-2xs transition-all duration-150 hover:border-blue-600 hover:bg-blue-600 hover:text-white sm:w-auto">
                ← Kembali ke Beranda
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if ($children->isNotEmpty())
                <section aria-label="Pilih santri" class="dashboard-panel bg-white border border-gray-200 rounded-lg p-5">
                    <p class="text-sm font-semibold text-gray-900 mb-3">Santri:</p>
                    <div class="flex flex-wrap items-center gap-2.5">
                        @if ($selectedChild)
                            <span aria-current="page"
                                  class="inline-flex min-h-[44px] items-center justify-center gap-1.5 rounded-xl bg-blue-700 px-4 py-2 text-sm font-semibold text-white border border-blue-700 shadow-xs">
                                <span aria-hidden="true">✓</span>
                                {{ $selectedChild->nama }}
                            </span>
                            @if ($children->count() > 1)
                                <a href="{{ route('wali-murid.dashboard') }}"
                                   class="inline-flex min-h-[44px] items-center justify-center rounded-xl border border-blue-200/90 bg-blue-50 px-4 py-2 text-sm font-semibold text-blue-800 shadow-2xs transition-all duration-150 hover:border-blue-600 hover:bg-blue-600 hover:text-white">
                                    Ganti Santri
                                </a>
                            @endif
                        @else
                            @foreach ($children as $child)
                                <a href="{{ route('wali-murid.riwayat-kegiatan.index', array_merge(request()->only(['bulan']), ['santri_id' => $child->id])) }}"
                                   class="inline-flex min-h-[44px] items-center justify-center rounded-xl border border-blue-200/90 bg-blue-50 px-4 py-2 text-sm font-semibold text-blue-800 shadow-2xs transition-all duration-150 hover:border-blue-600 hover:bg-blue-600 hover:text-white">
                                    {{ $child->nama }}
                                </a>
                            @endforeach
                        @endif
                    </div>
                </section>
            @endif

            <div class="bg-white overflow-hidden shadow-sm border border-gray-200 sm:rounded-lg p-6 space-y-6">
                <search class="block pb-6 border-b border-gray-200">
                    <form method="GET" action="{{ route('wali-murid.riwayat-kegiatan.index') }}" class="flex flex-wrap items-end gap-4">
                        @if ($selectedChild)
                            <input type="hidden" name="santri_id" value="{{ $selectedChild->id }}">
                        @endif

                        <div>
                            <label for="bulan" class="block text-xs font-semibold text-gray-700 mb-1">Filter Bulan</label>
                            <input id="bulan" type="month" name="bulan" value="{{ $selectedBulan }}"
                                   class="text-sm rounded-md border-gray-300 shadow-sm focus:border-blue-600 focus:ring-blue-600">
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <button type="submit"
                                    class="inline-flex min-h-[44px] items-center justify-center rounded-xl bg-blue-700 px-5 py-2 text-sm font-semibold text-white shadow-xs hover:bg-blue-800 transition">
                                Filter
                            </button>

                            @if ($selectedBulan)
                                <a href="{{ route('wali-murid.riwayat-kegiatan.index', request()->only(['santri_id'])) }}"
                                   class="inline-flex min-h-[44px] items-center justify-center rounded-xl border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50 transition">
                                    Semua Bulan
                                </a>
                            @endif
                        </div>
                    </form>
                </search>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    <div class="p-3.5 rounded-lg wali-badge-hadir">
                        <p class="text-xs font-semibold uppercase tracking-wider">Hadir</p>
                        <p class="text-2xl font-bold mt-0.5">{{ $attendanceCounts['hadir'] }}</p>
                    </div>
                    <div class="p-3.5 rounded-lg wali-badge-izin">
                        <p class="text-xs font-semibold uppercase tracking-wider">Izin</p>
                        <p class="text-2xl font-bold mt-0.5">{{ $attendanceCounts['izin'] }}</p>
                    </div>
                    <div class="p-3.5 rounded-lg wali-badge-sakit">
                        <p class="text-xs font-semibold uppercase tracking-wider">Sakit</p>
                        <p class="text-2xl font-bold mt-0.5">{{ $attendanceCounts['sakit'] }}</p>
                    </div>
                    <div class="p-3.5 rounded-lg wali-badge-alpha">
                        <p class="text-xs font-semibold uppercase tracking-wider">Alpha</p>
                        <p class="text-2xl font-bold mt-0.5">{{ $attendanceCounts['alpha'] }}</p>
                    </div>
                </div>

                <div class="responsive-table-wrapper" tabindex="0" role="region" aria-labelledby="wali-kehadiran-caption">
                    <h2 id="wali-kehadiran-caption" class="sr-only">Catatan Kehadiran Kegiatan Pondok</h2>
                    <table class="responsive-table min-w-full divide-y divide-gray-200 text-left text-sm text-gray-600">
                        <caption class="sr-only">Catatan kehadiran kegiatan pondok santri</caption>
                        <thead class="bg-gray-50 text-gray-700 uppercase font-semibold text-xs">
                            <tr>
                                <th scope="col" class="px-4 py-3">Tanggal &amp; Waktu</th>
                                <th scope="col" class="px-4 py-3">Santri</th>
                                <th scope="col" class="px-4 py-3">Kegiatan Pondok</th>
                                <th scope="col" class="px-4 py-3">Ustadz Pengampu</th>
                                <th scope="col" class="px-4 py-3">Status Kehadiran</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 bg-white">
                            @forelse ($presensiList as $presensi)
                                <tr class="hover:bg-gray-50">
                                    <td data-label="Tanggal &amp; Waktu" class="px-4 py-3 font-medium text-gray-900 whitespace-nowrap">
                                        {{ $presensi->presensiKegiatan?->tanggal ? \Carbon\Carbon::parse($presensi->presensiKegiatan->tanggal)->format('d/m/Y') : '-' }}
                                        <span class="text-gray-500 text-xs ms-1">({{ $presensi->presensiKegiatan?->jam_mulai ?? '-' }})</span>
                                    </td>
                                    <td data-label="Santri" class="px-4 py-3 font-semibold text-gray-900">
                                        <span class="block">{{ $presensi->santri->nama ?? '-' }}</span>
                                        <span class="mt-1 inline-flex items-center rounded-md border border-blue-200 bg-blue-50 px-2 py-0.5 font-mono text-[11px] font-semibold text-blue-800">NIS: {{ $presensi->santri?->nis ?? '-' }}</span>
                                    </td>
                                    <td data-label="Kegiatan Pondok" class="px-4 py-3 font-medium text-blue-900">
                                        {{ $presensi->presensiKegiatan?->activity_label ?? '-' }}
                                    </td>
                                    <td data-label="Ustadz Pengampu" class="px-4 py-3 text-gray-700">
                                        {{ $presensi->presensiKegiatan?->ustadz?->name ?? '-' }}
                                    </td>
                                    <td data-label="Status Kehadiran" class="px-4 py-3">
                                        <span class="inline-block px-2.5 py-1 rounded-full text-xs font-semibold capitalize {{ $statusBadgeClass($presensi->status) }}">
                                            {{ $presensi->status }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-6 text-center text-gray-500">
                                        Tidak ada riwayat kehadiran santri.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
