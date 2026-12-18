<?php

namespace App\Services\Reporting\ReportEvidence;

use App\Enums\EvidenceMediaType;
use App\Enums\UserRole;
use App\Models\ReportEvidence;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class ReportEvidenceQueryService
{
    /**
     * Paginate report evidences visible to the given viewer and matching search/media filters.
     *
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, ReportEvidence>
     */
    public function paginate(array $filters = [], int $perPage = 12, ?User $viewer = null): LengthAwarePaginator
    {
        $query = ReportEvidence::query()->with(['report.reporter', 'uploader']);

        $this->scopeVisibleToViewer($query, $viewer);
        $this->applySearchFilter($query, $filters['search'] ?? null);
        $this->applyMediaTypeFilter($query, $filters['media_type'] ?? null);

        return $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Restrict an evidence query to rows visible to the given viewer.
     *
     * @param  Builder<ReportEvidence>  $query
     */
    private function scopeVisibleToViewer(Builder $query, ?User $viewer): void
    {
        if (! $viewer instanceof User || ! $viewer->is_active) {
            $query->whereRaw('1 = 0');

            return;
        }

        if ($viewer->canViewAllReports()) {
            return;
        }

        if ($viewer->hasRole(UserRole::Technician)) {
            $officerId = $viewer->maintenanceOfficer?->id;

            if ($officerId === null) {
                $query->whereRaw('1 = 0');

                return;
            }

            $query->whereHas('report', function (Builder $rq) use ($officerId): void {
                $rq->whereHas('assignments', fn (Builder $aq) => $aq->where('officer_id', $officerId))
                    ->orWhereHas('repairs', fn (Builder $rpq) => $rpq->where('officer_id', $officerId));
            });

            return;
        }

        $query->whereHas('report', fn (Builder $rq) => $rq->where('reporter_id', $viewer->id));
    }

    /**
     * Filter evidence query by search keyword across file metadata and parent report.
     *
     * @param  Builder<ReportEvidence>  $query
     */
    private function applySearchFilter(Builder $query, mixed $search): void
    {
        $term = trim((string) ($search ?? ''));

        if ($term === '') {
            return;
        }

        $query->where(function (Builder $q) use ($term): void {
            $q->where('original_name', 'like', "%{$term}%")
                ->orWhere('caption', 'like', "%{$term}%")
                ->orWhereHas('report', function (Builder $rq) use ($term): void {
                    $rq->where('ticket_number', 'like', "%{$term}%")
                        ->orWhere('title', 'like', "%{$term}%");
                });
        });
    }

    /**
     * Filter evidence query by valid EvidenceMediaType value.
     *
     * @param  Builder<ReportEvidence>  $query
     */
    private function applyMediaTypeFilter(Builder $query, mixed $mediaType): void
    {
        if (! filled($mediaType)) {
            return;
        }

        $enum = EvidenceMediaType::tryFrom((string) $mediaType);

        if ($enum !== null) {
            $query->where('media_type', $enum->value);
        }
    }
}
