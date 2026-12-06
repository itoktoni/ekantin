<?php

use App\Models\Gerai;
use App\Models\Label;
use App\Models\Produk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('vendor tidak melihat kolom dan field label yang dilarang di produk', function () {
    $vendor = User::create(['name' => 'Vendor', 'email' => 'vendor@sekolah.id', 'password' => 'secret123', 'role' => 'vendor']);
    $admin = User::create(['name' => 'Admin', 'email' => 'admin@sekolah.id', 'password' => 'secret123', 'role' => 'super_admin']);
    $gerai = Gerai::create(['gerai_nama' => 'Kantin A', 'gerai_id_vendor' => $vendor->id, 'gerai_status' => 'buka']);
    Label::create(['label_nama' => 'Kacang', 'label_keterangan' => 'Mengandung kacang']);
    $produk = Produk::create(['produk_id_gerai' => $gerai->gerai_id, 'produk_nama' => 'Roti', 'produk_harga' => 5000, 'produk_label' => 'Kacang', 'produk_status' => 'tersedia']);

    // form: vendor tidak melihat field "Yang Dilarang", admin melihat
    $this->actingAs($vendor)
        ->get(route('produk.getUpdate', ['id' => $produk->produk_id]))
        ->assertOk()
        ->assertDontSee('Yang Dilarang', false)
        ->assertDontSee('Kelola Label Kesehatan', false);

    $this->actingAs($admin)
        ->get(route('produk.getUpdate', ['id' => $produk->produk_id]))
        ->assertOk()
        ->assertSee('Yang Dilarang', false);

    // tabel: vendor tidak melihat nilai label, admin melihat
    $this->actingAs($vendor)
        ->get(route('produk.getTable'))
        ->assertOk()
        ->assertDontSee('Kacang', false);

    $this->actingAs($admin)
        ->get(route('produk.getTable'))
        ->assertOk()
        ->assertSee('Kacang', false);

    // backend: vendor tidak bisa mengubah label via POST langsung (nilai lama dipertahankan)
    $this->actingAs($vendor)
        ->post(route('produk.postUpdate', ['id' => $produk->produk_id]), [
            'produk_id_gerai' => $gerai->gerai_id,
            'produk_nama' => 'Roti',
            'produk_harga' => 5000,
            'produk_label' => null,
            'produk_status' => 'tersedia',
        ])
        ->assertRedirect();

    expect($produk->fresh()->produk_label)->toBe('Kacang');

    // master label terkunci untuk vendor
    $this->actingAs($vendor)->get(route('label.getTable'))->assertForbidden();
    $this->actingAs($admin)->get(route('label.getTable'))->assertOk();
});
