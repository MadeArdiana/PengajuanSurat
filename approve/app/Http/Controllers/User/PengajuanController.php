<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Concerns\RecordsAudit;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Pengajuan;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PengajuanController extends Controller
{
    use RecordsAudit;

    public function index()
    {
        $pengajuans = auth()->user()->pengajuans()
            ->with('subApps.app.category', 'atasan')
            ->orderByDesc('created_at')
            ->get();

        return view('pengajuan.index', compact('pengajuans'));
    }

    public function create()
    {
        $user = auth()->user();

        $requiredProfile = ['username', 'nik', 'nip', 'jabatan', 'departemen', 'phone'];
        $incomplete = collect($requiredProfile)->filter(fn (string $field) => blank($user->{$field}));

        if ($incomplete->isNotEmpty()) {
            return redirect()->route('profile.edit')->with(
                'warning',
                'Lengkapi profil dahulu (username, NIK, NIP, jabatan, departemen, dan no. HP) sebelum membuat pengajuan.'
            );
        }

        $categories = Category::with(['apps' => fn ($q) => $q->with('subApps')->orderBy('name')])->orderBy('name')->get();
        $atasanList = User::where('role', 'atasan')->orderBy('name')->get();

        return view('pengajuan.create', compact('categories', 'atasanList'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'atasan_ids' => ['required', 'array', 'min:1'],
            'atasan_ids.*' => ['required', 'integer', Rule::exists('users', 'id')->where('role', 'atasan')],
            'sub_app_ids' => ['required', 'array', 'min:1'],
            'sub_app_ids.*' => ['required', 'integer', Rule::exists('sub_apps', 'id')],
            'signature' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $pengajuan = Pengajuan::create([
            'user_id' => auth()->id(),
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

        return redirect()->route('user.dashboard')
            ->with('success', 'Pengajuan dikirim. Menunggu persetujuan '.count($validated['atasan_ids']).' atasan.');
    }

    public function show(Pengajuan $pengajuan)
    {
        abort_unless($pengajuan->user_id === auth()->id(), 403);

        $pengajuan->load('subApps.app.category', 'atasan');

        return view('pengajuan.show', compact('pengajuan'));
    }
}
