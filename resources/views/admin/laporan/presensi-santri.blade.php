<x-app-layout title="Laporan Presensi Santri Global">
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <h1 class="min-w-0 max-w-full overflow-x-auto whitespace-nowrap font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Laporan Presensi Santri Global') }}
            </h1>
            <div class="grid grid-cols-2 gap-2.5 sm:flex sm:items-center">
                <a href="{{ route('admin.laporan.export', array_merge(request()->query(), ['laporan' => 'presensi-santri', 'format' => 'pdf'])) }}" class="inline-flex min-h-[42px] w-full items-center justify-center rounded-xl bg-rose-700 px-3 py-2 text-center text-xs font-semibold text-white shadow-xs hover:bg-rose-800 sm:w-auto">
                    Ekspor PDF
                </a>
                <a href="{{ route('admin.laporan.export', array_merge(request()->query(), ['laporan' => 'presensi-santri', 'format' => 'excel'])) }}" class="inline-flex min-h-[42px] w-full items-center justify-center rounded-xl bg-emerald-700 px-3 py-2 text-center text-xs font-semibold text-white shadow-xs hover:bg-emerald-800 sm:w-auto">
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
                    <form method="GET" action="{{ route('admin.laporan.presensi-santri') }}" class="grid grid-cols-1 md:grid-cols-7 gap-4">
                        <div>
                            <label for="filter-status" class="block text-xs font-medium text-gray-700 mb-1">Status Kehadiran</label>
                            <select id="filter-status" name="status" class="w-full text-xs rounded-md border-gray-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600">
                                <option value="">-- Semua Status --</option>
                                <option value="hadir" {{ request('status') == 'hadir' ? 'selected' : '' }}>Hadir</option>
                                <option value="izin" {{ request('status') == 'izin' ? 'selected' : '' }}>Izin</option>
                                <option value="sakit" {{ request('status') == 'sakit' ? 'selected' : '' }}>Sakit</option>
                                <option value="alpha" {{ request('status') == 'alpha' ? 'selected' : '' }}>Alpha</option>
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
                            <label for="filter-nis" class="block text-xs font-medium text-gray-700 mb-1">NIS Santri</label>
                            <input id="filter-nis" type="search" inputmode="numeric" name="nis" value="{{ request('nis') }}" list="filter-santri-options" placeholder="Cari NIS Santri (contoh: 2026001)..." class="w-full text-xs rounded-md border-gray-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600">
                            <datalist id="filter-santri-options">
                                @foreach($santriList as $santri)
                                    <option value="{{ $santri->nis }}">{{ $santri->nis }} - {{ $santri->nama }}</option>
                                @endforeach
                            </datalist>
                        </div>

                        <div>
                            <label for="filter-kegiatan" class="block text-xs font-medium text-gray-700 mb-1">Kegiatan Pondok</label>
                            <select id="filter-kegiatan" name="kegiatan_pondok_id" class="w-full text-xs rounded-md border-gray-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600">
                                <option value="">-- Semua Kegiatan --</option>
                                @foreach($kegiatanList as $kegiatan)
                                    <option value="{{ $kegiatan->id }}" {{ (string) request('kegiatan_pondok_id') === (string) $kegiatan->id ? 'selected' : '' }}>{{ $kegiatan->nama_kegiatan }}</option>
                                @endforeach
                            </select>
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
                            <a href="{{ route('admin.laporan.presensi-santri') }}" class="w-full rounded-md border border-gray-300 px-4 py-2 text-center text-xs text-gray-700 hover:bg-gray-50 md:w-auto md:text-left">Reset</a>
                        </div>
                    </form>
                </search>

                <div class="responsive-table-wrapper" tabindex="0" role="region" aria-labelledby="lap-presensi-santri-caption">
                    <table class="responsive-table min-w-full divide-y divide-gray-200 text-left text-sm text-gray-600">
                        <caption id="lap-presensi-santri-caption" class="sr-only">Rekap laporan presensi santri global</caption>
                        <thead class="bg-gray-50 text-gray-700 uppercase font-semibold text-xs">
                            <tr>
                                <th scope="col" class="px-4 py-3">Tanggal</th>
                                <th scope="col" class="px-4 py-3">Santri</th>
                                <th scope="col" class="px-4 py-3">Tingkatan / Kelas</th>
                                <th scope="col" class="px-4 py-3">Kegiatan Pondok</th>
                                <th scope="col" class="px-4 py-3">Ustadz Pengampu</th>
                                <th scope="col" class="px-4 py-3">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 bg-white">
                            @forelse($presensiSantriList as $presensi)
                                <tr class="hover:bg-gray-50">
                                    <td data-label="Tanggal" class="px-4 py-3 font-medium text-gray-900 whitespace-nowrap">
                                        {{ $presensi->presensiKegiatan?->tanggal ? \Carbon\Carbon::parse($presensi->presensiKegiatan->tanggal)->format('Y-m-d') : '-' }}
                                    </td>
                                    <td data-label="Santri" class="px-4 py-3 font-semibold text-gray-900">
                                        <span class="block">{{ $presensi->santri->nama ?? '-' }}</span>
                                        <span class="mt-1 inline-flex items-center rounded-md border border-blue-200 bg-blue-50 px-2 py-0.5 font-mono text-[11px] font-semibold text-blue-800">NIS: {{ $presensi->santri?->nis ?? '-' }}</span>
                                    </td>
                                    <td data-label="Tingkatan / Kelas" class="px-4 py-3 text-xs">{{ strtoupper($presensi->santri->tingkatan ?? '-') }} / {{ $presensi->santri?->kelas_label ?? "-" }}</td>
                                    <td data-label="Kegiatan Pondok" class="px-4 py-3 font-medium text-emerald-800">
                                        {{ $presensi->presensiKegiatan?->activity_label ?? '-' }}
                                    </td>
                                    <td data-label="Ustadz Pengampu" class="px-4 py-3 text-xs text-gray-600">
                                        {{ $presensi->presensiKegiatan?->ustadz?->name ?? '-' }}
                                    </td>
                                    <td data-label="Status" class="px-4 py-3">
                                        @php
                                            $status = strtolower($presensi->status);
                                            $statusStyles = [
                                                'hadir' => 'background-color: #d1fae5 !important; color: #065f46 !important; border: 1px solid #6ee7b7 !important;',
                                                'izin' => 'background-color: #dbeafe !important; color: #1e40af !important; border: 1px solid #93c5fd !important;',
                                                'sakit' => 'background-color: #fef3c7 !important; color: #92400e !important; border: 1px solid #fcd34d !important;',
                                                'alpha' => 'background-color: #ffe4e6 !important; color: #9f1239 !important; border: 1px solid #fda4af !important;',
                                            ];
                                        @endphp
                                        <span class="px-2 py-1 rounded-full text-xs font-semibold
                                            {{ $status === 'hadir' ? '!bg-emerald-100 !text-emerald-800 !border !border-emerald-300' : '' }}
                                            {{ $status === 'izin' ? '!bg-blue-100 !text-blue-800 !border !border-blue-300' : '' }}
                                            {{ $status === 'sakit' ? '!bg-amber-100 !text-amber-800 !border !border-amber-300' : '' }}
                                            {{ $status === 'alpha' ? '!bg-rose-100 !text-rose-800 !border !border-rose-300' : '' }}
                                        " style="{{ $statusStyles[$status] ?? '' }}">
                                            {{ $presensi->status }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-4 py-6 text-center text-gray-500">Tidak ada rekaman presensi santri yang sesuai filter.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($presensiSantriList->hasPages())
                    <div class="mt-4">{{ $presensiSantriList->links() }}</div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
