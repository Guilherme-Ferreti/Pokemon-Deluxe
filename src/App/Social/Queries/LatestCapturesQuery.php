<?php

declare(strict_types=1);

namespace App\Social\Queries;

use Illuminate\Database\Eloquent\Builder;
use Shared\Models\CaptureFeedEntry;

final class LatestCapturesQuery
{
    /**
     * @return Builder<CaptureFeedEntry>
     */
    public function handle(): Builder
    {
        return CaptureFeedEntry::query()
            ->with(['user:id,name', 'species'])
            ->latest()
            ->orderByDesc('id');
    }
}
