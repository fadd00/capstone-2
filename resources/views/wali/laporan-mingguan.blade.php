@php
    $formatNilai = static fn ($nilai): string => $nilai !== null
        ? rtrim(rtrim(number_format((float) $nilai, 2, '.', ''), '0'), '.')
        : '-';
@endphp

<x-app-layout title="Laporan Mingguan Tahfidz">
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="font-semibold text-xl text-gray-800 leading-tight">
                    {{ __('Laporan Mingguan Tahfidz') }}
                </h1>
                <p class="text-sm text-gray-600 mt-0.5">
                    Periode: {{ $startDate->locale('id')->translatedFormat('d M Y') }} – {{ $endDate->locale('id')->translatedFormat('d M Y') }}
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
                    <div class="flex flex-wrap gap-2.5">
                        @foreach ($children as $child)
                            @php $isSelected = $selectedChild?->id === $child->id; @endphp
                            <a href="{{ route('wali-murid.laporan-mingguan.index', array_merge(request()->only(['tanggal_mulai', 'tanggal_selesai']), ['santri_id' => $child->id])) }}"
                               @if ($isSelected) aria-current="page" @endif
                               class="inline-flex min-h-[44px] items-center justify-center gap-1.5 rounded-xl px-4 py-2 text-sm font-semibold shadow-2xs transition-all duration-150 {{ $isSelected ? 'bg-blue-700 text-white border border-blue-700 shadow-xs' : 'border border-blue-200/90 bg-blue-50 text-blue-800 hover:border-blue-600 hover:bg-blue-600 hover:text-white' }}">
                                @if ($isSelected)<span aria-hidden="true">✓</span>@endif
                                {{ $child->nama }}
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif

            <div class="bg-white overflow-hidden shadow-sm border border-gray-200 sm:rounded-lg p-6 space-y-6">
                <search class="block pb-6 border-b border-gray-200">
                    <form method="GET" action="{{ route('wali-murid.laporan-mingguan.index') }}" class="flex flex-wrap items-end gap-4">
                        @if ($selectedChild)
                            <input type="hidden" name="santri_id" value="{{ $selectedChild->id }}">
                        @endif

                        <div>
                            <label for="tanggal_mulai" class="block text-xs font-semibold text-gray-700 mb-1">Dari Tanggal</label>
                            <input id="tanggal_mulai" type="date" name="tanggal_mulai"
                                   value="{{ request('tanggal_mulai', $startDate->toDateString()) }}"
                                   class="text-sm rounded-md border-gray-300 shadow-sm focus:border-blue-600 focus:ring-blue-600">
                        </div>

                        <div>
                            <label for="tanggal_selesai" class="block text-xs font-semibold text-gray-700 mb-1">Sampai Tanggal</label>
                            <input id="tanggal_selesai" type="date" name="tanggal_selesai"
                                   value="{{ request('tanggal_selesai', $endDate->toDateString()) }}"
                                   class="text-sm rounded-md border-gray-300 shadow-sm focus:border-blue-600 focus:ring-blue-600">
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <button type="submit"
                                    class="inline-flex min-h-[44px] items-center justify-center rounded-xl bg-blue-700 px-5 py-2 text-sm font-semibold text-white shadow-xs hover:bg-blue-800 transition">
                                Filter
                            </button>

                            @if (request()->filled('tanggal_mulai') || request()->filled('tanggal_selesai'))
                                <a href="{{ route('wali-murid.laporan-mingguan.index', request()->only(['santri_id'])) }}"
                                   class="inline-flex min-h-[44px] items-center justify-center rounded-xl border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50 transition">
                                    Minggu Ini
                                </a>
                            @endif
                        </div>
                    </form>
                </search>

                <section class="space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 id="wali-ziyadah-caption" class="text-base font-semibold text-gray-900 flex items-center">
                            <span aria-hidden="true" class="w-2.5 h-2.5 bg-blue-700 rounded-full inline-block me-2"></span>
                            Setoran Hafalan Baru (Ziyadah)
                        </h2>
                        <span class="inline-flex items-center rounded-full border border-blue-200 bg-blue-50 px-3 py-0.5 text-xs font-semibold text-blue-800">
                            {{ $setoranList->count() }} catatan
                        </span>
                    </div>

                    <div class="responsive-table-wrapper" tabindex="0" role="region" aria-labelledby="wali-ziyadah-caption">
                        <table class="responsive-table min-w-full divide-y divide-gray-200 text-left text-sm text-gray-600">
                            <caption class="sr-only">Rekap setoran hafalan baru ziyadah</caption>
                            <thead class="bg-gray-50 text-gray-700 uppercase font-semibold text-xs">
                                <tr>
                                    <th scope="col" class="px-4 py-3">Tanggal</th>
                                    <th scope="col" class="px-4 py-3">Santri</th>
                                    <th scope="col" class="px-4 py-3">Surat (Juz / Ayat)</th>
                                    <th scope="col" class="px-4 py-3">Nilai</th>
                                    <th scope="col" class="px-4 py-3">Ustadz Pembimbing</th>
                                    <th scope="col" class="px-4 py-3">Catatan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 bg-white">
                                @forelse ($setoranList as $setoran)
                                    <tr class="hover:bg-gray-50">
                                        <td data-label="Tanggal" class="px-4 py-3 font-medium text-gray-900 whitespace-nowrap">
                                            {{ $setoran->tanggal ? \Carbon\Carbon::parse($setoran->tanggal)->format('d/m/Y') : '-' }}
                                        </td>
                                        <td data-label="Santri" class="px-4 py-3 font-semibold text-gray-900">
                                            <span class="block">{{ $setoran->santri->nama ?? '-' }}</span>
                                            <span class="mt-1 inline-flex items-center rounded-md border border-blue-200 bg-blue-50 px-2 py-0.5 font-mono text-[11px] font-semibold text-blue-800">NIS: {{ $setoran->santri?->nis ?? '-' }}</span>
                                        </td>
                                        <td data-label="Surat (Juz / Ayat)" class="px-4 py-3 font-semibold text-blue-900">
                                            {{ $setoran->surat }} (Juz {{ $setoran->juz }}, Ayat {{ $setoran->ayat }})
                                        </td>
                                        <td data-label="Nilai" class="px-4 py-3 font-bold text-blue-700">
                                            {{ $formatNilai($setoran->nilai) }}
                                        </td>
                                        <td data-label="Ustadz Pembimbing" class="px-4 py-3 text-gray-700">
                                            {{ $setoran->ustadz->name ?? '-' }}
                                        </td>
                                        <td data-label="Catatan" class="px-4 py-3 text-gray-600">
                                            {{ $setoran->catatan ?: '-' }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="px-4 py-6 text-center text-gray-500">
                                            Tidak ada riwayat setoran ziyadah pada periode ini.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 id="wali-murojaah-caption" class="text-base font-semibold text-gray-900 flex items-center">
                            <span aria-hidden="true" class="w-2.5 h-2.5 bg-teal-600 rounded-full inline-block me-2"></span>
                            Murojaah Hafalan
                        </h2>
                        <span class="inline-flex items-center rounded-full border border-teal-200 bg-teal-50 px-3 py-0.5 text-xs font-semibold text-teal-800">
                            {{ $murojaahList->count() }} catatan
                        </span>
                    </div>

                    <div class="responsive-table-wrapper" tabindex="0" role="region" aria-labelledby="wali-murojaah-caption">
                        <table class="responsive-table min-w-full divide-y divide-gray-200 text-left text-sm text-gray-600">
                            <caption class="sr-only">Rekap murojaah hafalan</caption>
                            <thead class="bg-gray-50 text-gray-700 uppercase font-semibold text-xs">
                                <tr>
                                    <th scope="col" class="px-4 py-3">Tanggal</th>
                                    <th scope="col" class="px-4 py-3">Santri</th>
                                    <th scope="col" class="px-4 py-3">Surat (Juz / Ayat)</th>
                                    <th scope="col" class="px-4 py-3">Nilai</th>
                                    <th scope="col" class="px-4 py-3">Ustadz Pembimbing</th>
                                    <th scope="col" class="px-4 py-3">Catatan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 bg-white">
                                @forelse ($murojaahList as $murojaah)
                                    <tr class="hover:bg-gray-50">
                                        <td data-label="Tanggal" class="px-4 py-3 font-medium text-gray-900 whitespace-nowrap">
                                            {{ $murojaah->tanggal ? \Carbon\Carbon::parse($murojaah->tanggal)->format('d/m/Y') : '-' }}
                                        </td>
                                        <td data-label="Santri" class="px-4 py-3 font-semibold text-gray-900">
                                            <span class="block">{{ $murojaah->santri->nama ?? '-' }}</span>
                                            <span class="mt-1 inline-flex items-center rounded-md border border-blue-200 bg-blue-50 px-2 py-0.5 font-mono text-[11px] font-semibold text-blue-800">NIS: {{ $murojaah->santri?->nis ?? '-' }}</span>
                                        </td>
                                        <td data-label="Surat (Juz / Ayat)" class="px-4 py-3 font-semibold text-teal-900">
                                            {{ $murojaah->surat }} (Juz {{ $murojaah->juz }}, Ayat {{ $murojaah->ayat }})
                                        </td>
                                        <td data-label="Nilai" class="px-4 py-3 font-bold text-teal-700">
                                            {{ $formatNilai($murojaah->nilai) }}
                                        </td>
                                        <td data-label="Ustadz Pembimbing" class="px-4 py-3 text-gray-700">
                                            {{ $murojaah->ustadz->name ?? '-' }}
                                        </td>
                                        <td data-label="Catatan" class="px-4 py-3 text-gray-600">
                                            {{ $murojaah->catatan ?: '-' }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="px-4 py-6 text-center text-gray-500">
                                            Tidak ada riwayat murojaah pada periode ini.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
        </div>
    </div>
</x-app-layout>
