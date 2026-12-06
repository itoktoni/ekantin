<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Ekantin\SeedEkantin;

uses(RefreshDatabase::class, SeedEkantin::class);

test('profil vendor menampilkan info gerai read-only dan menyembunyikan menu gerai', function () {
    [$kartu, $gerai, $produk] = $this->seedEkantinDasar();
    $gerai->update([
        'gerai_bank' => 'BCA',
        'gerai_no_rekening' => '1234567890',
        'gerai_nama_rekening' => 'Gerai Tes',
    ]);
    $vendor = User::where('email', 'vendor@sekolah.id')->firstOrFail();

    $this->actingAs($vendor)
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertSee('Informasi Gerai Saya', false)
        ->assertSee('Gerai Tes', false)
        ->assertSee('1234567890', false)
        ->assertSee('BCA', false)
        // menu Gerai disembunyikan, menu Pesanan Gerai tetap ada
        ->assertDontSee('href="'.route('gerai.getTable').'"', false)
        ->assertSee('href="'.route('gerai.getPesanan').'"', false);
});

test('profil non-vendor tidak menampilkan kartu info gerai tetapi menu gerai tetap ada', function () {
    [$kartu, $gerai, $produk] = $this->seedEkantinDasar();
    $admin = User::create(['name' => 'Admin', 'email' => 'admin@sekolah.id', 'password' => 'secret123', 'role' => 'super_admin']);

    $this->actingAs($admin)
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertDontSee('Informasi Gerai Saya', false)
        ->assertSee('href="'.route('gerai.getTable').'"', false);
});
