<x-app-layout :title="$kegiatan->nama_kegiatan">
    <x-slot name="header">
        <div>
            <a href="{{ route('ustadz.dashboard') }}" class="text-sm text-blue-700 hover:underline">&larr; Dashboard</a>
            <h1 class="mt-1 font-semibold text-xl text-gray-900">{{ $kegiatan->nama_kegiatan }}</h1>
            @if($kegiatan->jadwal)
                <p class="mt-1 text-sm text-gray-600">
                    {{ $waktuMulai->format('H:i') }}–{{ $waktuSelesai->format('H:i') }} WIB
                    @if($kegiatan->jadwal->peserta === 'binaan')
                        · Santri Binaan
                    @else
                        · {{ strtoupper($kegiatan->tingkatan) }}{{ $kegiatan->kelas ? ' · Kelas '.$kegiatan->kelas : '' }}
                    @endif
                    {{ \App\Models\Santri::JENIS_KELAMIN[$kegiatan->jadwal->jenis_kelamin] ?? '' }}
                </p>
            @else
            <p class="mt-1 text-sm text-gray-600">{{ strtoupper($kegiatan->tingkatan) }}{{ $kegiatan->kelas ? ' - Kelas '.$kegiatan->kelas : ' - Semua kelas' }}</p>
            @endif
            @if($waktuMulai && $waktuSelesai)
                @php($formatWaktuSelesai = $waktuMulai->toDateString() === $waktuSelesai->toDateString() ? 'H:i' : 'd M Y, H:i')
                <p class="mt-2 text-sm font-medium text-slate-700">
                    Jadwal presensi: {{ $waktuMulai->format('d M Y, H:i') }} – {{ $waktuSelesai->format($formatWaktuSelesai) }} WIB
                </p>
            @elseif($kegiatan->assignment_date)
                <p class="mt-2 text-sm font-medium text-slate-700">Jadwal penugasan: {{ $kegiatan->assignment_date->format('d M Y') }}</p>
            @endif
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if(session('success'))
                <div role="status" class="rounded-lg border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">{{ session('success') }}</div>
            @endif
            @if($errors->any())
                <div role="alert" class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-800">{{ $errors->first() }}</div>
            @endif
            <section class="rounded-lg border border-gray-200 bg-white p-5">
                <h2 class="text-lg font-semibold text-gray-900">Tahap 1 — Presensi Ustadz</h2>
                @if($assignmentLocked)
                    @if($isBeforeStart)
                        <p role="status" class="mt-3 rounded-lg border border-blue-200 bg-blue-50 p-4 text-sm text-blue-900">Check-in Ustadz belum dibuka. Jadwal mulai {{ $waktuMulai->format('d M Y, H:i') }}.</p>
                    @else
                        <p role="status" class="mt-3 rounded-lg border border-rose-200 bg-rose-50 p-4 text-sm text-rose-900">Check-in Ustadz terkunci karena batas jadwal telah lewat. Waktu penugasan berakhir pada {{ $waktuSelesai->format('d M Y, H:i') }} WIB.</p>
                    @endif
                @elseif($todaySession)
                    <p role="status" class="mt-3 rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">Check-in Ustadz terkunci karena sudah tercatat untuk sesi ini.</p>
                @endif
                @if($todaySession)
                    @php($validCheckIn = $todaySession->status === 'valid')
                    <div class="mt-3 rounded-lg border border-s-4 p-4 {{ $validCheckIn ? 'border-emerald-200 border-s-emerald-600 bg-emerald-50' : 'border-amber-200 border-s-amber-500 bg-amber-50' }}">
                        <h3 class="font-semibold {{ $validCheckIn ? 'text-emerald-900' : 'text-amber-900' }}">Presensi Ustadz Tercatat</h3>
                        <dl class="mt-3 grid gap-3 text-sm sm:grid-cols-2">
                            <div><dt class="text-xs text-emerald-700">Tanggal</dt><dd class="font-medium">{{ $todaySession->tanggal?->format('d/m/Y') ?? '-' }}</dd></div>
                            <div><dt class="text-xs text-emerald-700">Waktu Check-in</dt><dd class="font-medium">{{ substr($todaySession->jam_mulai, 0, 5) }} WIB</dd></div>
                            <div>
                                <dt class="text-xs text-emerald-700">Validasi Lokasi</dt>
                                <dd class="font-semibold {{ $validCheckIn ? 'text-emerald-900' : 'text-amber-900' }}">
                                    {{ $validCheckIn ? (config('services.pesantren.bypass_gps') === true ? 'Hadir • GPS Dilewati (Mode Testing)' : 'Hadir • Dalam Radius') : 'Tidak Valid • Luar Radius' }}
                                </dd>
                            </div>
                            @if($todaySession->foto_bukti)
                                <div class="sm:col-span-2">
                                    <dt class="mb-1 text-xs text-emerald-700">Foto Bukti</dt>
                                    <a href="{{ route('presensi-kegiatan.photo', $todaySession->id) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-3 text-sm font-medium text-emerald-800 underline">
                                        <img src="{{ route('presensi-kegiatan.photo', $todaySession->id) }}" alt="Thumbnail foto bukti presensi" class="h-16 w-16 rounded border border-emerald-300 object-cover">
                                        Lihat foto bukti presensi
                                    </a>
                                </div>
                            @endif
                        </dl>
                        <p class="mt-3 text-sm {{ $validCheckIn ? 'text-emerald-800' : 'text-amber-900' }}">
                            {{ $validCheckIn ? 'Tahap absensi santri telah dibuka.' : 'Absensi santri terkunci dan check-in ulang untuk sesi ini tidak diperbolehkan.' }}
                        </p>
                    </div>
                @elseif($assignmentLocked)
                    <p class="mt-3 text-sm text-gray-600">Presensi Ustadz dan foto bukti hanya tersedia selama jadwal aktif.</p>
                    @if($isExpired)
                        <button type="button" disabled class="mt-3 cursor-not-allowed rounded-md bg-gray-400 px-5 py-2 text-sm font-medium text-white opacity-70">Attendance</button>
                    @endif
                @else
                    <p class="mt-2 text-sm text-gray-600">Selesaikan Presensi Ustadz dengan validasi GPS Haversine dan unggah foto bukti di lokasi pesantren untuk membuka absensi santri.</p>
                @endif
                @if(!$assignmentLocked && !$todaySession)
                <div class="mt-4 rounded-lg border border-gray-100 bg-gray-50 p-4">
                    @include('ustadz.presensi._checkin-form', [
                        'selectedKegiatan' => $kegiatan,
                        'checkInBackUrl' => route('ustadz.kegiatan.show', $kegiatan->attendance_route_parameters),
                    ])
                </div>
                @endif
            </section>

            <section class="rounded-lg border border-gray-200 bg-white p-5">
                <h2 class="text-lg font-semibold text-gray-900">Tahap 2 — Presensi Santri</h2>
                @if($lockSantriAttendance)
                    <p role="status" class="mt-3 rounded-md border border-rose-200 bg-rose-50 p-4 text-sm text-rose-900">Penugasan telah berakhir pada {{ $waktuSelesai->format('d M Y, H:i') }} WIB dan belum terlaksana. Pengisian presensi santri baru terkunci.</p>
                @elseif($todaySession?->status === 'valid')
                    @if($santriList->isNotEmpty())
                        <form method="POST" action="{{ route('ustadz.presensi-santri.store', $todaySession->id) }}" class="mt-4">
                            @csrf
                            <div class="responsive-table-wrapper" tabindex="0" role="region" aria-label="Daftar presensi santri">
                                <table class="responsive-table min-w-full divide-y divide-gray-200 text-sm">
                                    <thead class="bg-gray-50">
                                        <tr>
                                            <th scope="col" class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-600">NIS</th>
                                            <th scope="col" class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-600">Nama Santri</th>
                                            <th scope="col" class="px-4 py-3 text-center text-xs font-medium uppercase text-gray-600">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-200">
                                        @foreach($santriList as $santri)
                                            @php($currentStatus = old("presensi.{$santri->id}", $existingAttendance[$santri->id] ?? 'hadir'))
                                            <tr>
                                                <td data-label="NIS" class="px-4 py-3 font-mono text-gray-600">{{ $santri->nis }}</td>
                                                <td data-label="Nama Santri" class="px-4 py-3 font-medium text-gray-900">{{ $santri->nama }}</td>
                                                <td data-label="Status" class="px-4 py-3">
                                                    <fieldset class="flex flex-wrap justify-center gap-3">
                                                        <legend class="sr-only">Status kehadiran {{ $santri->nama }}</legend>
                                                        @foreach(['hadir' => 'Hadir', 'izin' => 'Izin', 'sakit' => 'Sakit', 'alpha' => 'Alpha'] as $statusKey => $statusLabel)
                                                            @php($pillColors = ['hadir' => 'hover:!bg-emerald-50 hover:!border-emerald-500 hover:!text-emerald-700 peer-checked:!bg-emerald-600 peer-checked:!border-emerald-600 peer-checked:!text-white shadow-xs', 'izin' => 'hover:!bg-blue-50 hover:!border-blue-500 hover:!text-blue-700 peer-checked:!bg-blue-600 peer-checked:!border-blue-600 peer-checked:!text-white shadow-xs', 'sakit' => 'hover:!bg-amber-50 hover:!border-amber-500 hover:!text-amber-700 peer-checked:!bg-amber-500 peer-checked:!border-amber-500 peer-checked:!text-white shadow-xs', 'alpha' => 'hover:!bg-rose-50 hover:!border-rose-500 hover:!text-rose-700 peer-checked:!bg-rose-600 peer-checked:!border-rose-600 peer-checked:!text-white shadow-xs'])
                                                            <label for="attendance-{{ $santri->id }}-{{ $statusKey }}" class="inline-flex items-center cursor-pointer">
                                                                <input id="attendance-{{ $santri->id }}-{{ $statusKey }}" type="radio" name="presensi[{{ $santri->id }}]" value="{{ $statusKey }}" {{ $currentStatus === $statusKey ? 'checked' : '' }} class="sr-only peer" data-attendance-status>
                                                                <span class="inline-flex min-w-16 items-center justify-center rounded-full border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 transition-colors peer-focus-visible:ring-2 peer-focus-visible:ring-blue-500 {{ $pillColors[$statusKey] }}">{{ $statusLabel }}</span>
                                                            </label>
                                                        @endforeach
                                                    </fieldset>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            <div class="mt-4 flex justify-end">
                                <button type="submit" class="rounded-md bg-emerald-700 px-5 py-2 text-sm font-medium text-white hover:bg-emerald-800">Simpan Presensi Santri</button>
                            </div>
                        </form>
                    @else
                        <p class="mt-3 rounded-md bg-gray-50 p-4 text-sm text-gray-600">Belum ada santri yang sesuai dengan peserta kegiatan ini.</p>
                    @endif
                @else
                    <p role="status" class="mt-3 rounded-md border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                        Form absensi santri terkunci. Ustadz wajib menyelesaikan check-in GPS yang berstatus valid pada tanggal kegiatan terlebih dahulu.
                    </p>
                @endif
            </section>
        </div>
    </div>
</x-app-layout>
