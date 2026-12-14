<x-app-layout title="Setoran Hafalan">
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <h1 class="min-w-0 max-w-full overflow-x-auto whitespace-nowrap font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Setoran Hafalan') }}
            </h1>
            <a href="{{ route('ustadz.setoran-hafalan.create') }}" class="inline-flex min-h-[42px] w-full items-center justify-center rounded-xl bg-emerald-700 px-4 py-2 text-center text-sm font-semibold text-white shadow-xs hover:bg-emerald-800 sm:w-auto">
                + Input Setoran
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if(session('success'))
                <div role="status" aria-live="polite" class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-lg text-sm">
                    {{ session('success') }}
                </div>
            @endif

            <div class="bg-white overflow-hidden shadow-sm border border-gray-200 sm:rounded-lg p-6">
                @isset($pertemuanList)
                    {{-- Halaman utama: satu baris per pertemuan sesi tahfidz --}}
                    <div class="responsive-table-wrapper" tabindex="0" role="region" aria-labelledby="pertemuan-caption">
                        <table class="responsive-table min-w-full divide-y divide-gray-200 text-left text-sm text-gray-600">
                            <caption id="pertemuan-caption" class="sr-only">Riwayat setoran per sesi tahfidz</caption>
                            <thead class="bg-gray-50 text-gray-700 uppercase font-semibold text-xs">
                                <tr>
                                    <th scope="col" class="px-4 py-3">Tanggal</th>
                                    <th scope="col" class="px-4 py-3">Sesi / Jenis</th>
                                    <th scope="col" class="px-4 py-3 text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 bg-white">
                                @forelse($pertemuanList as $item)
                                    <tr class="hover:bg-gray-50">
                                        <td data-label="Tanggal" class="px-4 py-3 font-medium text-gray-900 whitespace-nowrap">{{ $item->tanggal->format('d/m/Y') }}</td>
                                        <td data-label="Sesi / Jenis" class="px-4 py-3">
                                            <span class="block font-semibold text-gray-900">{{ $item->activity_label }}</span>
                                            <span class="text-xs text-gray-600">{{ $item->ziyadah_count }} Ziyadah · {{ $item->sabaqi_count }} Murojaah Sabaqi</span>
                                        </td>
                                        <td data-label="Aksi" data-action-columns="1" class="px-4 py-3 text-center">
                                            <a href="{{ route('ustadz.setoran-hafalan.index', ['sesi' => $item->id]) }}" class="inline-flex min-h-[38px] items-center justify-center gap-1.5 rounded-lg border border-blue-200/90 bg-blue-50 px-3 py-1.5 text-xs font-semibold text-blue-700 shadow-2xs transition-all duration-150 hover:border-blue-600 hover:bg-blue-600 hover:text-white"><svg class="h-3.5 w-3.5 shrink-0" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.25 12s3.5-6 9.75-6 9.75 6 9.75 6-3.5 6-9.75 6-9.75-6-9.75-6Z"/><circle cx="12" cy="12" r="2.5" stroke-width="1.8"/></svg>Detail</a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="px-4 py-6 text-center text-gray-500">Belum ada catatan setoran hafalan.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if($pertemuanList->hasPages())
                        <div class="mt-4">{{ $pertemuanList->links() }}</div>
                    @endif
                @else
                    {{-- Detail satu pertemuan --}}
                    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                        <h2 class="text-sm font-semibold text-gray-900">{{ $sesi->activity_label }} — {{ $sesi->tanggal->translatedFormat('l, d/m/Y') }}</h2>
                        <a href="{{ route('ustadz.setoran-hafalan.index') }}" class="text-xs font-semibold text-emerald-700 underline">&larr; Kembali</a>
                    </div>
                    <div class="responsive-table-wrapper" tabindex="0" role="region" aria-labelledby="setoran-table-caption">
                        <table class="responsive-table min-w-full divide-y divide-gray-200 text-left text-sm text-gray-600">
                            <caption id="setoran-table-caption" class="sr-only">Setoran {{ $sesi->activity_label }} {{ $sesi->tanggal->format('d/m/Y') }}</caption>
                            <thead class="bg-gray-50 text-gray-700 uppercase font-semibold text-xs">
                                <tr>
                                    <th scope="col" class="px-4 py-3">Tanggal</th>
                                    <th scope="col" class="px-4 py-3">Santri</th>
                                    <th scope="col" class="px-4 py-3">Sesi / Jenis</th>
                                    <th scope="col" class="px-4 py-3">Surat (Juz / Ayat)</th>
                                    <th scope="col" class="px-4 py-3">Nilai</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 bg-white">
                                @foreach($setoranList as $item)
                                    <tr class="hover:bg-gray-50">
                                        <td data-label="Tanggal" class="px-4 py-3 font-medium text-gray-900 whitespace-nowrap">{{ $item->tanggal->format('d/m/Y') }}</td>
                                        <td data-label="Santri" class="px-4 py-3 font-medium text-gray-900">{{ $item->santri->nama ?? '-' }}</td>
                                        <td data-label="Sesi / Jenis" class="px-4 py-3 text-xs">{{ $sesi->activity_label }}<span class="block font-semibold text-gray-800">{{ $item->jenis_label }}</span></td>
                                        <td data-label="Surat (Juz / Ayat)" class="px-4 py-3 font-semibold text-gray-800">{{ $item->surat }} (Juz {{ $item->juz }}, Ayat {{ $item->ayat }})</td>
                                        <td data-label="Nilai" class="px-4 py-3 font-bold text-emerald-700">{{ $item->nilai }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endisset
            </div>
        </div>
    </div>
</x-app-layout>
