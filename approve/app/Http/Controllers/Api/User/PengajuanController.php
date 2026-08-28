<?php

namespace App\Http\Controllers\Api\User;

use App\Http\Controllers\Api\Concerns\Paginates;
use App\Http\Controllers\Api\Concerns\QueriesPengajuans;
use App\Http\Controllers\Api\Concerns\SerializesPengajuan;
use App\Http\Controllers\Concerns\RecordsAudit;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Pengajuan;
use App\Models\Setting;
use App\Models\User;
use App\Support\SignatureLayout;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PengajuanController extends Controller
{
    use Paginates;
    use QueriesPengajuans;
    use RecordsAudit;
    use SerializesPengajuan;

    public function index(Request $request): JsonResponse
    {
        $query = $request->user()->pengajuans()->with(['subApps.app.category', 'atasan', 'user']);

        $this->applyPengajuanStatus($query, $request->input('status'));
        $this->applyPengajuanSearch($query, $request->input('search'));

        $pengajuans = $query->orderByDesc('pengajuans.created_at')->paginate($this->perPage($request));

        return response()->json([
            'pengajuans' => collect($pengajuans->items())
                ->map(fn (Pengajuan $p) => $this->pengajuanArray($p))
                ->values(),
            'meta' => $this->paginationMeta($pengajuans),
        ]);
    }

    public function options(Request $request): JsonResponse
    {
        $categories = Category::with(['apps' => fn ($q) => $q->with('subApps')->orderBy('name')])->orderBy('name')->get();
        $atasanList = User::where('role', 'atasan')->orderBy('name')->get();

        return response()->json([
            'categories' => $categories->map(fn (Category $category) => [
                'id' => $category->id,
                'name' => $category->name,
                'apps' => $category->apps->map(fn ($app) => [
                    'id' => $app->id,
                    'name' => $app->name,
                    'description' => $app->description,
                    'sub_apps' => $app->subApps->map(fn ($s) => [
                        'id' => $s->id,
                        'name' => $s->name,
                    ])->values(),
                ])->values(),
            ])->values(),
            'atasan_list' => $atasanList->map(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'username' => $u->username,
                'email' => $u->email,
            ])->values(),
            'profile_incomplete' => $this->profileIncomplete($request->user()),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        if ($this->profileIncomplete($request->user())) {
            return response()->json([
                'message' => 'Lengkapi profil dahulu (username, NIK, NIP, jabatan, departemen, dan no. HP) sebelum membuat pengajuan.',
            ], 422);
        }

        $validated = $request->validate([
            'atasan_ids' => ['required', 'array', 'min:1'],
            'atasan_ids.*' => ['required', 'integer', Rule::exists('users', 'id')->where('role', 'atasan')],
            'sub_app_ids' => ['required', 'array', 'min:1'],
            'sub_app_ids.*' => ['required', 'integer', Rule::exists('sub_apps', 'id')],
            'signature' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $pengajuan = Pengajuan::create([
            'user_id' => $request->user()->id,
            'status' => Pengajuan::STATUS_PENDING,
            'user_signature' => $request->file('signature')->store('signature', 'public'),
        ]);

        $pengajuan->subApps()->attach($validated['sub_app_ids']);
        $pengajuan->atasan()->attach($validated['atasan_ids']);

        $this->audit('pengajuan.created', $pengajuan, [
            'atasan_count' => count($validated['atasan_ids']),
            'sub_app_count' => count($validated['sub_app_ids']),
            'atasan_ids' => $validated['atasan_ids'],
        ]);

        $pengajuan->load(['subApps.app.category', 'atasan', 'user']);

        return response()->json([
            'message' => 'Pengajuan dikirim. Menunggu persetujuan '.count($validated['atasan_ids']).' atasan.',
            'pengajuan' => $this->pengajuanArray($pengajuan),
        ], 201);
    }

    public function show(Request $request, Pengajuan $pengajuan): JsonResponse
    {
        abort_unless($pengajuan->user_id === $request->user()->id, 403);

        $pengajuan->load(['subApps.app.category', 'atasan', 'user']);

        return response()->json([
            'pengajuan' => $this->pengajuanArray($pengajuan),
        ]);
    }

    public function dokumen(Request $request, Pengajuan $pengajuan)
    {
        abort_unless(
            $pengajuan->user_id === $request->user()->id || $request->user()->isAdmin(),
            403
        );
        abort_unless($pengajuan->status === Pengajuan::STATUS_APPROVED, 403);

        $data = $request->validate([
            'columns' => ['nullable', 'integer', 'in:2,3'],
            'order' => ['nullable', 'array'],
            'order.*' => ['string'],
            'positions' => ['nullable', 'array'],
            'positions.*' => ['array'],
            'positions.*.x' => ['required', 'numeric', 'between:0,100'],
            'positions.*.y' => ['required', 'numeric', 'between:0,100'],
        ]);

        $pengajuan->load(['user', 'direktur', 'atasan', 'subApps']);

        $approvedAtasan = $pengajuan->atasan
            ->filter(fn ($atasan) => $atasan->pivot->approved_at)
            ->values();

        if (array_key_exists('order', $data)) {
            $expected = SignatureLayout::signerKeys($approvedAtasan);
            $actual = $data['order'];

            sort($expected);
            $sorted = $actual;
            sort($sorted);

            if ($expected !== $sorted) {
                throw ValidationException::withMessages([
                    'order' => 'Urutan penanda tangan tidak sesuai dengan daftar penanda tangan pengajuan ini.',
                ]);
            }
        }

        if (array_key_exists('positions', $data)) {
            $expected = SignatureLayout::signerKeys($approvedAtasan);
            if (! SignatureLayout::positionsMatch($expected, $data['positions'])) {
                throw ValidationException::withMessages([
                    'positions' => 'Posisi penanda tangan tidak valid: kunci tidak cocok atau koordinat di luar rentang 0–100.',
                ]);
            }
        }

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

        $pdf = Pdf::loadView('dokumen.cetak', [
            'pengajuan' => $pengajuan,
            'categories' => $categories,
            'subSelected' => $subSelected,
            'kop' => $kop,
            'logoData' => $logoData,
            'atasanBarcodes' => $atasanBarcodes,
            'direkturBarcode' => $direkturBarcode,
            'userSignatureData' => $userSignatureData,
            'ttdColumns' => $data['columns'] ?? null,
            'ttdOrder' => $data['order'] ?? null,
            'ttdPositions' => $data['positions'] ?? null,
        ])
            ->setOption('enableFontSubsetting', true)
            ->setPaper('a4', 'portrait');

        $this->audit('dokumen.downloaded', $pengajuan);

        return $pdf->stream($filename);
    }

    protected function profileIncomplete(User $user): bool
    {
        $requiredProfile = ['username', 'nik', 'nip', 'jabatan', 'departemen', 'phone'];

        return collect($requiredProfile)->contains(fn (string $field) => blank($user->{$field}));
    }
}
