<?php

namespace App\Services\Admin;

use App\Enums\CategorySegment;
use App\Enums\SmsStatus;
use App\Models\Product;
use App\Models\SmsLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardMetricsService
{
    /**
     * Daily creation counts of products for the trailing window, oldest day first.
     *
     * @return array<string, int>
     */
    public function dailyProductCreations(int $days = 7): array
    {
        return $this->dailyCounts(Product::query(), $days);
    }

    /**
     * Daily counts of SMS logs in the given status for the trailing window, oldest day first.
     *
     * @return array<string, int>
     */
    public function dailySmsCounts(SmsStatus $status, int $days = 7): array
    {
        return $this->dailyCounts(SmsLog::query()->where('status', $status->value), $days);
    }

    /**
     * Daily SMS log counts grouped by delivery status, oldest day first.
     *
     * @return array<string, array<string, int>>
     */
    public function dailySmsCountsByStatus(int $days = 14): array
    {
        $series = [];

        foreach (SmsStatus::cases() as $status) {
            $series[$status->value] = $this->dailySmsCounts($status, $days);
        }

        return $series;
    }

    /**
     * Number of distinct active products linked to active categories of each market segment.
     *
     * @return array<string, int>
     */
    public function activeProductsBySegment(): array
    {
        $counts = DB::table('category_product')
            ->join('categories', 'categories.id', '=', 'category_product.category_id')
            ->join('products', 'products.id', '=', 'category_product.product_id')
            ->where('categories.is_active', true)
            ->where('products.is_active', true)
            ->whereNull('products.deleted_at')
            ->groupBy('categories.segment')
            ->select('categories.segment', DB::raw('COUNT(DISTINCT category_product.product_id) as aggregate'))
            ->pluck('aggregate', 'segment');

        $result = [];

        foreach (CategorySegment::cases() as $segment) {
            $result[$segment->value] = (int) ($counts[$segment->value] ?? 0);
        }

        return $result;
    }

    /**
     * Build a zero-filled per-day histogram keyed by Y-m-d (UTC) for the trailing window.
     *
     * @param  Builder<Model>  $query
     * @return array<string, int>
     */
    private function dailyCounts(Builder $query, int $days): array
    {
        $start = Carbon::now('UTC')->startOfDay()->subDays(max($days, 1) - 1);

        $counts = $query
            ->where('created_at', '>=', $start)
            ->toBase()
            ->selectRaw('DATE(created_at) as day, COUNT(*) as aggregate')
            ->groupByRaw('DATE(created_at)')
            ->pluck('aggregate', 'day');

        $histogram = [];

        for ($offset = 0; $offset < max($days, 1); $offset++) {
            $day = $start->copy()->addDays($offset)->toDateString();
            $histogram[$day] = (int) ($counts[$day] ?? 0);
        }

        return $histogram;
    }
}
