<?php

namespace App\Http\Controllers\Api\Concerns;

use App\Models\Pengajuan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;

trait QueriesPengajuans
{
    /**
     * Terapkan pencarian bebas ke query pengajuan:
     * id, nama/username/NIP pelapor, nama sub-aplikasi, aplikasi, atau kategori.
     */
    protected function applyPengajuanSearch(Builder|Relation $query, ?string $search): Builder|Relation
    {
        $search = trim((string) $search);
        if ($search === '') {
            return $query;
        }

        $like = '%'.$search.'%';

        return $query->where(function (Builder $q) use ($search, $like) {
            if (ctype_digit($search)) {
                $q->orWhere('pengajuans.id', (int) $search);
            }

            $q->orWhereHas('user', function (Builder $u) use ($like) {
                $u->where('users.name', 'like', $like)
                    ->orWhere('users.username', 'like', $like)
                    ->orWhere('users.nip', 'like', $like);
            });

            $q->orWhereHas('subApps', function (Builder $s) use ($like) {
                $s->where('sub_apps.name', 'like', $like)
                    ->orWhereHas('app', function (Builder $a) use ($like) {
                        $a->where('apps.name', 'like', $like)
                            ->orWhereHas('category', fn (Builder $c) => $c->where('categories.name', 'like', $like));
                    });
            });
        });
    }

    protected function applyPengajuanStatus(Builder|Relation $query, ?string $status): Builder|Relation
    {
        if (in_array($status, Pengajuan::statuses(), true)) {
            $query->where('pengajuans.status', $status);
        }

        return $query;
    }

    protected function applyPengajuanDateRange(Builder|Relation $query, ?string $from, ?string $to): Builder|Relation
    {
        if ($from !== null && $from !== '') {
            $query->whereDate('pengajuans.created_at', '>=', $from);
        }
        if ($to !== null && $to !== '') {
            $query->whereDate('pengajuans.created_at', '<=', $to);
        }

        return $query;
    }
}
