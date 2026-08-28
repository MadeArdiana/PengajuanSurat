<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Api\Concerns\Paginates;
use App\Http\Controllers\Api\Concerns\QueriesPengajuans;
use App\Http\Controllers\Api\Concerns\SerializesPengajuan;
use App\Http\Controllers\Controller;
use App\Models\Pengajuan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PengajuanController extends Controller
{
    use Paginates;
    use QueriesPengajuans;
    use SerializesPengajuan;

    public function index(Request $request): JsonResponse
    {
        $query = Pengajuan::query()
            ->with(['user', 'direktur', 'atasan', 'subApps.app.category']);

        $this->applyPengajuanStatus($query, $request->input('status'));
        $this->applyPengajuanSearch($query, $request->input('search'));
        $this->applyPengajuanDateRange($query, $request->input('date_from'), $request->input('date_to'));

        $pengajuans = $query->orderByDesc('pengajuans.created_at')
            ->paginate($this->perPage($request));

        return response()->json([
            'pengajuans' => collect($pengajuans->items())
                ->map(fn (Pengajuan $p) => $this->pengajuanArray($p))
                ->values(),
            'meta' => $this->paginationMeta($pengajuans),
        ]);
    }
}
