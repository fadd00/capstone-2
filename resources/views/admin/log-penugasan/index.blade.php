<x-app-layout title="Log Penugasan">
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <h1 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Log Penugasan') }}</h1>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('admin.log-penugasan.export', array_merge(request()->query(), ['format' => 'pdf'])) }}" class="inline-flex min-h-[40px] items-center justify-center rounded-xl bg-rose-700 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-rose-800">Ekspor PDF</a>
                <a href="{{ route('admin.log-penugasan.export', array_merge(request()->query(), ['format' => 'excel'])) }}" class="inline-flex min-h-[40px] items-center justify-center rounded-xl bg-emerald-700 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-emerald-800">Ekspor Excel</a>
                <a href="{{ route('admin.penugasan-kegiatan.index') }}" class="inline-flex min-h-[40px] items-center justify-center rounded-xl bg-blue-700 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-blue-800">Kelola Penugasan</a>
            </div>
        </div>
    </x-slot>

    <div class="pt-8 pb-0">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6 mb-0">
            @if(session('success'))
                <div role="status" aria-live="polite" class="rounded-lg border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">
                    {{ session('success') }}
                </div>
            @endif
            @if($errors->any())
                <div role="alert" aria-live="assertive" class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-800">
                    <p class="font-semibold">Perubahan penugasan belum disimpan:</p>
                    <ul class="mt-1 list-disc ps-5">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <section class="mb-0 bg-white p-6 shadow-sm border border-gray-200 sm:rounded-lg" aria-labelledby="riwayat-penugasan-heading">
                <div class="mb-5">
                    <h2 id="riwayat-penugasan-heading" class="text-lg font-semibold text-slate-900">Riwayat &amp; Monitoring Penugasan Kegiatan</h2>
                    <p class="mt-1 text-sm text-slate-600">Pantau penugasan yang masih aktif maupun yang telah ditarik.</p>
                </div>

                <form method="GET" action="{{ route('admin.log-penugasan.index') }}" class="mb-5 grid grid-cols-1 items-end gap-3 md:grid-cols-3 xl:grid-cols-6">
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
                    <div>
                        <label for="riwayat-pelaksanaan" class="mb-1 block text-xs font-medium text-slate-700">Status Pelaksanaan</label>
                        <select id="riwayat-pelaksanaan" name="pelaksanaan" class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-blue-600 focus:ring-blue-600">
                            <option value="">Semua</option>
                            <option value="terlaksana" @selected(request('pelaksanaan') === 'terlaksana')>Terlaksana</option>
                            <option value="terjadwal" @selected(request('pelaksanaan') === 'terjadwal')>Terjadwal</option>
                            <option value="menunggu" @selected(request('pelaksanaan') === 'menunggu')>Menunggu Pelaksanaan</option>
                            <option value="tidak_terlaksana" @selected(request('pelaksanaan') === 'tidak_terlaksana')>Tidak Terlaksana</option>
                        </select>
                    </div>
                    <div>
                        <label for="riwayat-dari-tanggal" class="mb-1 block text-xs font-medium text-slate-700">Dari Tanggal</label>
                        <input id="riwayat-dari-tanggal" type="date" name="dari_tanggal" value="{{ request('dari_tanggal') }}" class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-blue-600 focus:ring-blue-600">
                    </div>
                    <div>
                        <label for="riwayat-sampai-tanggal" class="mb-1 block text-xs font-medium text-slate-700">Sampai Tanggal</label>
                        <input id="riwayat-sampai-tanggal" type="date" name="sampai_tanggal" value="{{ request('sampai_tanggal') }}" class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-blue-600 focus:ring-blue-600">
                    </div>
                    <div class="{{ request()->filled('search') || request()->filled('status') || request()->filled('pelaksanaan') || request()->filled('dari_tanggal') || request()->filled('sampai_tanggal') ? 'grid grid-cols-2' : 'grid grid-cols-1' }} w-full gap-2 md:col-span-3 md:flex md:w-auto md:items-end md:gap-0 md:space-x-2 xl:col-span-1">
                        <button type="submit" class="inline-flex min-h-[40px] w-full items-center justify-center rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-blue-800 md:w-auto">Filter</button>
                        @if(request()->filled('search') || request()->filled('status') || request()->filled('pelaksanaan') || request()->filled('dari_tanggal') || request()->filled('sampai_tanggal'))
                            <a href="{{ route('admin.log-penugasan.index') }}" class="inline-flex min-h-[40px] w-full items-center justify-center rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 md:w-auto">Reset</a>
                        @endif
                    </div>
                </form>
                <p class="-mt-3 mb-5 text-xs text-slate-500">Rentang tanggal opsional; kosongkan untuk menampilkan seluruh riwayat penugasan.</p>

                <div class="responsive-table-wrapper" tabindex="0" role="region" aria-labelledby="riwayat-penugasan-caption">
                    <table class="responsive-table assignment-history-table min-w-full divide-y divide-slate-200 text-sm">
                        <caption id="riwayat-penugasan-caption" class="sr-only">Riwayat dan status penugasan kegiatan ustadz</caption>
                        <thead class="bg-slate-50">
                            <tr>
                                <th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase text-slate-600">Waktu Penugasan</th>
                                <th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase text-slate-600">Ustadz Pengampu</th>
                                <th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase text-slate-600">Kegiatan Pondok</th>
                                <th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase text-slate-600">Status Penugasan</th>
                                <th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase text-slate-600">Pelaksanaan</th>
                                <th scope="col" class="px-4 py-3 text-center text-xs font-semibold uppercase text-slate-600 md:w-56 md:whitespace-nowrap">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($riwayatPenugasan as $riwayat)
                                <tr class="assignment-history-row {{ $riwayat->status === \App\Models\RiwayatPenugasanKegiatan::STATUS_REVOKED ? 'assignment-history-revoked bg-amber-50/75 border-s-4 border-s-amber-500 hover:bg-amber-100/85' : ($riwayat->execution_status === 'terlaksana' ? 'assignment-history-complete bg-emerald-50/75 border-s-4 border-s-emerald-600 hover:bg-emerald-100/85' : (in_array($riwayat->execution_status, ['menunggu', 'terjadwal'], true) ? 'assignment-history-waiting bg-white border-s-4 border-s-slate-200 hover:bg-slate-50' : 'assignment-history-overdue bg-rose-50/75 border-s-4 border-s-rose-600 hover:bg-rose-100/85')) }} transition-all duration-150 hover:shadow-md">
                                    @php
                                        $waktuMulai = $riwayat->execution_start;
                                        $waktuSelesai = $riwayat->execution_end;
                                        $tanggalAktif = $riwayat->updated_at ?? $riwayat->created_at;
                                        $restoreEdit = $errors->any() && (int) old('riwayat_id') === $riwayat->id;
                                    @endphp
                                    <td data-label="Waktu Penugasan" class="assignment-history-time px-4 py-3 align-top text-slate-700">
                                        @if($waktuMulai && $waktuSelesai)
                                            @php($formatWaktuSelesai = $waktuMulai->toDateString() === $waktuSelesai->toDateString() ? 'H:i' : 'd M Y, H:i')
                                            <span class="block text-xs font-semibold md:text-sm">{{ $waktuMulai->format('d M Y, H:i') }} – {{ $waktuSelesai->format($formatWaktuSelesai) }} WIB</span>
                                        @else
                                            <span class="block text-xs font-semibold md:text-sm">{{ $tanggalAktif?->format('d M Y, H:i') ?? '-' }}</span>
                                        @endif
                                    </td>
                                    <td data-label="Ustadz Pengampu" class="px-4 py-3 align-top">
                                        <span class="block text-xs font-medium text-slate-700 md:text-sm md:font-semibold md:text-slate-900">{{ $riwayat->ustadz->name }}</span>
                                    </td>
                                    <td data-label="Kegiatan Pondok" class="px-4 py-3 align-top">
                                        <span class="block text-sm font-bold text-slate-900 md:font-semibold">{{ $riwayat->kegiatanPondok->nama_kegiatan }}</span>
                                        <span class="mt-1 inline-flex rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-600 md:block md:rounded-none md:bg-transparent md:px-0 md:py-0 md:text-xs md:font-normal">
                                            {{ strtoupper($riwayat->kegiatanPondok->tingkatan) }}
                                            @if($riwayat->kegiatanPondok->kelas)
                                                · Kelas {{ $riwayat->kegiatanPondok->kelas }}
                                            @endif
                                        </span>
                                    </td>
                                    <td data-label="Status Penugasan" class="assignment-history-status px-4 py-3 align-top">
                                        @if($riwayat->status === \App\Models\RiwayatPenugasanKegiatan::STATUS_ACTIVE)
                                            <span class="inline-flex items-center rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-800">Aktif</span>
                                        @else
                                            <span class="inline-flex items-center rounded-full border border-amber-200 bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-800">Ditarik</span>
                                        @endif
                                    </td>
                                    <td data-label="Pelaksanaan" class="assignment-history-execution px-4 py-3 align-top">
                                        @if($riwayat->execution_status === 'terlaksana')
                                            <span class="inline-flex items-center gap-1 rounded-full border border-emerald-300 bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-800">
                                                <span aria-hidden="true">✓</span> Terlaksana
                                            </span>
                                        @elseif($riwayat->execution_status === 'menunggu')
                                            <span class="inline-flex items-center gap-1 rounded-full border border-slate-200 bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700">
                                                ⏳ Menunggu
                                            </span>
                                        @elseif($riwayat->execution_status === 'terjadwal')
                                            <span class="inline-flex items-center gap-1 rounded-full border border-slate-200 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700">
                                                🕒 Terjadwal
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 rounded-full border border-rose-300 bg-rose-100 px-2.5 py-1 text-xs font-semibold text-rose-800">
                                                <span aria-hidden="true">✕</span> Tidak Terlaksana
                                            </span>
                                        @endif
                                    </td>
                                    <td data-label="Aksi" class="assignment-history-actions block w-full col-span-full mt-2 border-t border-slate-100 px-4 py-3 pt-3 align-top text-center">
                                        <div class="{{ $riwayat->status === \App\Models\RiwayatPenugasanKegiatan::STATUS_ACTIVE ? 'grid-cols-3' : 'grid-cols-1' }} assignment-history-action-list grid w-full items-center gap-2 md:flex md:flex-nowrap md:items-center md:justify-center md:gap-1.5">
                                            @if($riwayat->status === \App\Models\RiwayatPenugasanKegiatan::STATUS_ACTIVE)
                                                <button type="button" onclick="document.getElementById('edit-riwayat-{{ $riwayat->id }}').showModal()" class="inline-flex min-h-[38px] w-full min-w-0 items-center justify-center gap-1.5 whitespace-nowrap rounded-lg border border-blue-200 bg-blue-50 px-2.5 py-2 text-xs font-semibold text-blue-700 shadow-2xs transition-all duration-150 hover:border-blue-600 hover:bg-blue-600 hover:text-white md:w-auto">
                                                    <svg class="h-3.5 w-3.5 shrink-0" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m16.862 4.487 2.651 2.651M4 20l4.25-.75L19.6 7.9a1.875 1.875 0 0 0-2.65-2.65L5.6 16.6 4 20Z"/></svg>
                                                    Edit
                                                </button>
                                                <form method="POST" action="{{ route('admin.penugasan-kegiatan.riwayat.revoke', $riwayat) }}" class="w-full min-w-0 md:w-auto" data-confirm="Tarik penugasan {{ $riwayat->kegiatanPondok->nama_kegiatan }} dari {{ $riwayat->ustadz->name }}?" data-confirm-title="Tarik Penugasan">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" title="Tarik Penugasan" class="inline-flex min-h-[38px] w-full min-w-0 items-center justify-center gap-1.5 whitespace-nowrap rounded-lg border border-amber-300 bg-amber-50 px-2.5 py-2 text-xs font-semibold text-amber-800 shadow-2xs transition-all duration-150 hover:border-amber-500 hover:bg-amber-500 hover:text-white md:w-auto">
                                                        <svg class="h-3.5 w-3.5 shrink-0" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 9v4m0 4h.01M10.3 3.86 2.7 17a2 2 0 0 0 1.73 3h15.14a2 2 0 0 0 1.73-3l-7.6-13.14a2 2 0 0 0-3.46 0Z"/></svg>
                                                        Tarik
                                                    </button>
                                                </form>
                                            @endif
                                            <form method="POST" action="{{ route('admin.penugasan-kegiatan.riwayat.destroy', $riwayat) }}" class="w-full min-w-0 md:w-auto" data-confirm="Hapus log penugasan {{ $riwayat->kegiatanPondok->nama_kegiatan }} untuk {{ $riwayat->ustadz->name }}? Relasi aktif hanya dilepas jika tidak ada jadwal aktif lain." data-confirm-title="Hapus Log Penugasan">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" title="Hapus Log" class="inline-flex min-h-[38px] w-full min-w-0 items-center justify-center gap-1.5 whitespace-nowrap rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-2 text-xs font-semibold text-rose-700 shadow-2xs transition-all duration-150 hover:border-rose-600 hover:bg-rose-600 hover:text-white md:w-auto">
                                                    <svg class="h-3.5 w-3.5 shrink-0" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 6h18M8 6V4h8v2m-9 0 1 14h8l1-14m-7 4v6m4-6v6"/></svg>
                                                    Hapus
                                                </button>
                                            </form>
                                        </div>
                                        @if($riwayat->status === \App\Models\RiwayatPenugasanKegiatan::STATUS_ACTIVE)
                                            <dialog id="edit-riwayat-{{ $riwayat->id }}" aria-labelledby="edit-riwayat-title-{{ $riwayat->id }}" class="w-11/12 max-w-lg rounded-2xl p-0 shadow-2xl backdrop:bg-slate-950/50">
                                                <form method="POST" action="{{ route('admin.penugasan-kegiatan.update', $riwayat->ustadz_id) }}" class="space-y-5 p-6 text-left">
                                                    @csrf
                                                    @method('PUT')
                                                    <input type="hidden" name="riwayat_id" value="{{ $riwayat->id }}">
                                                    <input type="hidden" name="kegiatan_ids[]" value="{{ $riwayat->kegiatan_pondok_id }}">
                                                    <div class="flex items-start justify-between gap-4">
                                                        <div>
                                                            <h3 id="edit-riwayat-title-{{ $riwayat->id }}" class="text-lg font-semibold text-slate-900">Edit Jadwal Penugasan</h3>
                                                            <p class="mt-1 text-sm text-slate-600">{{ $riwayat->ustadz->name }} · {{ $riwayat->kegiatanPondok->nama_kegiatan }}</p>
                                                        </div>
                                                        <button type="button" onclick="this.closest('dialog').close()" aria-label="Tutup form edit" class="rounded-lg px-2 py-1 text-xl leading-none text-slate-500 hover:bg-slate-100 hover:text-slate-900">&times;</button>
                                                    </div>
                                                    <div class="grid gap-4 sm:grid-cols-2">
                                                        <div>
                                                            <label for="edit-waktu-mulai-{{ $riwayat->id }}" class="mb-1 block text-sm font-medium text-slate-700">Waktu Mulai</label>
                                                            <input id="edit-waktu-mulai-{{ $riwayat->id }}" name="waktu_mulai" type="datetime-local" step="60" required value="{{ $restoreEdit ? old('waktu_mulai') : $waktuMulai->format('Y-m-d\TH:i') }}" class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-blue-600 focus:ring-blue-600">
                                                        </div>
                                                        <div>
                                                            <label for="edit-waktu-selesai-{{ $riwayat->id }}" class="mb-1 block text-sm font-medium text-slate-700">Waktu Selesai</label>
                                                            <input id="edit-waktu-selesai-{{ $riwayat->id }}" name="waktu_selesai" type="datetime-local" step="60" required value="{{ $restoreEdit ? old('waktu_selesai') : $waktuSelesai->format('Y-m-d\TH:i') }}" class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-blue-600 focus:ring-blue-600">
                                                        </div>
                                                    </div>
                                                    <div class="flex justify-end gap-2">
                                                        <button type="button" onclick="this.closest('dialog').close()" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Batal</button>
                                                        <button type="submit" class="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800">Simpan Jadwal</button>
                                                    </div>
                                                </form>
                                            </dialog>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-4 py-8 text-center text-sm text-slate-500">Belum ada riwayat penugasan untuk filter yang dipilih.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($riwayatPenugasan->hasPages())
                    <div class="mt-4">{{ $riwayatPenugasan->links() }}</div>
                @endif
            </section>
            @if($errors->any() && old('riwayat_id'))
                <script>
                    document.addEventListener('DOMContentLoaded', function () {
                        const editDialog = document.getElementById('edit-riwayat-{{ (int) old('riwayat_id') }}');
                        if (editDialog) editDialog.showModal();
                    });
                </script>
            @endif
        </div>
    </div>
</x-app-layout>
