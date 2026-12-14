<x-app-layout title="Input Setoran Hafalan">
    <x-slot name="header">
        <h1 class="font-semibold text-xl text-gray-800 leading-tight">Input Setoran Hafalan</h1>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if(session('success'))
                <div role="status" aria-live="polite" class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-lg text-sm">{{ session('success') }}</div>
            @endif
            @if ($errors->any())
                <div role="alert" class="p-4 bg-red-50 border border-red-200 text-red-700 rounded-lg text-sm">
                    <ul class="list-disc pl-5 space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- 1. Sesi tahfidz hari ini --}}
            <section aria-labelledby="pilih-sesi" class="bg-white shadow-sm border border-gray-200 sm:rounded-lg p-6">
                <h2 id="pilih-sesi" class="text-sm font-semibold text-gray-900">1. Pilih Sesi Tahfidz</h2>
                <p class="mt-1 text-xs text-gray-500">{{ now()->translatedFormat('l, d F Y') }} · Setoran hanya untuk santri yang diabsen hadir pada sesi tersebut.</p>

                <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                    @foreach($kegiatanList as $kegiatan)
                        @php($item = $kegiatan->sesi_hari_ini)
                        @php($dipilih = $item && $sesi?->id === $item->id)
                        <div class="flex flex-col justify-between rounded-lg border-2 p-4 {{ $dipilih ? '!border-emerald-600 !bg-emerald-50' : ($item?->hadir_count ? '!border-emerald-200' : '!border-gray-200') }}">
                            <div>
                                <h3 class="font-semibold text-gray-900">{{ $kegiatan->nama_kegiatan }}</h3>
                                <p class="text-xs text-gray-600">{{ $kegiatan->deskripsi }}</p>
                                <p class="mt-2 text-xs font-medium {{ $item?->hadir_count ? 'text-emerald-700' : 'text-gray-500' }}">
                                    @if(! $item)
                                        Belum presensi
                                    @elseif(! $item->hadir_count)
                                        Presensi {{ substr($item->jam_mulai, 0, 5) }} · belum ada santri hadir
                                    @else
                                        {{ $item->hadir_count }} santri hadir
                                    @endif
                                </p>
                            </div>
                            <div class="mt-3">
                                @if(! $item)
                                    <a href="{{ route('ustadz.kegiatan.show', $kegiatan->id) }}" class="block rounded-md border border-gray-300 px-3 py-1.5 text-center text-xs font-semibold text-gray-700 hover:bg-gray-50">Presensi dulu</a>
                                @elseif(! $item->hadir_count)
                                    <a href="{{ route('ustadz.presensi-santri.create', $item->id) }}" class="block rounded-md border border-amber-300 bg-amber-50 px-3 py-1.5 text-center text-xs font-semibold text-amber-800 hover:bg-amber-100">Absen santri dulu</a>
                                @else
                                    <a href="{{ route('ustadz.setoran-hafalan.create', ['sesi' => $item->id]) }}" @if($dipilih) aria-current="true" @endif class="block rounded-md bg-emerald-700 px-3 py-1.5 text-center text-xs font-semibold text-white hover:bg-emerald-800">{{ $dipilih ? 'Dipilih' : 'Pilih sesi' }}</a>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>

                @if($sesiLalu->isNotEmpty())
                    <details class="mt-4 text-sm" @if($sesi && ! $sesi->tanggal->isToday()) open @endif>
                        <summary class="cursor-pointer text-xs font-semibold text-gray-600">Sesi 7 hari terakhir ({{ $sesiLalu->count() }})</summary>
                        <ul class="mt-2 space-y-2">
                            @foreach($sesiLalu as $item)
                                <li class="flex flex-wrap items-center justify-between gap-2 rounded-lg border px-4 py-2 {{ $sesi?->id === $item->id ? 'border-emerald-600 bg-emerald-50' : 'border-gray-200' }}">
                                    <span>
                                        <span class="font-semibold text-gray-900">{{ $item->activity_label }}</span>
                                        <span class="text-xs text-gray-600">· {{ $item->tanggal->translatedFormat('l, d M Y') }} · {{ $item->hadir_count }} santri hadir</span>
                                    </span>
                                    @if($item->hadir_count)
                                        <a href="{{ route('ustadz.setoran-hafalan.create', ['sesi' => $item->id]) }}" class="text-xs font-semibold text-emerald-700 underline">{{ $sesi?->id === $item->id ? 'Dipilih' : 'Pilih' }}</a>
                                    @else
                                        <a href="{{ route('ustadz.presensi-santri.create', $item->id) }}" class="text-xs font-semibold text-amber-700 underline">Absen santri dulu</a>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </details>
                @endif
            </section>

            @if($sesi)
                {{-- 2. Santri hadir + setoran terakhirnya --}}
                <section aria-labelledby="pilih-santri" class="bg-white shadow-sm border border-gray-200 sm:rounded-lg p-6">
                    <h2 id="pilih-santri" class="text-sm font-semibold text-gray-900">2. Pilih Santri — {{ $sesi->activity_label }}, {{ $sesi->tanggal->format('d/m/Y') }}</h2>
                    <ul class="mt-4 divide-y divide-gray-100">
                        @foreach($santris as $item)
                            @php($terakhir = $item->setoranTerakhir)
                            <li class="flex flex-wrap items-center justify-between gap-3 px-2 py-3 {{ $santri?->id === $item->id ? 'bg-emerald-50 rounded-lg' : '' }}">
                                <div>
                                    <p class="font-semibold text-gray-900 text-sm">{{ $item->nama }} <span class="font-normal text-xs text-gray-500">· {{ $item->kelas_label }} · NIS {{ $item->nis }}</span></p>
                                    <p class="text-xs text-gray-600">
                                        @if($terakhir)
                                            Terakhir: {{ $terakhir->jenis_label }} · {{ $terakhir->surat }} {{ $terakhir->ayat }} · Nilai {{ $terakhir->nilai }} · {{ $terakhir->tanggal->format('d/m/Y') }}
                                        @else
                                            Belum ada setoran
                                        @endif
                                    </p>
                                </div>
                                <a href="{{ route('ustadz.setoran-hafalan.create', ['sesi' => $sesi->id, 'santri' => $item->id]) }}#isi-setoran" @if($santri?->id === $item->id) aria-current="true" @endif
                                   class="rounded-md px-3 py-1.5 text-xs font-semibold {{ $santri?->id === $item->id ? 'bg-emerald-700 text-white' : 'border border-emerald-700 text-emerald-700 hover:bg-emerald-50' }}">
                                    {{ $santri?->id === $item->id ? 'Dipilih' : 'Catat setoran' }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            @if($santri)
                {{-- 3. Riwayat + form --}}
                <section aria-labelledby="isi-setoran" class="bg-white shadow-sm border border-gray-200 sm:rounded-lg p-6">
                    <h2 id="isi-setoran" class="text-sm font-semibold text-gray-900">3. Catat Setoran — {{ $santri->nama }}</h2>

                    <div class="mt-4 rounded-lg border border-blue-200 bg-blue-50 p-4">
                        <h3 class="text-xs font-semibold uppercase tracking-wide text-blue-900">Setoran terakhir per jenis</h3>
                        @if($riwayat->isEmpty())
                            <p class="mt-2 text-sm text-blue-900">Belum ada setoran untuk santri ini.</p>
                        @else
                            <div class="mt-2 overflow-x-auto">
                                <table class="min-w-full text-xs text-left text-blue-950">
                                    <thead>
                                        <tr class="text-blue-800">
                                            <th scope="col" class="py-1 pr-3">Tanggal</th>
                                            <th scope="col" class="py-1 pr-3">Jenis</th>
                                            <th scope="col" class="py-1 pr-3">Surat : Ayat</th>
                                            <th scope="col" class="py-1 pr-3">Juz</th>
                                            <th scope="col" class="py-1 pr-3">Nilai</th>
                                            <th scope="col" class="py-1 pr-3">Catatan</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($riwayat as $row)
                                            <tr class="border-t border-blue-100 align-top">
                                                <td class="py-1 pr-3 whitespace-nowrap">{{ $row->tanggal->format('d/m/Y') }}</td>
                                                <td class="py-1 pr-3 whitespace-nowrap">{{ $row->jenis_label }}</td>
                                                <td class="py-1 pr-3 whitespace-nowrap font-semibold">{{ $row->surat }} : {{ $row->ayat }}</td>
                                                <td class="py-1 pr-3">{{ $row->juz }}</td>
                                                <td class="py-1 pr-3 font-semibold">{{ $row->nilai }}</td>
                                                <td class="py-1 pr-3">{{ $row->catatan ?? '-' }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>

                    <form method="POST" action="{{ route('ustadz.setoran-hafalan.store') }}" class="mt-4 space-y-4">
                        @csrf
                        <input type="hidden" name="presensi_kegiatan_id" value="{{ $sesi->id }}">
                        <input type="hidden" name="santri_id" value="{{ $santri->id }}">

                        <fieldset>
                            <legend class="block text-sm font-medium text-gray-700">Jenis Setoran <span aria-hidden="true" class="text-red-600">*</span></legend>
                            <div class="mt-1 flex flex-wrap gap-4 text-sm">
                                @foreach(\App\Models\SetoranHafalan::JENIS as $value => $label)
                                    <label class="inline-flex items-center gap-2"><input type="radio" name="jenis" value="{{ $value }}" required @checked(old('jenis', 'ziyadah') === $value)> {{ $label }}</label>
                                @endforeach
                            </div>
                        </fieldset>

                        @include('ustadz.tahfidz._surat-ayat')

                        <fieldset>
                            <legend class="block text-sm font-medium text-gray-700">Nilai <span aria-hidden="true" class="text-red-600">*</span></legend>
                            <div class="mt-1 flex gap-4 text-sm">
                                @foreach(\App\Models\SetoranHafalan::NILAI as $nilai)
                                    <label class="inline-flex items-center gap-2 font-semibold"><input type="radio" name="nilai" value="{{ $nilai }}" required @checked(old('nilai') === $nilai)> {{ $nilai }}</label>
                                @endforeach
                            </div>
                        </fieldset>

                        <div>
                            <label for="catatan" class="block text-sm font-medium text-gray-700">Catatan</label>
                            <textarea name="catatan" id="catatan" rows="3" placeholder="Catatan makhraj, tajwid, kelancaran..." class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 text-sm">{{ old('catatan') }}</textarea>
                        </div>

                        <div class="flex justify-end space-x-3 pt-4 border-t">
                            <a href="{{ route('ustadz.setoran-hafalan.index') }}" class="px-4 py-2 border border-gray-300 text-gray-700 rounded-md text-sm hover:bg-gray-50">Selesai</a>
                            <button type="submit" class="px-4 py-2 bg-emerald-700 text-white rounded-md text-sm font-semibold hover:bg-emerald-800">Simpan Setoran</button>
                        </div>
                    </form>
                </section>
            @endif
        </div>
    </div>
</x-app-layout>
