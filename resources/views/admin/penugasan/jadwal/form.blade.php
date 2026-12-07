<x-app-layout :title="$jadwal->exists ? 'Edit Jadwal' : 'Tambah Jadwal'">
    <x-slot name="header">
        <a href="{{ route('admin.jadwal-kegiatan.index') }}" class="text-sm text-blue-700 hover:underline">&larr; Jadwal Kegiatan</a>
        <h1 class="mt-1">{{ $jadwal->exists ? 'Edit Jadwal' : 'Tambah Jadwal' }}</h1>
    </x-slot>

    <div class="mx-auto max-w-3xl px-4 sm:px-6">
        <form method="POST" action="{{ $jadwal->exists ? route('admin.jadwal-kegiatan.update', $jadwal) : route('admin.jadwal-kegiatan.store') }}" class="space-y-5 rounded-lg border border-slate-200 bg-white p-5">
            @csrf
            @if($jadwal->exists)
                @method('PUT')
            @endif
            @if($errors->any())
                <ul role="alert" class="list-disc rounded-md bg-red-50 p-4 ps-8 text-sm text-red-900">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            @endif

            @if($sudahPresensi)
                <p class="rounded-md bg-blue-50 p-3 text-sm text-blue-900">Jadwal ini sudah memiliki presensi. Tanggal akhir masih dapat disesuaikan.</p>
            @endif

            <div>
                <x-input-label for="ustadz_id" value="Ustadz/Ustadzah" />
                @if($jadwal->exists)
                    <input type="hidden" name="ustadz_id" value="{{ $jadwal->ustadz_id }}">
                    <p id="ustadz_id" class="mt-1 text-sm">{{ $jadwal->ustadz->name }}</p>
                @else
                    <select id="ustadz_id" name="ustadz_id" class="mt-1 block w-full rounded-md border-slate-300" required>
                        <option value="">Pilih pengajar</option>
                        @foreach($ustadzList as $ustadz)
                            <option value="{{ $ustadz->id }}" @selected(old('ustadz_id', request('ustadz_id')) == $ustadz->id)>{{ $ustadz->name }}</option>
                        @endforeach
                    </select>
                @endif
            </div>
            <fieldset @disabled($sudahPresensi) class="space-y-5 disabled:opacity-70">
                <div>
                    <x-input-label for="kegiatan_pondok_id" value="Kegiatan Pondok" />
                    <select id="kegiatan_pondok_id" name="kegiatan_pondok_id" class="mt-1 block w-full rounded-md border-slate-300" required>
                        <option value="">Pilih pelajaran atau kegiatan</option>
                        @foreach($kegiatanList as $kegiatan)
                            <option value="{{ $kegiatan->id }}" @selected(old('kegiatan_pondok_id', $jadwal->kegiatan_pondok_id) == $kegiatan->id)>
                                {{ $kegiatan->nama_kegiatan }} · {{ ucfirst($kegiatan->tingkatan) }}{{ $kegiatan->kelas ? ' · Kelas '.$kegiatan->kelas : '' }}
                            </option>
                        @endforeach
                    </select>
                    <a href="{{ route('admin.kegiatan.create') }}" class="mt-1 inline-block text-sm text-blue-700 hover:underline">Tambah kegiatan pondok</a>
                </div>
                <fieldset>
                    <legend class="text-sm font-medium text-gray-700">Hari Aktif</legend>
                    <div class="mt-2 flex flex-wrap gap-3">
                        @foreach(\App\Models\JadwalKegiatan::HARI as $nomor => $nama)
                            <label class="inline-flex items-center gap-2 rounded-md border border-slate-200 px-3 py-2 text-sm">
                                <input type="checkbox" name="hari[]" value="{{ $nomor }}" @checked(in_array($nomor, old('hari', $jadwal->hari ?? []))) class="rounded border-slate-300">
                                {{ $nama }}
                            </label>
                        @endforeach
                    </div>
                </fieldset>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <x-input-label for="jam_mulai" value="Jam Mulai (WIB)" />
                        <x-text-input id="jam_mulai" name="jam_mulai" type="time" class="mt-1 block w-full" :value="old('jam_mulai', substr($jadwal->jam_mulai ?? '', 0, 5))" required />
                    </div>
                    <div>
                        <x-input-label for="jam_selesai" value="Jam Selesai (WIB)" />
                        <x-text-input id="jam_selesai" name="jam_selesai" type="time" class="mt-1 block w-full" :value="old('jam_selesai', substr($jadwal->jam_selesai ?? '', 0, 5))" required />
                    </div>
                    <div>
                        <x-input-label for="peserta" value="Sumber Peserta" />
                        <select id="peserta" name="peserta" class="mt-1 block w-full rounded-md border-slate-300" required>
                            <option value="">Pilih sumber peserta</option>
                            <option value="kelas" @selected(old('peserta', $jadwal->peserta) === 'kelas')>Tingkatan dan kelas kegiatan</option>
                            <option value="binaan" @selected(old('peserta', $jadwal->peserta) === 'binaan')>Santri Binaan pengajar</option>
                        </select>
                    </div>
                    <div>
                        <x-input-label for="jenis_kelamin" value="Putra/Putri" />
                        <select id="jenis_kelamin" name="jenis_kelamin" class="mt-1 block w-full rounded-md border-slate-300">
                            <option value="">Semua</option>
                            @foreach(\App\Models\Santri::JENIS_KELAMIN as $nilai => $label)
                                <option value="{{ $nilai }}" @selected(old('jenis_kelamin', $jadwal->jenis_kelamin) === $nilai)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </fieldset>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <x-input-label for="tanggal_mulai" value="Tanggal Mulai" />
                    <x-text-input id="tanggal_mulai" name="tanggal_mulai" type="date" class="mt-1 block w-full" :value="old('tanggal_mulai', $jadwal->tanggal_mulai?->toDateString())" :disabled="$sudahPresensi" required />
                </div>
                <div>
                    <x-input-label for="tanggal_selesai" value="Tanggal Akhir" />
                    <x-text-input id="tanggal_selesai" name="tanggal_selesai" type="date" class="mt-1 block w-full" :value="old('tanggal_selesai', $jadwal->tanggal_selesai?->toDateString())" required />
                </div>
            </div>
            <div class="flex items-center gap-3">
                <x-primary-button>Simpan Jadwal</x-primary-button>
                <a href="{{ route('admin.jadwal-kegiatan.index') }}" class="text-sm text-slate-600 hover:underline">Batal</a>
            </div>
        </form>
    </div>
</x-app-layout>
