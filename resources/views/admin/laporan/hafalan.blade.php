<x-app-layout title="Laporan Setoran Hafalan">
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <h1 class="min-w-0 max-w-full overflow-x-auto whitespace-nowrap font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Laporan Setoran Hafalan') }}
            </h1>
            <div class="grid grid-cols-2 gap-2.5 sm:flex sm:items-center">
                <a href="{{ route('admin.laporan.export', array_merge(request()->query(), ['laporan' => 'hafalan', 'format' => 'pdf'])) }}" class="inline-flex min-h-[42px] w-full items-center justify-center rounded-xl bg-rose-700 px-3 py-2 text-center text-xs font-semibold text-white shadow-xs hover:bg-rose-800 sm:w-auto">
                    Ekspor PDF
                </a>
                <a href="{{ route('admin.laporan.export', array_merge(request()->query(), ['laporan' => 'hafalan', 'format' => 'excel'])) }}" class="inline-flex min-h-[42px] w-full items-center justify-center rounded-xl bg-emerald-700 px-3 py-2 text-center text-xs font-semibold text-white shadow-xs hover:bg-emerald-800 sm:w-auto">
                    Ekspor Excel
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if ($errors->any())
                <div role="alert" class="p-4 bg-red-50 border border-red-200 text-red-700 rounded-lg text-sm">
                    <ul class="list-disc list-inside space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            <div class="bg-white overflow-hidden shadow-sm border border-gray-200 sm:rounded-lg p-6">
                <search class="block mb-6 pb-6 border-b">
                    <p class="mb-4 text-xs text-gray-500">Rentang tanggal opsional; kosongkan untuk menampilkan seluruh riwayat.</p>
                    <form method="GET" action="{{ route('admin.laporan.hafalan') }}" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                        <div>
                            <label for="filter-nis" class="block text-xs font-medium text-gray-700 mb-1">NIS Santri</label>
                            <input id="filter-nis" type="search" inputmode="numeric" name="nis" value="{{ request('nis') }}" list="filter-santri-options" placeholder="Cari NIS Santri (contoh: 2026001)..." class="w-full text-xs rounded-md border-gray-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600">
                            <datalist id="filter-santri-options">
                                @foreach($santriList as $santri)
                                    <option value="{{ $santri->nis }}">{{ $santri->nis }} - {{ $santri->nama }}</option>
                                @endforeach
                            </datalist>
                        </div>

                        <div>
                            <label for="filter-ustadz" class="block text-xs font-medium text-gray-700 mb-1">Ustadz</label>
                            <select id="filter-ustadz" name="ustadz_id" class="w-full text-xs rounded-md border-gray-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600">
                                <option value="">-- Semua Ustadz --</option>
                                @foreach($ustadzList as $ustadz)
                                    <option value="{{ $ustadz->id }}" {{ (string) request('ustadz_id') === (string) $ustadz->id ? 'selected' : '' }}>{{ $ustadz->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="filter-tingkatan" class="block text-xs font-medium text-gray-700 mb-1">Tingkatan</label>
                            <select id="filter-tingkatan" name="tingkatan" class="w-full text-xs rounded-md border-gray-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600">
                                <option value="">-- Semua Tingkatan --</option>
                                <option value="tsanawiyah" {{ request('tingkatan') == 'tsanawiyah' ? 'selected' : '' }}>Tsanawiyah</option>
                                <option value="aliyah" {{ request('tingkatan') == 'aliyah' ? 'selected' : '' }}>Aliyah</option>
                                <option value="takhassus" {{ request('tingkatan') == 'takhassus' ? 'selected' : '' }}>Takhassus</option>
                                <option value="mahasiswa" {{ request('tingkatan') == 'mahasiswa' ? 'selected' : '' }}>Mahasiswa</option>
                            </select>
                        </div>

                        <div>
                            <label for="filter-jenis" class="block text-xs font-medium text-gray-700 mb-1">Jenis</label>
                            <select id="filter-jenis" name="jenis" class="w-full text-xs rounded-md border-gray-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600">
                                <option value="">-- Semua Jenis --</option>
                                @foreach(\App\Models\SetoranHafalan::JENIS as $value => $label)
                                    <option value="{{ $value }}" @selected(request('jenis') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="filter-bulan" class="block text-xs font-medium text-gray-700 mb-1">Bulan</label>
                            <input id="filter-bulan" type="month" name="bulan" value="{{ request('bulan') }}" class="w-full text-xs rounded-md border-gray-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600">
                        </div>

                        <div>
                            <label for="filter-dari-tanggal" class="block text-xs font-medium text-gray-700 mb-1">Dari Tanggal</label>
                            <input id="filter-dari-tanggal" type="date" name="dari_tanggal" value="{{ request('dari_tanggal') }}" class="w-full text-xs rounded-md border-gray-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600">
                        </div>

                        <div>
                            <label for="filter-sampai-tanggal" class="block text-xs font-medium text-gray-700 mb-1">Sampai Tanggal</label>
                            <input id="filter-sampai-tanggal" type="date" name="sampai_tanggal" value="{{ request('sampai_tanggal') }}" class="w-full text-xs rounded-md border-gray-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600">
                        </div>

                        <div class="grid w-full grid-cols-2 items-end gap-2 md:flex md:w-auto md:gap-0 md:space-x-2">
                            <button type="submit" class="w-full rounded-md bg-blue-700 px-4 py-2 text-xs font-semibold text-white hover:bg-blue-800 md:w-auto">Filter</button>
                            <a href="{{ route('admin.laporan.hafalan') }}" class="w-full rounded-md border border-gray-300 px-4 py-2 text-center text-xs text-gray-700 hover:bg-gray-50 md:w-auto md:text-left">Reset</a>
                        </div>
                    </form>
                </search>

                <div class="responsive-table-wrapper" tabindex="0" role="region" aria-labelledby="lap-hafalan-caption">
                    <table class="responsive-table min-w-full divide-y divide-gray-200 text-left text-sm text-gray-600">
                        <caption id="lap-hafalan-caption" class="sr-only">Rekap laporan setoran hafalan</caption>
                        <thead class="bg-gray-50 text-gray-700 uppercase font-semibold text-xs">
                            <tr>
                                <th scope="col" class="px-4 py-3">Tanggal</th>
                                <th scope="col" class="px-4 py-3">Santri</th>
                                <th scope="col" class="px-4 py-3">Ustadz Pembina</th>
                                <th scope="col" class="px-4 py-3">Sesi / Jenis</th>
                                <th scope="col" class="px-4 py-3">Surat (Juz / Ayat)</th>
                                <th scope="col" class="px-4 py-3">Nilai</th>
                                <th scope="col" class="px-4 py-3">Catatan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 bg-white">
                            @forelse($hafalanList as $item)
                                <tr class="hover:bg-gray-50">
                                    <td data-label="Tanggal" class="px-4 py-3 font-medium text-gray-900 whitespace-nowrap">
                                        {{ $item->tanggal ? \Carbon\Carbon::parse($item->tanggal)->format('Y-m-d') : '-' }}
                                    </td>
                                    <td data-label="Santri" class="px-4 py-3 font-semibold text-gray-900">
                                        <span class="block">{{ $item->santri->nama ?? '-' }}</span>
                                        <span class="mt-1 inline-flex items-center rounded-md border border-blue-200 bg-blue-50 px-2 py-0.5 font-mono text-[11px] font-semibold text-blue-800">NIS: {{ $item->santri?->nis ?? '-' }}</span>
                                    </td>
                                    <td data-label="Ustadz Pembina" class="px-4 py-3 text-xs text-gray-600">
                                        {{ $item->ustadz->name ?? '-' }}
                                    </td>
                                    <td data-label="Sesi / Jenis" class="px-4 py-3 text-xs">{{ $item->presensiKegiatan?->kegiatanPondok?->nama_kegiatan ?? '-' }}<span class="block font-semibold text-gray-800">{{ $item->jenis_label }}</span></td>
                                    <td data-label="Surat (Juz / Ayat)" class="px-4 py-3 font-semibold text-emerald-800">{{ $item->surat }} (Juz {{ $item->juz }}, Ayat {{ $item->ayat }})</td>
                                    <td data-label="Nilai" class="px-4 py-3 font-bold text-emerald-700">{{ $item->nilai ?? '-' }}</td>
                                    <td data-label="Catatan" class="px-4 py-3 text-xs italic text-gray-600">{{ $item->catatan ?: '-' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-4 py-6 text-center text-gray-500">Tidak ada data setoran hafalan yang sesuai filter.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($hafalanList->hasPages())
                    <div class="mt-4">{{ $hafalanList->links() }}</div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
