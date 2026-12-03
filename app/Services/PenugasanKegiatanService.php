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
    public function annotateActivities(User $ustadz, Collection $activities): Collection
    {
        $activeHistoryByActivity = RiwayatPenugasanKegiatan::query()
            ->where('ustadz_id', $ustadz->id)
            ->where('status', RiwayatPenugasanKegiatan::STATUS_ACTIVE)
            ->orderByDesc('updated_at')
            ->orderByDesc('created_at')
            ->get(['kegiatan_pondok_id', 'created_at', 'updated_at'])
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

            $activity->setAttribute('assignment_date', $assignmentDate);
            $activity->setAttribute('assignment_locked', $this->isExpired($assignmentDate));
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
