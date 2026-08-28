<?php

namespace App\Http\Controllers\Atasan;

use App\Http\Controllers\Concerns\RecordsAudit;
use App\Http\Controllers\Controller;
use App\Models\Pengajuan;
use Illuminate\Http\Request;

class PengajuanController extends Controller
{
    use RecordsAudit;

    public function index()
    {
        $pengajuans = Pengajuan::where('status', Pengajuan::STATUS_PENDING)
            ->whereHas('atasan', function ($q) {
                $q->where('users.id', auth()->id())
                    ->where('pengajuan_atasan.approved_at', null);
            })
            ->with(['user', 'subApps.app.category', 'atasan'])
            ->orderByDesc('created_at')
            ->get();

        return view('persetujuan.atasan.index', compact('pengajuans'));
    }

    public function store(Request $request, Pengajuan $pengajuan)
    {
        $pivot = $pengajuan->atasan()->whereKey(auth()->id())->first()?->pivot;

        abort_unless($pivot, 403);
        abort_unless($pivot && $pivot->approved_at === null, 403);
        abort_unless($pengajuan->status === Pengajuan::STATUS_PENDING, 403);

        $action = $request->input('action');

        if ($action === 'reject') {
            $request->validate(['catatan' => ['nullable', 'string']]);

            $pengajuan->atasan()->updateExistingPivot(auth()->id(), ['rejected_at' => now()]);

            $pengajuan->update([
                'status' => Pengajuan::STATUS_REJECTED,
                'catatan' => $request->input('catatan'),
            ]);

            $this->audit('pengajuan.rejected_atasan', $pengajuan, [
                'catatan' => $request->input('catatan'),
            ]);

            return back()->with('success', 'Pengajuan ditolak.');
        }

        $validated = $request->validate([
            'barcode' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $barcodePath = $request->file('barcode')->store('barcode', 'public');

        $pengajuan->atasan()->updateExistingPivot(auth()->id(), [
            'approved_at' => now(),
            'barcode' => $barcodePath,
        ]);

        $this->audit('pengajuan.approved_atasan', $pengajuan, [
            'barcode' => $barcodePath,
        ]);

        if ($pengajuan->semuaAtasanSetuju()) {
            $pengajuan->update(['status' => Pengajuan::STATUS_AWAITING]);

            return back()->with('success', 'Semua atasan menyetujui. Menunggu persetujuan direktur.');
        }

        return back()->with('success', 'Pengajuan Anda setujui. Menunggu persetujuan atasan lainnya.');
    }
}
