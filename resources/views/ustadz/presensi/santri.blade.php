<x-app-layout title="Presensi Santri">
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <h1 class="min-w-0 max-w-full overflow-x-auto whitespace-nowrap font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Presensi Santri: ') . $session->activity_label }}
            </h1>
            <a href="{{ route('ustadz.presensi-kegiatan.show', $session->id) }}" class="inline-flex min-h-[42px] w-full items-center justify-center rounded-xl bg-gray-200 px-4 py-2 text-center text-sm font-medium text-gray-700 hover:bg-gray-300 sm:w-auto">
                Kembali ke Detail Sesi
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if(session('success'))
                <div role="status" aria-live="polite" class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-lg text-sm">{{ session('success') }}</div>
            @endif
            @if ($errors->any())
                <div role="alert" class="p-4 bg-red-50 border border-red-200 text-red-700 rounded-lg text-sm">{{ $errors->first() }}</div>
            @elseif($attendanceExpired && ! $isTerlaksana)
                <div role="alert" class="p-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-lg text-sm">Waktu penugasan telah berakhir pada {{ $attendanceEndAt->format('d M Y, H:i') }} WIB. Pengisian presensi santri baru terkunci.</div>
            @elseif (!$canTakeAttendance)
                <div role="alert" class="p-4 bg-amber-50 border border-amber-200 text-amber-800 rounded-lg text-sm">Form absensi terkunci. Ustadz wajib memiliki check-in GPS valid pada tanggal kegiatan terlebih dahulu.</div>
            @endif

            <div class="bg-white p-6 shadow-sm border border-gray-200 sm:rounded-lg">
                <dl class="mb-6 p-4 bg-gray-50 border rounded-lg text-sm text-gray-700 flex flex-wrap gap-6">
                    <div>
                        <dt class="text-xs text-gray-500 uppercase">Tanggal</dt>
                        <dd class="font-semibold">{{ $session->tanggal ? \Carbon\Carbon::parse($session->tanggal)->format('d F Y') : '-' }} ({{ $session->hari }})</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-gray-500 uppercase">Jam</dt>
                        <dd class="font-semibold">{{ $session->jam_mulai }} {{ $session->jam_selesai ? '- ' . $session->jam_selesai : '' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-gray-500 uppercase">Peserta</dt>
                        <dd class="font-semibold">
                            @if($session->jadwalKegiatan?->peserta === 'binaan')
                                Santri Binaan
                            @else
                                {{ strtoupper($session->kegiatanPondok->tingkatan ?? 'Semua') }} {{ $session->kegiatanPondok->kelas ? '- Kelas ' . $session->kegiatanPondok->kelas : '' }}
                            @endif
                            {{ \App\Models\Santri::JENIS_KELAMIN[$session->jadwalKegiatan?->jenis_kelamin] ?? '' }}
                        </dd>
                    </div>
                </dl>

                @if($canTakeAttendance)
                <form method="POST" action="{{ route('ustadz.presensi-santri.store', $session->id) }}">
                    @csrf

                    <div class="responsive-table-wrapper mb-6" tabindex="0" role="region" aria-labelledby="presensi-santri-caption">
                        <table class="responsive-table min-w-full divide-y divide-gray-200 text-sm">
                            <caption id="presensi-santri-caption" class="sr-only">Daftar input status kehadiran santri</caption>
                            <thead class="bg-gray-50">
                                <tr>
                                    <th scope="col" class="px-6 py-3 text-left font-medium text-gray-600 uppercase text-xs">NIS</th>
                                    <th scope="col" class="px-6 py-3 text-left font-medium text-gray-600 uppercase text-xs">Nama Santri</th>
                                    <th scope="col" class="px-6 py-3 text-center font-medium text-gray-600 uppercase text-xs">Status Kehadiran</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                @forelse($santriList as $santri)
                                    @php
                                        $currentStatus = $existingAttendance[$santri->id] ?? 'hadir';
                                    @endphp
                                    <tr>
                                        <td data-label="NIS" class="px-6 py-4 whitespace-nowrap font-mono text-gray-600">{{ $santri->nis }}</td>
                                        <td data-label="Nama Santri" class="px-6 py-4 whitespace-nowrap font-medium text-gray-900">{{ $santri->nama }}</td>
                                        <td data-label="Status Kehadiran" class="px-6 py-4 whitespace-nowrap text-center">
                                            <fieldset class="inline-flex flex-wrap justify-end sm:justify-center gap-4">
                                                <legend class="sr-only">Status kehadiran {{ $santri->nama }}</legend>
                                                @foreach(['hadir' => 'Hadir', 'izin' => 'Izin', 'sakit' => 'Sakit', 'alpha' => 'Alpha'] as $statusKey => $label)
                                                    @php($pillColors = ['hadir' => 'hover:!bg-emerald-50 hover:!border-emerald-500 hover:!text-emerald-700 peer-checked:!bg-emerald-600 peer-checked:!border-emerald-600 peer-checked:!text-white shadow-xs', 'izin' => 'hover:!bg-blue-50 hover:!border-blue-500 hover:!text-blue-700 peer-checked:!bg-blue-600 peer-checked:!border-blue-600 peer-checked:!text-white shadow-xs', 'sakit' => 'hover:!bg-amber-50 hover:!border-amber-500 hover:!text-amber-700 peer-checked:!bg-amber-500 peer-checked:!border-amber-500 peer-checked:!text-white shadow-xs', 'alpha' => 'hover:!bg-rose-50 hover:!border-rose-500 hover:!text-rose-700 peer-checked:!bg-rose-600 peer-checked:!border-rose-600 peer-checked:!text-white shadow-xs'])
                                                    <label for="status-{{ $santri->id }}-{{ $statusKey }}" class="inline-flex items-center cursor-pointer">
                                                        <input id="status-{{ $santri->id }}-{{ $statusKey }}"
                                                               type="radio"
                                                               name="presensi[{{ $santri->id }}]"
                                                               value="{{ $statusKey }}"
                                                               {{ $currentStatus === $statusKey ? 'checked' : '' }}
                                                               class="sr-only peer"
                                                               data-attendance-status>
                                                        <span class="inline-flex min-w-16 items-center justify-center rounded-full border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 transition-colors peer-focus-visible:ring-2 peer-focus-visible:ring-blue-500 {{ $pillColors[$statusKey] }}">{{ $label }}</span>
                                                    </label>
                                                @endforeach
                                            </fieldset>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="px-6 py-4 text-center text-gray-500">Tidak ada santri pada tingkatan/kelas kegiatan ini.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="flex justify-end gap-4">
                        <button type="submit" class="px-6 py-2 bg-emerald-700 text-white rounded-md hover:bg-emerald-800 font-medium text-sm">
                            Simpan Presensi Santri
                        </button>
                    </div>
                </form>
                @else
                    <p class="rounded-md border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">Presensi santri tidak dapat diisi sebelum check-in ustadz dinyatakan valid.</p>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
