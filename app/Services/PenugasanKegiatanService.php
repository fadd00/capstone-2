<?php

namespace App\Services;

use App\Models\KegiatanPondok;
use App\Models\RiwayatPenugasanKegiatan;
use App\Models\User;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Support\Collection;

class PenugasanKegiatanService
{
    public function assignedActivities(User $ustadz): Collection
    {
        $activities = $ustadz->kegiatanPondok()
            ->orderBy('nama_kegiatan')
            ->get()
            ->keyBy('id');
        $activeHistory = RiwayatPenugasanKegiatan::query()
            ->where('ustadz_id', $ustadz->id)
            ->where('status', RiwayatPenugasanKegiatan::STATUS_ACTIVE)
            ->with('kegiatanPondok')
            ->orderByDesc('updated_at')
            ->orderByDesc('created_at')
            ->get()
            ->unique('kegiatan_pondok_id');

        foreach ($activeHistory as $history) {
            if ($history->kegiatanPondok && ! $activities->has($history->kegiatan_pondok_id)) {
                $activities->put($history->kegiatan_pondok_id, $history->kegiatanPondok);
            }
        }

        $activities = $activities->values()->sortBy('nama_kegiatan')->values();

        return $this->annotateActivities($ustadz, $activities);
    }

    public function annotateActivities(User $ustadz, Collection $activities): Collection
    {
        $activeHistoryByActivity = RiwayatPenugasanKegiatan::query()
            ->where('ustadz_id', $ustadz->id)
            ->where('status', RiwayatPenugasanKegiatan::STATUS_ACTIVE)
            ->orderByDesc('updated_at')
            ->orderByDesc('created_at')
            ->get(['kegiatan_pondok_id', 'created_at', 'updated_at', 'waktu_mulai', 'waktu_selesai'])
            ->unique('kegiatan_pondok_id')
            ->keyBy('kegiatan_pondok_id');

        foreach ($activities as $activity) {
            if (! $activity instanceof KegiatanPondok) {
                continue;
            }

            $history = $activeHistoryByActivity->get($activity->id);
            $assignedAt = $history?->updated_at
                ?? $history?->created_at
                ?? $activity->pivot?->created_at;
            $assignmentDate = $this->toImmutable($assignedAt) ?? CarbonImmutable::today();
            $waktuMulai = $this->toImmutable(
                $history?->waktu_mulai ?? $activity->pivot?->waktu_mulai
            ) ?? $assignmentDate;
            $waktuSelesai = $this->toImmutable(
                $history?->waktu_selesai ?? $activity->pivot?->waktu_selesai
            ) ?? $waktuMulai->endOfDay();

            $activity->setAttribute('assignment_date', $assignmentDate);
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
            ?? CarbonImmutable::today();
    }

    public function isExpired(CarbonImmutable $assignmentDate): bool
    {
        return $assignmentDate->toDateString() !== now()->toDateString();
    }

    public function isWithinSchedule(CarbonImmutable $waktuMulai, CarbonImmutable $waktuSelesai): bool
    {
        return CarbonImmutable::now()->between($waktuMulai, $waktuSelesai);
    }

    private function toImmutable(DateTimeInterface|string|null $timestamp): ?CarbonImmutable
    {
        if ($timestamp === null) {
            return null;
        }

        return $timestamp instanceof DateTimeInterface
            ? CarbonImmutable::instance($timestamp)
            : CarbonImmutable::parse($timestamp);
    }
}
