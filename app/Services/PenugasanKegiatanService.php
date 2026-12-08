<?php

namespace App\Services;

use App\Models\JadwalKegiatan;
use App\Models\KegiatanPondok;
use App\Models\PresensiKegiatan;
use App\Models\RiwayatPenugasanKegiatan;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PenugasanKegiatanService
{
    public function backfillMissingHistoryFromPivot(): int
    {
        return DB::transaction(function (): int {
            $assignments = DB::table('ustadz_kegiatan')
                ->whereNotExists(function ($query): void {
                    $query->selectRaw('1')
                        ->from('riwayat_penugasan_kegiatan as history')
                        ->whereColumn('history.ustadz_id', 'ustadz_kegiatan.user_id')
                        ->whereColumn('history.kegiatan_pondok_id', 'ustadz_kegiatan.kegiatan_pondok_id');
                })
                ->orderBy('user_id')
                ->orderBy('kegiatan_pondok_id')
                ->lockForUpdate()
                ->get([
                    'user_id',
                    'kegiatan_pondok_id',
                    'waktu_mulai',
                    'waktu_selesai',
                    'created_at',
                ]);
            $createdCount = 0;

            foreach ($assignments as $assignment) {
                if (RiwayatPenugasanKegiatan::query()
                    ->where('ustadz_id', $assignment->user_id)
                    ->where('kegiatan_pondok_id', $assignment->kegiatan_pondok_id)
                    ->exists()) {
                    continue;
                }

                $assignedAt = $assignment->created_at
                    ? CarbonImmutable::parse($assignment->created_at, config('app.timezone'))
                    : CarbonImmutable::now(config('app.timezone'));
                $history = new RiwayatPenugasanKegiatan([
                    'ustadz_id' => $assignment->user_id,
                    'kegiatan_pondok_id' => $assignment->kegiatan_pondok_id,
                    'aksi' => RiwayatPenugasanKegiatan::ACTION_ASSIGNED,
                    'status' => RiwayatPenugasanKegiatan::STATUS_ACTIVE,
                    'waktu_mulai' => $assignment->waktu_mulai,
                    'waktu_selesai' => $assignment->waktu_selesai,
                ]);
                $history->created_at = $assignedAt;
                $history->updated_at = $assignedAt;
                $history->save();
                $createdCount++;
            }

            return $createdCount;
        }, 3);
    }

    public function jadwalHariIni(User $ustadz, CarbonImmutable $now): Collection
    {
        return JadwalKegiatan::with('kegiatanPondok')
            ->where('ustadz_id', $ustadz->id)
            ->where('tanggal_mulai', '<=', $now->toDateString())
            ->where('tanggal_selesai', '>=', $now->toDateString())
            ->orderBy('jam_mulai')
            ->get()
            ->filter(fn (JadwalKegiatan $jadwal) => $jadwal->berlangsungPada($now));
    }

    public function aktivitasTerjadwal(JadwalKegiatan $jadwal, CarbonImmutable $now): KegiatanPondok
    {
        $activity = clone $jadwal->kegiatanPondok;
        $activity->jadwal = $jadwal;
        $activity->waktu_mulai = $now->setTimeFromTimeString($jadwal->jam_mulai);
        $activity->waktu_selesai = $now->setTimeFromTimeString($jadwal->jam_selesai);
        $activity->setAttribute('has_assignment_schedule', true);
        $activity->assignment_locked = $now->lt($activity->waktu_mulai) || $now->gt($activity->waktu_selesai);

        return $activity;
    }

    public function overlapsWindow(JadwalKegiatan $jadwal, CarbonImmutable $start, CarbonImmutable $end): bool
    {
        $firstDate = $start->startOfDay()->max($jadwal->tanggal_mulai);
        $lastDate = $end->startOfDay()->min($jadwal->tanggal_selesai);

        foreach ($jadwal->hari as $day) {
            $date = $firstDate->addDays(($day - $firstDate->dayOfWeekIso + 7) % 7);
            if ($date->setTimeFromTimeString($jadwal->jam_selesai)->lte($start)) {
                $date = $date->addWeek();
            }
            if ($date->lte($lastDate) && $date->setTimeFromTimeString($jadwal->jam_mulai)->lte($end)) {
                return true;
            }
        }

        return false;
    }

    public function assertNoDoubleJob(
        int $ustadzId,
        CarbonImmutable $waktuMulai,
        CarbonImmutable $waktuSelesai,
        ?int $ignoreRiwayatId = null
    ): void {
        if ($waktuSelesai->lte($waktuMulai)) {
            throw ValidationException::withMessages([
                'waktu_selesai' => 'Waktu selesai harus lebih besar dari waktu mulai.',
            ]);
        }

        $bentrok = RiwayatPenugasanKegiatan::with('kegiatanPondok')
            ->where('ustadz_id', $ustadzId)
            ->where('status', '!=', RiwayatPenugasanKegiatan::STATUS_REVOKED)
            ->when($ignoreRiwayatId, fn ($query) => $query->where('id', '!=', $ignoreRiwayatId))
            ->where('waktu_mulai', '<', $waktuSelesai->toDateTimeString())
            ->where('waktu_selesai', '>', $waktuMulai->toDateTimeString())
            ->first();

        if ($bentrok) {
            $namaKegiatan = $bentrok->kegiatanPondok?->nama_kegiatan ?? 'Penugasan lain';
            $this->throwScheduleConflict($namaKegiatan, $bentrok->waktu_mulai, $bentrok->waktu_selesai);
        }

        $historyActivityIds = RiwayatPenugasanKegiatan::query()
            ->where('ustadz_id', $ustadzId)
            ->distinct()
            ->pluck('kegiatan_pondok_id')
            ->map(fn ($id) => (int) $id);
        $legacyActivities = User::query()->findOrFail($ustadzId)->kegiatanPondok()->get();
        foreach ($legacyActivities as $activity) {
            if ($historyActivityIds->contains((int) $activity->id)) {
                continue;
            }

            [, $legacyStart, $legacyEnd] = $this->assignmentWindow(
                $activity->pivot->waktu_mulai,
                $activity->pivot->waktu_selesai,
                $activity->pivot->created_at
            );
            if ($legacyStart->lt($waktuSelesai) && $legacyEnd->gt($waktuMulai)) {
                $this->throwScheduleConflict($activity->nama_kegiatan, $legacyStart, $legacyEnd);
            }
        }
    }

    private function throwScheduleConflict(
        string $namaKegiatan,
        CarbonImmutable $waktuMulai,
        CarbonImmutable $waktuSelesai
    ): never {
        throw ValidationException::withMessages([
            'waktu_mulai' => "Gagal menyimpan: Jadwal bentrok (double job) dengan penugasan '{$namaKegiatan}' pada {$waktuMulai->format('d M Y, H:i')} – {$waktuSelesai->format('H:i')} WIB.",
        ]);
    }

    public function overlapsSchedule(JadwalKegiatan $first, JadwalKegiatan $second): bool
    {
        if ($first->jam_mulai >= $second->jam_selesai || $second->jam_mulai >= $first->jam_selesai) {
            return false;
        }

        $start = $first->tanggal_mulai->max($second->tanggal_mulai);
        $end = $first->tanggal_selesai->min($second->tanggal_selesai);

        return $this->periodContainsDays($start, $end, array_intersect($first->hari, $second->hari));
    }

    public function periodContainsDays(CarbonImmutable $start, CarbonImmutable $end, array $days): bool
    {
        foreach ($days as $day) {
            if ($start->addDays(($day - $start->dayOfWeekIso + 7) % 7)->lte($end)) {
                return true;
            }
        }

        return false;
    }

    public function assignedActivities(User $ustadz): Collection
    {
        $histories = RiwayatPenugasanKegiatan::query()
            ->where('ustadz_id', $ustadz->id)
            ->with('kegiatanPondok')
            ->orderBy('waktu_mulai')
            ->orderBy('id')
            ->get()
            ->groupBy('kegiatan_pondok_id');

        $activities = collect();
        foreach ($histories as $activityHistories) {
            foreach ($activityHistories->where('status', RiwayatPenugasanKegiatan::STATUS_ACTIVE) as $history) {
                if (! $history->kegiatanPondok) {
                    continue;
                }

                $activity = clone $history->kegiatanPondok;
                $activity->setAttribute('assignment_history_id', $history->id);
                $activity->setAttribute(
                    'has_multiple_active_assignments',
                    $activityHistories->where('status', RiwayatPenugasanKegiatan::STATUS_ACTIVE)->count() > 1
                );
                $activities->push($activity);
            }
        }

        $pivotActivities = $ustadz->kegiatanPondok()
            ->orderBy('nama_kegiatan')
            ->get();
        foreach ($pivotActivities as $activity) {
            if ($histories->has($activity->id)) {
                continue;
            }

            $activities->push($activity);
        }

        $activities = $this->annotateActivities($ustadz, $activities);

        return $activities->sort(function (KegiatanPondok $first, KegiatanPondok $second): int {
            $startComparison = $second->waktu_mulai <=> $first->waktu_mulai;
            if ($startComparison !== 0) {
                return $startComparison;
            }

            $firstId = (int) ($first->getAttribute('assignment_history_id') ?? $first->id);
            $secondId = (int) ($second->getAttribute('assignment_history_id') ?? $second->id);

            return $secondId <=> $firstId;
        })->values();
    }

    public function annotateActivities(User $ustadz, Collection $activities): Collection
    {
        $activeHistories = RiwayatPenugasanKegiatan::query()
            ->where('ustadz_id', $ustadz->id)
            ->where('status', RiwayatPenugasanKegiatan::STATUS_ACTIVE)
            ->orderByDesc('updated_at')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->keyBy('id');

        foreach ($activities as $activity) {
            if (! $activity instanceof KegiatanPondok) {
                continue;
            }

            $historyId = $activity->getAttribute('assignment_history_id');
            $history = $historyId ? $activeHistories->get($historyId) : null;
            $assignedAt = $history?->updated_at
                ?? $history?->created_at
                ?? $activity->pivot?->created_at;
            $rawWaktuMulai = $history?->waktu_mulai ?? $activity->pivot?->waktu_mulai;
            $rawWaktuSelesai = $history?->waktu_selesai ?? $activity->pivot?->waktu_selesai;
            [$assignmentDate, $waktuMulai, $waktuSelesai] = $this->assignmentWindow(
                $rawWaktuMulai,
                $rawWaktuSelesai,
                $assignedAt
            );

            $activity->setAttribute('assignment_date', $assignmentDate);
            $activity->setAttribute('has_assignment_schedule', $rawWaktuMulai !== null && $rawWaktuSelesai !== null);
            $activity->setAttribute('assignment_history_id', $history?->id);
            $activity->setAttribute('waktu_mulai', $waktuMulai);
            $activity->setAttribute('waktu_selesai', $waktuSelesai);
            $activity->setAttribute('assignment_locked', ! $this->isWithinSchedule($waktuMulai, $waktuSelesai));
        }

        return $activities;
    }

    public function assignmentDate(
        int $ustadzId,
        int $activityId,
        DateTimeInterface|string|null $pivotTimestamp = null
    ): CarbonImmutable {
        $history = RiwayatPenugasanKegiatan::query()
            ->where('ustadz_id', $ustadzId)
            ->where('kegiatan_pondok_id', $activityId)
            ->where('status', RiwayatPenugasanKegiatan::STATUS_ACTIVE)
            ->orderByDesc('updated_at')
            ->orderByDesc('created_at')
            ->first(['created_at', 'updated_at']);

        return $this->toImmutable($history?->updated_at ?? $history?->created_at ?? $pivotTimestamp)
            ?? CarbonImmutable::today(config('app.timezone'));
    }

    public function isExpired(CarbonImmutable $assignmentDate): bool
    {
        return $assignmentDate->toDateString() !== CarbonImmutable::now(config('app.timezone'))->toDateString();
    }

    public function isWithinSchedule(CarbonImmutable $waktuMulai, CarbonImmutable $waktuSelesai): bool
    {
        return CarbonImmutable::now(config('app.timezone'))->between($waktuMulai, $waktuSelesai);
    }

    public function isExecutionComplete(bool $hasUstadzAttendance, bool $hasSantriAttendance): bool
    {
        return $hasUstadzAttendance && $hasSantriAttendance;
    }

    public function syncPivotToLatestActiveAssignment(User $ustadz, int $kegiatanId): void
    {
        $history = RiwayatPenugasanKegiatan::query()
            ->where('ustadz_id', $ustadz->id)
            ->where('kegiatan_pondok_id', $kegiatanId)
            ->where('status', RiwayatPenugasanKegiatan::STATUS_ACTIVE)
            ->orderByDesc('waktu_mulai')
            ->orderByDesc('id')
            ->first();

        if (! $history) {
            $ustadz->kegiatanPondok()->detach($kegiatanId);

            return;
        }

        $ustadz->kegiatanPondok()->syncWithoutDetaching([
            $kegiatanId => [
                'waktu_mulai' => $history->waktu_mulai,
                'waktu_selesai' => $history->waktu_selesai,
            ],
        ]);
    }

    public function assignmentWindow(
        DateTimeInterface|string|null $waktuMulai,
        DateTimeInterface|string|null $waktuSelesai,
        DateTimeInterface|string|null $assignedAt
    ): array {
        $assignmentDate = $this->toImmutable($assignedAt) ?? CarbonImmutable::today(config('app.timezone'));
        $start = $this->toImmutable($waktuMulai) ?? $assignmentDate->startOfDay();
        $end = $this->toImmutable($waktuSelesai) ?? $start->endOfDay();

        return [$assignmentDate, $start, $end];
    }

    public function executionStatus(
        DateTimeInterface|string|null $waktuMulai,
        DateTimeInterface|string|null $waktuSelesai,
        bool $hasUstadzAttendance,
        bool $hasSantriAttendance
    ): string {
        if ($this->isExecutionComplete($hasUstadzAttendance, $hasSantriAttendance)) {
            return 'terlaksana';
        }

        $timezone = config('app.timezone');
        $now = Carbon::now($timezone);
        $start = $waktuMulai === null ? null : Carbon::parse($waktuMulai, $timezone);
        $end = $waktuSelesai === null ? null : Carbon::parse($waktuSelesai, $timezone);

        if ($start && $now->lt($start)) {
            return 'terjadwal';
        }

        if (! $end || $now->lte($end)) {
            return 'menunggu';
        }

        return 'tidak_terlaksana';
    }

    public function attendanceWindowEndsAt(PresensiKegiatan $session): ?CarbonImmutable
    {
        $timezone = config('app.timezone');
        $sessionDate = CarbonImmutable::parse($session->tanggal->toDateString(), $timezone);
        $jadwal = $session->jadwalKegiatan;

        if ($jadwal) {
            return $sessionDate->setTimeFromTimeString($jadwal->jam_selesai);
        }

        $activity = $this->activeAssignmentForSession($session);
        if (! $activity?->waktu_selesai) {
            return null;
        }

        $assignmentEnd = $activity->waktu_selesai;
        if ($assignmentEnd->toDateString() === $sessionDate->toDateString()) {
            return $assignmentEnd;
        }

        return $sessionDate->setTimeFromTimeString($assignmentEnd->format('H:i:s'));
    }

    public function activeAssignmentForSession(PresensiKegiatan $session): ?KegiatanPondok
    {
        if (! $session->ustadz) {
            return null;
        }

        $sessionStart = CarbonImmutable::parse(
            $session->tanggal->toDateString().' '.$session->jam_mulai,
            config('app.timezone')
        );

        return $this->assignedActivities($session->ustadz)->first(
            fn (KegiatanPondok $activity): bool => $activity->id === $session->kegiatan_pondok_id
                && $sessionStart->betweenIncluded($activity->waktu_mulai, $activity->waktu_selesai)
        );
    }

    private function toImmutable(DateTimeInterface|string|null $timestamp): ?CarbonImmutable
    {
        if ($timestamp === null) {
            return null;
        }

        return $timestamp instanceof DateTimeInterface
            ? CarbonImmutable::instance($timestamp)->setTimezone(config('app.timezone'))
            : CarbonImmutable::parse($timestamp, config('app.timezone'));
    }
}
