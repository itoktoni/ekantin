<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('halaman tabel kartu, pos kasir, dan laporan ter-render', function () {
    $admin = User::create(['name' => 'A', 'email' => 'a@x.id', 'password' => 'secret123', 'role' => 'super_admin']);
    $this->actingAs($admin);
    expect($this->get(route('kartu.getTable'))->status())->toBe(200);
    expect($this->get(route('kasir.pos'))->status())->toBe(200);
    expect($this->get(route('laporan.index'))->status())->toBe(200);
    expect($this->get(route('kartu.cetak'))->status())->toBe(200);
});

test('menu pembagian harian disembunyikan untuk semua role', function () {
    // config menu sudah tidak memuat item pembagian
    $routes = collect(config('menu.sidebar'))->flatMap(fn ($s) => $s['items'] ?? [])->pluck('route');
    expect($routes)->not->toContain('pembagian.getTable');

    // sidebar/bottom-nav tidak me-render link pembagian (cek via halaman non-dashboard)
    $admin = User::create(['name' => 'A', 'email' => 'a@x.id', 'password' => 'secret123', 'role' => 'super_admin']);
    $admin->markEmailAsVerified();
    $kasir = User::create(['name' => 'K', 'email' => 'k@x.id', 'password' => 'secret123', 'role' => 'kasir_sekolah']);
    $kasir->markEmailAsVerified();

    $this->actingAs($admin)->get(route('transaksi.getTable'))
        ->assertOk()
        ->assertDontSee('href="'.route('pembagian.getTable').'"', false);
    $this->actingAs($kasir)->get(route('topup.tunai'))
        ->assertOk()
        ->assertDontSee('href="'.route('pembagian.getTable').'"', false);
});
