<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class StatsService
{
    public function overview(): array
    {
        $stats = DB::selectOne('
            SELECT
                (SELECT COUNT(*) FROM users) AS total_users,
                (SELECT COUNT(*) FROM projects) AS total_projects,
                (SELECT COUNT(*) FROM bids) AS total_bids,
                (SELECT COALESCE(SUM(proposed_amount), 0) FROM bids) AS total_bid_value
        ');

        return [
            'total_users' => (int) $stats->total_users,
            'total_projects' => (int) $stats->total_projects,
            'total_bids' => (int) $stats->total_bids,
            'total_bid_value' => (float) $stats->total_bid_value,
        ];
    }
}
