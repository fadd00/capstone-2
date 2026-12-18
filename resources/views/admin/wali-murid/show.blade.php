<x-app-layout title="Profil Wali Santri">
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <h1 class="min-w-0 max-w-full overflow-x-auto whitespace-nowrap font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Profil Wali Santri: ') . $wali->name }}
            </h1>
            <div class="grid grid-cols-2 gap-2.5 sm:flex sm:items-center">
                <a href="{{ route('admin.wali-murid.edit', $wali->id) }}" class="inline-flex min-h-[42px] w-full items-center justify-center gap-1.5 rounded-xl border border-amber-200/90 bg-amber-50 px-3 py-2 text-sm font-semibold text-amber-800 shadow-xs transition-all duration-150 hover:border-amber-500 hover:bg-amber-500 hover:text-white sm:w-auto"><svg class="h-4 w-4 shrink-0" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m16.862 4.487 2.651 2.651M4 20l4.25-.75L19.6 7.9a1.875 1.875 0 0 0-2.65-2.65L5.6 16.6 4 20Z"/></svg>Edit</a>
                <a href="{{ route('admin.wali-murid.index') }}" class="inline-flex min-h-[42px] w-full items-center justify-center rounded-xl bg-gray-200 px-3 py-2 text-center text-sm font-medium text-gray-700 hover:bg-gray-300 sm:w-auto">Kembali</a>
            </div>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white p-6 shadow-sm border border-gray-200 sm:rounded-lg space-y-6">
                <dl class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <dt class="text-xs text-gray-500 uppercase">Nama Lengkap</dt>
                        <dd class="text-lg font-semibold text-gray-900">{{ $wali->name }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-gray-500 uppercase">Alamat Email</dt>
                        <dd class="text-lg text-gray-800">{{ $wali->email }}</dd>
                    </div>
                </dl>

                <section class="border-t pt-4">
                    <h2 class="font-medium text-gray-800 mb-2">Daftar Anak / Santri Terhubung</h2>
                    @if($wali->santri->isNotEmpty())
                        <ul class="divide-y divide-gray-100">
                            @foreach($wali->santri as $child)
                                <li class="py-3 flex justify-between items-center">
                                    <div>
                                        <p class="font-medium text-gray-900">{{ $child->nama }}</p>
                                        <p class="text-xs text-gray-600">NIS: {{ $child->nis }} | Tingkatan: {{ strtoupper($child->tingkatan) }} | {{ $child->kelas_label }}</p>
                                    </div>
                                    <a href="{{ route('admin.santri.show', $child->id) }}" class="inline-flex min-h-[38px] items-center justify-center gap-1.5 rounded-lg border border-blue-200/90 bg-blue-50 px-3 py-1.5 text-xs font-semibold text-blue-700 shadow-2xs transition-all duration-150 hover:border-blue-600 hover:bg-blue-600 hover:text-white"><svg class="h-3.5 w-3.5 shrink-0" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.25 12s3.5-6 9.75-6 9.75 6 9.75 6-3.5 6-9.75 6-9.75-6-9.75-6Z"/><circle cx="12" cy="12" r="2.5" stroke-width="1.8"/></svg>Lihat Detail Santri</a>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="text-sm text-gray-600">Belum ada anak/santri yang terhubung.</p>
                    @endif
                </section>
            </div>
        </div>
    </div>
</x-app-layout>
