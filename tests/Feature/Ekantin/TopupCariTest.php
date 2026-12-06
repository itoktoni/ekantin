<?php

use App\Models\Kartu;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('cari kartu topup web ketemu via barcode di luar opsi dropdown dan via NIS', function () {
    $siswa = User::create(['name' => 'Siswa', 'email' => 'siswa@sekolah.id', 'password' => 'secret123', 'role' => 'pengguna']);
    $siswa->markEmailAsVerified();
    $lain = User::create(['name' => 'Lain', 'email' => 'lain@sekolah.id', 'password' => 'secret123', 'role' => 'pengguna']);
    Kartu::create(['kartu_barcode' => 'SW-OTHER', 'kartu_id_user' => $lain->id, 'kartu_nis' => 'NIS999', 'kartu_saldo' => 10000, 'kartu_status' => 'aktif']);

    // barcode milik pengguna lain tetap ketemu saat diketik langsung
    $this->actingAs($siswa)->get(route('topup.web', ['kartu_barcode' => 'SW-OTHER']))
        ->assertOk()
        ->assertSee('Top Up via QRIS', false)
        ->assertSee('Lain', false);

    // NIS yang tercetak di kartu fisik juga ketemu
    $this->actingAs($siswa)->get(route('topup.web', ['kartu_barcode' => 'NIS999']))
        ->assertOk()
        ->assertSee('Top Up via QRIS', false)
        ->assertSee('Lain', false);

    // kode ngawur tetap tidak ketemu
    $this->actingAs($siswa)->get(route('topup.web', ['kartu_barcode' => 'TIDAK-ADA']))
        ->assertOk()
        ->assertDontSee('Top Up via QRIS', false);

    // huruf kecil + spasi hasil copy-paste tetap ketemu
    $this->actingAs($siswa)->get(route('topup.web', ['kartu_barcode' => '  sw-other  ']))
        ->assertOk()
        ->assertSee('Top Up via QRIS', false);
});
