<?php

namespace App\Http\Controllers\Api\Direktur;

use App\Http\Controllers\Api\Concerns\Paginates;
use App\Http\Controllers\Api\Concerns\QueriesPengajuans;
use App\Http\Controllers\Api\Concerns\SerializesPengajuan;
use App\Http\Controllers\Concerns\RecordsAudit;
use App\Http\Controllers\Controller;
use App\Models\Pengajuan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PengajuanController extends Controller
{
    use Paginates;
    use QueriesPengajuans;
    use RecordsAudit;
    use SerializesPengajuan;

    public function index(Request $request): JsonResponse
    {
        $query = Pengajuan::where('status', Pengajuan::STATUS_AWAITING)
            ->with(['user', 'atasan', 'subApps.app.category']);

        $this->applyPengajuanSearch($query, $request->input('search'));

        $pengajuans = $query->orderByDesc('pengajuans.created_at')->paginate($this->perPage($request));

        return response()->json([
            'pengajuans' => collect($pengajuans->items())
                ->map(fn (Pengajuan $p) => $this->pengajuanArray($p))
                ->values(),
            'meta' => $this->paginationMeta($pengajuans),
        ]);
    }

    public function store(Request $request, Pengajuan $pengajuan): JsonResponse
    {
        abort_unless($pengajuan->status === Pengajuan::STATUS_AWAITING, 403);

        $action = $request->input('action');

        if ($action === 'reject') {
            $request->validate(['catatan' => ['nullable', 'string']]);
            $pengajuan->update([
                'status' => Pengajuan::STATUS_REJECTED,
                'catatan' => $request->input('catatan'),
            ]);

            $this->audit('pengajuan.rejected_direktur', $pengajuan, [
                'catatan' => $request->input('catatan'),
            ]);

            return response()->json(['message' => 'Pengajuan ditolak.']);
        }

        $request->validate([
            'barcode' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $barcodePath = $request->file('barcode')->store('barcode', 'public');

        $pengajuan->update([
            'status' => Pengajuan::STATUS_APPROVED,
            'approved_direksi_at' => now(),
            'direktur_id' => $request->user()->id,
            'direktur_barcode' => $barcodePath,
        ]);

        $this->audit('pengajuan.approved_direktur', $pengajuan, [
            'barcode' => $barcodePath,
        ]);

        return response()->json(['message' => 'Pengajuan disetujui oleh direktur (final).']);
    }
}
