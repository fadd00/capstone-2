<?php

namespace Tests\Feature\Tier1_FeatureCoverage;

use App\Models\KegiatanPondok;
use App\Models\PresensiKegiatan;
use App\Models\PresensiSantri;
use App\Models\RiwayatPenugasanKegiatan;
use App\Models\Santri;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Support\CreatesTestUsers;
use Tests\TestCase;

/**
 * Feature 34: Geolocation Presensi Ustadz (F34)
 *
 * Source: dokum-cp1 §6, §5.3 Q-UST-02, Build Plan §8.1
 * Coordinates Center: -7.797068, 110.370529. Threshold: 150.0 meters.
 * Minimum 5 test methods covering:
 * - Viewing ustadz presensi index and create form
 * - Check-in within 150m radius records status 'valid'
 * - Check-in beyond 150m radius records status 'invalid'
 * - Double check-in prevention on same activity and date
 * - Forbidden check-in to unassigned activity (403)
 * - Role-based authorization guard (403 for non-ustadz)
 */
class F34_GeofencePresensiUstadzTest extends TestCase
{
    use CreatesTestUsers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        config([
            'services.pesantren.bypass_gps' => false,
            'services.pesantren.lat' => self::PESANTREN_LAT,
            'services.pesantren.lng' => self::PESANTREN_LON,
            'services.pesantren.radius' => 150.0,
        ]);
    }

    protected const PESANTREN_LAT = -7.8348119;

    protected const PESANTREN_LON = 110.3516904;

    public function test_ustadz_can_view_presensi_kegiatan_index_and_create_form(): void
    {
        $ustadz = $this->createUstadz();
        $kegiatan = KegiatanPondok::create([
            'nama_kegiatan' => 'Tahfidz Al-Qur\'an Intensif',
            'tingkatan' => 'semua',
        ]);
        $ustadz->kegiatanPondok()->attach($kegiatan->id);

        $responseIndex = $this->actingAs($ustadz)->get(route('ustadz.presensi-kegiatan.index'));
        $responseIndex->assertOk();

        $responseCreate = $this->actingAs($ustadz)->get(route('ustadz.presensi-kegiatan.create'));
        $responseCreate->assertOk()
            ->assertSee('Presensi Ustadz')
            ->assertSee('Attendance')
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('data-camera-open', false)
            ->assertSee('data-camera-switch', false)
            ->assertDontSee('capture=', false)
            ->assertSee('id="latitude" name="latitude" type="hidden"', false)
            ->assertSee('id="longitude" name="longitude" type="hidden"', false)
            ->assertDontSee('Latitude')
            ->assertDontSee('Longitude')
            ->assertDontSee('name="tanggal"', false)
            ->assertDontSee('name="hari"', false)
            ->assertDontSee('name="jam_mulai"', false);
    }

    public function test_dashboard_activity_card_opens_activity_and_shows_fixed_checkin_form(): void
    {
        $ustadz = $this->createUstadz();
        $kegiatan = KegiatanPondok::create([
            'nama_kegiatan' => 'Kegiatan Terpilih',
            'tingkatan' => 'semua',
        ]);
        $ustadz->kegiatanPondok()->attach($kegiatan->id);

        $this->actingAs($ustadz)->get(route('ustadz.dashboard'))
            ->assertOk()
            ->assertSee(route('ustadz.kegiatan.show', $kegiatan->id), false)
            ->assertSee('Presensi Ustadz')
            ->assertSee('⏳ Menunggu')
            ->assertSee('!bg-white !border-slate-200 border-s-4 !border-s-blue-600', false)
            ->assertSee('Jadwal: '.now()->format('d M Y'));

        $this->get(route('ustadz.kegiatan.show', $kegiatan->id))
            ->assertOk()
            ->assertSee('Kegiatan Terpilih')
            ->assertSee('type="hidden" name="kegiatan_pondok_id"', false)
            ->assertSee('Form absensi santri terkunci');
    }

    public function test_dashboard_includes_active_assignment_history_without_pivot_and_keeps_detail_accessible(): void
    {
        $ustadz = $this->createUstadz();
        $kegiatan = KegiatanPondok::create([
            'nama_kegiatan' => 'Kegiatan Dari Riwayat',
            'tingkatan' => 'semua',
        ]);
        RiwayatPenugasanKegiatan::create([
            'ustadz_id' => $ustadz->id,
            'kegiatan_pondok_id' => $kegiatan->id,
            'aksi' => RiwayatPenugasanKegiatan::ACTION_ASSIGNED,
            'status' => RiwayatPenugasanKegiatan::STATUS_ACTIVE,
        ]);

        $this->actingAs($ustadz)->get(route('ustadz.dashboard'))
            ->assertOk()
            ->assertSee('Kegiatan Dari Riwayat')
            ->assertSee(route('ustadz.kegiatan.show', $kegiatan->id), false)
            ->assertSee('⏳ Menunggu');

        $this->get(route('ustadz.kegiatan.show', $kegiatan->id))
            ->assertOk()
            ->assertSee('Kegiatan Dari Riwayat');
    }

    public function test_previous_day_assignment_locks_checkin_but_allows_santri_attendance_updates(): void
    {
        $ustadz = $this->createUstadz();
        $kegiatan = KegiatanPondok::create([
            'nama_kegiatan' => 'Kegiatan Terkunci Kemarin',
            'tingkatan' => 'semua',
        ]);
        $today = now();
        $ustadz->kegiatanPondok()->attach($kegiatan->id, ['created_at' => $today]);

        $this->travelTo($today->copy()->subDay());
        RiwayatPenugasanKegiatan::create([
            'ustadz_id' => $ustadz->id,
            'kegiatan_pondok_id' => $kegiatan->id,
            'aksi' => RiwayatPenugasanKegiatan::ACTION_ASSIGNED,
            'status' => RiwayatPenugasanKegiatan::STATUS_ACTIVE,
        ]);
        $assignmentDate = now()->format('d M Y');
        $assignmentDay = now()->toDateString();
        $this->travelTo($today);

        $this->actingAs($ustadz)->get(route('ustadz.dashboard'))
            ->assertOk()
            ->assertSee('✕ Tidak Terlaksana')
            ->assertSee('!bg-rose-50 !border-rose-400 border-s-4 !border-s-rose-600', false)
            ->assertSee(route('ustadz.kegiatan.show', $kegiatan->id), false)
            ->assertSee('Buka / Tinjau Kegiatan')
            ->assertDontSee('Penugasan Terkunci');

        $this->get(route('ustadz.kegiatan.show', $kegiatan->id))
            ->assertOk()
            ->assertSee('Check-in Ustadz terkunci karena batas jadwal')
            ->assertSee($assignmentDate)
            ->assertDontSee('name="foto_bukti"', false);

        $this->get(route('ustadz.presensi-kegiatan.create'))
            ->assertOk()
            ->assertSee('Seluruh kegiatan yang tersedia berada di luar jadwal aktif')
            ->assertDontSee('name="foto_bukti"', false);

        $this->post(route('ustadz.presensi-kegiatan.store'), $this->checkInPayload($kegiatan->id))
            ->assertSessionHasErrors(['kegiatan_pondok_id']);
        $this->assertDatabaseMissing('presensi_kegiatan', [
            'ustadz_id' => $ustadz->id,
            'kegiatan_pondok_id' => $kegiatan->id,
            'tanggal' => $today->toDateString(),
        ]);

        $santri = Santri::create([
            'nama' => 'Santri Kegiatan Terkunci',
            'nis' => '2026998',
            'tingkatan' => 'tsanawiyah',
        ]);
        $session = PresensiKegiatan::create([
            'kegiatan_pondok_id' => $kegiatan->id,
            'ustadz_id' => $ustadz->id,
            'tanggal' => $assignmentDay,
            'hari' => 'Kamis',
            'jam_mulai' => '07:00:00',
            'latitude' => self::PESANTREN_LAT,
            'longitude' => self::PESANTREN_LON,
            'status' => 'valid',
        ]);

        $this->get(route('ustadz.kegiatan.show', $kegiatan->id))
            ->assertOk()
            ->assertSee('Check-in Ustadz terkunci karena batas jadwal')
            ->assertSee('belum terlaksana. Pengisian presensi santri baru terkunci.')
            ->assertDontSee('name="presensi['.$santri->id.']"', false);

        $this->get(route('ustadz.presensi-santri.create', $session->id))
            ->assertOk()
            ->assertSee('Pengisian presensi santri baru terkunci.')
            ->assertDontSee('name="presensi['.$santri->id.']"', false)
            ->assertDontSee('Simpan Presensi Santri');

        $this->post(route('ustadz.presensi-santri.store', $session->id), [
            'presensi' => [$santri->id => 'hadir'],
        ])->assertSessionHasErrors(['presensi']);

        $this->assertDatabaseMissing('presensi_santri', [
            'presensi_kegiatan_id' => $session->id,
            'santri_id' => $santri->id,
        ]);

        PresensiSantri::create([
            'presensi_kegiatan_id' => $session->id,
            'santri_id' => $santri->id,
            'status' => 'hadir',
        ]);
        $this->get(route('ustadz.presensi-santri.create', $session->id))
            ->assertOk()
            ->assertSee('name="presensi['.$santri->id.']"', false)
            ->assertSee('Simpan Presensi Santri');
        $this->post(route('ustadz.presensi-santri.store', $session->id), [
            'presensi' => [$santri->id => 'izin'],
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('presensi_santri', [
            'presensi_kegiatan_id' => $session->id,
            'santri_id' => $santri->id,
            'status' => 'izin',
        ]);
    }

    public function test_existing_checkin_is_summarized_and_checkin_controls_are_hidden(): void
    {
        $ustadz = $this->createUstadz();
        $kegiatan = KegiatanPondok::create([
            'nama_kegiatan' => 'Kajian Sudah Presensi',
            'tingkatan' => 'semua',
        ]);
        $ustadz->kegiatanPondok()->attach($kegiatan->id);
        $kegiatanBelumAbsen = KegiatanPondok::create([
            'nama_kegiatan' => 'Kajian Belum Absen',
            'tingkatan' => 'semua',
        ]);
        $ustadz->kegiatanPondok()->attach($kegiatanBelumAbsen->id);
        Santri::create([
            'nama' => 'Santri Status Pill',
            'nis' => '2026001',
            'tingkatan' => 'tsanawiyah',
        ]);
        $photoPath = UploadedFile::fake()->image('bukti-hari-ini.jpg')->store('presensi-kegiatan', 'local');
        $session = PresensiKegiatan::create([
            'kegiatan_pondok_id' => $kegiatan->id,
            'ustadz_id' => $ustadz->id,
            'tanggal' => now()->toDateString(),
            'hari' => 'Selasa',
            'jam_mulai' => '07:45:00',
            'latitude' => self::PESANTREN_LAT,
            'longitude' => self::PESANTREN_LON,
            'foto_bukti' => $photoPath,
            'status' => 'valid',
        ]);

        $this->actingAs($ustadz)->get(route('ustadz.dashboard'))
            ->assertOk()
            ->assertSee('⏳ Menunggu')
            ->assertSee('!bg-white !border-slate-200 border-s-4 !border-s-blue-600', false);

        $this->get(route('ustadz.kegiatan.show', $kegiatan->id))
            ->assertOk()
            ->assertSee('Presensi Ustadz Tercatat')
            ->assertSee('07:45 WIB')
            ->assertDontSee((string) self::PESANTREN_LAT)
            ->assertDontSee((string) self::PESANTREN_LON)
            ->assertSee('Hadir • Dalam Radius')
            ->assertSee(route('presensi-kegiatan.photo', $session->id), false)
            ->assertSee('class="inline-flex items-center cursor-pointer"', false)
            ->assertSee('value="hadir" checked class="sr-only peer" data-attendance-status', false)
            ->assertSee('peer-checked:!bg-emerald-600', false)
            ->assertSee('peer-checked:!bg-blue-600', false)
            ->assertSee('peer-checked:!bg-amber-500', false)
            ->assertSee('peer-checked:!bg-rose-600', false)
            ->assertSee('hover:!bg-emerald-50 hover:!border-emerald-500 hover:!text-emerald-700', false)
            ->assertSee('hover:!bg-blue-50 hover:!border-blue-500 hover:!text-blue-700', false)
            ->assertSee('hover:!bg-amber-50 hover:!border-amber-500 hover:!text-amber-700', false)
            ->assertSee('hover:!bg-rose-50 hover:!border-rose-500 hover:!text-rose-700', false)
            ->assertDontSee('peer-checked:hover:!bg-', false)
            ->assertDontSee('data-geo-trigger', false)
            ->assertDontSee('name="foto_bukti"', false)
            ->assertDontSee('Attendance');

        $this->get(route('ustadz.presensi-kegiatan.create'))
            ->assertOk()
            ->assertSee('value="'.$kegiatan->id.'" disabled', false)
            ->assertSee('value="'.$kegiatanBelumAbsen->id.'"', false)
            ->assertSee('Kegiatan yang sudah memiliki presensi selama jadwal aktif dinonaktifkan');
    }

    public function test_dashboard_marks_a_card_complete_after_ustadz_and_santri_attendance_are_recorded(): void
    {
        $ustadz = $this->createUstadz();
        $kegiatan = KegiatanPondok::create([
            'nama_kegiatan' => 'Tahfidz Lengkap',
            'tingkatan' => 'tsanawiyah',
            'kelas' => '7',
        ]);
        $ustadz->kegiatanPondok()->attach($kegiatan->id);
        $santriSatu = Santri::create([
            'nama' => 'Santri Lengkap Satu',
            'nis' => '2026011',
            'tingkatan' => 'tsanawiyah',
            'kelas' => '7',
        ]);
        $session = PresensiKegiatan::create([
            'kegiatan_pondok_id' => $kegiatan->id,
            'ustadz_id' => $ustadz->id,
            'tanggal' => now()->toDateString(),
            'hari' => 'Selasa',
            'jam_mulai' => '07:00:00',
            'latitude' => self::PESANTREN_LAT,
            'longitude' => self::PESANTREN_LON,
            'status' => 'valid',
        ]);

        $this->actingAs($ustadz)->get(route('ustadz.dashboard'))
            ->assertOk()
            ->assertSee('⏳ Menunggu')
            ->assertDontSee('✓ Terlaksana');

        PresensiSantri::create([
            'presensi_kegiatan_id' => $session->id,
            'santri_id' => $santriSatu->id,
            'status' => 'hadir',
        ]);

        $response = $this->get(route('ustadz.dashboard'));
        $response->assertOk()
            ->assertSee('✓ Terlaksana')
            ->assertSee('!bg-emerald-50 !border-emerald-400 border-s-4 !border-s-emerald-600', false)
            ->assertDontSee('✕ Tidak Terlaksana');
        $this->assertSame(1, substr_count($response->getContent(), '✓ Terlaksana'));
    }

    public function test_checkin_within_150m_radius_sets_status_valid(): void
    {
        $ustadz = $this->createUstadz();
        $kegiatan = KegiatanPondok::create([
            'nama_kegiatan' => 'Tahfidz Pagi',
            'tingkatan' => 'tsanawiyah',
        ]);
        $ustadz->kegiatanPondok()->attach($kegiatan->id);

        // Near center: ~5-10 meters offset
        $today = now()->toDateString();
        $payload = $this->checkInPayload($kegiatan->id, [
            'jam_selesai' => '07:00',
            'materi' => 'Setoran Surat Al-Mulk ayat 1-15',
            'latitude' => self::PESANTREN_LAT + 0.000050,
            'longitude' => self::PESANTREN_LON + 0.000050,
        ]);

        $response = $this->actingAs($ustadz)->post(route('ustadz.presensi-kegiatan.store'), $payload);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $this->assertDatabaseHas('presensi_kegiatan', [
            'ustadz_id' => $ustadz->id,
            'kegiatan_pondok_id' => $kegiatan->id,
            'tanggal' => $today,
            'status' => 'valid',
        ]);

        $session = PresensiKegiatan::where('ustadz_id', $ustadz->id)->firstOrFail();
        Storage::disk('local')->assertExists($session->foto_bukti);
    }

    public function test_checkin_within_150m_of_any_five_geofence_points_sets_status_valid(): void
    {
        $ustadz = $this->createUstadz();
        $points = (new \App\Services\GeolocationService)->geofencePoints();
        $this->assertCount(5, $points);

        foreach ($points as $index => $point) {
            $kegiatan = KegiatanPondok::create([
                'nama_kegiatan' => 'Tahfidz Lokasi '.($index + 1),
                'tingkatan' => 'semua',
            ]);
            $ustadz->kegiatanPondok()->attach($kegiatan->id);

            $response = $this->actingAs($ustadz)->post(route('ustadz.presensi-kegiatan.store'), $this->checkInPayload($kegiatan->id, [
                'latitude' => $point['lat'],
                'longitude' => $point['lng'],
            ]));

            $response->assertSessionHasNoErrors();
            $this->assertDatabaseHas('presensi_kegiatan', [
                'ustadz_id' => $ustadz->id,
                'kegiatan_pondok_id' => $kegiatan->id,
                'status' => 'valid',
            ]);
        }
    }

    public function test_checkin_beyond_150m_radius_sets_status_invalid(): void
    {
        $ustadz = $this->createUstadz();
        $kegiatan = KegiatanPondok::create([
            'nama_kegiatan' => 'Kajian Fiqih',
            'tingkatan' => 'aliyah',
        ]);
        $ustadz->kegiatanPondok()->attach($kegiatan->id);

        // Far from pesantren: ~800+ meters away
        $today = now()->toDateString();
        $payload = $this->checkInPayload($kegiatan->id, [
            'jam_selesai' => '09:30',
            'materi' => 'Bab Taharah Fiqih Syafi\'i',
            'latitude' => self::PESANTREN_LAT + 0.008000,
            'longitude' => self::PESANTREN_LON + 0.008000,
        ]);

        $response = $this->actingAs($ustadz)->post(route('ustadz.presensi-kegiatan.store'), $payload);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $this->assertDatabaseHas('presensi_kegiatan', [
            'ustadz_id' => $ustadz->id,
            'kegiatan_pondok_id' => $kegiatan->id,
            'tanggal' => $today,
            'status' => 'invalid',
        ]);
    }

    public function test_checkin_bypass_accepts_distant_coordinates_and_preserves_them(): void
    {
        config(['services.pesantren.bypass_gps' => true]);
        $ustadz = $this->createUstadz();
        $kegiatan = KegiatanPondok::create([
            'nama_kegiatan' => 'Check-in Mode Testing',
            'tingkatan' => 'semua',
        ]);
        $ustadz->kegiatanPondok()->attach($kegiatan->id);
        $latitude = 0.0;
        $longitude = 0.0;

        $this->actingAs($ustadz)->get(route('ustadz.presensi-kegiatan.create'))
            ->assertOk()
            ->assertSee('Mode Testing Aktif')
            ->assertSee('data-geo-trigger', false);

        $response = $this->actingAs($ustadz)->post(route('ustadz.presensi-kegiatan.store'), $this->checkInPayload($kegiatan->id, [
            'latitude' => $latitude,
            'longitude' => $longitude,
        ]));

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('presensi_kegiatan', [
            'ustadz_id' => $ustadz->id,
            'kegiatan_pondok_id' => $kegiatan->id,
            'latitude' => $latitude,
            'longitude' => $longitude,
            'status' => 'valid',
        ]);
    }

    public function test_checkin_uses_server_timestamp_and_indonesian_weekday_instead_of_client_values(): void
    {
        $ustadz = $this->createUstadz();
        $kegiatan = KegiatanPondok::create([
            'nama_kegiatan' => 'Kajian Server Time',
            'tingkatan' => 'semua',
        ]);
        $checkInTime = \Carbon\Carbon::parse('2026-11-25 12:34:56', 'Asia/Jakarta');
        $this->travelTo($checkInTime);
        $ustadz->kegiatanPondok()->attach($kegiatan->id);

        $response = $this->actingAs($ustadz)->post(route('ustadz.presensi-kegiatan.store'), $this->checkInPayload($kegiatan->id, [
            'tanggal' => '2000-01-01',
            'hari' => 'Senin',
            'jam_mulai' => '00:01',
        ]));

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('presensi_kegiatan', [
            'ustadz_id' => $ustadz->id,
            'kegiatan_pondok_id' => $kegiatan->id,
            'tanggal' => '2026-11-25',
            'hari' => 'Rabu',
            'jam_mulai' => '12:34:56',
        ]);

        $this->travelBack();
    }

    public function test_checkin_requires_an_evidence_photo(): void
    {
        $ustadz = $this->createUstadz();
        $kegiatan = KegiatanPondok::create([
            'nama_kegiatan' => 'Kajian Foto Wajib',
            'tingkatan' => 'semua',
        ]);
        $ustadz->kegiatanPondok()->attach($kegiatan->id);
        $payload = $this->checkInPayload($kegiatan->id);
        unset($payload['foto_bukti']);

        $response = $this->actingAs($ustadz)->post(route('ustadz.presensi-kegiatan.store'), $payload);

        $response->assertSessionHasErrors('foto_bukti');
        $this->assertDatabaseCount('presensi_kegiatan', 0);
    }

    public function test_checkin_rejects_non_image_evidence_photo(): void
    {
        $ustadz = $this->createUstadz();
        $kegiatan = KegiatanPondok::create([
            'nama_kegiatan' => 'Kajian Foto Invalid',
            'tingkatan' => 'semua',
        ]);
        $ustadz->kegiatanPondok()->attach($kegiatan->id);

        $response = $this->actingAs($ustadz)->post(route('ustadz.presensi-kegiatan.store'), $this->checkInPayload($kegiatan->id, [
            'foto_bukti' => UploadedFile::fake()->create('bukti.jpg', 10, 'text/plain'),
        ]));

        $response->assertSessionHasErrors('foto_bukti');
        $this->assertDatabaseCount('presensi_kegiatan', 0);
    }

    public function test_photo_preview_is_available_to_owner_and_admin_only(): void
    {
        $ustadz = $this->createUstadz();
        $admin = $this->createAdmin();
        $otherUstadz = $this->createUstadz();
        $kegiatan = KegiatanPondok::create([
            'nama_kegiatan' => 'Kajian Foto Audit',
            'tingkatan' => 'semua',
        ]);
        $path = UploadedFile::fake()->image('bukti.jpg')->store('presensi-kegiatan', 'local');
        $session = PresensiKegiatan::create([
            'kegiatan_pondok_id' => $kegiatan->id,
            'ustadz_id' => $ustadz->id,
            'tanggal' => now()->toDateString(),
            'hari' => 'Rabu',
            'jam_mulai' => now()->format('H:i:s'),
            'foto_bukti' => $path,
            'status' => 'valid',
        ]);

        $photoUrl = route('presensi-kegiatan.photo', $session->id);
        $this->actingAs($ustadz)->get(route('ustadz.presensi-kegiatan.index'))
            ->assertOk()
            ->assertSee($photoUrl, false);
        $this->actingAs($admin)->get(route('admin.laporan.presensi-ustadz'))
            ->assertOk()
            ->assertSee($photoUrl, false);
        $this->actingAs($ustadz)->get($photoUrl)->assertOk();
        $this->actingAs($admin)->get($photoUrl)->assertOk();
        $this->actingAs($otherUstadz)->get($photoUrl)->assertForbidden();
    }

    public function test_ustadz_cannot_checkin_twice_for_same_activity_on_same_date(): void
    {
        $ustadz = $this->createUstadz();
        $kegiatan = KegiatanPondok::create([
            'nama_kegiatan' => 'Tahfidz Sore',
            'tingkatan' => 'semua',
        ]);
        $ustadz->kegiatanPondok()->attach($kegiatan->id);

        $session = PresensiKegiatan::create([
            'kegiatan_pondok_id' => $kegiatan->id,
            'ustadz_id' => $ustadz->id,
            'tanggal' => now()->toDateString(),
            'hari' => 'Kamis',
            'jam_mulai' => '16:00:00',
            'latitude' => self::PESANTREN_LAT,
            'longitude' => self::PESANTREN_LON,
            'status' => 'valid',
        ]);

        $secondPayload = $this->checkInPayload($kegiatan->id);

        $response = $this->actingAs($ustadz)->post(route('ustadz.presensi-kegiatan.store'), $secondPayload);

        $response->assertSessionHasErrors(['kegiatan_pondok_id' => 'Presensi kegiatan ini sudah tercatat selama jadwal aktif pada pukul 16:00:00. Check-in ulang tidak diperbolehkan.']);

        $this->assertCount(1, PresensiKegiatan::where([
            'kegiatan_pondok_id' => $kegiatan->id,
            'ustadz_id' => $ustadz->id,
            'tanggal' => now()->toDateString(),
        ])->get());
    }

    public function test_ustadz_cannot_repeat_an_invalid_checkin_on_the_same_day(): void
    {
        $ustadz = $this->createUstadz();
        $kegiatan = KegiatanPondok::create([
            'nama_kegiatan' => 'Kajian Sudah Tercatat di Luar Radius',
            'tingkatan' => 'semua',
        ]);
        $ustadz->kegiatanPondok()->attach($kegiatan->id);
        PresensiKegiatan::create([
            'kegiatan_pondok_id' => $kegiatan->id,
            'ustadz_id' => $ustadz->id,
            'tanggal' => now()->toDateString(),
            'hari' => 'Selasa',
            'jam_mulai' => '08:00:00',
            'latitude' => self::PESANTREN_LAT + 0.01,
            'longitude' => self::PESANTREN_LON,
            'status' => 'invalid',
        ]);

        $this->actingAs($ustadz)->get(route('ustadz.kegiatan.show', $kegiatan->id))
            ->assertOk()
            ->assertSee('Presensi Ustadz Tercatat')
            ->assertSee('Tidak Valid • Luar Radius')
            ->assertDontSee('data-geo-trigger', false);

        $this->actingAs($ustadz)->post(route('ustadz.presensi-kegiatan.store'), $this->checkInPayload($kegiatan->id))
            ->assertSessionHasErrors(['kegiatan_pondok_id' => 'Presensi kegiatan ini sudah tercatat selama jadwal aktif pada pukul 08:00:00. Check-in ulang tidak diperbolehkan.']);

        $this->assertCount(1, PresensiKegiatan::where('ustadz_id', $ustadz->id)
            ->where('kegiatan_pondok_id', $kegiatan->id)
            ->whereDate('tanggal', now()->toDateString())
            ->get());
    }

    public function test_ustadz_cannot_checkin_to_unassigned_activity(): void
    {
        $ustadz = $this->createUstadz();
        $unassignedKegiatan = KegiatanPondok::create([
            'nama_kegiatan' => 'Kajian Kitab Kuning Bukan Tugasnya',
            'tingkatan' => 'aliyah',
        ]);

        $payload = $this->checkInPayload($unassignedKegiatan->id);

        $response = $this->actingAs($ustadz)->post(route('ustadz.presensi-kegiatan.store'), $payload);

        $this->assertTrue(
            $response->status() === 403 || $response->isClientError() || $response->isRedirection(),
            'Expected unauthorized assignment access'
        );
        $this->assertDatabaseMissing('presensi_kegiatan', [
            'ustadz_id' => $ustadz->id,
            'kegiatan_pondok_id' => $unassignedKegiatan->id,
        ]);
    }

    public function test_non_ustadz_cannot_perform_ustadz_presensi(): void
    {
        $wali = $this->createWaliMurid();
        $calon = $this->createCalonSantri();

        $this->actingAs($wali)->get(route('ustadz.presensi-kegiatan.index'))->assertForbidden();
        $this->actingAs($calon)->get(route('ustadz.presensi-kegiatan.index'))->assertForbidden();

        $this->actingAs($wali)->post(route('ustadz.presensi-kegiatan.store'), [
            'kegiatan_pondok_id' => 1,
        ])->assertForbidden();
    }

    public function test_assignment_schedule_controls_ustadz_checkin_before_during_and_after_window(): void
    {
        $admin = $this->createAdmin();
        $ustadz = $this->createUstadz();
        $kegiatan = KegiatanPondok::create([
            'nama_kegiatan' => 'Kajian Berjadwal',
            'tingkatan' => 'semua',
        ]);
        $waktuMulai = now()->addMinutes(10)->startOfMinute();
        $waktuSelesai = $waktuMulai->copy()->addMinutes(20);

        $this->actingAs($admin)->put(route('admin.penugasan-kegiatan.update', $ustadz->id), [
            'kegiatan_ids' => [$kegiatan->id],
            'waktu_mulai' => $waktuMulai->format('Y-m-d\TH:i'),
            'waktu_selesai' => $waktuSelesai->format('Y-m-d\TH:i'),
        ])->assertSessionHasNoErrors();

        $this->actingAs($ustadz)->get(route('ustadz.dashboard'))
            ->assertOk()
            ->assertSee('🕒 Terjadwal ('.$waktuMulai->format('d M Y, H:i').')');
        $this->get(route('ustadz.dashboard'))
            ->assertSee($waktuMulai->format('d M Y, H:i'))
            ->assertSee($waktuSelesai->format('H:i'));
        $this->get(route('ustadz.kegiatan.show', $kegiatan->id))
            ->assertOk()
            ->assertSee('Check-in Ustadz belum dibuka')
            ->assertSee('Jadwal presensi:')
            ->assertSee($waktuMulai->format('d M Y, H:i'))
            ->assertSee($waktuSelesai->format('H:i'))
            ->assertDontSee('name="foto_bukti"', false);
        $this->post(route('ustadz.presensi-kegiatan.store'), $this->checkInPayload($kegiatan->id))
            ->assertSessionHasErrors(['kegiatan_pondok_id']);

        $this->travelTo($waktuMulai);
        $this->actingAs($ustadz)->get(route('ustadz.dashboard'))
            ->assertOk()
            ->assertSee('⏳ Menunggu');
        $this->get(route('ustadz.kegiatan.show', $kegiatan->id))
            ->assertOk()
            ->assertSee('Attendance')
            ->assertSee('name="foto_bukti"', false);
        $this->post(route('ustadz.presensi-kegiatan.store'), $this->checkInPayload($kegiatan->id))
            ->assertSessionHasNoErrors();

        $this->travelTo($waktuSelesai->copy()->addSecond());
        $this->get(route('ustadz.dashboard'))
            ->assertOk()
            ->assertSee('✕ Tidak Terlaksana')
            ->assertSee('!bg-rose-50 !border-rose-400 border-s-4 !border-s-rose-600', false);
        $this->get(route('ustadz.kegiatan.show', $kegiatan->id))
            ->assertOk()
            ->assertSee('Check-in Ustadz terkunci karena batas jadwal')
            ->assertDontSee('name="foto_bukti"', false);
        $this->post(route('ustadz.presensi-kegiatan.store'), $this->checkInPayload($kegiatan->id))
            ->assertSessionHasErrors(['kegiatan_pondok_id' => 'Waktu aktif penugasan berakhir pada '.$waktuSelesai->format('d M Y, H:i').'.']);

        $this->assertSame(1, PresensiKegiatan::where('ustadz_id', $ustadz->id)
            ->where('kegiatan_pondok_id', $kegiatan->id)
            ->count());
    }

    public function test_checkin_is_allowed_at_the_exact_assignment_end_time(): void
    {
        $admin = $this->createAdmin();
        $ustadz = $this->createUstadz();
        $kegiatan = KegiatanPondok::create([
            'nama_kegiatan' => 'Kajian Tepat Batas Akhir',
            'tingkatan' => 'semua',
        ]);
        $waktuSelesai = now()->addMinutes(10)->startOfMinute();

        $this->actingAs($admin)->put(route('admin.penugasan-kegiatan.update', $ustadz->id), [
            'kegiatan_ids' => [$kegiatan->id],
            'waktu_mulai' => now()->subMinutes(10)->format('Y-m-d\TH:i'),
            'waktu_selesai' => $waktuSelesai->format('Y-m-d\TH:i'),
        ])->assertSessionHasNoErrors();

        $this->travelTo($waktuSelesai);
        $this->actingAs($ustadz)
            ->post(route('ustadz.presensi-kegiatan.store'), $this->checkInPayload($kegiatan->id))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('presensi_kegiatan', [
            'ustadz_id' => $ustadz->id,
            'kegiatan_pondok_id' => $kegiatan->id,
            'tanggal' => $waktuSelesai->toDateString(),
        ]);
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
}
