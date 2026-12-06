<?php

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
