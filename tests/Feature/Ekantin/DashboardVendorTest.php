<?php

use App\Actions\Ekantin\ProcessPurchaseAction;
use App\Actions\Ekantin\WithdrawAction;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Ekantin\SeedEkantin;

uses(RefreshDatabase::class, SeedEkantin::class);

test('dashboard vendor menampilkan kolom jenis dan status dengan warna berbeda', function () {
    [$kartu, $gerai, $produk] = $this->seedEkantinDasar();
    Transaksi::create([
        'transaksi_jenis' => 'beli', 'transaksi_status' => 'berhasil', 'transaksi_metode' => 'kartu',
        'transaksi_id_kartu' => $kartu->kartu_id, 'transaksi_id_gerai' => $gerai->gerai_id,
        'transaksi_total' => 6000,
        'transaksi_bersih' => 5680, 'transaksi_saldo_akhir' => 44000,
    ]);
    Transaksi::create([
        'transaksi_jenis' => 'withdraw', 'transaksi_status' => 'berhasil', 'transaksi_metode' => 'tunai',
        'transaksi_id_gerai' => $gerai->gerai_id, 'transaksi_total' => 20000,
        'transaksi_bersih' => 20000,
    ]);
    $vendor = User::where('email', 'vendor@sekolah.id')->firstOrFail();
    $vendor->markEmailAsVerified();

    $html = $this->actingAs($vendor)->get(route('dashboard'))->assertOk()->getContent();

    // kolom jenis + status ada
    expect($html)->toContain('>Jenis<')->toContain('>Status<')
        ->toContain('Pembelian')->toContain('Penarikan')->toContain('Berhasil');

    // warna badge dibedakan per jenis: beli=hijau, withdraw=kuning
    $dom = new DOMDocument();
    @$dom->loadHTML($html);
    $xp = new DOMXPath($dom);
    $jenisCell = function (string $label) use ($xp) {
        $nodes = $xp->query('//td[normalize-space()="'.$label.'"]/span');
        return $nodes->length ? $nodes->item(0)->getAttribute('class') : null;
    };
    $beliClass = $jenisCell('Pembelian');
    $withdrawClass = $jenisCell('Penarikan');
    expect($beliClass)->toContain('bg-green-100')
        ->and($withdrawClass)->toContain('bg-amber-100')
        ->and($beliClass)->not->toBe($withdrawClass);

    // pendapatan hari ini = bersih pembelian − penarikan: 5680 − 20000 → Rp0 (max 0)
    expect($html)->toContain('Tarik Rp20.000');
});

test('rincian mutasi saldo cocok dengan saldo tercatat gerai', function () {
    [$kartu, $gerai, $produk] = $this->seedEkantinDasar();
    $beli = ProcessPurchaseAction::run([
        'kartu_barcode' => $kartu->kartu_barcode,
        'items' => [['produk_id' => $produk->produk_id, 'qty' => 2]],
        'idempotency' => 'AUDIT-1',
    ]);
    expect($beli['status'])->toBeTrue(); // bersih 19000, fee 1000
    expect(WithdrawAction::run(['gerai_id' => $gerai->gerai_id, 'nominal' => 5000])['status'])->toBeTrue();
    // koreksi 2000 (saldo dikembalikan seperti postBatal)
    $gerai->increment('gerai_saldo', 2000);
    Transaksi::create([
        'transaksi_jenis' => 'koreksi', 'transaksi_status' => 'berhasil', 'transaksi_metode' => 'tunai',
        'transaksi_id_gerai' => $gerai->gerai_id, 'transaksi_total' => 2000, 'transaksi_bersih' => 2000,
    ]);
    $vendor = User::where('email', 'vendor@sekolah.id')->firstOrFail();
    $vendor->markEmailAsVerified();

    // hitung = 19000 − 5000 + 2000 = 16000 = tercatat
    expect($gerai->fresh()->gerai_saldo)->toBe(16000);
    $html = $this->actingAs($vendor)->get(route('dashboard'))->assertOk()->getContent();
    expect($html)->toContain('Total Pendapatan')
        ->and($html)->toContain('Rincian mutasi')
        ->and($html)->toContain('Rp16.000');
});
