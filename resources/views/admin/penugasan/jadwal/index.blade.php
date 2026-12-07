<x-app-layout title="Jadwal Kegiatan">
    <x-slot name="header">
        <a href="{{ route('admin.penugasan-kegiatan.index') }}" class="text-sm text-blue-700 hover:underline">&larr; Penugasan Kegiatan</a>
        <h1 class="mt-1">Jadwal Kegiatan</h1>
    </x-slot>

    <div class="mx-auto max-w-7xl space-y-4 px-4 sm:px-6 lg:px-8">
        @if(session('success'))
            <p role="status" class="rounded-lg bg-green-50 p-4 text-sm text-green-900">{{ session('success') }}</p>
        @endif
        <div class="rounded-lg border border-slate-200 bg-white p-5">
            <div class="mb-4 flex flex-wrap items-end justify-between gap-4">
                <form action="{{ route('admin.jadwal-kegiatan.index') }}" class="flex flex-wrap items-end gap-2">
                    <div>
                        <x-input-label for="ustadz_id" value="Pengajar" />
                        <select id="ustadz_id" name="ustadz_id" class="mt-1 rounded-md border-slate-300 text-sm">
                            <option value="">Semua pengajar</option>
                            @foreach($ustadzList as $ustadz)
                                <option value="{{ $ustadz->id }}" @selected(request('ustadz_id') == $ustadz->id)>{{ $ustadz->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="rounded-md border border-slate-300 px-4 py-2 text-sm">Terapkan</button>
                </form>
                <a href="{{ route('admin.jadwal-kegiatan.create', array_filter(['ustadz_id' => request('ustadz_id')])) }}" class="rounded-md bg-blue-700 px-4 py-2 text-sm font-medium text-white">Tambah Jadwal</a>
            </div>
            <div class="responsive-table-wrapper" tabindex="0" role="region" aria-label="Daftar jadwal kegiatan">
                <table class="responsive-table w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-slate-50">
                        <tr>
                            <th scope="col" class="p-3">Kegiatan dan Pengajar</th>
                            <th scope="col" class="p-3">Hari dan Jam</th>
                            <th scope="col" class="p-3">Periode</th>
                            <th scope="col" class="p-3">Peserta</th>
                            <th scope="col" class="p-3">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($jadwalList as $jadwal)
                            <tr>
                                <td data-label="Kegiatan dan Pengajar" class="p-3">
                                    <div class="font-semibold">{{ $jadwal->kegiatanPondok->nama_kegiatan }}</div>
                                    <div>{{ $jadwal->ustadz->name }}</div>
                                </td>
                                <td data-label="Hari dan Jam" class="p-3">
                                    <div>{{ collect($jadwal->hari)->map(fn ($hari) => \App\Models\JadwalKegiatan::HARI[$hari])->implode(', ') }}</div>
                                    <div>{{ substr($jadwal->jam_mulai, 0, 5) }}–{{ substr($jadwal->jam_selesai, 0, 5) }} WIB</div>
                                </td>
                                <td data-label="Periode" class="p-3">{{ $jadwal->tanggal_mulai->format('d/m/Y') }}–{{ $jadwal->tanggal_selesai->format('d/m/Y') }}</td>
                                <td data-label="Peserta" class="p-3">
                                    {{ $jadwal->peserta === 'binaan' ? 'Santri Binaan' : ucfirst($jadwal->kegiatanPondok->tingkatan).($jadwal->kegiatanPondok->kelas ? ' · Kelas '.$jadwal->kegiatanPondok->kelas : '') }}
                                    {{ \App\Models\Santri::JENIS_KELAMIN[$jadwal->jenis_kelamin] ?? '' }}
                                </td>
                                <td data-label="Aksi" class="p-3">
                                    <div class="flex flex-wrap items-center gap-3">
                                        <a href="{{ route('admin.jadwal-kegiatan.edit', $jadwal) }}" class="text-blue-700 hover:underline">Edit</a>
                                        <form method="POST" action="{{ route('admin.jadwal-kegiatan.destroy', $jadwal) }}" data-confirm="Hentikan jadwal ini? Presensi yang sudah dicatat tetap tersimpan.">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-red-700 hover:underline">Hentikan</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="p-4 text-slate-600">Belum ada jadwal kegiatan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $jadwalList->links() }}</div>
        </div>
    </div>
</x-app-layout>
