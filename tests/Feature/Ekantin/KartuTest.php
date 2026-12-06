<?php

use App\Models\Kartu;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('barcode kartu unik dan relasi pengguna terbaca', function () {
    $pengguna = User::create(['name' => 'Budi', 'email' => 'budi@sekolah.id', 'password' => 'secret123', 'role' => 'pengguna']);
    Kartu::create(['kartu_barcode' => 'SW001', 'kartu_id_user' => $pengguna->id, 'kartu_nis' => '123', 'kartu_saldo' => 50000, 'kartu_status' => 'aktif']);
    expect(fn () => Kartu::create(['kartu_barcode' => 'SW001', 'kartu_id_user' => $pengguna->id, 'kartu_nis' => '124']))
        ->toThrow(QueryException::class);
    expect(Kartu::first()->hasUser->name)->toBe('Budi');
});

test('role user tidak boleh buka kartu table (menu + backend)', function () {
    $pengguna = User::create(['name' => 'Budi', 'email' => 'budi@sekolah.id', 'password' => 'secret123', 'role' => 'pengguna']);
    Kartu::create(['kartu_barcode' => 'SW001', 'kartu_id_user' => $pengguna->id, 'kartu_nis' => '123', 'kartu_saldo' => 50000, 'kartu_status' => 'aktif']);
    $user = User::create(['name' => 'Biasa', 'email' => 'biasa@sekolah.id', 'password' => 'secret123', 'role' => 'user']);
    $user->markEmailAsVerified();

    // backend dikunci
    $this->actingAs($user)->get(route('kartu.getTable'))->assertForbidden();

    // menu disembunyikan (cek via dashboard yang memakai layout + sidebar yang sama)
    $this->actingAs($user)->get(route('dashboard'))
        ->assertOk()
        ->assertDontSee('href="'.route('kartu.getTable').'"', false);

    // peran lain tidak terpengaruh: admin bisa buka + lihat menu
    $admin = User::create(['name' => 'A', 'email' => 'a@x.id', 'password' => 'secret123', 'role' => 'super_admin']);
    $admin->markEmailAsVerified();
    $this->actingAs($admin)->get(route('kartu.getTable'))->assertOk();
    $this->actingAs($admin)->get(route('dashboard'))
        ->assertOk()
        ->assertSee('href="'.route('kartu.getTable').'"', false);
});

test('role pengguna (siswa) tidak boleh buka kartu table (menu + backend)', function () {
    $siswa = User::create(['name' => 'Siswa', 'email' => 'siswa@sekolah.id', 'password' => 'secret123', 'role' => 'pengguna']);
    $siswa->markEmailAsVerified();
    Kartu::create(['kartu_barcode' => 'SW002', 'kartu_id_user' => $siswa->id, 'kartu_nis' => '124', 'kartu_saldo' => 10000, 'kartu_status' => 'aktif']);

    // backend dikunci
    $this->actingAs($siswa)->get(route('kartu.getTable'))->assertForbidden();

    // menu sidebar + bottom nav disembunyikan (cek via dashboard yang memakai layout yang sama)
    $this->actingAs($siswa)->get(route('dashboard'))
        ->assertOk()
        ->assertDontSee('href="'.route('kartu.getTable').'"', false);
});
