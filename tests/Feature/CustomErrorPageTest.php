<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\TestCase;

class CustomErrorPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_404_page_renders_custom_design(): void
    {
        $this->get('/halaman-tidak-ada')
            ->assertNotFound()
            ->assertSee('Halaman Tidak Ditemukan')
            ->assertSee('SmartLabs')
            ->assertSee('Ke Beranda')
            ->assertSee('404');
    }

    public function test_403_page_renders_custom_design(): void
    {
        $user = User::create(['name' => 'Tanpa Izin', 'email' => 'tanpa-izin@uji.test', 'password' => 'rahasia123']);

        $this->actingAs($user)
            ->get(route('users.export'))
            ->assertForbidden()
            ->assertSee('Akses Ditolak')
            ->assertSee('tidak memiliki izin')
            ->assertSee('403');
    }

    public function test_500_page_does_not_leak_exception_details(): void
    {
        Route::get('/uji-error-internal', function () {
            throw new RuntimeException('KODE-RAHASIA-INTERNAL');
        });

        $this->get('/uji-error-internal')
            ->assertStatus(500)
            ->assertSee('Terjadi Kesalahan Server')
            ->assertSee('SmartLabs')
            ->assertDontSee('KODE-RAHASIA-INTERNAL')
            ->assertDontSee('RuntimeException')
            ->assertDontSee('vendor/laravel');
    }

    public function test_500_json_response_does_not_leak_exception_details(): void
    {
        Route::get('/uji-error-internal-json', function () {
            throw new RuntimeException('KODE-RAHASIA-INTERNAL');
        });

        $this->getJson('/uji-error-internal-json')
            ->assertStatus(500)
            ->assertJson(['message' => 'Terjadi kesalahan server. Silakan coba lagi.'])
            ->assertDontSee('KODE-RAHASIA-INTERNAL');
    }
}
