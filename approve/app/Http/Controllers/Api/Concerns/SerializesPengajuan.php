<?php

namespace App\Http\Controllers\Api\Concerns;

use App\Models\Pengajuan;
use Illuminate\Support\Carbon;

trait SerializesPengajuan
{
    protected function pengajuanArray(Pengajuan $pengajuan): array
    {
        $atasan = $pengajuan->atasan->map(fn ($a) => [
            'id' => $a->id,
            'name' => $a->name,
            'username' => $a->username,
            'email' => $a->email,
            'nip' => $a->nip,
            'jabatan' => $a->jabatan,
            'approved_at' => $this->dateOrNull($a->pivot->approved_at),
            'rejected_at' => $this->dateOrNull($a->pivot->rejected_at),
            'barcode' => $a->pivot->barcode,
        ]);

        return [
            'id' => $pengajuan->id,
            'status' => $pengajuan->status,
            'status_label' => $pengajuan->statusLabel(),
            'catatan' => $pengajuan->catatan,
            'created_at' => $pengajuan->created_at?->toISOString(),
            'approved_direksi_at' => $pengajuan->approved_direksi_at?->toISOString(),
            'direktur_barcode' => $pengajuan->direktur_barcode,
            'user_signature' => $pengajuan->user_signature,
            'user' => $pengajuan->user ? $this->userBrief($pengajuan->user) : null,
            'direktur' => $pengajuan->direktur ? $this->userBrief($pengajuan->direktur) : null,
            'sub_apps' => $pengajuan->subApps
                ->map(fn ($s) => [
                    'id' => $s->id,
                    'name' => $s->name,
                    'app' => $s->app ? [
                        'id' => $s->app->id,
                        'name' => $s->app->name,
                        'category' => $s->app->category ? [
                            'id' => $s->app->category->id,
                            'name' => $s->app->category->name,
                        ] : null,
                    ] : null,
                ])
                ->values(),
            'atasan' => $atasan->values(),
        ];
    }

    protected function dateOrNull(mixed $value): ?string
    {
        if (blank($value)) {
            return null;
        }

        try {
            return Carbon::parse($value)->toIso8601String();
        } catch (\Throwable) {
            return null;
        }
    }

    protected function userBrief($user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'username' => $user->username,
            'email' => $user->email,
            'nik' => $user->nik,
            'nip' => $user->nip,
            'jabatan' => $user->jabatan,
            'departemen' => $user->departemen,
            'phone' => $user->phone,
            'role' => $user->role,
        ];
    }
}
