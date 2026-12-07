<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_export_users_to_csv(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $target = User::factory()->create([
            'name' => '=SUM(1,1)',
            'email' => 'konselor@example.com',
            'role' => 'konselor',
        ]);

        $content = $this->actingAs($admin)
            ->get(route('admin.pengguna.ekspor'))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8')
            ->streamedContent();

        $this->assertStringContainsString('Nama,Email,NIM,Prodi,Peran', $content);
        $this->assertStringContainsString('konselor@example.com', $content);
        $this->assertStringContainsString($target->anonymous_name, $content);
        $this->assertStringContainsString("'=SUM(1,1)", $content);
    }

    public function test_regular_user_cannot_export_all_users(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.pengguna.ekspor'))
            ->assertForbidden();
    }

    public function test_user_can_export_their_own_data(): void
    {
        $user = User::factory()->create(['email' => 'milik@example.com']);
        User::factory()->create(['email' => 'lain@example.com']);

        $content = $this->actingAs($user)
            ->get(route('profil.ekspor'))
            ->assertOk()
            ->streamedContent();

        $this->assertStringContainsString('milik@example.com', $content);
        $this->assertStringNotContainsString('lain@example.com', $content);
    }
}
