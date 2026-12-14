<?php

namespace Tests\Feature\Tier1_FeatureCoverage;

use App\Models\KegiatanPondok;
use App\Models\PresensiKegiatan;
use App\Models\PresensiSantri;
use App\Models\Santri;
use App\Services\GeolocationService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Support\CreatesTestUsers;
use Tests\TestCase;

/**
 * Feature 34: Presensi tahfidz ustadz dengan geofence + foto kamera.
 * Tanpa penugasan/jadwal: semua sesi tahfidz bisa dipilih, sekali per sesi per hari,
 * waktu check-in dicatat server.
 */
class F34_GeofencePresensiUstadzTest extends TestCase
{
    use CreatesTestUsers, RefreshDatabase;

    protected const PESANTREN_LAT = -7.8348119;

    protected const PESANTREN_LON = 110.3516904;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        config(['services.pesantren.bypass_gps' => false, 'services.pesantren.radius' => 150.0]);
    }

    private function sesi(string $nama = 'Tahfidz Pagi'): KegiatanPondok
    {
        return KegiatanPondok::where('nama_kegiatan', $nama)->firstOrFail();
    }

    private function checkInPayload(int $kegiatanId, array $overrides = []): array
    {
        return array_merge([
            'kegiatan_pondok_id' => $kegiatanId,
            'latitude' => self::PESANTREN_LAT,
            'longitude' => self::PESANTREN_LON,
            'foto_bukti' => UploadedFile::fake()->image('bukti.jpg'),
        ], $overrides);
    }

    public function test_all_tahfidz_sessions_are_available_without_assignment(): void
    {
        $ustadz = $this->createUstadz();

        $this->actingAs($ustadz)->get(route('ustadz.dashboard'))->assertOk()
            ->assertSee('Sesi Tahfidz Hari Ini')
            ->assertSee('Tahfidz Pagi')->assertSee('Tahfidz Dhuha')->assertSee('Tahfidz Sore')->assertSee('Tahfidz Malam')
            ->assertSee('⏳ Belum presensi')
            ->assertSee(route('ustadz.kegiatan.show', $this->sesi()->id), false);

        $this->get(route('ustadz.presensi-kegiatan.create'))->assertOk()
            ->assertSee('Pilih Sesi Tahfidz')->assertSee('Setelah subuh')->assertSee('data-camera-open', false)
            ->assertDontSee('name="jam_selesai"', false);
        $this->get(route('ustadz.presensi-kegiatan.index'))->assertOk();
        $this->get(route('ustadz.kegiatan.show', $this->sesi('Tahfidz Sore')->id))->assertOk()
            ->assertSee('name="kegiatan_pondok_id" value="'.$this->sesi('Tahfidz Sore')->id.'"', false);
        $this->get(route('ustadz.kegiatan.show', 999))->assertNotFound();
    }

    public function test_checkin_records_server_time_and_only_once_per_session_per_day(): void
    {
        $ustadz = $this->createUstadz();
        $this->travelTo(Carbon::parse('2026-11-25 05:10:00', 'Asia/Jakarta'));

        $this->actingAs($ustadz)->post(route('ustadz.presensi-kegiatan.store'), $this->checkInPayload($this->sesi()->id, [
            'tanggal' => '2000-01-01', 'hari' => 'Senin', 'jam_mulai' => '00:01', 'jam_selesai' => '09:00',
        ]))->assertSessionHasNoErrors()->assertRedirect(route('ustadz.kegiatan.show', $this->sesi()->id));
        $this->assertDatabaseHas('presensi_kegiatan', [
            'ustadz_id' => $ustadz->id, 'kegiatan_pondok_id' => $this->sesi()->id,
            'tanggal' => '2026-11-25', 'hari' => 'Rabu', 'jam_mulai' => '05:10:00', 'status' => 'valid', 'jam_selesai' => null,
        ]);

        // Pagi kedua kali ditolak, tetapi sore di hari yang sama boleh.
        $this->travelTo(Carbon::parse('2026-11-25 07:00:00', 'Asia/Jakarta'));
        $this->post(route('ustadz.presensi-kegiatan.store'), $this->checkInPayload($this->sesi()->id))
            ->assertSessionHasErrors(['kegiatan_pondok_id' => 'Anda sudah presensi Tahfidz Pagi hari ini pukul 05:10. Presensi hanya sekali per sesi setiap hari.']);
        $this->post(route('ustadz.presensi-kegiatan.store'), $this->checkInPayload($this->sesi('Tahfidz Sore')->id))
            ->assertSessionHasNoErrors();

        $this->get(route('ustadz.dashboard'))->assertSee('✓ Presensi 05:10')->assertSee('✓ Presensi 07:00');
        $this->get(route('ustadz.presensi-kegiatan.create'))->assertSee('(sudah presensi pukul 05:10)');
        $this->get(route('ustadz.kegiatan.show', $this->sesi()->id))
            ->assertSee('Anda sudah presensi sesi ini hari ini')->assertDontSee('name="foto_bukti"', false);

        // Besoknya pagi boleh lagi.
        $this->travelTo(Carbon::parse('2026-11-26 05:00:00', 'Asia/Jakarta'));
        $this->post(route('ustadz.presensi-kegiatan.store'), $this->checkInPayload($this->sesi()->id))->assertSessionHasNoErrors();

        $this->assertSame(3, PresensiKegiatan::where('ustadz_id', $ustadz->id)->count());
        $this->assertCount(3, Storage::disk('local')->files('presensi-kegiatan'), 'Foto dari check-in yang ditolak tidak disimpan.');
    }

    public function test_invalid_location_checkin_also_counts_as_the_one_checkin(): void
    {
        $ustadz = $this->createUstadz();

        $this->actingAs($ustadz)->post(route('ustadz.presensi-kegiatan.store'), $this->checkInPayload($this->sesi()->id, [
            'latitude' => self::PESANTREN_LAT + 0.008, 'longitude' => self::PESANTREN_LON + 0.008,
        ]))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('presensi_kegiatan', ['ustadz_id' => $ustadz->id, 'status' => 'invalid']);

        $this->post(route('ustadz.presensi-kegiatan.store'), $this->checkInPayload($this->sesi()->id))
            ->assertSessionHasErrors('kegiatan_pondok_id');
        $this->get(route('ustadz.kegiatan.show', $this->sesi()->id))->assertSee('Tidak Valid • Luar Radius');
    }

    public function test_checkin_valid_at_each_of_five_geofence_points(): void
    {
        $ustadz = $this->createUstadz();
        $points = (new GeolocationService)->geofencePoints();
        $this->assertCount(5, $points);

        foreach ($points as $index => $point) {
            $kegiatan = KegiatanPondok::create(['nama_kegiatan' => 'Tahfidz Lokasi '.($index + 1), 'tingkatan' => 'semua']);
            $this->actingAs($ustadz)->post(route('ustadz.presensi-kegiatan.store'), $this->checkInPayload($kegiatan->id, [
                'latitude' => $point['lat'], 'longitude' => $point['lng'],
            ]))->assertSessionHasNoErrors();
            $this->assertDatabaseHas('presensi_kegiatan', ['kegiatan_pondok_id' => $kegiatan->id, 'status' => 'valid']);
        }
    }

    public function test_bypass_mode_accepts_distant_coordinates(): void
    {
        config(['services.pesantren.bypass_gps' => true]);
        $ustadz = $this->createUstadz();

        $this->actingAs($ustadz)->get(route('ustadz.presensi-kegiatan.create'))->assertSee('Mode Testing Aktif');
        $this->post(route('ustadz.presensi-kegiatan.store'), $this->checkInPayload($this->sesi()->id, ['latitude' => 0, 'longitude' => 0]))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('presensi_kegiatan', ['latitude' => 0, 'longitude' => 0, 'status' => 'valid']);

        $payload = $this->checkInPayload($this->sesi('Tahfidz Sore')->id);
        unset($payload['latitude'], $payload['longitude']);
        $this->post(route('ustadz.presensi-kegiatan.store'), $payload)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('presensi_kegiatan', ['kegiatan_pondok_id' => $this->sesi('Tahfidz Sore')->id, 'latitude' => null, 'status' => 'valid']);
    }

    public function test_photo_is_required_and_must_be_an_image(): void
    {
        $ustadz = $this->createUstadz();
        $payload = $this->checkInPayload($this->sesi()->id);
        unset($payload['foto_bukti']);

        $this->actingAs($ustadz)->post(route('ustadz.presensi-kegiatan.store'), $payload)->assertSessionHasErrors('foto_bukti');
        $this->post(route('ustadz.presensi-kegiatan.store'), $this->checkInPayload($this->sesi()->id, [
            'foto_bukti' => UploadedFile::fake()->create('bukti.jpg', 10, 'text/plain'),
        ]))->assertSessionHasErrors('foto_bukti');
        $this->post(route('ustadz.presensi-kegiatan.store'), $this->checkInPayload(999))->assertSessionHasErrors('kegiatan_pondok_id');
        $this->assertDatabaseCount('presensi_kegiatan', 0);
    }

    public function test_photo_preview_is_available_to_owner_and_admin_only(): void
    {
        $ustadz = $this->createUstadz();
        $path = UploadedFile::fake()->image('bukti.jpg')->store('presensi-kegiatan', 'local');
        $session = PresensiKegiatan::create([
            'kegiatan_pondok_id' => $this->sesi()->id, 'ustadz_id' => $ustadz->id, 'tanggal' => now()->toDateString(),
            'hari' => 'Rabu', 'jam_mulai' => '05:00:00', 'foto_bukti' => $path, 'status' => 'valid',
        ]);
        $photoUrl = route('presensi-kegiatan.photo', $session->id);

        $this->actingAs($ustadz)->get(route('ustadz.presensi-kegiatan.index'))->assertSee($photoUrl, false);
        $this->actingAs($this->createAdmin())->get(route('admin.laporan.presensi-ustadz'))->assertSee($photoUrl, false)->assertSee('05:00');
        $this->get($photoUrl)->assertOk();
        $this->actingAs($ustadz)->get($photoUrl)->assertOk();
        $this->actingAs($this->createUstadz())->get($photoUrl)->assertForbidden();
    }

    public function test_santri_attendance_lists_santri_binaan_matching_session_tingkatan(): void
    {
        $ustadz = $this->createUstadz();
        $aliyah = Santri::create(['nama' => 'Binaan Aliyah', 'nis' => '2026701', 'tingkatan' => 'aliyah']);
        $takhassus = Santri::create(['nama' => 'Binaan Takhassus', 'nis' => '2026702', 'tingkatan' => 'takhassus']);
        Santri::create(['nama' => 'Bukan Binaan', 'nis' => '2026703', 'tingkatan' => 'aliyah']);
        $ustadz->santriBinaan()->attach([$aliyah->id, $takhassus->id]);

        $this->actingAs($ustadz)->post(route('ustadz.presensi-kegiatan.store'), $this->checkInPayload($this->sesi()->id));
        $this->post(route('ustadz.presensi-kegiatan.store'), $this->checkInPayload($this->sesi('Tahfidz Dhuha')->id));

        $this->get(route('ustadz.kegiatan.show', $this->sesi()->id))
            ->assertSee('Binaan Aliyah')->assertSee('Binaan Takhassus')->assertDontSee('Bukan Binaan');
        $this->get(route('ustadz.kegiatan.show', $this->sesi('Tahfidz Dhuha')->id))
            ->assertSee('Binaan Takhassus')->assertDontSee('Binaan Aliyah');

        $pagi = PresensiKegiatan::where('kegiatan_pondok_id', $this->sesi()->id)->first();
        $this->post(route('ustadz.presensi-santri.store', $pagi->id), ['presensi' => [$aliyah->id => 'hadir', $takhassus->id => 'izin']])
            ->assertSessionHasNoErrors();
        $this->assertSame(2, PresensiSantri::where('presensi_kegiatan_id', $pagi->id)->count());
        $this->get(route('ustadz.kegiatan.show', $this->sesi()->id))->assertSee('Tahap 3 — Setoran Hafalan');
    }

    public function test_non_ustadz_cannot_perform_ustadz_presensi(): void
    {
        $wali = $this->createWaliMurid();

        $this->actingAs($wali)->get(route('ustadz.presensi-kegiatan.index'))->assertForbidden();
        $this->actingAs($wali)->post(route('ustadz.presensi-kegiatan.store'), $this->checkInPayload($this->sesi()->id))->assertForbidden();
    }
}
