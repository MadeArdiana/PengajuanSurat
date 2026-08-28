<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RecordsAudit;
use App\Models\Category;
use App\Models\Pengajuan;
use App\Models\Setting;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;

class DokumenController extends Controller
{
    use RecordsAudit;

    public function show(Pengajuan $pengajuan)
    {
        abort_unless(
            $pengajuan->user_id === auth()->id() || auth()->user()->isAdmin(),
            403
        );

        abort_unless($pengajuan->status === Pengajuan::STATUS_APPROVED, 403);

        $pengajuan->load(['user', 'direktur', 'atasan', 'subApps']);

        $subSelected = $pengajuan->subApps->pluck('id')->all();
        $categories = Category::with(['apps' => fn ($q) => $q->with('subApps')->orderBy('name')])->orderBy('name')->get();

        $logo = Setting::get('kop.logo');
        $logoData = null;
        if ($logo && Storage::disk('public')->exists($logo)) {
            $logoData = 'data:image/'.pathinfo($logo, PATHINFO_EXTENSION).';base64,'.
                base64_encode(Storage::disk('public')->get($logo));
        }

        $kop = [
            'instansi' => Setting::get('kop.instansi', ''),
            'alamat' => Setting::get('kop.alamat', ''),
            'telepon' => Setting::get('kop.telepon', ''),
            'email' => Setting::get('kop.email', ''),
            'website' => Setting::get('kop.website', ''),
            'kota' => Setting::get('kop.kota', ''),
        ];

        $atasanBarcodes = collect();
        foreach ($pengajuan->atasan as $atasan) {
            if ($atasan->pivot->approved_at && $atasan->pivot->barcode) {
                $path = $atasan->pivot->barcode;
                if (Storage::disk('public')->exists($path)) {
                    $atasanBarcodes->put($atasan->pivot->barcode, 'data:image/'.
                        pathinfo($path, PATHINFO_EXTENSION).';base64,'.base64_encode(Storage::disk('public')->get($path)));
                }
            }
        }

        $userSignatureData = null;
        if ($pengajuan->user_signature && Storage::disk('public')->exists($pengajuan->user_signature)) {
            $path = $pengajuan->user_signature;
            $userSignatureData = 'data:image/'.pathinfo($path, PATHINFO_EXTENSION).';base64,'.
                base64_encode(Storage::disk('public')->get($path));
        }

        $direkturBarcode = null;
        if ($pengajuan->direktur_barcode && Storage::disk('public')->exists($pengajuan->direktur_barcode)) {
            $path = $pengajuan->direktur_barcode;
            $direkturBarcode = 'data:image/'.pathinfo($path, PATHINFO_EXTENSION).';base64,'.
                base64_encode(Storage::disk('public')->get($path));
        }

        $filename = 'Dokumen-Pengajuan-'.$pengajuan->id.'.pdf';

        $pdf = Pdf::loadView('dokumen.cetak', compact(
            'pengajuan',
            'categories',
            'subSelected',
            'kop',
            'logoData',
            'atasanBarcodes',
            'direkturBarcode',
            'userSignatureData'
        ))
            ->setOption('enableFontSubsetting', true)
            ->setPaper('a4', 'portrait');

        $this->audit('dokumen.downloaded', $pengajuan);

        return $pdf->stream($filename);
    }
}
