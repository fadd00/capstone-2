<x-app-layout title="Penugasan Kegiatan Ustadz">
    <x-slot name="header">
        <h1 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Penugasan Kegiatan Ustadz') }}
        </h1>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <a href="{{ route('admin.jadwal-kegiatan.index') }}" class="inline-flex rounded-md bg-blue-700 px-4 py-2 text-sm font-medium text-white">Kelola Jadwal Berulang</a>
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
                                @php($activeAssignmentCount = $ustadz->riwayatPenugasanKegiatan->count() ?: $ustadz->kegiatanPondok->count())
                                @php($currentSchedule = $editHistory && $editHistory->ustadz_id === $ustadz->id ? $editHistory : null)
                                @php($restoreThisForm = (int) old('ustadz_id') === $ustadz->id)
                                @php($selectedCount = $currentSchedule ? 1 : ($restoreThisForm ? count(old('kegiatan_ids', [])) : 0))
                                <tr id="assignment-row-{{ $ustadz->id }}"
                                    x-data="{ selectedCount: {{ $selectedCount }} }"
                                    x-on:change="selectedCount = $el.querySelectorAll('input[type=radio]:checked').length"
                                    class="assignment-row border border-slate-200/80 rounded-xl bg-white/95 shadow-sm {{ (int) $updatedUstadzId === $ustadz->id ? 'ring-2 ring-inset ring-blue-200' : '' }}">
                                    <td data-label="Ustadz Pengampu" class="px-6 py-4 font-medium text-gray-900 align-top">
                                        <span class="block break-words font-bold text-slate-900">{{ $ustadz->name }}</span>
                                        <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-2">
                                            <p class="break-all text-xs text-gray-500">{{ $ustadz->email }}</p>
                                            <p class="inline-flex items-center gap-1 rounded-full border border-amber-200 bg-blue-50 px-2.5 py-1 text-xs font-semibold text-blue-900 shadow-sm" aria-live="polite">
                                                <span x-text="selectedCount + ' Kegiatan Dipilih'">0 Kegiatan Dipilih</span>
                                            </p>
                                            <p class="text-xs text-slate-500">{{ $activeAssignmentCount }} penugasan aktif</p>
                                        </div>
                                    </td>
                                    <td data-label="Kegiatan Ditugaskan" class="px-6 py-4 text-gray-600 align-top">
                                        <form id="form-kegiatan-{{ $ustadz->id }}" method="POST" action="{{ route('admin.penugasan-kegiatan.update', $ustadz->id) }}">
                                            @csrf
                                            @method('PUT')
                                            <input type="hidden" name="ustadz_id" value="{{ $ustadz->id }}">
                                            @if($currentSchedule)
                                                <input type="hidden" name="riwayat_id" value="{{ $currentSchedule->id }}">
                                            @elseif($restoreThisForm && old('riwayat_id'))
                                                <input type="hidden" name="riwayat_id" value="{{ old('riwayat_id') }}">
                                            @endif
                                            <div class="mb-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                                                <div>
                                                    <label for="waktu-mulai-{{ $ustadz->id }}" class="mb-1 block text-xs font-semibold text-slate-700">Waktu Mulai Aktif</label>
                                                    <input id="waktu-mulai-{{ $ustadz->id }}" name="waktu_mulai" type="datetime-local" step="60" required
                                                           value="{{ $restoreThisForm ? old('waktu_mulai') : ($currentSchedule?->waktu_mulai ? $currentSchedule->waktu_mulai->format('Y-m-d\TH:i') : now()->format('Y-m-d\TH:i')) }}"
                                                           class="block w-full rounded-lg border-slate-300 text-xs shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                                </div>
                                                <div>
                                                    <label for="waktu-selesai-{{ $ustadz->id }}" class="mb-1 block text-xs font-semibold text-slate-700">Batas Akhir Aktif</label>
                                                    <input id="waktu-selesai-{{ $ustadz->id }}" name="waktu_selesai" type="datetime-local" step="60" required
                                                           value="{{ $restoreThisForm ? old('waktu_selesai') : ($currentSchedule?->waktu_selesai ? $currentSchedule->waktu_selesai->format('Y-m-d\TH:i') : now()->endOfDay()->format('Y-m-d\TH:i')) }}"
                                                           class="block w-full rounded-lg border-slate-300 text-xs shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                                </div>
                                            </div>
                                            <p class="mb-3 text-xs text-slate-500">
                                                {{ $currentSchedule ? 'Perbarui rentang waktu untuk penugasan ini.' : 'Pilih satu kegiatan untuk menambahkan penugasan baru tanpa menghapus jadwal yang sudah ada.' }}
                                            </p>
                                            <fieldset>
                                                <legend class="sr-only">Kegiatan untuk {{ $ustadz->name }}</legend>
                                                <div class="w-full min-w-0 grid grid-cols-1 gap-2 text-start md:grid-cols-2 md:gap-2.5">
                                                    @foreach($kegiatanList as $kegiatan)
                                                        <div class="group relative">
                                                            <input id="keg-{{ $ustadz->id }}-{{ $kegiatan->id }}"
                                                                   type="radio"
                                                                   name="kegiatan_ids[]"
                                                                   value="{{ $kegiatan->id }}"
                                                                   {{ ($currentSchedule && (int) $currentSchedule->kegiatan_pondok_id === $kegiatan->id)
                                                                        || ($restoreThisForm && in_array($kegiatan->id, array_map('intval', old('kegiatan_ids', [])), true))
                                                                        ? 'checked' : '' }}
                                                                   class="sr-only peer">
                                                            <label for="keg-{{ $ustadz->id }}-{{ $kegiatan->id }}" class="assignment-choice flex min-h-14 w-full min-w-0 cursor-pointer select-none items-center justify-between gap-3 rounded-xl border-2 border-slate-200/90 bg-slate-50/60 px-3.5 py-2.5 text-sm text-slate-700 transition-all duration-150 hover:-translate-y-0.5 hover:border-blue-500 hover:bg-blue-50/75 hover:shadow-sm peer-focus-visible:ring-2 peer-focus-visible:ring-blue-500 peer-checked:border-blue-600 peer-checked:border-s-4 peer-checked:border-s-amber-400 peer-checked:bg-blue-50/75 peer-checked:hover:bg-blue-50/75 peer-checked:font-semibold peer-checked:text-blue-950 peer-checked:ring-2 peer-checked:ring-blue-500/20 peer-checked:shadow-sm">
                                                                <span class="flex min-w-0 flex-1 flex-wrap items-center gap-x-2 gap-y-1">
                                                                    <span class="assignment-choice-title min-w-0 break-words font-medium group-has-[:checked]:font-semibold group-has-[:checked]:text-blue-950">{{ $kegiatan->nama_kegiatan }}</span>
                                                                    <span class="assignment-choice-badge inline-flex shrink-0 items-center rounded-full bg-slate-200/70 px-2 py-0.5 text-[11px] font-medium text-slate-600 transition-colors group-has-[:checked]:bg-blue-100 group-has-[:checked]:text-blue-800">({{ strtoupper($kegiatan->tingkatan) }})</span>
                                                                </span>
                                                                <span class="assignment-choice-indicator flex h-5 w-5 shrink-0 items-center justify-center rounded-full border-2 !border-slate-300 !bg-white transition-colors group-has-[:checked]:!border-blue-600 group-has-[:checked]:!bg-blue-600 group-has-[:checked]:!text-white" aria-hidden="true">
                                                                    <svg class="h-3.5 w-3.5 scale-50 text-white opacity-0 transition-all group-has-[:checked]:scale-100 group-has-[:checked]:!opacity-100" viewBox="0 0 20 20" fill="currentColor">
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
                                    <td data-label="Aksi" data-action-columns="1" class="px-6 py-4 whitespace-nowrap text-center justify-center align-top">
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
        </div>
    </div>
</x-app-layout>
