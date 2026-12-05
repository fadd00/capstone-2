<?php

namespace Tests\Feature\Tier1_FeatureCoverage;

use App\Models\KegiatanPondok;
use App\Models\PresensiKegiatan;
use App\Models\PresensiSantri;
use App\Models\RiwayatPenugasanKegiatan;
use App\Models\Santri;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\CreatesTestUsers;
use Tests\TestCase;

/**
 * Feature 32: Penugasan Kegiatan Ustadz (F32)
 *
 * Source: dokum-cp1 §5.2 Q-ADM-09, Build Plan §6.3
 * Minimum 5 test methods covering:
 * - Viewing assignment index
 * - Assigning multiple activities to ustadz
 * - Syncing / replacing existing assignments
 * - Removing all assignments
 * - Validation on non-existent activity IDs
 * - Role-based authorization guard (403 for non-admin)
 */
class F32_PenugasanKegiatanUstadzTest extends TestCase
{
    use CreatesTestUsers, RefreshDatabase;

    public function test_admin_can_view_penugasan_kegiatan_index_page(): void
    {
        $admin = $this->createAdmin();
        $ustadz = $this->createUstadz(['name' => 'Ustadz Abdullah Faqih']);

        $response = $this->actingAs($admin)->get(route('admin.penugasan-kegiatan.index'));

        $response->assertOk();
        $response->assertSee('Ustadz Abdullah Faqih');
        $response->assertDontSee('Riwayat & Monitoring Penugasan Kegiatan');
        $response->assertSee('app-topbar sticky top-0 z-30', false)
            ->assertSee('Log Penugasan');
    }

    public function test_admin_can_assign_activities_to_ustadz(): void
    {
        $admin = $this->createAdmin();
        $ustadz = $this->createUstadz(['name' => 'Ustadz Ridwan']);

        $kegiatan1 = KegiatanPondok::create([
            'nama_kegiatan' => 'Tahfidz Pagi',
            'tingkatan' => 'tsanawiyah',
        ]);
        $kegiatan2 = KegiatanPondok::create([
            'nama_kegiatan' => 'Kajian Hadits Arbain',
            'tingkatan' => 'semua',
        ]);

        $waktuMulai = now()->addHour()->startOfMinute();
        $waktuSelesai = $waktuMulai->copy()->addHours(2);
        $payload = [
            'kegiatan_ids' => [$kegiatan1->id, $kegiatan2->id],
            'waktu_mulai' => $waktuMulai->format('Y-m-d\TH:i'),
            'waktu_selesai' => $waktuSelesai->format('Y-m-d\TH:i'),
        ];

        $response = $this->actingAs($admin)->put(route('admin.penugasan-kegiatan.update', $ustadz->id), $payload);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $this->assertDatabaseHas('ustadz_kegiatan', [
            'user_id' => $ustadz->id,
            'kegiatan_pondok_id' => $kegiatan1->id,
        ]);
        $this->assertDatabaseHas('ustadz_kegiatan', [
            'user_id' => $ustadz->id,
            'kegiatan_pondok_id' => $kegiatan2->id,
            'waktu_mulai' => $waktuMulai->toDateTimeString(),
            'waktu_selesai' => $waktuSelesai->toDateTimeString(),
        ]);
        $this->assertDatabaseHas('riwayat_penugasan_kegiatan', [
            'ustadz_id' => $ustadz->id,
            'kegiatan_pondok_id' => $kegiatan1->id,
            'admin_id' => $admin->id,
            'aksi' => RiwayatPenugasanKegiatan::ACTION_ASSIGNED,
            'status' => RiwayatPenugasanKegiatan::STATUS_ACTIVE,
            'waktu_mulai' => $waktuMulai->toDateTimeString(),
            'waktu_selesai' => $waktuSelesai->toDateTimeString(),
        ]);
        $this->assertDatabaseHas('riwayat_penugasan_kegiatan', [
            'ustadz_id' => $ustadz->id,
            'kegiatan_pondok_id' => $kegiatan2->id,
            'status' => RiwayatPenugasanKegiatan::STATUS_ACTIVE,
        ]);

        $this->assertCount(2, $ustadz->fresh()->kegiatanPondok);
    }

    public function test_successful_assignment_names_activities_and_moves_ustadz_to_top(): void
    {
        $admin = $this->createAdmin();
        $first = $this->createUstadz(['name' => 'Ustadz Sebelumnya']);
        $updated = $this->createUstadz(['name' => 'Ustadz Terkini']);
        $kegiatan = KegiatanPondok::create([
            'nama_kegiatan' => 'Kajian Pekanan',
            'tingkatan' => 'semua',
        ]);

        $response = $this->actingAs($admin)->put(route('admin.penugasan-kegiatan.update', $updated->id), [
            'kegiatan_ids' => [$kegiatan->id],
        ]);

        $response->assertSessionHas('updated_ustadz_id', $updated->id)
            ->assertSessionHas('assignment_ustadz_name', 'Ustadz Terkini')
            ->assertSessionHas('assignment_kegiatan_names', ['Kajian Pekanan'])
            ->assertSessionHas('success');

        $page = $this->get(route('admin.penugasan-kegiatan.index'));
        $page->assertOk()
            ->assertSee('Ustadz Terkini')
            ->assertSee('Kajian Pekanan')
            ->assertSee('ring-blue-200', false)
            ->assertSeeInOrder(['Ustadz Terkini', 'Ustadz Sebelumnya']);

        $historyPage = $this->get(route('admin.log-penugasan.index'));
        $historyPage->assertOk()
            ->assertSee('Kajian Pekanan')
            ->assertSee('Tarik')
            ->assertSee('Hapus')
            ->assertSee('title="Tarik Penugasan"', false)
            ->assertSee('title="Hapus Log"', false)
            ->assertSee('⏳ Menunggu')
            ->assertSee('assignment-history-actions block w-full col-span-full mt-2 border-t border-slate-100', false)
            ->assertSee('grid-cols-3 assignment-history-action-list grid w-full', false)
            ->assertDontSee($updated->email)
            ->assertDontSee('Diperbarui')
            ->assertDontSee('Berlaku hari ini');
    }

    public function test_admin_can_open_history_page_and_edit_link_targets_selected_ustadz(): void
    {
        $admin = $this->createAdmin();
        $first = $this->createUstadz(['name' => 'Ustadz Teratas']);
        $selected = $this->createUstadz(['name' => 'Ustadz Dipilih']);
        $kegiatan = KegiatanPondok::create(['nama_kegiatan' => 'Kegiatan Terpilih', 'tingkatan' => 'semua']);
        $this->actingAs($admin)->put(route('admin.penugasan-kegiatan.update', $selected->id), [
            'kegiatan_ids' => [$kegiatan->id],
        ]);

        $historyPage = $this->actingAs($admin)->get(route('admin.log-penugasan.index'));
        $historyPage->assertOk()
            ->assertSee('Riwayat &amp; Monitoring Penugasan Kegiatan', false)
            ->assertSee(route('admin.penugasan-kegiatan.index', ['ustadz_id' => $selected->id]), false)
            ->assertSeeInOrder(['Laporan Murojaah', 'Log Penugasan']);

        $assignmentPage = $this->get(route('admin.penugasan-kegiatan.index', ['ustadz_id' => $selected->id]));
        $assignmentPage->assertOk()
            ->assertSee('ring-blue-200', false)
            ->assertSeeInOrder(['Ustadz Dipilih', 'Ustadz Teratas'])
            ->assertViewHas('updatedUstadzId', $selected->id);
    }

    public function test_admin_can_sync_and_replace_assigned_activities(): void
    {
        $admin = $this->createAdmin();
        $ustadz = $this->createUstadz();

        $kegiatanOld = KegiatanPondok::create(['nama_kegiatan' => 'Kegiatan Lama', 'tingkatan' => 'semua']);
        $kegiatanNew = KegiatanPondok::create(['nama_kegiatan' => 'Kegiatan Baru', 'tingkatan' => 'semua']);

        $ustadz->kegiatanPondok()->attach($kegiatanOld->id);

        $payload = [
            'kegiatan_ids' => [$kegiatanNew->id],
        ];

        $response = $this->actingAs($admin)->put(route('admin.penugasan-kegiatan.update', $ustadz->id), $payload);

        $response->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('ustadz_kegiatan', [
            'user_id' => $ustadz->id,
            'kegiatan_pondok_id' => $kegiatanOld->id,
        ]);
        $this->assertDatabaseHas('ustadz_kegiatan', [
            'user_id' => $ustadz->id,
            'kegiatan_pondok_id' => $kegiatanNew->id,
        ]);
        $this->assertDatabaseHas('riwayat_penugasan_kegiatan', [
            'ustadz_id' => $ustadz->id,
            'kegiatan_pondok_id' => $kegiatanOld->id,
            'aksi' => RiwayatPenugasanKegiatan::ACTION_REVOKED,
            'status' => RiwayatPenugasanKegiatan::STATUS_REVOKED,
        ]);
        $this->assertDatabaseHas('riwayat_penugasan_kegiatan', [
            'ustadz_id' => $ustadz->id,
            'kegiatan_pondok_id' => $kegiatanNew->id,
            'aksi' => RiwayatPenugasanKegiatan::ACTION_ASSIGNED,
            'status' => RiwayatPenugasanKegiatan::STATUS_ACTIVE,
        ]);
    }

    public function test_admin_can_clear_all_assigned_activities(): void
    {
        $admin = $this->createAdmin();
        $ustadz = $this->createUstadz();

        $kegiatan = KegiatanPondok::create(['nama_kegiatan' => 'Kegiatan Rutin', 'tingkatan' => 'semua']);
        $ustadz->kegiatanPondok()->attach($kegiatan->id);

        $payload = [
            'kegiatan_ids' => [],
        ];

        $response = $this->actingAs($admin)->put(route('admin.penugasan-kegiatan.update', $ustadz->id), $payload);

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('ustadz_kegiatan', ['user_id' => $ustadz->id]);
        $this->assertCount(0, $ustadz->fresh()->kegiatanPondok);
        $this->assertDatabaseHas('riwayat_penugasan_kegiatan', [
            'ustadz_id' => $ustadz->id,
            'kegiatan_pondok_id' => $kegiatan->id,
            'status' => RiwayatPenugasanKegiatan::STATUS_REVOKED,
        ]);
    }

    public function test_resaving_an_active_activity_marks_its_history_as_updated(): void
    {
        $admin = $this->createAdmin();
        $ustadz = $this->createUstadz();
        $kegiatan = KegiatanPondok::create(['nama_kegiatan' => 'Kajian Update', 'tingkatan' => 'semua']);
        $payload = ['kegiatan_ids' => [$kegiatan->id]];

        $this->actingAs($admin)->put(route('admin.penugasan-kegiatan.update', $ustadz->id), $payload);
        $this->actingAs($admin)->put(route('admin.penugasan-kegiatan.update', $ustadz->id), $payload);

        $this->assertDatabaseHas('riwayat_penugasan_kegiatan', [
            'ustadz_id' => $ustadz->id,
            'kegiatan_pondok_id' => $kegiatan->id,
            'aksi' => RiwayatPenugasanKegiatan::ACTION_UPDATED,
            'status' => RiwayatPenugasanKegiatan::STATUS_ACTIVE,
        ]);
        $this->assertSame(1, RiwayatPenugasanKegiatan::where('ustadz_id', $ustadz->id)->count());
    }

    public function test_admin_can_revoke_an_active_history_entry(): void
    {
        $admin = $this->createAdmin();
        $ustadz = $this->createUstadz();
        $kegiatan = KegiatanPondok::create(['nama_kegiatan' => 'Kajian Pagi', 'tingkatan' => 'semua']);
        $this->actingAs($admin)->put(route('admin.penugasan-kegiatan.update', $ustadz->id), [
            'kegiatan_ids' => [$kegiatan->id],
        ]);

        $history = RiwayatPenugasanKegiatan::query()->firstOrFail();
        $response = $this->actingAs($admin)->patch(route('admin.penugasan-kegiatan.riwayat.revoke', $history));

        $response->assertRedirect(route('admin.log-penugasan.index'));
        $this->assertDatabaseMissing('ustadz_kegiatan', [
            'user_id' => $ustadz->id,
            'kegiatan_pondok_id' => $kegiatan->id,
        ]);
        $this->assertDatabaseHas('riwayat_penugasan_kegiatan', [
            'id' => $history->id,
            'aksi' => RiwayatPenugasanKegiatan::ACTION_REVOKED,
            'status' => RiwayatPenugasanKegiatan::STATUS_REVOKED,
            'admin_id' => $admin->id,
        ]);
    }

    public function test_deleting_an_active_history_entry_also_detaches_its_activity(): void
    {
        $admin = $this->createAdmin();
        $ustadz = $this->createUstadz();
        $kegiatan = KegiatanPondok::create(['nama_kegiatan' => 'Kajian Siang', 'tingkatan' => 'semua']);
        $this->actingAs($admin)->put(route('admin.penugasan-kegiatan.update', $ustadz->id), [
            'kegiatan_ids' => [$kegiatan->id],
        ]);

        $history = RiwayatPenugasanKegiatan::query()->firstOrFail();
        $response = $this->actingAs($admin)->delete(route('admin.penugasan-kegiatan.riwayat.destroy', $history));

        $response->assertRedirect(route('admin.log-penugasan.index'));
        $this->assertDatabaseMissing('ustadz_kegiatan', [
            'user_id' => $ustadz->id,
            'kegiatan_pondok_id' => $kegiatan->id,
        ]);
        $this->assertDatabaseMissing('riwayat_penugasan_kegiatan', ['id' => $history->id]);
    }

    public function test_history_filter_searches_ustadz_activity_and_status(): void
    {
        $admin = $this->createAdmin();
        $ustadz = $this->createUstadz(['name' => 'Ustadz Filter Riwayat']);
        $kegiatan = KegiatanPondok::create(['nama_kegiatan' => 'Kajian Riwayat Pagi', 'tingkatan' => 'semua']);
        $this->actingAs($admin)->put(route('admin.penugasan-kegiatan.update', $ustadz->id), [
            'kegiatan_ids' => [$kegiatan->id],
        ]);
        $this->actingAs($admin)->put(route('admin.penugasan-kegiatan.update', $ustadz->id), [
            'kegiatan_ids' => [],
        ]);

        $response = $this->actingAs($admin)->get(route('admin.log-penugasan.index', [
            'search' => 'Riwayat Pagi',
            'status' => RiwayatPenugasanKegiatan::STATUS_REVOKED,
        ]));

        $response->assertOk();
        $response->assertViewHas('riwayatPenugasan', fn ($records) => $records->total() === 1
            && $records->first()->ustadz_id === $ustadz->id
            && $records->first()->status === RiwayatPenugasanKegiatan::STATUS_REVOKED);
    }

    public function test_history_displays_and_filters_completed_and_incomplete_execution_statuses(): void
    {
        $admin = $this->createAdmin();
        $ustadz = $this->createUstadz();
        $completedActivity = KegiatanPondok::create([
            'nama_kegiatan' => 'Kegiatan Terlaksana',
            'tingkatan' => 'semua',
        ]);
        $incompleteActivity = KegiatanPondok::create([
            'nama_kegiatan' => 'Kegiatan Terlewat',
            'tingkatan' => 'semua',
        ]);
        $waitingActivity = KegiatanPondok::create([
            'nama_kegiatan' => 'Kegiatan Menunggu',
            'tingkatan' => 'semua',
        ]);
        $this->actingAs($admin)->put(route('admin.penugasan-kegiatan.update', $ustadz->id), [
            'kegiatan_ids' => [$completedActivity->id, $incompleteActivity->id, $waitingActivity->id],
        ])->assertSessionHasNoErrors();
        $overdueTimestamp = now()->subDay();
        DB::table('riwayat_penugasan_kegiatan')
            ->where('ustadz_id', $ustadz->id)
            ->where('kegiatan_pondok_id', $incompleteActivity->id)
            ->update([
                'created_at' => $overdueTimestamp,
                'updated_at' => $overdueTimestamp,
            ]);

        $session = PresensiKegiatan::create([
            'kegiatan_pondok_id' => $completedActivity->id,
            'ustadz_id' => $ustadz->id,
            'tanggal' => now()->toDateString(),
            'hari' => 'Kamis',
            'jam_mulai' => '07:00:00',
            'latitude' => -7.797068,
            'longitude' => 110.370529,
            'status' => 'valid',
        ]);
        $santri = Santri::create([
            'nama' => 'Santri Pelaksanaan Lengkap',
            'nis' => '2026997',
            'tingkatan' => 'tsanawiyah',
        ]);
        PresensiSantri::create([
            'presensi_kegiatan_id' => $session->id,
            'santri_id' => $santri->id,
            'status' => 'hadir',
        ]);

        $historyPage = $this->get(route('admin.log-penugasan.index'));
        $historyPage->assertOk()
            ->assertSee('Terlaksana')
            ->assertSee('Tidak Terlaksana', false)
            ->assertSee('✓', false)
            ->assertSee('✕', false)
            ->assertSee('⏳ Menunggu')
            ->assertDontSee('Absen Ustadz &amp; Santri Lengkap', false)
            ->assertDontSee('Berlaku hari ini')
            ->assertDontSee('Belum ada absen ustadz &amp; santri', false)
            ->assertSee('assignment-history-complete bg-emerald-50/75 border-s-4 border-s-emerald-600', false)
            ->assertSee('assignment-history-overdue bg-rose-50/75 border-s-4 border-s-rose-600', false)
            ->assertSee('assignment-history-waiting bg-white border-s-4 border-s-slate-200', false);

        $completedFilter = $this->get(route('admin.log-penugasan.index', ['pelaksanaan' => 'terlaksana']));
        $completedFilter->assertOk()
            ->assertViewHas('riwayatPenugasan', fn ($records) => $records->total() === 1
                && $records->first()->kegiatan_pondok_id === $completedActivity->id);

        $incompleteFilter = $this->get(route('admin.log-penugasan.index', ['pelaksanaan' => 'tidak_terlaksana']));
        $incompleteFilter->assertOk()
            ->assertViewHas('riwayatPenugasan', fn ($records) => $records->total() === 1
                && $records->first()->kegiatan_pondok_id === $incompleteActivity->id);

        $waitingFilter = $this->get(route('admin.log-penugasan.index', ['pelaksanaan' => 'menunggu']));
        $waitingFilter->assertOk()
            ->assertViewHas('riwayatPenugasan', fn ($records) => $records->total() === 1
                && $records->first()->kegiatan_pondok_id === $waitingActivity->id);
    }

    public function test_reassigning_a_withdrawn_activity_creates_a_new_history_entry(): void
    {
        $admin = $this->createAdmin();
        $ustadz = $this->createUstadz();
        $kegiatan = KegiatanPondok::create(['nama_kegiatan' => 'Kajian Berulang', 'tingkatan' => 'semua']);

        foreach ([[$kegiatan->id], [], [$kegiatan->id]] as $kegiatanIds) {
            $this->actingAs($admin)->put(route('admin.penugasan-kegiatan.update', $ustadz->id), [
                'kegiatan_ids' => $kegiatanIds,
            ])->assertSessionHasNoErrors();
        }

        $history = RiwayatPenugasanKegiatan::where('ustadz_id', $ustadz->id)
            ->where('kegiatan_pondok_id', $kegiatan->id)
            ->orderBy('id')
            ->get();

        $this->assertCount(2, $history);
        $this->assertSame(RiwayatPenugasanKegiatan::STATUS_REVOKED, $history[0]->status);
        $this->assertSame(RiwayatPenugasanKegiatan::STATUS_ACTIVE, $history[1]->status);
    }

    public function test_assigning_invalid_kegiatan_id_fails_validation(): void
    {
        $admin = $this->createAdmin();
        $ustadz = $this->createUstadz();

        $response = $this->actingAs($admin)->put(route('admin.penugasan-kegiatan.update', $ustadz->id), [
            'kegiatan_ids' => [99999],
        ]);

        $response->assertSessionHasErrors(['kegiatan_ids.0']);
    }

    public function test_non_admin_cannot_manage_kegiatan_assignments(): void
    {
        $ustadz = $this->createUstadz();
        $wali = $this->createWaliMurid();
        $calon = $this->createCalonSantri();

        $this->actingAs($ustadz)->get(route('admin.penugasan-kegiatan.index'))->assertForbidden();
        $this->actingAs($ustadz)->get(route('admin.log-penugasan.index'))->assertForbidden();
        $this->actingAs($wali)->get(route('admin.penugasan-kegiatan.index'))->assertForbidden();
        $this->actingAs($calon)->get(route('admin.penugasan-kegiatan.index'))->assertForbidden();

        $this->actingAs($ustadz)->put(route('admin.penugasan-kegiatan.update', $ustadz->id), [
            'kegiatan_ids' => [1],
        ])->assertForbidden();
    }
}
