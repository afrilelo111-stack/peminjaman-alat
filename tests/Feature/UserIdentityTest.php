<?php

use App\Models\ActivityLog;
use App\Models\Alat;
use App\Models\Kategori;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Membuat data alat minimal untuk pengujian alur detail dan peminjaman.
 */
function createIdentityTestAlat(): Alat
{
    $kategori = Kategori::create([
        'nama_kategori' => 'Kategori Uji',
        'deskripsi' => 'Kategori untuk pengujian identitas.',
    ]);

    return Alat::create([
        'kategori_id' => $kategori->id,
        'nama_alat' => 'Alat Uji',
        'deskripsi' => 'Alat untuk pengujian identitas.',
        'kode_alat' => 'ALT-UJI-001',
        'stok' => 5,
        'kondisi' => 'Baik',
    ]);
}

test('user tetap diarahkan ke katalog alat setelah login', function () {
    $user = User::factory()->create();

    $response = $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $response->assertRedirect(route('user.alats.index'));
    $this->assertAuthenticatedAs($user);
});

test('akun lama tanpa identitas tetap dapat login dan melihat katalog', function () {
    $user = User::factory()->create([
        'nama_lengkap' => null,
        'nomor_hp' => null,
        'alamat' => null,
        'nisn' => null,
    ]);

    $this->actingAs($user)
        ->get(route('user.alats.index'))
        ->assertOk();
});

test('user tanpa identitas tidak dapat membuka detail alat dan diarahkan ke form identitas', function () {
    $user = User::factory()->create();
    $alat = createIdentityTestAlat();

    $response = $this->actingAs($user)->get(route('user.alats.show', $alat));

    $response->assertRedirect(route('user.identity.edit'));
    $response->assertSessionHas('warning');
    expect(session('url.intended'))->toBe(route('user.alats.show', $alat));
});

test('user tanpa identitas tidak dapat mengakses form maupun menyimpan peminjaman', function () {
    $user = User::factory()->create();
    $alat = createIdentityTestAlat();

    $this->actingAs($user)
        ->get(route('user.peminjamans.index', $alat))
        ->assertRedirect(route('user.identity.edit'));

    $this->actingAs($user)
        ->post(route('user.peminjamans.store', $alat), [
            'jumlah' => 1,
            'tanggal_pinjam' => now()->toDateString(),
            'tanggal_rencana_kembali' => now()->addDay()->toDateString(),
        ])
        ->assertRedirect(route('user.identity.edit'));
});

test('request json tanpa identitas ditolak dengan status 403', function () {
    $user = User::factory()->create();
    $alat = createIdentityTestAlat();

    $this->actingAs($user)
        ->getJson(route('user.alats.show', $alat))
        ->assertForbidden()
        ->assertJson([
            'status' => 'error',
        ]);
});

test('user dapat membuka form lengkapi identitas', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('user.identity.edit'))
        ->assertOk()
        ->assertSee('Nama Lengkap')
        ->assertSee('Nomor HP Aktif')
        ->assertSee('Alamat Rumah')
        ->assertSee('NISN')
        ->assertSee('Titik Lokasi Rumah')
        ->assertSee('Gunakan Lokasi Saat Ini')
        ->assertDontSee('unpkg.com/leaflet', false);
});

test('seluruh field identitas wajib diisi dengan format yang valid', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->put(route('user.identity.update'), [
            'nama_lengkap' => '   ',
            'nomor_hp' => '12345',
            'alamat' => '',
            'nisn' => '123',
        ])
        ->assertSessionHasErrors(['nama_lengkap', 'nomor_hp', 'alamat', 'nisn']);

    $this->actingAs($user)
        ->put(route('user.identity.update'), [
            'nama_lengkap' => 'Budi Santoso',
            'nomor_hp' => '081234567890',
            'alamat' => 'Jl. Contoh No. 1',
            'nisn' => '12345678901',
        ])
        ->assertSessionHasErrors(['nisn']);

    $this->actingAs($user)
        ->put(route('user.identity.update'), [
            'nama_lengkap' => 'Budi Santoso',
            'nomor_hp' => '081234567890',
            'alamat' => 'Jl. Contoh No. 1',
            'nisn' => '12345678ab',
        ])
        ->assertSessionHasErrors(['nisn']);
});

test('nisn harus unik dan tidak boleh digunakan akun lain', function () {
    $user = User::factory()->create();
    User::factory()->withIdentity('0123456789')->create();

    $this->actingAs($user)
        ->put(route('user.identity.update'), [
            'nama_lengkap' => 'Budi Santoso',
            'nomor_hp' => '081234567890',
            'alamat' => 'Jl. Contoh No. 1',
            'nisn' => '0123456789',
        ])
        ->assertSessionHasErrors(['nisn']);
});

test('pengajuan identitas disimpan sebagai pending dan pengguna dikembalikan ke form identitas', function () {
    $user = User::factory()->create();
    $alat = createIdentityTestAlat();

    // Simulasikan tujuan yang disimpan middleware saat detail alat dibuka.
    $this->withSession(['url.intended' => route('user.alats.show', $alat)]);

    $response = $this->actingAs($user)->put(route('user.identity.update'), [
        'nama_lengkap' => 'Budi Santoso',
        'nomor_hp' => '+6281234567890',
        'alamat' => 'Jl. Contoh No. 1, Bandung',
        'nisn' => '0123456789',
    ]);

    $response->assertRedirect(route('user.identity.edit'));
    $response->assertSessionHas('success');

    $user->refresh();

    // Identitas belum diterapkan ke akun sampai disetujui petugas.
    expect($user->nama_lengkap)->toBeNull()
        ->and($user->nomor_hp)->toBeNull()
        ->and($user->alamat)->toBeNull()
        ->and($user->nisn)->toBeNull()
        ->and($user->hasCompletedIdentity())->toBeFalse();

    $this->assertDatabaseHas('identity_submissions', [
        'user_id' => $user->id,
        'nama_lengkap' => 'Budi Santoso',
        'nomor_hp' => '+6281234567890',
        'alamat' => 'Jl. Contoh No. 1, Bandung',
        'nisn' => '0123456789',
        'status' => 'Menunggu',
    ]);

    // Sebelum disetujui, detail alat dan form peminjaman tetap terblokir.
    $this->actingAs($user)
        ->get(route('user.alats.show', $alat))
        ->assertRedirect(route('user.identity.edit'));

    $this->actingAs($user)
        ->get(route('user.peminjamans.index', $alat))
        ->assertRedirect(route('user.identity.edit'));
});

test('pengajuan identitas tanpa tujuan sebelumnya tetap dikembalikan ke form identitas', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->put(route('user.identity.update'), [
        'nama_lengkap' => 'Siti Aminah',
        'nomor_hp' => '081298765432',
        'alamat' => 'Jl. Melati No. 2',
        'nisn' => '0012345678',
    ]);

    $response->assertRedirect(route('user.identity.edit'));
    $response->assertSessionHas('success');
    expect($user->fresh()->nisn)->toBeNull();

    $this->assertDatabaseHas('identity_submissions', [
        'user_id' => $user->id,
        'nisn' => '0012345678',
        'status' => 'Menunggu',
    ]);
});

test('user tidak dapat mengubah identitas pengguna lain melalui manipulasi id', function () {
    $user = User::factory()->create();
    $other = User::factory()->withIdentity('1111111111')->create([
        'nama_lengkap' => 'Nama Pengguna Lain',
    ]);

    $this->actingAs($user)->put(route('user.identity.update'), [
        'user_id' => $other->id,
        'nama_lengkap' => 'Nama Milik Sendiri',
        'nomor_hp' => '081234567890',
        'alamat' => 'Alamat sendiri',
        'nisn' => '2222222222',
    ])->assertRedirect(route('user.identity.edit'));

    // Pengajuan selalu tercatat atas akun yang sedang login, bukan user_id dari klien.
    $this->assertDatabaseHas('identity_submissions', [
        'user_id' => $user->id,
        'nama_lengkap' => 'Nama Milik Sendiri',
        'status' => 'Menunggu',
    ]);
    $this->assertDatabaseMissing('identity_submissions', [
        'user_id' => $other->id,
    ]);

    expect($user->fresh()->nama_lengkap)->toBeNull()
        ->and($other->fresh()->nama_lengkap)->toBe('Nama Pengguna Lain')
        ->and($other->fresh()->nisn)->toBe('1111111111');
});

test('admin dapat melihat dan mengedit data identitas pengguna', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $user = User::factory()->withIdentity('0123456789')->create([
        'nama_lengkap' => 'Nama Awal',
        'nomor_hp' => '081200000000',
        'alamat' => 'Alamat Awal',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.users.index'))
        ->assertOk()
        ->assertSee('Data Identitas')
        ->assertSee('0123456789')
        ->assertSee('Identitas Lengkap');

    $this->actingAs($admin)
        ->get(route('admin.users.edit', $user))
        ->assertOk()
        ->assertSee('Data Identitas Pengguna')
        ->assertSee('0123456789')
        ->assertSee('Titik Lokasi Rumah')
        ->assertSee('Gunakan Lokasi Saat Ini');

    $response = $this->actingAs($admin)->put(route('admin.users.update', $user), [
        'name' => $user->name,
        'email' => $user->email,
        'password' => '',
        'password_confirmation' => '',
        'role' => 'user',
        'nama_lengkap' => 'Nama Diperbarui',
        'nomor_hp' => '+6281298765432',
        'alamat' => 'Alamat Diperbarui',
        'nisn' => '0987654321',
    ]);

    $response->assertRedirect(route('admin.users.index'));

    $user->refresh();

    expect($user->nama_lengkap)->toBe('Nama Diperbarui')
        ->and($user->nomor_hp)->toBe('+6281298765432')
        ->and($user->alamat)->toBe('Alamat Diperbarui')
        ->and($user->nisn)->toBe('0987654321');
});

test('admin tidak dapat menyimpan identitas tidak lengkap untuk role user', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $user = User::factory()->withIdentity('0123456789')->create();

    $this->actingAs($admin)
        ->put(route('admin.users.update', $user), [
            'name' => $user->name,
            'email' => $user->email,
            'role' => 'user',
            'nama_lengkap' => '',
            'nomor_hp' => '',
            'alamat' => '',
            'nisn' => '',
        ])
        ->assertSessionHasErrors(['nama_lengkap', 'nomor_hp', 'alamat', 'nisn']);

    expect($user->fresh()->nisn)->toBe('0123456789');
});

test('user biasa tidak dapat mengakses endpoint manajemen pengguna', function () {
    $user = User::factory()->create();
    $other = User::factory()->withIdentity()->create();

    $this->actingAs($user)
        ->get(route('admin.users.index'))
        ->assertForbidden();

    $this->actingAs($user)
        ->put(route('admin.users.update', $other), [
            'name' => $other->name,
            'email' => $other->email,
            'role' => 'user',
            'nama_lengkap' => 'Diubah Dari Luar',
            'nomor_hp' => '081234567890',
            'alamat' => 'Alamat luar',
            'nisn' => '3333333333',
        ])
        ->assertForbidden();

    expect($other->fresh()->nama_lengkap)->not->toBe('Diubah Dari Luar');
});

test('admin dapat mencari pengguna berdasarkan nisn pada manajemen pengguna', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $target = User::factory()->withIdentity('0123456789')->create(['name' => 'Target Khusus']);
    User::factory()->create(['name' => 'Orang Lain']);

    $this->actingAs($admin)
        ->get(route('admin.users.index', ['search' => '0123456789']))
        ->assertOk()
        ->assertSee('Target Khusus')
        ->assertDontSee('Orang Lain');
});

test('petugas tidak terkena pembatasan identitas dan tetap dapat mengakses dashboard', function () {    $petugas = User::factory()->create(['role' => 'petugas']);

    $this->actingAs($petugas)
        ->get(route('petugas.dashboard'))
        ->assertOk();

    // Petugas tidak memiliki akses ke route khusus user.
    $this->actingAs($petugas)
        ->get(route('user.identity.edit'))
        ->assertForbidden();
});

test('halaman profil menampilkan informasi identitas milik pengguna', function () {
    $user = User::factory()->withIdentity('0123456789')->create([
        'nama_lengkap' => 'Budi Santoso',
        'nomor_hp' => '081234567890',
        'alamat' => 'Jl. Contoh No. 1, Bandung',
        'latitude' => -6.2,
        'longitude' => 106.8166667,
    ]);

    $this->actingAs($user)
        ->get(route('user.profile.edit'))
        ->assertOk()
        ->assertSee('Informasi Dasar')
        ->assertSee('Informasi Identitas')
        ->assertSee('PEMINJAM')
        ->assertSee('Budi Santoso')
        ->assertSee('081234567890')
        ->assertSee('0123456789')
        ->assertSee('Jl. Contoh No. 1, Bandung')
        ->assertSee('Lintang: -6.2000000', false)
        ->assertSee('Bujur: 106.8166667', false)
        ->assertDontSee('unpkg.com/leaflet', false);
});

test('user dapat mengajukan perubahan identitas dan titik lokasi dari halaman profil', function () {
    $user = User::factory()->withIdentity('0123456789')->create([
        'latitude' => -6.2,
        'longitude' => 106.8166667,
    ]);

    $namaLengkapAwal = $user->nama_lengkap;
    $nomorHpAwal = $user->nomor_hp;
    $alamatAwal = $user->alamat;

    $response = $this->actingAs($user)->put(route('user.identity.update'), [
        'redirect_to' => 'profile',
        'nama_lengkap' => 'Nama Diperbarui',
        'nomor_hp' => '+6281298765432',
        'alamat' => 'Alamat Diperbarui',
        'nisn' => '0987654321',
        'latitude' => '-6.9147440',
        'longitude' => '107.6098100',
    ]);

    $response->assertRedirect(route('user.identity.edit', ['from' => 'profile']));
    $response->assertSessionHas('success');

    $user->refresh();

    // Perubahan identitas belum diterapkan sebelum disetujui petugas.
    expect($user->nama_lengkap)->toBe($namaLengkapAwal)
        ->and($user->nomor_hp)->toBe($nomorHpAwal)
        ->and($user->alamat)->toBe($alamatAwal)
        ->and($user->nisn)->toBe('0123456789')
        ->and($user->latitude)->toEqual(-6.2)
        ->and($user->longitude)->toEqual(106.8166667);

    $this->assertDatabaseHas('identity_submissions', [
        'user_id' => $user->id,
        'nama_lengkap' => 'Nama Diperbarui',
        'nomor_hp' => '+6281298765432',
        'alamat' => 'Alamat Diperbarui',
        'nisn' => '0987654321',
        'status' => 'Menunggu',
    ]);
});

test('koordinat di luar rentang bumi ditolak', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->put(route('user.identity.update'), [
            'nama_lengkap' => 'Budi Santoso',
            'nomor_hp' => '081234567890',
            'alamat' => 'Jl. Contoh No. 1',
            'nisn' => '0123456789',
            'latitude' => '91',
            'longitude' => '181',
        ])
        ->assertSessionHasErrors(['latitude', 'longitude']);

    expect($user->fresh()->latitude)->toBeNull()
        ->and($user->fresh()->longitude)->toBeNull();
});

test('koordinat hanya tersimpan pada akun yang sedang login', function () {
    $user = User::factory()->create();
    $other = User::factory()->withIdentity('1111111111')->create([
        'latitude' => -6.2,
        'longitude' => 106.8166667,
    ]);

    $this->actingAs($user)->put(route('user.identity.update'), [
        'user_id' => $other->id,
        'nama_lengkap' => 'Nama Milik Sendiri',
        'nomor_hp' => '081234567890',
        'alamat' => 'Alamat sendiri',
        'nisn' => '2222222222',
        'latitude' => '-7.2504450',
        'longitude' => '112.7688450',
    ])->assertRedirect(route('user.identity.edit'));

    $user->refresh();
    $other->refresh();

    // Koordinat masuk ke pengajuan milik akun login; akun lain tidak berubah.
    $this->assertDatabaseHas('identity_submissions', [
        'user_id' => $user->id,
        'nama_lengkap' => 'Nama Milik Sendiri',
        'latitude' => -7.2504450,
        'longitude' => 112.7688450,
    ]);

    expect($user->latitude)->toBeNull()
        ->and($user->longitude)->toBeNull()
        ->and($other->latitude)->toEqual(-6.2)
        ->and($other->longitude)->toEqual(106.8166667);
});

test('admin dapat memperbarui titik lokasi pengguna', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $user = User::factory()->withIdentity('0123456789')->create();

    $response = $this->actingAs($admin)->put(route('admin.users.update', $user), [
        'name' => $user->name,
        'email' => $user->email,
        'password' => '',
        'password_confirmation' => '',
        'role' => 'user',
        'nama_lengkap' => $user->nama_lengkap,
        'nomor_hp' => $user->nomor_hp,
        'alamat' => $user->alamat,
        'nisn' => $user->nisn,
        'latitude' => '-6.1753920',
        'longitude' => '106.8271530',
    ]);

    $response->assertRedirect(route('admin.users.index'));

    $user->refresh();

    expect($user->latitude)->toEqual(-6.1753920)
        ->and($user->longitude)->toEqual(106.8271530)
        ->and($user->hasLocation())->toBeTrue();
});

test('endpoint reverse geocoding mengembalikan alamat untuk pengguna login', function () {
    Cache::flush();

    Http::fake([
        '*' => Http::response(['display_name' => 'Jl. Contoh, Bandung, Jawa Barat'], 200),
    ]);

    $user = User::factory()->withIdentity()->create();

    $this->actingAs($user)
        ->getJson(route('location.reverse', ['lat' => -6.2, 'lng' => 106.8]))
        ->assertOk()
        ->assertJson([
            'address' => 'Jl. Contoh, Bandung, Jawa Barat',
        ]);

    Http::assertSent(fn ($request) => str_contains($request->url(), 'nominatim')
        && $request['lat'] == -6.2);
});

test('endpoint reverse geocoding menolak koordinat tidak valid', function () {
    $user = User::factory()->withIdentity()->create();

    $this->actingAs($user)
        ->getJson(route('location.reverse', ['lat' => 100, 'lng' => 200]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['lat', 'lng']);
});

test('petugas tidak dapat mengakses endpoint reverse geocoding', function () {
    $petugas = User::factory()->create(['role' => 'petugas']);

    $this->actingAs($petugas)
        ->getJson(route('location.reverse', ['lat' => -6.2, 'lng' => 106.8]))
        ->assertForbidden();
});

test('log aktivitas identitas tidak memuat data pribadi atau koordinat', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->put(route('user.identity.update'), [
        'nama_lengkap' => 'Budi Santoso',
        'nomor_hp' => '081234567890',
        'alamat' => 'Jl. Rahasia No. 9',
        'nisn' => '0123456789',
        'latitude' => '-6.2000000',
        'longitude' => '106.8000000',
    ])->assertRedirect();

    $log = ActivityLog::query()->latest('id')->firstOrFail();
    $record = $log->activity.' '.$log->description;

    expect($record)->toContain('Ajukan Identitas')
        ->and($record)->not->toContain('081234567890')
        ->and($record)->not->toContain('Jl. Rahasia No. 9')
        ->and($record)->not->toContain('0123456789')
        ->and($record)->not->toContain('-6.2000000')
        ->and($record)->not->toContain('106.8000000');
});
