<x-app-layout title="Detail Murojaah Hafalan">
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <h1 class="min-w-0 max-w-full overflow-x-auto whitespace-nowrap font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Detail Murojaah Hafalan') }}
            </h1>
            <a href="{{ route('ustadz.murojaah.index') }}" class="inline-flex min-h-[42px] w-full items-center justify-center rounded-xl border border-gray-300 bg-white px-4 py-2 text-center text-sm font-medium text-gray-700 shadow-xs hover:bg-gray-50 sm:w-auto">
                Kembali
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm border border-gray-200 sm:rounded-lg p-6 space-y-4">
                <div class="border-b pb-4">
                    <h2 class="text-lg font-bold text-gray-900">{{ $murojaah->santri->nama ?? '-' }}</h2>
                    <p class="text-xs text-gray-600">NIS: {{ $murojaah->santri->nis ?? '-' }} | Tingkatan: {{ strtoupper($murojaah->santri->tingkatan ?? '-') }}</p>
                </div>

                <dl class="grid grid-cols-2 gap-4 text-sm">
                    <div>
                        <dt class="text-gray-500 text-xs">Tanggal Murojaah</dt>
                        <dd class="font-medium text-gray-900">{{ $murojaah->tanggal ? \Carbon\Carbon::parse($murojaah->tanggal)->format('d F Y') : '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500 text-xs">Ustadz Pembina</dt>
                        <dd class="font-medium text-gray-900">{{ $murojaah->ustadz->name ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500 text-xs">Surat &amp; Juz</dt>
                        <dd class="font-semibold text-emerald-800">{{ $murojaah->surat }} (Juz {{ $murojaah->juz }})</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500 text-xs">Ayat</dt>
                        <dd class="font-medium text-gray-900">{{ $murojaah->ayat }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500 text-xs">Nilai</dt>
                        <dd class="font-bold text-lg text-emerald-700">{{ $murojaah->nilai ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500 text-xs">Status</dt>
                        <dd>
                            <span class="px-2 py-1 inline-block rounded-full text-xs font-semibold {{ $murojaah->status_selesai ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800' }}">
                                {{ $murojaah->status_selesai ? 'Selesai Target' : 'Belum Selesai' }}
                            </span>
                        </dd>
                    </div>
                </dl>

                <section class="border-t pt-4">
                    <h3 class="text-gray-500 text-xs mb-1">Catatan Ustadz</h3>
                    <p class="text-sm text-gray-800 italic bg-gray-50 p-4 rounded-md border border-gray-100">
                        {{ $murojaah->catatan ?: 'Tidak ada catatan.' }}
                    </p>
                </section>
            </div>
        </div>
    </div>
</x-app-layout>
