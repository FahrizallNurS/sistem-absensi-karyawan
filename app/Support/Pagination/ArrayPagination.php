<?php

namespace App\Support\Pagination;

use Illuminate\Pagination\LengthAwarePaginator;

final class ArrayPagination
{
    public static function make(
        array $items,
        int $page,
        int $perPage,
        string $path
    ): LengthAwarePaginator {
        $total = count($items);
        $lastPage = max(1, (int) ceil($total / $perPage));
        $currentPage = max(1, min($page, $lastPage));

        return new LengthAwarePaginator(
            array_slice($items, ($currentPage - 1) * $perPage, $perPage),
            $total,
            $perPage,
            $currentPage,
            [
                'path' => $path,
                'pageName' => 'page',
            ]
        );
    }
}