<?php

use App\Models\Peminjaman;
use App\Models\Pengembalian;
use App\Models\User;

function createPeminjamanFor(User $peminjam, ?User $penyetuju = null): Peminjaman
{
    return Peminjaman::create([
        'peminjam_id' => $peminjam->id,
        'disetujui_oleh' => $penyetuju?->id,
        'tanggal_pinjam' => now()->toDateString(),
        'tanggal_rencana_kembali' => now()->addDay()->toDateString(),
        'status' => 'Menunggu',
    ]);
}

function createPengembalianFor(
    Peminjaman $peminjaman,
    ?User $pengguna = null,
    ?User $petugas = null
): Pengembalian {
    return Pengembalian::create([
        'peminjaman_id' => $peminjaman->id,
        'user_id' => $pengguna?->id,
        'petugas_id' => $petugas?->id,
        'tanggal_pengembalian' => now()->toDateString(),
        'status' => 'Menunggu',
    ]);
}

test('halaman profil user dapat dibuka', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->get(route('user.profile.edit'));

    $response
        ->assertOk()
        ->assertSee('Informasi Dasar')
        ->assertSee('Informasi Identitas')
        ->assertSee('Konfirmasi Hapus Akun');
});

test('halaman profil admin dan petugas dapat dibuka', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $petugas = User::factory()->create(['role' => 'petugas']);

    $this->actingAs($admin)
        ->get(route('admin.profile.edit'))
        ->assertOk();

    $this->actingAs($petugas)
        ->get(route('petugas.profile.edit'))
        ->assertOk();
});

test('informasi dasar user dapat diperbarui dan kembali ke halaman profil user', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->patch(route('user.profile.update'), [
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('user.profile.edit'));

    $user->refresh();

    $this->assertSame('Test User', $user->name);
    $this->assertSame('test@example.com', $user->email);
    $this->assertNull($user->email_verified_at);
});

test('pembaruan profil admin dan petugas kembali ke route profil sesuai role', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $petugas = User::factory()->create(['role' => 'petugas']);

    $this->actingAs($admin)
        ->patch(route('admin.profile.update'), [
            'name' => 'Admin Diperbarui',
            'email' => $admin->email,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.profile.edit'));

    $this->actingAs($petugas)
        ->patch(route('petugas.profile.update'), [
            'name' => 'Petugas Diperbarui',
            'email' => $petugas->email,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('petugas.profile.edit'));
});

test('status verifikasi email tidak berubah jika alamat email tetap sama', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->patch(route('user.profile.update'), [
            'name' => 'Test User',
            'email' => $user->email,
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('user.profile.edit'));

    $this->assertNotNull($user->refresh()->email_verified_at);
});

test('validasi gagal tetap menampilkan error pada form profil', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from(route('user.profile.edit'))
        ->patch(route('user.profile.update'), [
            'name' => '',
            'email' => 'bukan-email',
        ]);

    $response
        ->assertSessionHasErrors(['name', 'email'])
        ->assertRedirect(route('user.profile.edit'));

    $this->assertSame($user->name, $user->fresh()->name);
});

test('popup hapus akun menampilkan jumlah nol untuk user tanpa transaksi', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->get(route('user.profile.edit'));

    $response
        ->assertOk()
        ->assertViewHas('peminjamanCount', 0)
        ->assertViewHas('pengembalianCount', 0)
        ->assertViewHas('totalTransactionCount', 0)
        ->assertSee('Konfirmasi Hapus Akun')
        ->assertSee('Total transaksi peminjaman')
        ->assertSee('Total transaksi pengembalian')
        ->assertSee('Total keseluruhan transaksi');
});

test('popup hapus akun menampilkan jumlah peminjaman yang benar', function () {
    $user = User::factory()->create();

    createPeminjamanFor($user);
    createPeminjamanFor($user);

    $response = $this
        ->actingAs($user)
        ->get(route('user.profile.edit'));

    $response
        ->assertOk()
        ->assertViewHas('peminjamanCount', 2)
        ->assertViewHas('pengembalianCount', 0)
        ->assertViewHas('totalTransactionCount', 2);
});

test('popup menghitung pengembalian user dan pengembalian buatan admin tanpa duplikasi', function () {
    $user = User::factory()->create();

    $peminjamanUser = createPeminjamanFor($user);
    $peminjamanAdmin = createPeminjamanFor($user);

    // Pengembalian yang diajukan sendiri oleh user (user_id terisi).
    createPengembalianFor($peminjamanUser, $user);

    // Pengembalian yang dibuat admin: user_id kosong, tetapi terhubung
    // ke peminjaman milik user melalui peminjaman_id.
    createPengembalianFor($peminjamanAdmin);

    $response = $this
        ->actingAs($user)
        ->get(route('user.profile.edit'));

    $response
        ->assertOk()
        ->assertViewHas('peminjamanCount', 2)
        ->assertViewHas('pengembalianCount', 2)
        ->assertViewHas('totalTransactionCount', 4);
});

test('transaksi milik user lain tidak ikut dihitung pada popup', function () {
    $user = User::factory()->create();
    $userLain = User::factory()->create();

    $peminjamanLain = createPeminjamanFor($userLain);
    createPengembalianFor($peminjamanLain, $userLain);

    $response = $this
        ->actingAs($user)
        ->get(route('user.profile.edit'));

    $response
        ->assertOk()
        ->assertViewHas('peminjamanCount', 0)
        ->assertViewHas('pengembalianCount', 0)
        ->assertViewHas('totalTransactionCount', 0);
});

test('user dengan riwayat transaksi dapat menghapus akun dan riwayat tetap tersimpan', function () {
    $user = User::factory()->create();
    $peminjaman = createPeminjamanFor($user);
    $pengembalian = createPengembalianFor($peminjaman, $user);

    $response = $this
        ->actingAs($user)
        ->delete(route('user.profile.destroy'), [
            'password' => 'password',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('login'))
        ->assertSessionHas('status');

    $this->assertGuest();
    $this->assertSoftDeleted('users', ['id' => $user->id]);
    $this->assertNotNull(User::withTrashed()->find($user->id));

    // Riwayat tidak boleh ikut terhapus.
    $this->assertDatabaseHas('peminjamans', [
        'id' => $peminjaman->id,
        'peminjam_id' => $user->id,
    ]);
    $this->assertDatabaseHas('pengembalians', [
        'id' => $pengembalian->id,
        'user_id' => $user->id,
    ]);
});

test('user tanpa transaksi dapat menghapus akun', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->delete(route('user.profile.destroy'), [
            'password' => 'password',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('login'))
        ->assertSessionHas('status');

    $this->assertGuest();
    $this->assertSoftDeleted('users', ['id' => $user->id]);
});

test('password yang benar wajib diberikan untuk menghapus akun', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from(route('user.profile.edit'))
        ->delete(route('user.profile.destroy'), [
            'password' => 'wrong-password',
        ]);

    $response
        ->assertSessionHasErrorsIn('userDeletion', 'password')
        ->assertRedirect(route('user.profile.edit'));

    $this->assertAuthenticatedAs($user);
    $this->assertNotSoftDeleted('users', ['id' => $user->id]);
});

test('membatalkan popup tidak menghapus akun', function () {
    $user = User::factory()->create();
    createPeminjamanFor($user);

    $this
        ->actingAs($user)
        ->get(route('user.profile.edit'))
        ->assertOk();

    $this->assertAuthenticatedAs($user);
    $this->assertNotSoftDeleted('users', ['id' => $user->id]);
    $this->assertNotNull($user->fresh());
});

test('user yang sudah dihapus tidak dapat login kembali', function () {
    $user = User::factory()->create([
        'email' => 'hapus-akun@example.com',
    ]);

    createPeminjamanFor($user);

    $this
        ->actingAs($user)
        ->delete(route('user.profile.destroy'), [
            'password' => 'password',
        ])
        ->assertRedirect(route('login'));

    $this->post(route('login'), [
        'email' => 'hapus-akun@example.com',
        'password' => 'password',
    ])->assertSessionHasErrors();

    $this->assertGuest();
});

test('user hanya dapat menghapus akun miliknya sendiri', function () {
    $user = User::factory()->create();
    $userLain = User::factory()->create();

    $this
        ->actingAs($user)
        ->delete(route('user.profile.destroy'), [
            'password' => 'password',
            'id' => $userLain->id,
        ])
        ->assertRedirect(route('login'));

    $this->assertSoftDeleted('users', ['id' => $user->id]);
    $this->assertNotSoftDeleted('users', ['id' => $userLain->id]);
    $this->assertNotNull($userLain->fresh());
});

test('admin tetap dapat melihat riwayat transaksi user yang sudah dihapus', function () {
    $user = User::factory()->create();
    $peminjaman = createPeminjamanFor($user);
    $pengembalian = createPengembalianFor($peminjaman, $user);

    $this
        ->actingAs($user)
        ->delete(route('user.profile.destroy'), [
            'password' => 'password',
        ])
        ->assertRedirect(route('login'));

    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->get(route('admin.peminjamans.index'))
        ->assertOk()
        ->assertSee($user->name);

    $this->actingAs($admin)
        ->get(route('admin.pengembalians.index'))
        ->assertOk()
        ->assertSee($user->name);

    // Relasi historis tetap menampilkan identitas peminjam.
    $this->assertSame($user->name, Peminjaman::find($peminjaman->id)->peminjam->name);
    $this->assertSame($user->name, Pengembalian::find($pengembalian->id)->peminjaman->peminjam->name);
});

test('petugas dengan riwayat persetujuan peminjaman tidak dapat dihapus', function () {
    $petugas = User::factory()->create(['role' => 'petugas']);
    $peminjam = User::factory()->create();
    $peminjaman = createPeminjamanFor($peminjam, $petugas);

    $response = $this
        ->actingAs($petugas)
        ->delete(route('petugas.profile.destroy'), [
            'password' => 'password',
        ]);

    $response
        ->assertRedirect(route('petugas.profile.edit'))
        ->assertSessionHas('error');

    $this->assertAuthenticatedAs($petugas);
    $this->assertNotNull($petugas->fresh());
    $this->assertDatabaseHas('peminjamans', ['id' => $peminjaman->id]);
});

test('petugas tanpa riwayat transaksi tetap dapat menghapus akun seperti sebelumnya', function () {
    $petugas = User::factory()->create(['role' => 'petugas']);

    $this
        ->actingAs($petugas)
        ->delete(route('petugas.profile.destroy'), [
            'password' => 'password',
        ])
        ->assertRedirect('/');

    $this->assertGuest();
    $this->assertDatabaseMissing('users', ['id' => $petugas->id]);
});

test('admin tetap dapat menghapus pengguna tanpa relasi secara permanen', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $user = User::factory()->create();

    $this
        ->actingAs($admin)
        ->delete(route('admin.users.destroy', $user))
        ->assertRedirect(route('admin.users.index'))
        ->assertSessionHas('success');

    $this->assertDatabaseMissing('users', ['id' => $user->id]);
});

test('hapus paksa admin tetap menghapus pengguna beserta riwayat secara permanen', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $user = User::factory()->create();
    $peminjaman = createPeminjamanFor($user);
    $pengembalian = createPengembalianFor($peminjaman, $user);

    $this
        ->actingAs($admin)
        ->delete(route('admin.users.force-destroy', $user))
        ->assertRedirect(route('admin.users.index'))
        ->assertSessionHas('success');

    $this->assertDatabaseMissing('users', ['id' => $user->id]);
    $this->assertDatabaseMissing('peminjamans', ['id' => $peminjaman->id]);
    $this->assertDatabaseMissing('pengembalians', ['id' => $pengembalian->id]);
});
