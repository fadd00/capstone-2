<form method="POST" action="{{ route('ustadz.presensi-kegiatan.store') }}" enctype="multipart/form-data" class="space-y-4">
    @csrf

    <div>
        @if($selectedKegiatan)
            <x-input-label for="kegiatan_pondok_id" value="Kegiatan" />
            <input id="kegiatan_pondok_id" type="hidden" name="kegiatan_pondok_id" value="{{ $selectedKegiatan->attendance_selection }}">
            <p class="mt-1 rounded-md border border-blue-200 bg-blue-50 p-3 text-sm font-semibold text-blue-900">
                {{ $selectedKegiatan->nama_kegiatan }} ({{ strtoupper($selectedKegiatan->tingkatan) }}{{ $selectedKegiatan->kelas ? ' - Kelas '.$selectedKegiatan->kelas : '' }})
                @if($selectedKegiatan->jadwal)
                    · {{ $selectedKegiatan->waktu_mulai->format('H:i') }}–{{ $selectedKegiatan->waktu_selesai->format('H:i') }} WIB
                @endif
            </p>
            <x-input-error class="mt-2" :messages="$errors->get('kegiatan_pondok_id')" />
        @else
            <x-input-label for="kegiatan_pondok_id" value="Pilih Kegiatan Pondok" />
            <select id="kegiatan_pondok_id" name="kegiatan_pondok_id"
                    @if ($errors->has('kegiatan_pondok_id')) aria-invalid="true" aria-describedby="kegiatan-error" @endif
                    class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:border-emerald-600 focus:ring-emerald-600 text-sm" required>
                <option value="">-- Pilih Kegiatan yang Ditugaskan --</option>
                @foreach($kegiatanList as $kegiatan)
                    @php($todaySession = $kegiatan->today_attendance)
                    @php($scheduleLabel = now()->lt($kegiatan->waktu_mulai) ? ' - Terjadwal '.$kegiatan->waktu_mulai->format('d M Y, H:i') : ' - Jadwal berakhir '.$kegiatan->waktu_selesai->format('d M Y, H:i'))
                    <option value="{{ $kegiatan->attendance_selection }}" {{ $todaySession || $kegiatan->assignment_locked ? 'disabled' : '' }} {{ old('kegiatan_pondok_id') == $kegiatan->attendance_selection ? 'selected' : '' }}>
                        {{ $kegiatan->nama_kegiatan }} ({{ strtoupper($kegiatan->tingkatan) }} {{ $kegiatan->kelas ? '- Kelas ' . $kegiatan->kelas : '' }})
                        @if($kegiatan->jadwal)
                            · {{ $kegiatan->waktu_mulai->format('H:i') }}–{{ $kegiatan->waktu_selesai->format('H:i') }} WIB
                            {{ \App\Models\Santri::JENIS_KELAMIN[$kegiatan->jadwal->jenis_kelamin] ?? '' }}
                        @endif
                        {{ $kegiatan->assignment_locked ? $scheduleLabel : ($todaySession ? ' - Sudah presensi pukul '.substr($todaySession->jam_mulai, 0, 5) : '') }}
                    </option>
                @endforeach
            </select>
            <x-input-error id="kegiatan-error" class="mt-2" :messages="$errors->get('kegiatan_pondok_id')" />
            @if($kegiatanList->contains(fn ($kegiatan) => $kegiatan->today_attendance))
                <p class="mt-2 text-xs text-amber-800">Kegiatan yang sudah memiliki presensi selama jadwal aktif dinonaktifkan untuk sesi tersebut.</p>
            @endif
            @if($kegiatanList->contains(fn ($kegiatan) => $kegiatan->assignment_locked))
                <p class="mt-2 text-xs text-rose-800">Kegiatan di luar jadwal aktif terkunci dan tidak dapat dipilih.</p>
            @endif
        @endif
    </div>

    @php($checkInNow = now()->locale('id'))
    <section class="rounded-md border border-blue-100 bg-blue-50 p-4" aria-live="polite">
        <h2 class="text-sm font-semibold text-gray-800">Waktu Check-in</h2>
        <p class="mt-1 text-xs text-gray-600">Waktu ditampilkan otomatis dan akan ditetapkan oleh server saat check-in dikirim.</p>
        <dl class="mt-3 grid grid-cols-1 gap-2 text-sm sm:grid-cols-3">
            <div><dt class="text-xs text-gray-500">Tanggal</dt><dd data-checkin-date>{{ $checkInNow->translatedFormat('d F Y') }}</dd></div>
            <div><dt class="text-xs text-gray-500">Hari</dt><dd data-checkin-day>{{ $checkInNow->translatedFormat('l') }}</dd></div>
            <div><dt class="text-xs text-gray-500">Jam</dt><dd><time data-checkin-time data-server-time="{{ $checkInNow->timestamp }}" datetime="{{ $checkInNow->toIso8601String() }}">{{ $checkInNow->format('H:i:s') }}</time> WIB</dd></div>
        </dl>
    </section>

    <div>
        <x-input-label for="jam_selesai" value="Jam Selesai (Opsional)" />
        <x-text-input id="jam_selesai" name="jam_selesai" type="time" class="mt-1 block w-full" :value="old('jam_selesai')" />
        <x-input-error class="mt-2" :messages="$errors->get('jam_selesai')" />
    </div>

    <div>
        <x-input-label for="materi" value="Materi / Catatan Kegiatan (Opsional)" />
        <textarea id="materi" name="materi" rows="3" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:border-emerald-600 focus:ring-emerald-600 text-sm" placeholder="Contoh: Bab Sholat Berjamaah">{{ old('materi') }}</textarea>
        <x-input-error class="mt-2" :messages="$errors->get('materi')" />
    </div>

    <fieldset class="border-t pt-4">
        @if(config('services.pesantren.bypass_gps') === true)
            <p role="status" class="mb-3 rounded-md border border-amber-300 bg-amber-50 px-3 py-2 text-xs font-medium text-amber-900">
                Mode Testing Aktif: Validasi radius koordinat GPS sementara dilewati (<code>PESANTREN_BYPASS_GPS=true</code>).
            </p>
        @endif
        <div class="flex flex-wrap justify-between items-center gap-2 mb-2">
            <legend class="text-sm font-semibold text-gray-700">Lokasi GPS</legend>
            <button type="button" data-geo-trigger data-geo-lat="latitude" data-geo-lng="longitude" data-geo-status="geo-status" class="text-xs px-3 py-1.5 bg-gray-100 hover:bg-gray-200 text-gray-800 rounded-md border border-gray-300 font-medium">Ambil Lokasi Sekarang</button>
        </div>
        <input id="latitude" name="latitude" type="hidden" value="{{ old('latitude') }}">
        <input id="longitude" name="longitude" type="hidden" value="{{ old('longitude') }}">
        <x-input-error class="mt-2" :messages="$errors->get('latitude') ?: $errors->get('longitude')" />
        <p id="geo-status" role="status" aria-live="polite" class="text-xs text-gray-600 mt-2">Klik "Ambil Lokasi Sekarang" sebelum check-in (radius {{ (int) config('services.pesantren.radius', 150) }} meter dari 4 titik area pesantren).</p>
    </fieldset>

    <fieldset class="border-t pt-4">
        <x-input-label for="foto_bukti" value="Foto Bukti Kehadiran" />
        <p class="mt-1 text-xs text-gray-600">Ambil foto langsung dari kamera saat berada di lokasi pesantren. Foto dari galeri/file tidak dapat dipakai.</p>
        {{-- Diisi oleh JS dari jepretan kamera (initCheckinCamera); tidak bisa dipilih manual. --}}
        <input id="foto_bukti" name="foto_bukti" type="file" accept="image/jpeg" data-checkin-photo hidden>
        <div data-camera class="mt-2 space-y-2">
            <button type="button" data-camera-open class="rounded-md bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">Buka Kamera</button>
            <div data-camera-live class="hidden space-y-2">
                <video data-camera-video autoplay playsinline muted class="max-h-72 w-full rounded-md border border-gray-200 bg-black object-contain"></video>
                <div class="flex flex-wrap gap-2">
                    <button type="button" data-camera-shoot class="rounded-md bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">Ambil Foto</button>
                    <button type="button" data-camera-switch class="rounded-md border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">Ganti Kamera</button>
                </div>
            </div>
            <div data-photo-preview-container class="hidden">
                <img data-photo-preview alt="Pratinjau foto bukti kehadiran" class="max-h-72 rounded-md border border-gray-200 object-contain">
                <button type="button" data-photo-retake class="mt-2 rounded-md border border-gray-300 px-3 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50">Ulangi Foto</button>
            </div>
            <p data-camera-status role="status" aria-live="polite" class="text-xs text-red-700"></p>
        </div>
        <x-input-error class="mt-2" :messages="$errors->get('foto_bukti')" />
    </fieldset>

    <div class="flex items-center gap-4 pt-4">
        <x-primary-button>Attendance</x-primary-button>
        <a href="{{ $checkInBackUrl }}" class="text-sm text-gray-600 hover:text-gray-900">Batal</a>
    </div>
</form>
