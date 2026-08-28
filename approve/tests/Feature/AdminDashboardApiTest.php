<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Pengajuan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminDashboardApiTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsAdmin(): User
    {
        $admin = User::factory()->create(['role' => 'admin']);

        Sanctum::actingAs($admin);

        return $admin;
    }

    private function seedPengajuan(): Pengajuan
    {
        $user = User::factory()->create(['role' => 'user']);
        $atasan = User::factory()->create(['role' => 'atasan']);

        $pengajuan = Pengajuan::create([
            'user_id' => $user->id,
            'status' => Pengajuan::STATUS_PENDING,
        ]);
        $pengajuan->atasan()->attach($atasan->id);

        return $pengajuan;
    }

    public function test_admin_can_view_stats(): void
    {
        $this->actingAsAdmin();
        $pengajuan = $this->seedPengajuan();
        $pengajuan->update(['status' => Pengajuan::STATUS_APPROVED]);

        $this->getJson('/api/v1/admin/stats')
            ->assertOk()
            ->assertJsonStructure([
                'stats' => [
                    'by_status' => ['pending', 'awaiting_direksi', 'approved', 'rejected'],
                    'total',
                    'monthly' => [
                        ['key', 'label', 'total', 'by_status'],
                    ],
                    'top_pelapor',
                    'counts' => ['users', 'categories', 'apps', 'sub_apps', 'pengajuans'],
                ],
            ])
            ->assertJsonPath('stats.total', 1)
            ->assertJsonPath('stats.by_status.approved', 1);
    }

    public function test_non_admin_cannot_access_admin_dashboard_routes(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        Sanctum::actingAs($user);

        $this->getJson('/api/v1/admin/stats')->assertForbidden();
        $this->getJson('/api/v1/admin/pengajuans')->assertForbidden();
        $this->getJson('/api/v1/admin/audit-logs')->assertForbidden();
    }

    public function test_admin_can_list_all_pengajuans_with_filters_and_pagination(): void
    {
        $this->actingAsAdmin();
        $pengajuan = $this->seedPengajuan();
        $pengajuan->update(['status' => Pengajuan::STATUS_APPROVED]);

        $this->getJson('/api/v1/admin/pengajuans?status=approved&per_page=5')
            ->assertOk()
            ->assertJsonCount(1, 'pengajuans')
            ->assertJsonStructure([
                'pengajuans' => [['id', 'status', 'user', 'sub_apps', 'atasan']],
                'meta' => ['current_page', 'per_page', 'total', 'last_page'],
            ])
            ->assertJsonPath('meta.total', 1);

        $this->getJson('/api/v1/admin/pengajuans?status=pending')
            ->assertOk()
            ->assertJsonCount(0, 'pengajuans');
    }

    public function test_audit_trail_records_login_and_actions(): void
    {
        $user = User::factory()->create(['role' => 'user', 'password' => 'password']);

        $this->postJson('/api/v1/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertOk();

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'action' => 'auth.login',
        ]);
    }

    public function test_audit_trail_records_pengajuan_actions(): void
    {
        $this->actingAsAdmin();
        $pengajuan = $this->seedPengajuan();

        $pengajuan->update(['status' => Pengajuan::STATUS_APPROVED]);

        AuditLog::record($this->actingAsAdmin(), 'pengajuan.approved_direktur', $pengajuan, ['barcode' => 'barcode/x.png']);

        $this->getJson('/api/v1/admin/audit-logs')
            ->assertOk()
            ->assertJsonStructure([
                'logs' => [['id', 'action', 'user', 'subject_type', 'subject_id', 'meta', 'ip', 'created_at']],
                'meta' => ['current_page', 'per_page', 'total'],
                'actions',
            ])
            ->assertJsonPath('logs.0.action', 'pengajuan.approved_direktur');
    }

    public function test_audit_logs_filterable_by_action(): void
    {
        $this->actingAsAdmin();

        AuditLog::record($this->actingAsAdmin(), 'category.created');
        AuditLog::record($this->actingAsAdmin(), 'auth.login');

        $this->getJson('/api/v1/admin/audit-logs?action=category.created')
            ->assertOk()
            ->assertJsonCount(1, 'logs')
            ->assertJsonPath('logs.0.action', 'category.created');
    }

    public function test_user_list_paginates_and_filters_by_role(): void
    {
        $this->actingAsAdmin();
        User::factory()->count(3)->create(['role' => 'user']);
        User::factory()->count(2)->create(['role' => 'atasan']);

        $this->getJson('/api/v1/admin/users?role=atasan')
            ->assertOk()
            ->assertJsonCount(2, 'users')
            ->assertJsonPath('meta.total', 2);

        $this->getJson('/api/v1/admin/users?per_page=2')
            ->assertOk()
            ->assertJsonPath('meta.per_page', 2)
            ->assertJsonPath('meta.total', 6);
    }

    public function test_user_pengajuans_list_includes_pagination_meta(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        Sanctum::actingAs($user);

        Pengajuan::create(['user_id' => $user->id, 'status' => Pengajuan::STATUS_PENDING]);

        $this->getJson('/api/v1/user/pengajuans?per_page=1')
            ->assertOk()
            ->assertJsonStructure(['pengajuans', 'meta' => ['current_page', 'per_page', 'total', 'last_page']])
            ->assertJsonPath('meta.total', 1);
    }
}
