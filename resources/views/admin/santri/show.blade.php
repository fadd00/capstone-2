<x-app-layout title="Detail Santri">
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <h1 class="min-w-0 max-w-full overflow-x-auto whitespace-nowrap font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Detail Santri: ') . $santri->nama }}
            </h1>
            <div class="grid grid-cols-2 gap-2.5 sm:flex sm:items-center">
                <a href="{{ route('admin.santri.edit', $santri->id) }}" class="inline-flex min-h-[42px] w-full items-center justify-center gap-1.5 rounded-xl border border-amber-200/90 bg-amber-50 px-3 py-2 text-sm font-semibold text-amber-800 shadow-xs transition-all duration-150 hover:border-amber-500 hover:bg-amber-500 hover:text-white sm:w-auto"><svg class="h-4 w-4 shrink-0" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m16.862 4.487 2.651 2.651M4 20l4.25-.75L19.6 7.9a1.875 1.875 0 0 0-2.65-2.65L5.6 16.6 4 20Z"/></svg>Edit</a>
                <a href="{{ route('admin.santri.index') }}" class="inline-flex min-h-[42px] w-full items-center justify-center rounded-xl bg-gray-200 px-3 py-2 text-center text-sm font-medium text-gray-700 hover:bg-gray-300 sm:w-auto">Kembali</a>
            </div>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white p-6 shadow-sm border border-gray-200 sm:rounded-lg space-y-4">
                <dl class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <dt class="text-xs text-gray-500 uppercase">Nama Lengkap</dt>
                        <dd class="text-lg font-semibold text-gray-900">{{ $santri->nama }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-gray-500 uppercase">NIS</dt>
                        <dd class="text-lg font-mono text-gray-900">{{ $santri->nis }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-gray-500 uppercase">Tingkatan</dt>
                        <dd class="text-base uppercase text-gray-800">{{ $santri->tingkatan }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-gray-500 uppercase">Kelas</dt>
                        <dd class="text-base text-gray-800">{{ $santri->kelas_label }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-gray-500 uppercase">Wali Santri</dt>
                        <dd class="text-base text-gray-800">{{ $santri->waliMurid->name ?? '-' }} ({{ $santri->waliMurid->email ?? 'Belum ada wali' }})</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-gray-500 uppercase">Tanggal Lahir</dt>
                        <dd class="text-base text-gray-800">{{ optional($santri->tanggal_lahir)->format('d F Y') ?? '-' }}</dd>
                    </div>
                </dl>

                <section class="border-t pt-4">
                    <h2 class="font-medium text-gray-800 mb-2">Ustadz Pembina</h2>
                    @if($santri->ustadzPembina->isNotEmpty())
                        <ul class="list-disc pl-5 text-sm text-gray-600">
                            @foreach($santri->ustadzPembina as $ustadz)
                                <li>{{ $ustadz->name }} ({{ $ustadz->email }})</li>
                            @endforeach
                        </ul>
                    @else
                        <p class="text-sm text-gray-600">Belum ada ustadz pembina yang ditugaskan.</p>
                    @endif
                </section>
            </div>
        </div>
    </div>
</x-app-layout>
