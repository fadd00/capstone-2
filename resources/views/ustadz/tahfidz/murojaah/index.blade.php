<x-app-layout title="Murojaah Harian Mandiri">
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <h1 class="min-w-0 max-w-full overflow-x-auto whitespace-nowrap font-semibold text-xl text-gray-800 leading-tight">Murojaah Harian Mandiri</h1>
            <a href="{{ route('ustadz.murojaah.create') }}" class="inline-flex min-h-[42px] w-full items-center justify-center rounded-xl bg-emerald-700 px-4 py-2 text-center text-sm font-semibold text-white shadow-xs hover:bg-emerald-800 sm:w-auto">
                + Input Murojaah Mandiri
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if(session('success'))
                <div role="status" aria-live="polite" class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-lg text-sm">{{ session('success') }}</div>
            @endif

            <div class="bg-white overflow-hidden shadow-sm border border-gray-200 sm:rounded-lg p-6">
                <div class="responsive-table-wrapper" tabindex="0" role="region" aria-labelledby="murojaah-table-caption">
                    <table class="responsive-table min-w-full divide-y divide-gray-200 text-left text-sm text-gray-600">
                        <caption id="murojaah-table-caption" class="sr-only">Daftar murojaah harian mandiri</caption>
                        <thead class="bg-gray-50 text-gray-700 uppercase font-semibold text-xs">
                            <tr>
                                <th scope="col" class="px-4 py-3">Tanggal</th>
                                <th scope="col" class="px-4 py-3">Santri</th>
                                <th scope="col" class="px-4 py-3">Jumlah Juz</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 bg-white">
                            @forelse($murojaahList as $item)
                                <tr class="hover:bg-gray-50">
                                    <td data-label="Tanggal" class="px-4 py-3 font-medium text-gray-900 whitespace-nowrap">{{ $item->tanggal?->format('d/m/Y') ?? '-' }}</td>
                                    <td data-label="Santri" class="px-4 py-3 font-medium text-gray-900">{{ $item->santri->nama ?? '-' }}</td>
                                    <td data-label="Jumlah Juz" class="px-4 py-3 font-bold text-emerald-700">{{ $item->jumlah_juz }} juz</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="px-4 py-6 text-center text-gray-500">Belum ada catatan murojaah mandiri.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($murojaahList->hasPages())
                    <div class="mt-4">{{ $murojaahList->links() }}</div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
