<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Api\Concerns\SerializesPengajuan;
use App\Http\Controllers\Controller;
use App\Models\App;
use App\Models\Category;
use App\Models\Pengajuan;
use App\Models\SubApp;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    use SerializesPengajuan;

    public function stats(): JsonResponse
    {
        $statuses = Pengajuan::statuses();
        $byStatus = Pengajuan::selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();
        $byStatus = array_merge(array_fill_keys($statuses, 0), $byStatus);

        $start = now()->subMonths(5)->startOfMonth();
        $rows = Pengajuan::query()
            ->where('created_at', '>=', $start)
            ->get(['created_at', 'status']);

        $monthly = collect(range(5, 0))->map(function (int $i) use ($rows, $statuses) {
            $month = now()->subMonths($i)->startOfMonth();
            $key = $month->format('Y-m');
            $monthRows = $rows->filter(fn (Pengajuan $p) => $p->created_at?->format('Y-m') === $key);
            $byStatus = array_fill_keys($statuses, 0);
            foreach ($monthRows as $p) {
                if (isset($byStatus[$p->status])) {
                    $byStatus[$p->status]++;
                }
            }

            return [
                'key' => $key,
                'label' => $month->format('M Y'),
                'total' => $monthRows->count(),
                'by_status' => $byStatus,
            ];
        })->values();

        $topPelapor = User::query()
            ->where('role', 'user')
            ->select('users.*')
            ->selectRaw('COUNT(pengajuans.id) as total')
            ->selectRaw("SUM(CASE WHEN pengajuans.status = 'approved' THEN 1 ELSE 0 END) as approved")
            ->selectRaw("SUM(CASE WHEN pengajuans.status = 'rejected' THEN 1 ELSE 0 END) as rejected")
            ->leftJoin('pengajuans', 'pengajuans.user_id', '=', 'users.id')
            ->groupBy('users.id')
            ->orderByDesc('total')
            ->limit(5)
            ->get()
            ->map(fn (User $user) => [
                'id' => $user->id,
                'name' => $user->name,
                'username' => $user->username,
                'nip' => $user->nip,
                'jabatan' => $user->jabatan,
                'total' => (int) $user->total,
                'approved' => (int) $user->approved,
                'rejected' => (int) $user->rejected,
            ])
            ->values();

        return response()->json([
            'stats' => [
                'by_status' => $byStatus,
                'total' => (int) array_sum($byStatus),
                'monthly' => $monthly,
                'top_pelapor' => $topPelapor,
                'counts' => [
                    'users' => User::count(),
                    'categories' => Category::count(),
                    'apps' => App::count(),
                    'sub_apps' => SubApp::count(),
                    'pengajuans' => (int) array_sum($byStatus),
                ],
            ],
        ]);
    }
}
