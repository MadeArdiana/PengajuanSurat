<?php

namespace App\Http\Controllers\Api\Concerns;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;

trait Paginates
{
    /**
     * Normalisasi jumlah item per halaman (bernilai clamp 1..$max).
     */
    protected function perPage(Request $request, int $default = 10, int $max = 50): int
    {
        $perPage = $request->integer('per_page', $default);

        return min(max($perPage, 1), $max);
    }

    /**
     * @return array<string, int|null>
     */
    protected function paginationMeta(LengthAwarePaginator $paginator): array
    {
        return [
            'current_page' => $paginator->currentPage(),
            'per_page' => $paginator->perPage(),
            'total' => $paginator->total(),
            'last_page' => $paginator->lastPage(),
            'from' => $paginator->firstItem(),
            'to' => $paginator->lastItem(),
        ];
    }
}
