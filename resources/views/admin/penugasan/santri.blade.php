<x-app-layout title="Penugasan Santri Binaan">
    <x-slot name="header">
        <h1 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Penugasan Santri Binaan') }}
        </h1>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if(session('success'))
                <div role="status" aria-live="polite" class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-lg text-sm">{{ session('success') }}</div>
            @endif

            <section aria-labelledby="langkah-ustadz" class="bg-white p-6 shadow-sm border border-gray-200 sm:rounded-lg">
                <h2 id="langkah-ustadz" class="text-sm font-semibold text-gray-900">1. Pilih Ustadz</h2>
                <form method="GET" action="{{ route('admin.santri-binaan.index') }}" class="mt-3 flex flex-wrap items-end gap-3">
                    <div class="min-w-64 flex-1">
                        <label for="pilih-ustadz" class="sr-only">Ustadz</label>
                        <select id="pilih-ustadz" data-auto-submit name="ustadz" required class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-blue-600 focus:ring-blue-600">
                            <option value="">-- Pilih Ustadz --</option>
                            @foreach($ustadzList as $item)
                                <option value="{{ $item->id }}" @selected($ustadz?->id === $item->id)>{{ $item->name }} ({{ $item->santri_binaan_count }} santri binaan)</option>
                            @endforeach
                        </select>
                    </div>
                </form>
                @if($ustadzList->isEmpty())
                    <p class="mt-3 text-sm text-gray-500">Belum ada data ustadz.</p>
                @endif
            </section>

            @if($ustadz)
                <section aria-labelledby="langkah-filter" class="bg-white p-6 shadow-sm border border-gray-200 sm:rounded-lg">
                    <h2 id="langkah-filter" class="text-sm font-semibold text-gray-900">2. Filter Santri — {{ $ustadz->name }}</h2>
                    <form method="GET" action="{{ route('admin.santri-binaan.index') }}" class="mt-3 grid grid-cols-1 gap-3 md:grid-cols-2 lg:grid-cols-4 md:items-end">
                        <input type="hidden" name="ustadz" value="{{ $ustadz->id }}">
                        <div>
                            <label for="filter-tampil" class="block text-xs font-medium text-gray-600">Tampilkan</label>
                            <select id="filter-tampil" data-auto-submit name="tampil" class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-blue-600 focus:ring-blue-600">
                                @foreach(\App\Http\Controllers\Admin\PenugasanSantriController::TAMPIL as $value => $label)
                                    <option value="{{ $value }}" @selected($filter['tampil'] === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="filter-tingkatan" class="block text-xs font-medium text-gray-600">Tingkatan</label>
                            <select id="filter-tingkatan" data-auto-submit name="tingkatan" class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-blue-600 focus:ring-blue-600">
                                <option value="">Semua tingkatan</option>
                                @foreach(\App\Models\Santri::TINGKATAN as $value => $label)
                                    <option value="{{ $value }}" @selected($filter['tingkatan'] === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="filter-cari" class="block text-xs font-medium text-gray-600">Cari NIS / Nama</label>
                            <input id="filter-cari" type="search" name="cari" value="{{ $filter['cari'] }}" placeholder="Contoh: 2026001 atau Ahmad" class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-blue-600 focus:ring-blue-600">
                        </div>
                        <div>
                            <label for="filter-urut" class="block text-xs font-medium text-gray-600">Urutkan</label>
                            <select id="filter-urut" data-auto-submit name="urut" class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-blue-600 focus:ring-blue-600">
                                @foreach(\App\Http\Controllers\Admin\PenugasanSantriController::URUT as $value => $label)
                                    <option value="{{ $value }}" @selected($filter['urut'] === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-span-full flex justify-end gap-2">
                            <button type="submit" class="rounded-md bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800">Filter</button>
                            <a href="{{ route('admin.santri-binaan.index', ['ustadz' => $ustadz->id]) }}" class="rounded-md border border-gray-300 px-4 py-2 text-center text-sm text-gray-700 hover:bg-gray-50">Reset</a>
                        </div>
                    </form>
                </section>

                @if($errors->has('santri_ids'))
                    <div role="alert" class="p-4 bg-red-50 border border-red-200 text-red-700 rounded-lg text-sm">{{ $errors->first('santri_ids') }}</div>
                @endif

                <section aria-labelledby="langkah-pilih" class="bg-white p-6 shadow-sm border border-gray-200 sm:rounded-lg">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 id="langkah-pilih" class="text-sm font-semibold text-gray-900">3. Centang Santri Binaan</h2>
                        <p class="text-xs text-gray-500">Santri yang sudah dibina ustadz lain terkunci. {{ count($binaanIds) }} santri binaan · {{ $santriList->count() }} santri ditampilkan</p>
                    </div>

                    <form method="POST" action="{{ route('admin.santri-binaan.update', $ustadz->id) }}" class="mt-4 space-y-4">
                        @csrf
                        @method('PUT')
                        @foreach($santriList as $santri)
                            <input type="hidden" name="visible_ids[]" value="{{ $santri->id }}">
                        @endforeach
                        <fieldset>
                            <legend class="sr-only">Santri binaan untuk {{ $ustadz->name }}</legend>
                            <div class="grid grid-cols-1 gap-2 rounded-xl border border-slate-200/70 bg-white/60 p-3 md:grid-cols-2 lg:grid-cols-3 md:gap-2.5">
                                @forelse($santriList as $santri)
                                    <div class="group relative">
                                                                    <input id="sb-{{ $santri->id }}"
                                                                           type="checkbox"
                                                                           name="santri_ids[]"
                                                                           value="{{ $santri->id }}"
                                                                           @checked(in_array($santri->id, $binaanIds)) @disabled($pembinaLain->has($santri->id))
                                                                           class="sr-only peer">
                                                                    <label for="sb-{{ $santri->id }}" class="assignment-choice flex min-h-14 w-full min-w-0 cursor-pointer select-none items-center justify-between gap-3 rounded-xl border-2 border-slate-200/90 bg-slate-50/60 px-3.5 py-2.5 text-sm text-slate-700 transition-all duration-150 hover:-translate-y-0.5 hover:border-blue-500 hover:bg-blue-50/75 hover:shadow-sm peer-focus-visible:ring-2 peer-focus-visible:ring-blue-500 peer-checked:border-blue-600 peer-checked:border-s-4 peer-checked:border-s-amber-400 peer-checked:bg-blue-50/75 peer-checked:hover:bg-blue-50/75 peer-checked:font-semibold peer-checked:text-blue-950 peer-checked:ring-2 peer-checked:ring-blue-500/20 peer-checked:shadow-sm peer-disabled:cursor-not-allowed peer-disabled:opacity-60 peer-disabled:hover:translate-y-0 peer-disabled:hover:border-slate-200 peer-disabled:hover:bg-slate-100 peer-disabled:bg-slate-100">
                                                                        <span class="flex min-w-0 flex-1 flex-wrap items-center gap-x-2 gap-y-1">
                                                                            <span class="assignment-choice-title min-w-0 break-words font-medium group-has-[:checked]:font-semibold group-has-[:checked]:text-blue-950">{{ $santri->nama }}</span>
                                                                            <span class="assignment-choice-badge inline-flex shrink-0 items-center rounded-full bg-slate-200/70 px-2 py-0.5 text-[11px] font-medium text-slate-600 transition-colors group-has-[:checked]:bg-blue-100 group-has-[:checked]:text-blue-800">({{ $santri->nis }})</span>
                                                <span class="inline-flex shrink-0 items-center rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-medium text-emerald-800">{{ \App\Models\Santri::TINGKATAN[$santri->tingkatan] ?? $santri->tingkatan }}{{ $santri->kelas ? ' '.$santri->kelas : '' }}</span>
                                                @if($pembinaLain->has($santri->id))
                                                    <span class="inline-flex shrink-0 items-center rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-semibold text-amber-800">Dibina {{ $pembinaLain[$santri->id] }}</span>
                                                @endif
                                                                        </span>
                                                                        <span class="assignment-choice-indicator flex h-5 w-5 shrink-0 items-center justify-center rounded-full border-2 !border-slate-300 !bg-white transition-colors group-has-[:checked]:!border-blue-600 group-has-[:checked]:!bg-blue-600 group-has-[:checked]:!text-white" aria-hidden="true">
                                                                            <svg class="h-3.5 w-3.5 scale-50 text-white opacity-0 transition-all group-has-[:checked]:scale-100 group-has-[:checked]:!opacity-100" viewBox="0 0 20 20" fill="currentColor">
                                                                                <path fill-rule="evenodd" d="M16.704 5.29a1 1 0 0 1 .006 1.414l-7.07 7.13a1 1 0 0 1-1.42.006l-3.93-3.87a1 1 0 1 1 1.404-1.426l3.22 3.17 6.376-6.43a1 1 0 0 1 1.414.006Z" clip-rule="evenodd" />
                                                                            </svg>
                                                                        </span>
                                                                    </label>
                                                                </div>
                                @empty
                                    <p class="col-span-full py-4 text-center text-sm text-gray-500">Tidak ada santri yang sesuai filter.</p>
                                @endforelse
                            </div>
                        </fieldset>
                        <div class="flex justify-end">
                            <button type="submit" class="inline-flex min-h-[42px] items-center justify-center rounded-xl bg-blue-700 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-blue-800">
                                Simpan Penugasan <span class="sr-only">{{ $ustadz->name }}</span>
                            </button>
                        </div>
                    </form>
                </section>
            @endif
        </div>
    </div>
</x-app-layout>
