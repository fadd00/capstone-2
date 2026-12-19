<x-app-layout title="Laporan Presensi Ustadz Global">
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <h1 class="min-w-0 max-w-full overflow-x-auto whitespace-nowrap font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Laporan Presensi Ustadz Global') }}
            </h1>
            <div class="grid grid-cols-2 gap-2.5 sm:flex sm:items-center">
                <a href="{{ route('admin.laporan.export', array_merge(request()->query(), ['laporan' => 'presensi-ustadz', 'format' => 'pdf'])) }}" class="inline-flex min-h-[42px] w-full items-center justify-center rounded-xl bg-rose-700 px-3 py-2 text-center text-xs font-semibold text-white shadow-xs hover:bg-rose-800 sm:w-auto">
                    Ekspor PDF
                </a>
                <a href="{{ route('admin.laporan.export', array_merge(request()->query(), ['laporan' => 'presensi-ustadz', 'format' => 'excel'])) }}" class="inline-flex min-h-[42px] w-full items-center justify-center rounded-xl bg-emerald-700 px-3 py-2 text-center text-xs font-semibold text-white shadow-xs hover:bg-emerald-800 sm:w-auto">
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
                    <form method="GET" action="{{ route('admin.laporan.presensi-ustadz') }}" class="grid grid-cols-1 md:grid-cols-6 gap-4">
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
                            <label for="filter-kegiatan" class="block text-xs font-medium text-gray-700 mb-1">Kegiatan Pondok</label>
                            <select id="filter-kegiatan" name="kegiatan_pondok_id" class="w-full text-xs rounded-md border-gray-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600">
                                <option value="">-- Semua Kegiatan --</option>
                                @foreach($kegiatanList as $kegiatan)
                                    <option value="{{ $kegiatan->id }}" {{ (string) request('kegiatan_pondok_id') === (string) $kegiatan->id ? 'selected' : '' }}>{{ $kegiatan->nama_kegiatan }}</option>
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
                            <a href="{{ route('admin.laporan.presensi-ustadz') }}" class="w-full rounded-md border border-gray-300 px-4 py-2 text-center text-xs text-gray-700 hover:bg-gray-50 md:w-auto md:text-left">Reset</a>
                        </div>
                    </form>
                </search>

                <div class="responsive-table-wrapper" tabindex="0" role="region" aria-labelledby="lap-presensi-ustadz-caption">
                    <table class="responsive-table min-w-full divide-y divide-gray-200 text-left text-sm text-gray-600">
                        <caption id="lap-presensi-ustadz-caption" class="sr-only">Rekap laporan presensi ustadz global</caption>
                        <thead class="bg-gray-50 text-gray-700 uppercase font-semibold text-xs">
                            <tr>
                                <th scope="col" class="px-4 py-3">Tanggal</th>
                                <th scope="col" class="px-4 py-3">Hari &amp; Jam</th>
                                <th scope="col" class="px-4 py-3">Ustadz</th>
                                <th scope="col" class="px-4 py-3">Kegiatan Pondok</th>
                                <th scope="col" class="px-4 py-3">Foto Bukti</th>
                                <th scope="col" class="px-4 py-3">Materi</th>
                                <th scope="col" class="px-4 py-3">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 bg-white">
                            @forelse($presensiList as $presensi)
                                <tr class="hover:bg-gray-50">
                                    <td data-label="Tanggal" class="px-4 py-3 font-medium text-gray-900 whitespace-nowrap">
                                        {{ $presensi->tanggal ? \Carbon\Carbon::parse($presensi->tanggal)->format('Y-m-d') : '-' }}
                                    </td>
                                    <td data-label="Hari & Jam" class="px-4 py-3 text-xs">{{ $presensi->hari ?? '-' }}, {{ $presensi->jam_mulai ?? '-' }}</td>
                                    <td data-label="Ustadz" class="px-4 py-3 font-semibold text-gray-900">
                                        {{ $presensi->ustadz->name ?? '-' }}
                                    </td>
                                    <td data-label="Kegiatan Pondok" class="px-4 py-3 font-medium text-emerald-800">
                                        {{ $presensi->activity_label ?? '-' }}
                                    </td>
                                    <td data-label="Foto Bukti" class="px-4 py-3">
                                        @if($presensi->foto_bukti)
                                            <a href="{{ route('presensi-kegiatan.photo', $presensi->id) }}" target="_blank" rel="noopener noreferrer">
                                                <img src="{{ route('presensi-kegiatan.photo', $presensi->id) }}" alt="Bukti foto kehadiran" loading="lazy" class="h-14 w-20 rounded border border-gray-200 object-cover">
                                            </a>
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td data-label="Materi" class="px-4 py-3 text-xs text-gray-600">{{ $presensi->materi ?? '-' }}</td>
                                    <td data-label="Status" class="px-4 py-3">
                                        <span class="px-2 py-1 rounded-full text-xs font-semibold {{ $presensi->status === 'valid' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                            {{ $presensi->status }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-4 py-6 text-center text-gray-500">Tidak ada rekaman presensi ustadz yang sesuai filter.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($presensiList->hasPages())
                    <div class="mt-4">{{ $presensiList->links() }}</div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
