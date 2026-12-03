<x-app-layout title="Log Penugasan">
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <h1 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Log Penugasan') }}</h1>
            <a href="{{ route('admin.penugasan-kegiatan.index') }}" class="inline-flex min-h-[40px] items-center justify-center rounded-xl bg-blue-700 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-blue-800">
                Kelola Penugasan
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if(session('success'))
                <div role="status" aria-live="polite" class="rounded-lg border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">
                    {{ session('success') }}
                </div>
            @endif

            <section class="bg-white p-6 shadow-sm border border-gray-200 sm:rounded-lg" aria-labelledby="riwayat-penugasan-heading">
                <div class="mb-5">
                    <h2 id="riwayat-penugasan-heading" class="text-lg font-semibold text-slate-900">Riwayat &amp; Monitoring Penugasan Kegiatan</h2>
                    <p class="mt-1 text-sm text-slate-600">Pantau penugasan yang masih aktif maupun yang telah ditarik.</p>
                </div>

                <form method="GET" action="{{ route('admin.log-penugasan.index') }}" class="mb-5 grid grid-cols-1 items-end gap-3 sm:grid-cols-[minmax(0,1fr)_12rem_auto_auto]">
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
                        <a href="{{ route('admin.log-penugasan.index') }}" class="inline-flex min-h-[40px] items-center justify-center rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Reset</a>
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
                                            <a href="{{ route('admin.penugasan-kegiatan.index', ['ustadz_id' => $riwayat->ustadz_id]) }}#assignment-row-{{ $riwayat->ustadz_id }}" class="inline-flex min-h-[38px] items-center justify-center gap-1.5 rounded-lg border border-amber-200/90 bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-800 shadow-2xs transition-all duration-150 hover:border-amber-500 hover:bg-amber-500 hover:text-white">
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
