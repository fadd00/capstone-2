<x-app-layout title="Profil Ustadz">
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <h1 class="min-w-0 max-w-full overflow-x-auto whitespace-nowrap font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Profil Ustadz: ') . $ustadz->name }}
            </h1>
            <div class="grid grid-cols-2 gap-2.5 sm:flex sm:items-center">
                <a href="{{ route('admin.ustadz.edit', $ustadz->id) }}" class="inline-flex min-h-[42px] w-full items-center justify-center gap-1.5 rounded-xl border border-amber-200/90 bg-amber-50 px-3 py-2 text-sm font-semibold text-amber-800 shadow-xs transition-all duration-150 hover:border-amber-500 hover:bg-amber-500 hover:text-white sm:w-auto"><svg class="h-4 w-4 shrink-0" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m16.862 4.487 2.651 2.651M4 20l4.25-.75L19.6 7.9a1.875 1.875 0 0 0-2.65-2.65L5.6 16.6 4 20Z"/></svg>Edit</a>
                <a href="{{ route('admin.ustadz.index') }}" class="inline-flex min-h-[42px] w-full items-center justify-center rounded-xl bg-gray-200 px-3 py-2 text-center text-sm font-medium text-gray-700 hover:bg-gray-300 sm:w-auto">Kembali</a>
            </div>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white p-6 shadow-sm border border-gray-200 sm:rounded-lg space-y-6">
                <dl class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <dt class="text-xs text-gray-500 uppercase">Nama Lengkap</dt>
                        <dd class="text-lg font-semibold text-gray-900">{{ $ustadz->name }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-gray-500 uppercase">Alamat Email</dt>
                        <dd class="text-lg text-gray-800">{{ $ustadz->email }}</dd>
                    </div>
                </dl>

                <section class="border-t pt-4">
                    <h2 class="font-medium text-gray-800 mb-2">Kegiatan yang Ditugaskan</h2>
                    @if($ustadz->kegiatanPondok->isNotEmpty())
                        <ul class="list-disc pl-5 text-sm text-gray-600">
                            @foreach($ustadz->kegiatanPondok as $kegiatan)
                                <li>{{ $kegiatan->nama_kegiatan }} ({{ $kegiatan->tingkatan }})</li>
                            @endforeach
                        </ul>
                    @else
                        <p class="text-sm text-gray-600">Belum ada kegiatan yang ditugaskan.</p>
                    @endif
                </section>

                <section class="border-t pt-4">
                    <h2 class="font-medium text-gray-800 mb-2">Santri Binaan</h2>
                    @if($ustadz->santriBinaan->isNotEmpty())
                        <ul class="list-disc pl-5 text-sm text-gray-600">
                            @foreach($ustadz->santriBinaan as $binaan)
                                <li>{{ $binaan->nama }} - NIS: {{ $binaan->nis }} ({{ ucfirst($binaan->tingkatan) }}, {{ $binaan->kelas_label }})</li>
                            @endforeach
                        </ul>
                    @else
                        <p class="text-sm text-gray-600">Belum ada santri binaan yang ditugaskan.</p>
                    @endif
                </section>
            </div>
        </div>
    </div>
</x-app-layout>
