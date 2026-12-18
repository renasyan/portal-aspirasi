<?php

declare(strict_types=1);

namespace App\Queries\Kpi;

use App\Models\Category;

/**
 * KPI-03 Aspirasi per kategori: count and share per category, most frequent first (Input · Plan).
 * The category id is returned so the dashboard can filter everything by the clicked category.
 */
final class Kpi03ByCategory extends KpiQuery
{
    public const CODE = 'KPI-03';

    /**
     * @return array{
     *     total: int,
     *     items: list<array{category_id: int, name: string, count: int, percent: float}>,
     * }
     */
    public function get(KpiFilter $filter): array
    {
        /** @var array<int, int> $counts */
        $counts = $filter->query()
            ->toBase()
            ->selectRaw('category_id, COUNT(*) as aggregate')
            ->groupBy('category_id')
            ->pluck('aggregate', 'category_id')
            ->map(fn (mixed $count): int => (int) $count)
            ->all();

        $total = array_sum($counts);

        $items = Category::query()
            ->where(fn ($query) => $query->where('is_active', true)->orWhereIn('id', array_keys($counts)))
            ->when($filter->categoryId !== null, fn ($query) => $query->whereKey($filter->categoryId))
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (Category $category): array => [
                'category_id' => $category->id,
                'name' => $category->name,
                'count' => $counts[$category->id] ?? 0,
                'percent' => $this->percent($counts[$category->id] ?? 0, $total),
            ])
            ->sortBy([['count', 'desc'], ['name', 'asc']])
            ->values()
            ->all();

        return [
            'total' => $total,
            'items' => $items,
        ];
    }
}
