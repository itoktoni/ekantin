<?php

use App\Actions\Ekantin\ProcessPurchaseAction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Ekantin\SeedEkantin;

uses(RefreshDatabase::class, SeedEkantin::class);

test('struk reprint gerai tidak menampilkan fee', function () {
    [$kartu, $gerai, $produk] = $this->seedEkantinDasar();
    $hasil = ProcessPurchaseAction::run([
        'kartu_barcode' => $kartu->kartu_barcode,
        'items' => [['produk_id' => $produk->produk_id, 'qty' => 2]],
        'idempotency' => 'STRUK-1',
    ]);
    expect($hasil['status'])->toBeTrue();
    $trx = $hasil['data'];
    expect($trx->feeTotal())->toBeGreaterThan(0);

    $vendor = User::where('email', 'vendor@sekolah.id')->firstOrFail();
    $vendor->markEmailAsVerified();

    $this->actingAs($vendor)
        ->get(route('gerai.getPesananCetak', ['id' => $trx->transaksi_id]))
        ->assertOk()
        ->assertDontSee('Total fee', false)
        ->assertDontSee('POTONG SALDO', false)
        ->assertDontSee('r-fee', false)
        ->assertSee('Subtotal gerai ini', false);
});
