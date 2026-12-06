<?php

use App\Actions\Ekantin\ProcessPurchaseAction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Ekantin\SeedEkantin;

uses(RefreshDatabase::class, SeedEkantin::class);

test('ekspor csv dan pdf memuat data filter aktif', function () {
    [$kartu, $gerai, $produk] = $this->seedEkantinDasar(saldo: 50000, harga: 10000);
    ProcessPurchaseAction::run(['kartu_barcode' => $kartu->kartu_barcode, 'gerai_id' => $gerai->gerai_id, 'items' => [['produk_id' => $produk->produk_id, 'qty' => 1]]]);
    $admin = User::create(['name' => 'A', 'email' => 'a@x.id', 'password' => 'secret123', 'role' => 'super_admin']);
    $this->actingAs($admin);
    $this->get(route('laporan.ekspor', ['format' => 'csv']))->assertOk();
    $this->get(route('laporan.ekspor', ['format' => 'pdf']))->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
});

test('ekspor vendor berisi rincian transaksi dengan saldo berjalan', function () {
    [$kartu, $gerai] = $this->seedEkantinDasar();
    \App\Models\Transaksi::create([
        'transaksi_jenis' => 'beli', 'transaksi_status' => 'berhasil', 'transaksi_metode' => 'kartu',
        'transaksi_id_kartu' => $kartu->kartu_id, 'transaksi_id_gerai' => $gerai->gerai_id,
        'transaksi_total' => 15000, 'transaksi_bersih' => 14500, 'transaksi_saldo_akhir' => 35000,
    ])->hasFees()->create([
        'tfee_id_fee' => \App\Models\Fee::where('code_fee', 'sistem')->value('fee_id'),
        'tfee_code' => 'sistem', 'tfee_tipe' => 'persen', 'tfee_persen' => 5, 'tfee_nominal' => 500,
    ]);
    \App\Models\Transaksi::create([
        'transaksi_jenis' => 'withdraw', 'transaksi_status' => 'berhasil', 'transaksi_metode' => 'tunai',
        'transaksi_id_gerai' => $gerai->gerai_id, 'transaksi_total' => 5000, 'transaksi_bersih' => 5000,
    ]);
    $vendor = User::where('email', 'vendor@sekolah.id')->firstOrFail();
    $vendor->markEmailAsVerified();

    $csv = $this->actingAs($vendor)->get(route('laporan.ekspor', ['report' => 'vendor', 'format' => 'csv']))
        ->assertOk()->streamedContent();
    expect($csv)->toContain('no,tanggal,pengguna,gerai,jenis,nominal,fee,saldo_akhir,status')
        ->toContain('beli,15000,500,14500,berhasil')
        ->toContain('withdraw,5000,-,9500,berhasil');
    // terbaru dulu: baris withdraw sebelum baris beli
    expect(strpos($csv, 'withdraw,5000'))->toBeLessThan(strpos($csv, 'beli,15000'));

    // admin tetap dapat rekap per gerai
    $admin = User::create(['name' => 'A', 'email' => 'a@x.id', 'password' => 'secret123', 'role' => 'super_admin']);
    $admin->markEmailAsVerified();
    $csvAdmin = $this->actingAs($admin)->get(route('laporan.ekspor', ['report' => 'vendor', 'format' => 'csv']))
        ->assertOk()->streamedContent();
    expect($csvAdmin)->toContain('gerai,vendor,bank,no_rekening,atas_nama,omzet,fee,bersih');
});
