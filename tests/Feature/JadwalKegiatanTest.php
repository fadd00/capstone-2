<?php

namespace Tests\Feature;

use App\Models\JadwalKegiatan;
use App\Models\KegiatanPondok;
use App\Models\PresensiKegiatan;
use App\Models\Santri;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Support\CreatesTestUsers;
use Tests\TestCase;

class JadwalKegiatanTest extends TestCase
{
    use CreatesTestUsers, RefreshDatabase;

    public function test_admin_can_schedule_two_duties_and_consecutive_periods_for_one_teacher(): void
    {
        $ustadz = $this->createUstadz();
        $tahfidz = $this->activity('Tahfidz');
        $lesson = $this->activity('Nahwu');
        $this->actingAs($this->createAdmin())->get(route('admin.jadwal-kegiatan.create'))->assertOk();
        $this->post(route('admin.jadwal-kegiatan.store'), $this->schedule($ustadz->id, $tahfidz->id, '05:15', '07:00'))
            ->assertSessionHasNoErrors()->assertRedirect();

        $this->post(route('admin.jadwal-kegiatan.store'), $this->schedule($ustadz->id, $lesson->id, '06:30', '07:30'))
            ->assertSessionHasErrors('jam_mulai');
        $this->post(route('admin.jadwal-kegiatan.store'), $this->schedule($ustadz->id, $lesson->id, '07:00', '08:30'))
            ->assertSessionHasNoErrors()->assertRedirect();
        $this->post(route('admin.jadwal-kegiatan.store'), $this->schedule($ustadz->id, $lesson->id, '08:30', '09:30'))
            ->assertSessionHasNoErrors()->assertRedirect();

        $this->get(route('admin.jadwal-kegiatan.index', ['ustadz_id' => $ustadz->id]))
            ->assertOk()->assertSee('Nahwu')->assertSee('Tahfidz')->assertSee('Senin');
        $this->assertDatabaseCount('jadwal_kegiatan', 3);
    }

    public function test_recurring_check_ins_are_separate_by_slot_and_date_and_use_the_right_participants(): void
    {
        Storage::fake('local');
        config(['services.pesantren.bypass_gps' => true]);
        $ustadz = $this->createUstadz();
        $admin = $this->createAdmin();
        $activity = $this->activity('Tahfidz');
        $morning = $this->schedule($ustadz->id, $activity->id, '05:15', '07:00');
        $afternoon = $this->schedule($ustadz->id, $activity->id, '15:30', '16:30');
        $this->actingAs($admin)->post(route('admin.jadwal-kegiatan.store'), $morning)->assertSessionHasNoErrors();
        $this->post(route('admin.jadwal-kegiatan.store'), array_replace($afternoon, ['peserta' => 'binaan', 'jenis_kelamin' => null]))
            ->assertSessionHasNoErrors();
        $subuh = JadwalKegiatan::orderBy('id')->firstOrFail();
        $asar = JadwalKegiatan::orderByDesc('id')->firstOrFail();

        $putra = $this->student('Dani Kelas Sepuluh', 'putra', '1001');
        $putri = $this->student('Ani Kelas Sepuluh', 'putri', '1002');
        $ustadz->santriBinaan()->attach($putri);

        $this->travelTo(now()->setDate(2026, 12, 7)->setTime(6, 0));
        $this->actingAs($ustadz)->get(route('ustadz.dashboard'))
            ->assertOk()->assertSeeInOrder(['05:15–07:00', '15:30–16:30']);
        $this->get(route('ustadz.presensi-kegiatan.create'))->assertOk()->assertSee('jadwal:'.$subuh->id.':2026-12-07');
        $this->checkIn($asar, '2026-12-07')->assertSessionHasErrors('kegiatan_pondok_id');
        $this->checkIn($subuh, '2026-12-07')->assertRedirect(route('ustadz.kegiatan.show', [
            'id' => $activity->id, 'jadwal' => $subuh->id,
        ]));
        $this->get(route('ustadz.kegiatan.show', ['id' => $activity->id, 'jadwal' => $subuh->id]))
            ->assertOk()->assertSee($putra->nama)->assertDontSee($putri->nama);
        $this->checkIn($subuh, '2026-12-07')->assertSessionHasErrors('kegiatan_pondok_id');

        $this->travelTo(now()->setTime(15, 45));
        $this->checkIn($asar, '2026-12-07')->assertSessionHasNoErrors()->assertRedirect();
        $session = PresensiKegiatan::where('slot_presensi', $asar->id)->firstOrFail();
        $this->get(route('ustadz.presensi-santri.create', $session->id))
            ->assertOk()->assertSee($putri->nama)->assertDontSee($putra->nama);
        $this->post(route('ustadz.presensi-santri.store', $session->id), ['presensi' => [$putra->id => 'hadir']])
            ->assertSessionHasErrors('presensi');
        $this->post(route('ustadz.presensi-santri.store', $session->id), ['presensi' => [$putri->id => 'hadir']])
            ->assertSessionHasNoErrors();

        $this->actingAs($admin)->get(route('admin.jadwal-kegiatan.edit', $asar))->assertOk();
        $this->put(route('admin.jadwal-kegiatan.update', $asar), [
            'ustadz_id' => $ustadz->id, 'tanggal_selesai' => '2027-02-28',
        ])->assertSessionHasNoErrors()->assertRedirect();
        $this->delete(route('admin.jadwal-kegiatan.destroy', $asar))->assertRedirect();
        $this->actingAs($ustadz)->get(route('ustadz.presensi-santri.create', $session->id))->assertOk();

        $this->travelTo(now()->addDay()->setTime(6, 0));
        $this->checkIn($subuh, '2026-12-08')->assertSessionHasErrors('kegiatan_pondok_id');
        $this->travelTo(now()->addDays(6));
        $this->checkIn($subuh, '2026-12-07')->assertSessionHasErrors('kegiatan_pondok_id');
        $this->checkIn($subuh, '2026-12-14')->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseCount('presensi_kegiatan', 3);
    }

    private function activity(string $name): KegiatanPondok
    {
        return KegiatanPondok::create(['nama_kegiatan' => $name, 'tingkatan' => 'aliyah', 'kelas' => '10']);
    }

    private function student(string $name, string $gender, string $nis): Santri
    {
        return Santri::create([
            'nama' => $name, 'nis' => $nis, 'tingkatan' => 'aliyah', 'kelas' => '10', 'jenis_kelamin' => $gender,
        ]);
    }

    private function schedule(int $ustadzId, int $activityId, string $start, string $end): array
    {
        return [
            'ustadz_id' => $ustadzId, 'kegiatan_pondok_id' => $activityId,
            'hari' => [1], 'tanggal_mulai' => '2026-12-07', 'tanggal_selesai' => '2027-01-31',
            'jam_mulai' => $start, 'jam_selesai' => $end, 'peserta' => 'kelas', 'jenis_kelamin' => 'putra',
        ];
    }

    private function checkIn(JadwalKegiatan $jadwal, string $date)
    {
        return $this->post(route('ustadz.presensi-kegiatan.store'), [
            'kegiatan_pondok_id' => 'jadwal:'.$jadwal->id.':'.$date,
            'latitude' => 0, 'longitude' => 0,
            'foto_bukti' => UploadedFile::fake()->image('bukti.jpg'),
        ]);
    }
}
