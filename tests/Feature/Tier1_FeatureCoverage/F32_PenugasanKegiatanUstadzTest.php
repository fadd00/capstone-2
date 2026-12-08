<?php

namespace Tests\Feature\Tier1_FeatureCoverage;

use App\Models\KegiatanPondok;
use App\Models\PresensiKegiatan;
use App\Models\PresensiSantri;
use App\Models\RiwayatPenugasanKegiatan;
use App\Models\Santri;
use App\Services\PenugasanKegiatanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\Support\CreatesTestUsers;
use Tests\TestCase;

/**
 * Feature 32: Penugasan Kegiatan Ustadz (F32)
 *
 * Source: dokum-cp1 §5.2 Q-ADM-09, Build Plan §6.3
 * Minimum 5 test methods covering:
 * - Viewing assignment index
 * - Appending non-overlapping assignments to ustadz
 * - Rejecting overlapping assignment windows
 * - Editing, revoking, and deleting a single assignment history row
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
            'kegiatan_ids' => [$kegiatan1->id],
            'waktu_mulai' => $waktuMulai->format('Y-m-d\TH:i'),
            'waktu_selesai' => $waktuSelesai->format('Y-m-d\TH:i'),
        ];

        $response = $this->actingAs($admin)->put(route('admin.penugasan-kegiatan.update', $ustadz->id), $payload);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();
        $secondStart = $waktuSelesai->copy()->addHour();
        $secondEnd = $secondStart->copy()->addHours(2);
        $secondResponse = $this->actingAs($admin)->put(route('admin.penugasan-kegiatan.update', $ustadz->id), [
            'kegiatan_ids' => [$kegiatan2->id],
            'waktu_mulai' => $secondStart->format('Y-m-d\TH:i'),
            'waktu_selesai' => $secondEnd->format('Y-m-d\TH:i'),
        ]);
        $secondResponse->assertSessionHasNoErrors();

        $this->assertDatabaseHas('ustadz_kegiatan', [
            'user_id' => $ustadz->id,
            'kegiatan_pondok_id' => $kegiatan1->id,
        ]);
        $this->assertDatabaseHas('ustadz_kegiatan', [
            'user_id' => $ustadz->id,
            'kegiatan_pondok_id' => $kegiatan2->id,
            'waktu_mulai' => $secondStart->toDateTimeString(),
            'waktu_selesai' => $secondEnd->toDateTimeString(),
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

    public function test_admin_log_opens_an_edit_dialog_for_selected_history(): void
    {
        $admin = $this->createAdmin();
        $selected = $this->createUstadz(['name' => 'Ustadz Dipilih']);
        $kegiatan = KegiatanPondok::create(['nama_kegiatan' => 'Kegiatan Terpilih', 'tingkatan' => 'semua']);
        $this->actingAs($admin)->put(route('admin.penugasan-kegiatan.update', $selected->id), [
            'kegiatan_ids' => [$kegiatan->id],
        ]);
        $history = RiwayatPenugasanKegiatan::where('ustadz_id', $selected->id)->firstOrFail();

        $historyPage = $this->actingAs($admin)->get(route('admin.log-penugasan.index'));
        $historyPage->assertOk()
            ->assertSee('Riwayat &amp; Monitoring Penugasan Kegiatan', false)
            ->assertSee('edit-riwayat-'.$history->id, false)
            ->assertSee(route('admin.penugasan-kegiatan.update', $selected->id))
            ->assertSee('Edit Jadwal Penugasan')
            ->assertSee('name="waktu_mulai"', false)
            ->assertSee('name="waktu_selesai"', false)
            ->assertSee('Simpan Jadwal')
            ->assertSeeInOrder(['Laporan Murojaah', 'Log Penugasan']);
    }

    public function test_log_backfills_legacy_pivot_and_lists_all_assignments_newest_first(): void
    {
        $admin = $this->createAdmin();
        $ustadz = $this->createUstadz(['name' => 'Ustadz Backfill']);
        $legacyActivity = KegiatanPondok::create(['nama_kegiatan' => 'Kegiatan Pivot Lama', 'tingkatan' => 'semua']);
        $newActivity = KegiatanPondok::create(['nama_kegiatan' => 'Kegiatan Baru Log', 'tingkatan' => 'semua']);
        $legacyStart = now()->subHours(4)->startOfMinute();
        $legacyEnd = $legacyStart->copy()->addHour();
        $ustadz->kegiatanPondok()->attach($legacyActivity->id, [
            'waktu_mulai' => $legacyStart,
            'waktu_selesai' => $legacyEnd,
        ]);
        $newStart = now()->addHour()->startOfMinute();
        $newEnd = $newStart->copy()->addHour();
        $this->actingAs($admin)->put(route('admin.penugasan-kegiatan.update', $ustadz->id), [
            'kegiatan_ids' => [$newActivity->id],
            'waktu_mulai' => $newStart->format('Y-m-d\TH:i'),
            'waktu_selesai' => $newEnd->format('Y-m-d\TH:i'),
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('riwayat_penugasan_kegiatan', [
            'ustadz_id' => $ustadz->id,
            'kegiatan_pondok_id' => $legacyActivity->id,
        ]);
        $historyPage = $this->actingAs($admin)->get(route('admin.log-penugasan.index'));
        $historyPage->assertOk()
            ->assertSee($ustadz->name)
            ->assertSee($legacyActivity->nama_kegiatan)
            ->assertSee($newActivity->nama_kegiatan)
            ->assertSee($legacyStart->format('d M Y, H:i').' – '.$legacyEnd->format('H:i').' WIB')
            ->assertViewHas('riwayatPenugasan', fn ($records) => $records->total() === 2
                && $records->first()->kegiatan_pondok_id === $newActivity->id
                && $records->last()->kegiatan_pondok_id === $legacyActivity->id);

        $this->assertDatabaseHas('riwayat_penugasan_kegiatan', [
            'ustadz_id' => $ustadz->id,
            'kegiatan_pondok_id' => $legacyActivity->id,
            'status' => RiwayatPenugasanKegiatan::STATUS_ACTIVE,
            'waktu_mulai' => $legacyStart->toDateTimeString(),
            'waktu_selesai' => $legacyEnd->toDateTimeString(),
        ]);
        $this->actingAs($admin)->get(route('admin.log-penugasan.index'))->assertOk();
        $this->assertSame(
            1,
            RiwayatPenugasanKegiatan::where('ustadz_id', $ustadz->id)
                ->where('kegiatan_pondok_id', $legacyActivity->id)
                ->count()
        );
    }

    public function test_admin_appends_new_assignment_without_removing_existing_pivot_activity(): void
    {
        $admin = $this->createAdmin();
        $ustadz = $this->createUstadz();

        $kegiatanOld = KegiatanPondok::create(['nama_kegiatan' => 'Kegiatan Lama', 'tingkatan' => 'semua']);
        $kegiatanNew = KegiatanPondok::create(['nama_kegiatan' => 'Kegiatan Baru', 'tingkatan' => 'semua']);

        $legacyStart = now()->subDay()->setTime(8, 0);
        $ustadz->kegiatanPondok()->attach($kegiatanOld->id, [
            'waktu_mulai' => $legacyStart,
            'waktu_selesai' => $legacyStart->copy()->addHour(),
        ]);

        $payload = [
            'kegiatan_ids' => [$kegiatanNew->id],
        ];

        $response = $this->actingAs($admin)->put(route('admin.penugasan-kegiatan.update', $ustadz->id), $payload);

        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas('ustadz_kegiatan', [
            'user_id' => $ustadz->id,
            'kegiatan_pondok_id' => $kegiatanOld->id,
        ]);
        $this->assertDatabaseHas('ustadz_kegiatan', [
            'user_id' => $ustadz->id,
            'kegiatan_pondok_id' => $kegiatanNew->id,
        ]);
        $this->assertDatabaseMissing('riwayat_penugasan_kegiatan', [
            'ustadz_id' => $ustadz->id,
            'kegiatan_pondok_id' => $kegiatanOld->id,
        ]);
        $this->assertDatabaseHas('riwayat_penugasan_kegiatan', [
            'ustadz_id' => $ustadz->id,
            'kegiatan_pondok_id' => $kegiatanNew->id,
            'aksi' => RiwayatPenugasanKegiatan::ACTION_ASSIGNED,
            'status' => RiwayatPenugasanKegiatan::STATUS_ACTIVE,
        ]);
    }

    public function test_empty_assignment_submission_does_not_remove_existing_assignments(): void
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
        $this->assertDatabaseHas('ustadz_kegiatan', [
            'user_id' => $ustadz->id,
            'kegiatan_pondok_id' => $kegiatan->id,
        ]);
        $this->assertCount(1, $ustadz->fresh()->kegiatanPondok);
        $this->assertDatabaseMissing('riwayat_penugasan_kegiatan', [
            'ustadz_id' => $ustadz->id,
            'kegiatan_pondok_id' => $kegiatan->id,
        ]);
    }

    public function test_second_non_overlapping_assignment_is_appended_to_the_same_activity(): void
    {
        $admin = $this->createAdmin();
        $ustadz = $this->createUstadz();
        $kegiatan = KegiatanPondok::create(['nama_kegiatan' => 'Kajian Update', 'tingkatan' => 'semua']);
        $start = now()->addHour()->startOfMinute();
        $end = $start->copy()->addHour();
        $payload = [
            'kegiatan_ids' => [$kegiatan->id],
            'waktu_mulai' => $start->format('Y-m-d\TH:i'),
            'waktu_selesai' => $end->format('Y-m-d\TH:i'),
        ];

        $this->actingAs($admin)->put(route('admin.penugasan-kegiatan.update', $ustadz->id), $payload);
        $secondStart = $end->copy()->addHour();
        $secondEnd = $secondStart->copy()->addHour();
        $this->actingAs($admin)->put(route('admin.penugasan-kegiatan.update', $ustadz->id), [
            'kegiatan_ids' => [$kegiatan->id],
            'waktu_mulai' => $secondStart->format('Y-m-d\TH:i'),
            'waktu_selesai' => $secondEnd->format('Y-m-d\TH:i'),
        ])->assertSessionHasNoErrors();

        $this->assertSame(2, RiwayatPenugasanKegiatan::where('ustadz_id', $ustadz->id)
            ->where('kegiatan_pondok_id', $kegiatan->id)
            ->where('status', RiwayatPenugasanKegiatan::STATUS_ACTIVE)
            ->count());
        $this->assertSame(
            $start->toDateTimeString(),
            RiwayatPenugasanKegiatan::where('ustadz_id', $ustadz->id)->orderBy('waktu_mulai')->first()->waktu_mulai->toDateTimeString()
        );
        $this->assertSame(2, app(PenugasanKegiatanService::class)->assignedActivities($ustadz)->count());

        $dashboard = $this->actingAs($ustadz)->get(route('ustadz.dashboard'));
        $dashboard->assertOk()
            ->assertSeeInOrder([
                'Jadwal: '.$secondStart->format('d M Y, H:i').' – '.$secondEnd->format('H:i').' WIB',
                'Jadwal: '.$start->format('d M Y, H:i').' – '.$end->format('H:i').' WIB',
            ]);
    }

    public function test_overlapping_assignment_is_rejected_with_specific_validation_error(): void
    {
        $admin = $this->createAdmin();
        $ustadz = $this->createUstadz();
        $first = KegiatanPondok::create(['nama_kegiatan' => 'Kajian Jadwal Pertama', 'tingkatan' => 'semua']);
        $second = KegiatanPondok::create(['nama_kegiatan' => 'Kajian Jadwal Bentrok', 'tingkatan' => 'semua']);
        $start = now()->addHour()->startOfMinute();
        $end = $start->copy()->addHours(2);
        $this->actingAs($admin)->put(route('admin.penugasan-kegiatan.update', $ustadz->id), [
            'kegiatan_ids' => [$first->id],
            'waktu_mulai' => $start->format('Y-m-d\TH:i'),
            'waktu_selesai' => $end->format('Y-m-d\TH:i'),
        ])->assertSessionHasNoErrors();

        $response = $this->actingAs($admin)->put(route('admin.penugasan-kegiatan.update', $ustadz->id), [
            'kegiatan_ids' => [$second->id],
            'waktu_mulai' => $start->copy()->addHour()->format('Y-m-d\TH:i'),
            'waktu_selesai' => $end->copy()->addHour()->format('Y-m-d\TH:i'),
        ]);

        $response->assertSessionHasErrors('waktu_mulai');
        $response->assertSessionHas('errors', fn ($errors) => str_contains(
            $errors->first('waktu_mulai'),
            "Jadwal bentrok (double job) dengan penugasan '{$first->nama_kegiatan}'"
        ));
        $this->get(route('admin.penugasan-kegiatan.index', ['ustadz_id' => $ustadz->id]))
            ->assertOk()
            ->assertSee("Jadwal bentrok (double job) dengan penugasan '{$first->nama_kegiatan}'");
        $this->assertSame(1, RiwayatPenugasanKegiatan::where('ustadz_id', $ustadz->id)->count());
    }

    public function test_assignment_end_must_be_strictly_after_start(): void
    {
        $admin = $this->createAdmin();
        $ustadz = $this->createUstadz();
        $kegiatan = KegiatanPondok::create(['nama_kegiatan' => 'Jadwal Tidak Valid', 'tingkatan' => 'semua']);
        $start = now()->addHour()->startOfMinute();

        $response = $this->actingAs($admin)->put(route('admin.penugasan-kegiatan.update', $ustadz->id), [
            'kegiatan_ids' => [$kegiatan->id],
            'waktu_mulai' => $start->format('Y-m-d\TH:i'),
            'waktu_selesai' => $start->format('Y-m-d\TH:i'),
        ]);

        $response->assertSessionHasErrors('waktu_selesai');
        $this->assertDatabaseMissing('riwayat_penugasan_kegiatan', [
            'ustadz_id' => $ustadz->id,
            'kegiatan_pondok_id' => $kegiatan->id,
        ]);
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

    public function test_revoking_one_of_multiple_assignments_keeps_other_active_assignment(): void
    {
        $admin = $this->createAdmin();
        $ustadz = $this->createUstadz();
        $kegiatan = KegiatanPondok::create(['nama_kegiatan' => 'Kajian Multi Sesi', 'tingkatan' => 'semua']);
        $firstStart = now()->addHour()->startOfMinute();
        $firstEnd = $firstStart->copy()->addHour();
        $secondStart = $firstEnd->copy()->addHour();
        $secondEnd = $secondStart->copy()->addHour();

        foreach ([[$firstStart, $firstEnd], [$secondStart, $secondEnd]] as [$start, $end]) {
            $this->actingAs($admin)->put(route('admin.penugasan-kegiatan.update', $ustadz->id), [
                'kegiatan_ids' => [$kegiatan->id],
                'waktu_mulai' => $start->format('Y-m-d\TH:i'),
                'waktu_selesai' => $end->format('Y-m-d\TH:i'),
            ])->assertSessionHasNoErrors();
        }

        $histories = RiwayatPenugasanKegiatan::where('ustadz_id', $ustadz->id)
            ->where('status', RiwayatPenugasanKegiatan::STATUS_ACTIVE)
            ->orderBy('waktu_mulai')
            ->get();
        $this->actingAs($admin)
            ->patch(route('admin.penugasan-kegiatan.riwayat.revoke', $histories->first()))
            ->assertRedirect(route('admin.log-penugasan.index'));

        $this->assertDatabaseHas('ustadz_kegiatan', [
            'user_id' => $ustadz->id,
            'kegiatan_pondok_id' => $kegiatan->id,
        ]);
        $this->assertSame(
            1,
            RiwayatPenugasanKegiatan::where('ustadz_id', $ustadz->id)
                ->where('status', RiwayatPenugasanKegiatan::STATUS_ACTIVE)
                ->count()
        );
        $this->assertSame(
            1,
            app(PenugasanKegiatanService::class)->assignedActivities($ustadz)->count()
        );
    }

    public function test_editing_a_log_updates_only_that_assignment_instance(): void
    {
        $admin = $this->createAdmin();
        $ustadz = $this->createUstadz();
        $kegiatan = KegiatanPondok::create(['nama_kegiatan' => 'Kajian Edit Item', 'tingkatan' => 'semua']);
        $start = now()->addHour()->startOfMinute();
        $end = $start->copy()->addHour();
        $this->actingAs($admin)->put(route('admin.penugasan-kegiatan.update', $ustadz->id), [
            'kegiatan_ids' => [$kegiatan->id],
            'waktu_mulai' => $start->format('Y-m-d\TH:i'),
            'waktu_selesai' => $end->format('Y-m-d\TH:i'),
        ])->assertSessionHasNoErrors();
        $secondStart = $end->copy()->addHours(2);
        $secondEnd = $secondStart->copy()->addHour();
        $this->actingAs($admin)->put(route('admin.penugasan-kegiatan.update', $ustadz->id), [
            'kegiatan_ids' => [$kegiatan->id],
            'waktu_mulai' => $secondStart->format('Y-m-d\TH:i'),
            'waktu_selesai' => $secondEnd->format('Y-m-d\TH:i'),
        ])->assertSessionHasNoErrors();

        $first = RiwayatPenugasanKegiatan::where('ustadz_id', $ustadz->id)
            ->orderBy('waktu_mulai')
            ->firstOrFail();
        $overlapStart = $secondStart->copy()->addMinutes(10);
        $overlapEnd = $secondStart->copy()->addMinutes(30);
        $this->from(route('admin.log-penugasan.index'))->actingAs($admin)->put(route('admin.penugasan-kegiatan.update', $ustadz->id), [
            'riwayat_id' => $first->id,
            'kegiatan_ids' => [$kegiatan->id],
            'waktu_mulai' => $overlapStart->format('Y-m-d\TH:i'),
            'waktu_selesai' => $overlapEnd->format('Y-m-d\TH:i'),
        ])->assertSessionHasErrors('waktu_mulai')
            ->assertRedirect(route('admin.log-penugasan.index'));
        $this->get(route('admin.log-penugasan.index'))
            ->assertOk()
            ->assertSee('Perubahan penugasan belum disimpan')
            ->assertSee('showModal()', false);

        $editedStart = $start->copy()->subMinutes(30);
        $editedEnd = $start->copy()->subMinutes(1);
        $this->actingAs($admin)->put(route('admin.penugasan-kegiatan.update', $ustadz->id), [
            'riwayat_id' => $first->id,
            'kegiatan_ids' => [$kegiatan->id],
            'waktu_mulai' => $editedStart->format('Y-m-d\TH:i'),
            'waktu_selesai' => $editedEnd->format('Y-m-d\TH:i'),
        ])->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.log-penugasan.index'));

        $this->assertSame(2, RiwayatPenugasanKegiatan::where('ustadz_id', $ustadz->id)->count());
        $this->assertSame(
            $editedStart->toDateTimeString(),
            $first->fresh()->waktu_mulai->toDateTimeString()
        );
        $this->assertSame(
            $secondStart->toDateTimeString(),
            RiwayatPenugasanKegiatan::where('ustadz_id', $ustadz->id)->where('id', '!=', $first->id)->first()->waktu_mulai->toDateTimeString()
        );
        $this->assertDatabaseHas('ustadz_kegiatan', [
            'user_id' => $ustadz->id,
            'kegiatan_pondok_id' => $kegiatan->id,
            'waktu_mulai' => $secondStart->toDateTimeString(),
            'waktu_selesai' => $secondEnd->toDateTimeString(),
        ]);
    }

    public function test_assignment_is_visible_to_ustadz_and_revoke_removes_active_access(): void
    {
        $admin = $this->createAdmin();
        $ustadz = $this->createUstadz();
        $kegiatan = KegiatanPondok::create([
            'nama_kegiatan' => 'Kajian Jadwal Dicabut',
            'tingkatan' => 'semua',
        ]);
        $waktuMulai = now()->addHour()->startOfMinute();
        $waktuSelesai = $waktuMulai->copy()->addHours(2);

        $this->actingAs($admin)->put(route('admin.penugasan-kegiatan.update', $ustadz->id), [
            'kegiatan_ids' => [$kegiatan->id],
            'waktu_mulai' => $waktuMulai->format('Y-m-d\TH:i'),
            'waktu_selesai' => $waktuSelesai->format('Y-m-d\TH:i'),
        ])->assertSessionHasNoErrors();

        $history = RiwayatPenugasanKegiatan::query()->firstOrFail();
        $this->actingAs($ustadz)->get(route('ustadz.dashboard'))
            ->assertOk()
            ->assertSee($kegiatan->nama_kegiatan)
            ->assertSee('Jadwal: '.$waktuMulai->format('d M Y, H:i').' – '.$waktuSelesai->format('H:i').' WIB');
        $this->get(route('ustadz.kegiatan.show', $kegiatan->id))
            ->assertOk()
            ->assertSee($waktuMulai->format('d M Y, H:i'))
            ->assertSee($waktuSelesai->format('H:i'));

        $this->actingAs($admin)->get(route('admin.log-penugasan.index'))
            ->assertOk()
            ->assertSee($kegiatan->nama_kegiatan)
            ->assertSee($waktuMulai->format('d M Y, H:i').' – '.$waktuSelesai->format('H:i').' WIB')
            ->assertSee('Aktif')
            ->assertSee(route('admin.penugasan-kegiatan.riwayat.revoke', $history), false);

        $session = PresensiKegiatan::create([
            'kegiatan_pondok_id' => $kegiatan->id,
            'ustadz_id' => $ustadz->id,
            'tanggal' => now()->toDateString(),
            'hari' => 'Senin',
            'jam_mulai' => now()->format('H:i:s'),
            'latitude' => -7.797068,
            'longitude' => 110.370529,
            'status' => 'valid',
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.penugasan-kegiatan.riwayat.revoke', $history))
            ->assertRedirect(route('admin.log-penugasan.index'));

        $this->assertDatabaseMissing('ustadz_kegiatan', [
            'user_id' => $ustadz->id,
            'kegiatan_pondok_id' => $kegiatan->id,
        ]);
        $this->assertDatabaseHas('riwayat_penugasan_kegiatan', [
            'id' => $history->id,
            'status' => RiwayatPenugasanKegiatan::STATUS_REVOKED,
            'aksi' => RiwayatPenugasanKegiatan::ACTION_REVOKED,
        ]);

        $this->actingAs($admin)->get(route('admin.log-penugasan.index'))
            ->assertOk()
            ->assertSee('Ditarik')
            ->assertSee('assignment-history-revoked bg-amber-50/75 border-s-4 border-s-amber-500', false)
            ->assertDontSee('edit-riwayat-'.$history->id, false)
            ->assertDontSee(route('admin.penugasan-kegiatan.riwayat.revoke', $history), false);
        $this->actingAs($ustadz)->get(route('ustadz.dashboard'))
            ->assertOk()
            ->assertDontSee($kegiatan->nama_kegiatan);
        $this->get(route('ustadz.kegiatan.show', $kegiatan->id))->assertNotFound();
        $this->post(route('ustadz.presensi-kegiatan.store'), [
            'kegiatan_pondok_id' => $kegiatan->id,
            'latitude' => -7.797068,
            'longitude' => 110.370529,
            'foto_bukti' => UploadedFile::fake()->image('bukti.jpg'),
        ])->assertForbidden();
        $this->get(route('ustadz.presensi-santri.create', $session->id))->assertForbidden();
        $this->post(route('ustadz.presensi-santri.store', $session->id), [
            'presensi' => [],
        ])->assertForbidden();

        $this->actingAs($admin)
            ->patch(route('admin.penugasan-kegiatan.riwayat.revoke', $history))
            ->assertStatus(409)
            ->assertSee('Penugasan ini sudah ditarik.');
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
        $history = RiwayatPenugasanKegiatan::where('ustadz_id', $ustadz->id)->firstOrFail();
        $this->actingAs($admin)->patch(route('admin.penugasan-kegiatan.riwayat.revoke', $history));

        $response = $this->actingAs($admin)->get(route('admin.log-penugasan.index', [
            'search' => 'Riwayat Pagi',
            'status' => RiwayatPenugasanKegiatan::STATUS_REVOKED,
        ]));

        $response->assertOk();
        $response->assertViewHas('riwayatPenugasan', fn ($records) => $records->total() === 1
            && $records->first()->ustadz_id === $ustadz->id
            && $records->first()->status === RiwayatPenugasanKegiatan::STATUS_REVOKED);
    }

    public function test_history_date_range_is_kept_in_excel_export(): void
    {
        $admin = $this->createAdmin();
        $ustadz = $this->createUstadz(['name' => 'Ustadz Filter Tanggal']);
        $activities = [];
        foreach ([
            '2026-10-31' => 'Kegiatan Sebelum Periode',
            '2026-11-15' => 'Kegiatan Dalam Periode',
            '2026-12-01' => 'Kegiatan Setelah Periode',
        ] as $date => $name) {
            $activity = KegiatanPondok::create(['nama_kegiatan' => $name, 'tingkatan' => 'semua']);
            $activities[$date] = $activity;
            RiwayatPenugasanKegiatan::create([
                'ustadz_id' => $ustadz->id,
                'kegiatan_pondok_id' => $activity->id,
                'aksi' => RiwayatPenugasanKegiatan::ACTION_ASSIGNED,
                'status' => RiwayatPenugasanKegiatan::STATUS_ACTIVE,
                'waktu_mulai' => $date.' 08:00:00',
                'waktu_selesai' => $date.' 09:00:00',
            ]);
        }

        $filters = ['dari_tanggal' => '2026-11-01', 'sampai_tanggal' => '2026-11-30'];
        $this->actingAs($admin)
            ->get(route('admin.log-penugasan.index', $filters))
            ->assertOk()
            ->assertViewHas('riwayatPenugasan', fn ($records) => $records->total() === 1
                && $records->first()->kegiatan_pondok_id === $activities['2026-11-15']->id);

        $response = $this->get(route('admin.log-penugasan.export', [
            ...$filters,
            'format' => 'excel',
        ]))->assertOk();
        $path = tempnam(sys_get_temp_dir(), 'xlsx');
        file_put_contents($path, $response->getContent());
        try {
            $sheet = IOFactory::load($path)->getActiveSheet();
            $this->assertSame(2, $sheet->getHighestRow());
            $this->assertSame('Kegiatan Dalam Periode', $sheet->getCell('D2')->getValue());
        } finally {
            unlink($path);
        }

        $this->get(route('admin.log-penugasan.export', [
            ...$filters,
            'format' => 'print',
        ]))->assertOk()->assertHeader('content-type', 'application/pdf');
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
        $now = now();
        $completedStart = $now->copy()->subDays(2)->setTime(6, 0);
        $completedEnd = $completedStart->copy()->addHour();
        $incompleteStart = $now->copy()->subDay()->setTime(6, 0);
        $incompleteEnd = $incompleteStart->copy()->addHour();
        $waitingStart = $now->copy()->subMinutes(30);
        $waitingEnd = $now->copy()->addHour();
        foreach ([
            [$completedActivity, $completedStart, $completedEnd],
            [$incompleteActivity, $incompleteStart, $incompleteEnd],
            [$waitingActivity, $waitingStart, $waitingEnd],
        ] as [$activity, $start, $end]) {
            $this->actingAs($admin)->put(route('admin.penugasan-kegiatan.update', $ustadz->id), [
                'kegiatan_ids' => [$activity->id],
                'waktu_mulai' => $start->format('Y-m-d\TH:i'),
                'waktu_selesai' => $end->format('Y-m-d\TH:i'),
            ])->assertSessionHasNoErrors();
        }

        $session = PresensiKegiatan::create([
            'kegiatan_pondok_id' => $completedActivity->id,
            'ustadz_id' => $ustadz->id,
            'tanggal' => $completedStart->toDateString(),
            'hari' => 'Kamis',
            'jam_mulai' => $completedStart->copy()->addMinutes(30)->format('H:i:s'),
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

    public function test_history_filters_assignments_that_have_not_reached_their_start_time(): void
    {
        $admin = $this->createAdmin();
        $ustadz = $this->createUstadz();
        $kegiatan = KegiatanPondok::create([
            'nama_kegiatan' => 'Kajian Belum Dimulai',
            'tingkatan' => 'semua',
        ]);
        $waktuMulai = now()->addHour()->startOfMinute();
        $waktuSelesai = $waktuMulai->copy()->addHour();

        $this->actingAs($admin)->put(route('admin.penugasan-kegiatan.update', $ustadz->id), [
            'kegiatan_ids' => [$kegiatan->id],
            'waktu_mulai' => $waktuMulai->format('Y-m-d\TH:i'),
            'waktu_selesai' => $waktuSelesai->format('Y-m-d\TH:i'),
        ])->assertSessionHasNoErrors();

        $response = $this->get(route('admin.log-penugasan.index', ['pelaksanaan' => 'terjadwal']));
        $response->assertOk()
            ->assertSee('🕒 Terjadwal')
            ->assertViewHas('riwayatPenugasan', fn ($records) => $records->total() === 1
                && $records->first()->execution_status === 'terjadwal'
                && $records->first()->kegiatan_pondok_id === $kegiatan->id);
    }

    public function test_reassigning_a_withdrawn_activity_creates_a_new_history_entry(): void
    {
        $admin = $this->createAdmin();
        $ustadz = $this->createUstadz();
        $kegiatan = KegiatanPondok::create(['nama_kegiatan' => 'Kajian Berulang', 'tingkatan' => 'semua']);

        $this->actingAs($admin)->put(route('admin.penugasan-kegiatan.update', $ustadz->id), [
            'kegiatan_ids' => [$kegiatan->id],
        ])->assertSessionHasNoErrors();
        $firstHistory = RiwayatPenugasanKegiatan::where('ustadz_id', $ustadz->id)->firstOrFail();
        $this->actingAs($admin)->patch(route('admin.penugasan-kegiatan.riwayat.revoke', $firstHistory))
            ->assertRedirect(route('admin.log-penugasan.index'));
        $this->actingAs($admin)->put(route('admin.penugasan-kegiatan.update', $ustadz->id), [
            'kegiatan_ids' => [$kegiatan->id],
        ])->assertSessionHasNoErrors();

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
