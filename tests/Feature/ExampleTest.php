<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_landing_shows_app_screens_without_a_placeholder_download(): void
    {
        config(['services.apk.download_url' => null]);
        $response = $this->get('/');

        $response->assertOk()->assertViewIs('landing_page')
            ->assertSee('Ajukan Bantuan')->assertSee('Berdonasi')->assertDontSee('Lacak Kiriman')
            ->assertDontSee('Menunggu kiriman?')
            ->assertSee('Tautan unduhan belum tersedia')->assertDontSee('qrcode.min.js')
            ->assertSee('Unduh aplikasi')->assertDontSee('Lihat cara kerja')
            ->assertSeeInOrder(['Dana makan dan obat', '3 kali', 'Rp30.000', 'Sembako', '2 kali', 'Rp100.000'])
            ->assertSee('disabled', false);
        foreach (['01-welcome', '04-beranda', '05-bantuan', '08-donatur', '13-lacak', '15-donasi'] as $screen) {
            $response->assertSee("images/apk/$screen.png");
            $this->assertFileExists(public_path("images/apk/$screen.png"));
        }
    }

    public function test_landing_uses_the_configured_download_link(): void
    {
        config(['services.apk.download_url' => 'https://example.test/app.apk']);
        $this->get('/')->assertOk()->assertSee('https://example.test/app.apk')
            ->assertDontSee('Tautan unduhan belum tersedia');
    }

    public function test_landing_reads_current_quota_without_showing_account_data(): void
    {
        config(['database.default' => 'quota_test', 'database.connections.quota_test' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
        ]]);
        $this->assertSame(':memory:', \Illuminate\Support\Facades\DB::connection()->getDatabaseName());
        \Illuminate\Support\Facades\Schema::create('assistance_policy', function ($table) {
            $table->id();
            $table->integer('monthly_request_limit');
            $table->integer('max_request_cost');
        });
        \App\Models\AssistancePolicy::query()->insert(['id' => 1, 'monthly_request_limit' => 4, 'max_request_cost' => 45000]);
        $this->get('/')->assertOk()->assertSeeInOrder(['4 kali', 'Rp45.000', 'Sembako', '2 kali', 'Rp100.000']);
    }
}
