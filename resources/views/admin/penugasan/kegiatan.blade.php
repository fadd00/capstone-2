<x-app-layout title="Penugasan Kegiatan Ustadz">
    <x-slot name="header">
        <h1 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Penugasan Kegiatan Ustadz') }}
        </h1>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if(session('success'))
                <div role="status" aria-live="polite" class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-lg text-sm">
                    <p class="font-semibold">{{ session('success') }}</p>
                    @if(session('assignment_ustadz_name'))
                        <p class="mt-1">Ustadz: {{ session('assignment_ustadz_name') }}</p>
                        <p>Kegiatan:</p>
                        @if(session('assignment_kegiatan_names'))
                            <ul class="list-disc ps-5">
                                @foreach(session('assignment_kegiatan_names') as $kegiatanName)
                                    <li>{{ $kegiatanName }}</li>
                                @endforeach
                            </ul>
                        @else
                            <p>Tidak ada kegiatan yang ditugaskan.</p>
                        @endif
                    @endif
                </div>
            @endif
            @if($errors->any())
                <div role="alert" aria-live="assertive" class="p-4 bg-red-50 border border-red-200 text-red-800 rounded-lg text-sm">
                    <p class="font-semibold">Penugasan belum disimpan. Periksa kembali input berikut:</p>
                    <ul class="list-disc ps-5 mt-1">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="bg-white p-6 shadow-sm border border-gray-200 sm:rounded-lg">
                <div class="responsive-table-wrapper" tabindex="0" role="region" aria-labelledby="penugasan-kegiatan-caption">
                    <table class="responsive-table assignment-table min-w-full divide-y divide-gray-200 text-sm">
                        <caption id="penugasan-kegiatan-caption" class="sr-only">Penugasan kegiatan pondok per ustadz</caption>
                        <thead class="bg-gray-50">
                            <tr>
                                <th scope="col" class="px-6 py-3 text-left font-medium text-gray-600 uppercase text-xs">Ustadz Pengampu</th>
                                <th scope="col" class="px-6 py-3 text-left font-medium text-gray-600 uppercase text-xs">Kegiatan Ditugaskan</th>
                                <th scope="col" class="px-6 py-3 text-center font-medium text-gray-600 uppercase text-xs">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @forelse($ustadzList as $ustadz)
                                <tr id="assignment-row-{{ $ustadz->id }}"
                                    x-data="{ selectedCount: {{ $ustadz->kegiatanPondok->count() }} }"
                                    x-on:change="selectedCount = $el.querySelectorAll('input[type=checkbox]:checked').length"
                                    class="assignment-row border border-slate-200/80 rounded-xl bg-white/95 shadow-sm transition-colors hover:border-blue-200 {{ (int) $updatedUstadzId === $ustadz->id ? 'ring-2 ring-inset ring-blue-200' : '' }}">
                                    <td data-label="Ustadz Pengampu" class="px-6 py-4 font-medium text-gray-900 align-top">
                                        <span class="block break-words font-bold text-slate-900">{{ $ustadz->name }}</span>
                                        <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-2">
                                            <p class="break-all text-xs text-gray-500">{{ $ustadz->email }}</p>
                                            <p class="inline-flex items-center gap-1 rounded-full border border-amber-200 bg-blue-50 px-2.5 py-1 text-xs font-semibold text-blue-900 shadow-sm" aria-live="polite">
                                                <span x-text="selectedCount + ' Kegiatan Ditugaskan'">{{ $ustadz->kegiatanPondok->count() }} Kegiatan Ditugaskan</span>
                                            </p>
                                        </div>
                                    </td>
                                    <td data-label="Kegiatan Ditugaskan" class="px-6 py-4 text-gray-600 align-top">
                                        <form id="form-kegiatan-{{ $ustadz->id }}" method="POST" action="{{ route('admin.penugasan-kegiatan.update', $ustadz->id) }}">
                                            @csrf
                                            @method('PUT')
                                            <fieldset>
                                                <legend class="sr-only">Kegiatan untuk {{ $ustadz->name }}</legend>
                                                <div class="w-full min-w-0 grid grid-cols-1 gap-2 text-start md:grid-cols-2 md:gap-2.5">
                                                    @foreach($kegiatanList as $kegiatan)
                                                        <div class="group relative">
                                                            <input id="keg-{{ $ustadz->id }}-{{ $kegiatan->id }}"
                                                                   type="checkbox"
                                                                   name="kegiatan_ids[]"
                                                                   value="{{ $kegiatan->id }}"
                                                                   {{ $ustadz->kegiatanPondok->contains($kegiatan->id) ? 'checked' : '' }}
                                                                   class="sr-only peer">
                                                            <label for="keg-{{ $ustadz->id }}-{{ $kegiatan->id }}" class="assignment-choice flex min-h-14 w-full min-w-0 cursor-pointer select-none items-center justify-between gap-3 rounded-xl border-2 border-slate-200/90 bg-slate-50/60 px-3.5 py-2.5 text-sm text-slate-700 transition-all duration-200 hover:border-blue-400/80 hover:bg-blue-50/40 peer-focus-visible:ring-2 peer-focus-visible:ring-blue-500 peer-checked:border-blue-600 peer-checked:border-s-4 peer-checked:border-s-amber-400 peer-checked:bg-gradient-to-r peer-checked:from-blue-50 peer-checked:via-sky-50/80 peer-checked:to-indigo-50/70 peer-checked:font-semibold peer-checked:text-blue-950 peer-checked:ring-2 peer-checked:ring-blue-500/20 peer-checked:shadow-sm">
                                                                <span class="flex min-w-0 flex-1 flex-wrap items-center gap-x-2 gap-y-1">
                                                                    <span class="assignment-choice-title min-w-0 break-words font-medium group-has-[:checked]:font-semibold group-has-[:checked]:text-blue-950">{{ $kegiatan->nama_kegiatan }}</span>
                                                                    <span class="assignment-choice-badge inline-flex shrink-0 items-center rounded-full bg-slate-200/70 px-2 py-0.5 text-[11px] font-medium text-slate-600 transition-colors group-has-[:checked]:bg-blue-100 group-has-[:checked]:text-blue-800">({{ strtoupper($kegiatan->tingkatan) }})</span>
                                                                </span>
                                                                <span class="assignment-choice-indicator flex h-5 w-5 aspect-square shrink-0 items-center justify-center rounded-full border-2 border-slate-300 bg-white transition-colors group-hover:border-blue-400 group-has-[:checked]:scale-105 group-has-[:checked]:border-blue-600 group-has-[:checked]:bg-gradient-to-br group-has-[:checked]:from-blue-600 group-has-[:checked]:to-blue-800 group-has-[:checked]:text-white group-has-[:checked]:shadow-sm" aria-hidden="true">
                                                                    <svg class="h-3.5 w-3.5 scale-50 text-white opacity-0 transition-all group-has-[:checked]:scale-100 group-has-[:checked]:opacity-100" viewBox="0 0 20 20" fill="currentColor">
                                                                        <path fill-rule="evenodd" d="M16.704 5.29a1 1 0 0 1 .006 1.414l-7.07 7.13a1 1 0 0 1-1.42.006l-3.93-3.87a1 1 0 1 1 1.404-1.426l3.22 3.17 6.376-6.43a1 1 0 0 1 1.414.006Z" clip-rule="evenodd" />
                                                                    </svg>
                                                                </span>
                                                            </label>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            </fieldset>
                                        </form>
                                    </td>
                                    <td data-label="Aksi" class="px-6 py-4 whitespace-nowrap text-center justify-center align-top">
                                        <button type="submit" form="form-kegiatan-{{ $ustadz->id }}" class="inline-flex min-h-[42px] w-full items-center justify-center gap-2 rounded-xl bg-blue-700 px-4 py-2.5 font-semibold text-white shadow-sm hover:bg-blue-800 md:w-auto">
                                            <svg class="h-3.5 w-3.5 shrink-0" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m5 12 4 4L19 6"/></svg>
                                            Simpan Penugasan <span class="sr-only">{{ $ustadz->name }}</span>
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="px-6 py-4 text-center text-gray-500">Belum ada data ustadz.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <section class="bg-white p-6 shadow-sm border border-gray-200 sm:rounded-lg" aria-labelledby="riwayat-penugasan-heading">
                <div class="mb-5">
                    <h2 id="riwayat-penugasan-heading" class="text-lg font-semibold text-slate-900">Riwayat &amp; Monitoring Penugasan Kegiatan</h2>
                    <p class="mt-1 text-sm text-slate-600">Pantau penugasan yang masih aktif maupun yang telah ditarik.</p>
                </div>

                <form method="GET" action="{{ route('admin.penugasan-kegiatan.index') }}" class="mb-5 grid grid-cols-1 items-end gap-3 sm:grid-cols-[minmax(0,1fr)_12rem_auto_auto]">
                    <div>
                        <label for="riwayat-search" class="mb-1 block text-xs font-medium text-slate-700">Cari Ustadz atau Kegiatan</label>
                        <input id="riwayat-search" type="search" name="search" value="{{ request('search') }}" placeholder="Nama, email, kegiatan, jenjang..." class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-blue-600 focus:ring-blue-600">
                    </div>
                    <div>
                        <label for="riwayat-status" class="mb-1 block text-xs font-medium text-slate-700">Status</label>
                        <select id="riwayat-status" name="status" class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-blue-600 focus:ring-blue-600">
                            <option value="">Semua</option>
                            <option value="aktif" @selected(request('status') === 'aktif')>Aktif</option>
                            <option value="ditarik" @selected(request('status') === 'ditarik')>Ditarik</option>
                        </select>
                    </div>
                    <button type="submit" class="inline-flex min-h-[40px] items-center justify-center rounded-lg bg-slate-800 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-slate-700">Filter</button>
                    @if(request()->filled('search') || request()->filled('status'))
                        <a href="{{ route('admin.penugasan-kegiatan.index') }}" class="inline-flex min-h-[40px] items-center justify-center rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Reset</a>
                    @endif
                </form>

                <div class="responsive-table-wrapper" tabindex="0" role="region" aria-labelledby="riwayat-penugasan-caption">
                    <table class="responsive-table min-w-full divide-y divide-slate-200 text-sm">
                        <caption id="riwayat-penugasan-caption" class="sr-only">Riwayat dan status penugasan kegiatan ustadz</caption>
                        <thead class="bg-slate-50">
                            <tr>
                                <th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase text-slate-600">Waktu Penugasan</th>
                                <th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase text-slate-600">Ustadz Pengampu</th>
                                <th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase text-slate-600">Kegiatan Pondok</th>
                                <th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase text-slate-600">Status Penugasan</th>
                                <th scope="col" class="px-4 py-3 text-center text-xs font-semibold uppercase text-slate-600">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($riwayatPenugasan as $riwayat)
                                <tr>
                                    <td data-label="Waktu Penugasan" class="px-4 py-3 align-top text-slate-700">
                                        <span class="block font-medium">{{ $riwayat->created_at?->format('d M Y, H:i') ?? '-' }}</span>
                                        <span class="mt-1 block text-xs text-slate-500">Terakhir diperbarui: {{ $riwayat->updated_at?->format('d M Y, H:i') ?? '-' }}</span>
                                    </td>
                                    <td data-label="Ustadz Pengampu" class="px-4 py-3 align-top">
                                        <span class="block font-semibold text-slate-900">{{ $riwayat->ustadz->name }}</span>
                                        <span class="mt-1 block break-all text-xs text-slate-600">{{ $riwayat->ustadz->email }}</span>
                                    </td>
                                    <td data-label="Kegiatan Pondok" class="px-4 py-3 align-top">
                                        <span class="block font-semibold text-slate-900">{{ $riwayat->kegiatanPondok->nama_kegiatan }}</span>
                                        <span class="mt-1 block text-xs text-slate-600">
                                            {{ strtoupper($riwayat->kegiatanPondok->tingkatan) }}
                                            @if($riwayat->kegiatanPondok->kelas)
                                                · Kelas {{ $riwayat->kegiatanPondok->kelas }}
                                            @endif
                                        </span>
                                    </td>
                                    <td data-label="Status Penugasan" class="px-4 py-3 align-top">
                                        @if($riwayat->status === \App\Models\RiwayatPenugasanKegiatan::STATUS_ACTIVE)
                                            <span class="inline-flex items-center rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-800">Aktif</span>
                                        @else
                                            <span class="inline-flex items-center rounded-full border border-rose-200 bg-rose-50 px-2.5 py-1 text-xs font-semibold text-rose-800">Ditarik / Dicabut</span>
                                        @endif
                                        <span class="mt-1 block text-xs text-slate-500">
                                            @if($riwayat->aksi === \App\Models\RiwayatPenugasanKegiatan::ACTION_ASSIGNED)
                                                Ditugaskan
                                            @elseif($riwayat->aksi === \App\Models\RiwayatPenugasanKegiatan::ACTION_UPDATED)
                                                Diperbarui
                                            @else
                                                Ditarik
                                            @endif
                                        </span>
                                    </td>
                                    <td data-label="Aksi" class="px-4 py-3 align-top text-center">
                                        <div class="flex flex-wrap items-center justify-center gap-2">
                                            <a href="#assignment-row-{{ $riwayat->ustadz_id }}" class="inline-flex min-h-[38px] items-center justify-center gap-1.5 rounded-lg border border-amber-200/90 bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-800 shadow-2xs transition-all duration-150 hover:border-amber-500 hover:bg-amber-500 hover:text-white">
                                                <svg class="h-3.5 w-3.5 shrink-0" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m16.862 4.487 2.651 2.651M4 20l4.25-.75L19.6 7.9a1.875 1.875 0 0 0-2.65-2.65L5.6 16.6 4 20Z"/></svg>
                                                Edit
                                            </a>
                                            @if($riwayat->status === \App\Models\RiwayatPenugasanKegiatan::STATUS_ACTIVE)
                                                <form method="POST" action="{{ route('admin.penugasan-kegiatan.riwayat.revoke', $riwayat) }}" data-confirm="Tarik penugasan {{ $riwayat->kegiatanPondok->nama_kegiatan }} dari {{ $riwayat->ustadz->name }}?" data-confirm-title="Tarik Penugasan">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" class="inline-flex min-h-[38px] items-center justify-center gap-1.5 rounded-lg border border-orange-200 bg-orange-50 px-3 py-1.5 text-xs font-semibold text-orange-800 shadow-2xs transition-all duration-150 hover:border-orange-500 hover:bg-orange-500 hover:text-white">
                                                        <svg class="h-3.5 w-3.5 shrink-0" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 9v4m0 4h.01M10.3 3.86 2.7 17a2 2 0 0 0 1.73 3h15.14a2 2 0 0 0 1.73-3l-7.6-13.14a2 2 0 0 0-3.46 0Z"/></svg>
                                                        Tarik Penugasan
                                                    </button>
                                                </form>
                                            @endif
                                            <form method="POST" action="{{ route('admin.penugasan-kegiatan.riwayat.destroy', $riwayat) }}" data-confirm="Hapus log penugasan {{ $riwayat->kegiatanPondok->nama_kegiatan }} untuk {{ $riwayat->ustadz->name }}? Jika masih aktif, relasi kegiatan juga akan dilepas." data-confirm-title="Hapus Log Penugasan">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="inline-flex min-h-[38px] items-center justify-center gap-1.5 rounded-lg border border-rose-200/90 bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-700 shadow-2xs transition-all duration-150 hover:border-rose-600 hover:bg-rose-600 hover:text-white">
                                                    <svg class="h-3.5 w-3.5 shrink-0" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 6h18M8 6V4h8v2m-9 0 1 14h8l1-14m-7 4v6m4-6v6"/></svg>
                                                    Hapus Log
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-8 text-center text-sm text-slate-500">Belum ada riwayat penugasan untuk filter yang dipilih.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($riwayatPenugasan->hasPages())
                    <div class="mt-4">{{ $riwayatPenugasan->links() }}</div>
                @endif
            </section>
        </div>
    </div>
</x-app-layout>
