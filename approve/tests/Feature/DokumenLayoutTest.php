<?php

namespace Tests\Feature;

use App\Models\App;
use App\Models\Pengajuan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DokumenLayoutTest extends TestCase
{
    use RefreshDatabase;

    private function approvedPengajuan(): Pengajuan
    {
        $user = User::factory()->create(['role' => 'user']);
        $atasanA = User::factory()->create(['role' => 'atasan']);
        $atasanB = User::factory()->create(['role' => 'atasan']);
        $direktur = User::factory()->create(['role' => 'direktur']);

        $app = App::create(['name' => 'Testing App']);
        $sub = $app->subApps()->create(['name' => 'Sub A']);

        $pengajuan = Pengajuan::create([
            'user_id' => $user->id,
            'status' => Pengajuan::STATUS_APPROVED,
            'approved_direksi_at' => now(),
            'direktur_id' => $direktur->id,
        ]);
        $pengajuan->subApps()->attach([$sub->id]);
        $pengajuan->atasan()->attach([
            $atasanA->id => ['approved_at' => now()],
            $atasanB->id => ['approved_at' => now()],
        ]);

        return $pengajuan;
    }

    public function test_dokumen_with_unknown_signer_key_fails_validation(): void
    {
        $pengajuan = self::approvedPengajuan();

        $this->actingAs(User::find($pengajuan->user_id))
            ->getJson("/api/v1/user/pengajuans/{$pengajuan->id}/dokumen?order[]=bogus")
            ->assertStatus(422)
            ->assertJsonValidationErrors('order');
    }

    public function test_dokumen_with_incomplete_order_fails_validation(): void
    {
        $pengajuan = self::approvedPengajuan();

        $this->actingAs(User::find($pengajuan->user_id))
            ->getJson("/api/v1/user/pengajuans/{$pengajuan->id}/dokumen?order[]=pengaju&order[]=direktur")
            ->assertStatus(422)
            ->assertJsonValidationErrors('order');
    }

    public function test_dokumen_rejects_unsupported_column_count(): void
    {
        $pengajuan = self::approvedPengajuan();

        $this->actingAs(User::find($pengajuan->user_id))
            ->getJson("/api/v1/user/pengajuans/{$pengajuan->id}/dokumen?columns=5")
            ->assertStatus(422)
            ->assertJsonValidationErrors('columns');
    }

    public function test_dokumen_accepts_valid_custom_layout(): void
    {
        $pengajuan = self::approvedPengajuan();

        $url = "/api/v1/user/pengajuans/{$pengajuan->id}/dokumen"
            .'?columns=2'
            .'&order[]=pengaju'
            .'&order[]=atasan:'.$pengajuan->atasan->first()->id
            .'&order[]=atasan:'.$pengajuan->atasan->last()->id
            .'&order[]=direktur';

        $response = $this->actingAs(User::find($pengajuan->user_id))->getJson($url);

        $response->assertOk();

        if (! extension_loaded('gd')) {
            // dompdf cannot raster images without GD; endpoint still validated.
            return;
        }
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('Content-Type'));
    }

    public function test_non_owner_cannot_download_document(): void
    {
        $pengajuan = self::approvedPengajuan();
        $stranger = User::factory()->create(['role' => 'user']);

        $this->actingAs($stranger)
            ->getJson("/api/v1/user/pengajuans/{$pengajuan->id}/dokumen")
            ->assertForbidden();
    }

    public function test_dokumen_rejects_unknown_signer_in_positions(): void
    {
        $pengajuan = self::approvedPengajuan();
        $id = $pengajuan->atasan->first()->id;

        $this->actingAs(User::find($pengajuan->user_id))
            ->getJson("/api/v1/user/pengajuans/{$pengajuan->id}/dokumen?positions[bogus][x]=50&positions[bogus][y]=50")
            ->assertStatus(422)
            ->assertJsonValidationErrors('positions');
    }

    public function test_dokumen_rejects_missing_signer_in_positions(): void
    {
        $pengajuan = self::approvedPengajuan();
        $id = $pengajuan->atasan->first()->id;

        $this->actingAs(User::find($pengajuan->user_id))
            ->getJson("/api/v1/user/pengajuans/{$pengajuan->id}/dokumen?positions[atasan:{$id}][x]=50&positions[atasan:{$id}][y]=50")
            ->assertStatus(422)
            ->assertJsonValidationErrors('positions');
    }

    public function test_dokumen_rejects_out_of_bounds_positions(): void
    {
        $pengajuan = self::approvedPengajuan();
        $id = $pengajuan->atasan->first()->id;
        $keys = $this->signerKeys($pengajuan);

        $query = implode('&', array_map(function ($k) use ($id) {
            $x = ($k === "atasan:{$id}") ? 150 : 50;

            return "positions[$k][x]={$x}&positions[$k][y]=50";
        }, $keys));

        $this->actingAs(User::find($pengajuan->user_id))
            ->getJson("/api/v1/user/pengajuans/{$pengajuan->id}/dokumen?".$query)
            ->assertStatus(422)
            ->assertJsonValidationErrors('positions.atasan:'.$id.'.x');
    }

    public function test_dokumen_accepts_valid_absolute_positions(): void
    {
        $pengajuan = self::approvedPengajuan();
        $keys = $this->signerKeys($pengajuan);

        $query = implode('&', array_map(function ($k) {
            return "positions[$k][x]=50&positions[$k][y]=50";
        }, $keys));

        $response = $this->actingAs(User::find($pengajuan->user_id))
            ->getJson("/api/v1/user/pengajuans/{$pengajuan->id}/dokumen?".$query);

        $response->assertOk();

        if (! extension_loaded('gd')) {
            return;
        }
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('Content-Type'));
    }

    private function signerKeys(Pengajuan $pengajuan): array
    {
        $keys = $pengajuan->atasan
            ->filter(fn ($a) => $a->pivot->approved_at)
            ->map(fn ($a) => 'atasan:'.$a->id)
            ->all();
        $keys[] = 'pengaju';
        $keys[] = 'direktur';

        return $keys;
    }
}
