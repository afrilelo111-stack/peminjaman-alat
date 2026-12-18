<?php

use App\Models\Alat;
use App\Models\DetailPeminjaman;
use App\Models\IdentitySubmission;
use App\Models\Kategori;
use App\Models\Peminjaman;
use App\Models\Pengembalian;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

function securityCreateKategori(string $nama = 'Kategori Keamanan'): Kategori
{
    return Kategori::create([
        'nama_kategori' => $nama,
        'deskripsi' => 'Kategori pengujian keamanan.',
    ]);
}

function securityCreateAlat(Kategori $kategori, array $overrides = []): Alat
{
    return Alat::create(array_merge([
        'kategori_id' => $kategori->id,
        'nama_alat' => 'Alat Keamanan '.Str::random(6),
        'deskripsi' => 'Alat untuk pengujian keamanan.',
        'kode_alat' => 'SEC-'.Str::upper(Str::random(10)),
        'stok' => 5,
        'kondisi' => 'Baik',
    ], $overrides));
}

function securityCreatePeminjaman(User $peminjam, array $overrides = []): Peminjaman
{
    return Peminjaman::create(array_merge([
        'peminjam_id' => $peminjam->id,
        'disetujui_oleh' => null,
        'tanggal_pinjam' => now()->toDateString(),
        'tanggal_rencana_kembali' => now()->addDay()->toDateString(),
        'status' => 'Menunggu',
    ], $overrides));
}

function securityCreateSessionRow(int $userId, string $id): void
{
    DB::table('sessions')->insert([
        'id' => $id,
        'user_id' => $userId,
        'ip_address' => '127.0.0.1',
        'user_agent' => 'Pest',
        'payload' => base64_encode('payload'),
        'last_activity' => time(),
    ]);
}

test('permintaan lupa password tidak membocorkan keberadaan email', function () {
    Notification::fake();

    $user = User::factory()->create(['email' => 'terdaftar@example.com']);

    $existing = $this->post('/forgot-password', ['email' => $user->email]);
    $existing->assertRedirect()->assertSessionHasNoErrors();
    $existingStatus = $existing->getSession()->get('status');

    $missing = $this->post('/forgot-password', ['email' => 'tidak-terdaftar@example.com']);
    $missing->assertRedirect()->assertSessionHasNoErrors();
    $missingStatus = $missing->getSession()->get('status');

    expect($existingStatus)->toBe($missingStatus)
        ->and($existingStatus)->not->toContain($user->email);

    Notification::assertSentTo($user, ResetPassword::class);
    Notification::assertCount(1);
});

test('token reset password disimpan sebagai hash dan hanya dapat digunakan sekali', function () {
    Notification::fake();

    $user = User::factory()->create([
        'password' => Hash::make('password-lama'),
        'remember_token' => 'remember-lama',
    ]);

    $this->post('/forgot-password', ['email' => $user->email]);

    $token = null;
    Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use (&$token) {
        $token = $notification->token;

        return true;
    });

    expect($token)->toBeString()->not->toBeEmpty();

    $storedToken = DB::table('password_reset_tokens')
        ->where('email', $user->email)
        ->value('token');

    expect($storedToken)->not->toBe($token)
        ->and(Hash::check($token, $storedToken))->toBeTrue();

    securityCreateSessionRow($user->id, 'reset-user-session-1');
    securityCreateSessionRow($user->id, 'reset-user-session-2');

    $otherUser = User::factory()->create();
    securityCreateSessionRow($otherUser->id, 'reset-other-session');

    $response = $this->post('/reset-password', [
        'token' => $token,
        'email' => $user->email,
        'password' => 'password-baru123',
        'password_confirmation' => 'password-baru123',
    ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('login'));

    $user->refresh();

    expect(Hash::check('password-baru123', $user->password))->toBeTrue()
        ->and($user->remember_token)->not->toBe('remember-lama');

    $this->assertDatabaseMissing('sessions', ['id' => 'reset-user-session-1']);
    $this->assertDatabaseMissing('sessions', ['id' => 'reset-user-session-2']);
    $this->assertDatabaseHas('sessions', ['id' => 'reset-other-session']);
    $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);

    // Token yang sama tidak dapat dipakai ulang.
    $reuse = $this->post('/reset-password', [
        'token' => $token,
        'email' => $user->email,
        'password' => 'password-lain123',
        'password_confirmation' => 'password-lain123',
    ]);

    $reuse->assertSessionHasErrors('email');
    expect(Hash::check('password-baru123', $user->fresh()->password))->toBeTrue();
});

test('token reset password yang kedaluwarsa ditolak', function () {
    Notification::fake();

    $user = User::factory()->create(['password' => Hash::make('password-lama')]);

    $this->post('/forgot-password', ['email' => $user->email]);

    $token = null;
    Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use (&$token) {
        $token = $notification->token;

        return true;
    });

    $this->travel(61)->minutes();

    $response = $this->post('/reset-password', [
        'token' => $token,
        'email' => $user->email,
        'password' => 'password-baru123',
        'password_confirmation' => 'password-baru123',
    ]);

    $response->assertSessionHasErrors('email');
    expect(Hash::check('password-lama', $user->fresh()->password))->toBeTrue();
});

test('token atau email reset yang tidak valid menghasilkan pesan generik yang sama', function () {
    $user = User::factory()->create();

    $existing = $this->post('/reset-password', [
        'token' => str_repeat('a', 64),
        'email' => $user->email,
        'password' => 'password-baru123',
        'password_confirmation' => 'password-baru123',
    ]);

    $unknown = $this->post('/reset-password', [
        'token' => str_repeat('b', 64),
        'email' => 'tidak-ada@example.com',
        'password' => 'password-baru123',
        'password_confirmation' => 'password-baru123',
    ]);

    $existing->assertSessionHasErrors('email');
    $unknown->assertSessionHasErrors('email');

    $existingError = $existing->getSession()->get('errors')->first('email');
    $unknownError = $unknown->getSession()->get('errors')->first('email');

    expect($existingError)->toBe($unknownError)
        ->and($existingError)->toBeString()
        ->and($existingError)->not->toBeEmpty();
});

test('login dikunci setelah lima kali gagal untuk email dan ip yang sama', function () {
    $user = User::factory()->create(['role' => 'user']);

    for ($i = 0; $i < 5; $i++) {
        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password-salah',
        ])->assertSessionHasErrors('email');
    }

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('route autentikasi sensitif dibatasi throttling', function () {
    $expected = [
        ['POST', '/register', 'throttle:6,1'],
        ['POST', '/login', 'throttle:10,1'],
        ['POST', '/forgot-password', 'throttle:6,1'],
        ['POST', '/reset-password', 'throttle:10,1'],
        ['PUT', '/password', 'throttle:6,1'],
        ['POST', '/email/verification-notification', 'throttle:6,1'],
        ['GET', '/verify-email/1/abc', 'throttle:6,1'],
    ];

    foreach ($expected as [$method, $uri, $throttle]) {
        $route = Route::getRoutes()->match(\Illuminate\Http\Request::create($uri, $method));
        expect($route->gatherMiddleware())->toContain($throttle);
    }

    // Endpoint forgot-password juga dibatasi pada level request.
    for ($i = 0; $i < 6; $i++) {
        $this->post('/forgot-password', ['email' => 'bukan-email'])->assertStatus(302);
    }

    $this->post('/forgot-password', ['email' => 'bukan-email'])->assertStatus(429);
});

test('registrasi selalu membuat role user dan membersihkan akun soft-delete yang dipulihkan', function () {
    $old = User::factory()->create([
        'email' => 'pulih@example.com',
        'role' => 'petugas',
        'remember_token' => 'remember-lama',
        'nama_lengkap' => 'Identitas Lama',
        'nomor_hp' => '081200000000',
        'alamat' => 'Alamat Lama',
        'nisn' => '1234567890',
        'latitude' => -6.2,
        'longitude' => 106.8,
    ]);

    $oldId = $old->id;
    $old->delete();

    securityCreateSessionRow($oldId, 'restore-session');

    $response = $this->post('/register', [
        'name' => 'Pengguna Baru',
        'email' => 'pulih@example.com',
        'password' => 'password-baru123',
        'password_confirmation' => 'password-baru123',
        'role' => 'admin',
    ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('user.alats.index'));

    $this->assertAuthenticated();

    $restored = User::withTrashed()->findOrFail($oldId);

    expect($restored->trashed())->toBeFalse()
        ->and($restored->role)->toBe('user')
        ->and($restored->name)->toBe('Pengguna Baru')
        ->and($restored->email)->toBe('pulih@example.com')
        ->and($restored->nama_lengkap)->toBeNull()
        ->and($restored->nomor_hp)->toBeNull()
        ->and($restored->alamat)->toBeNull()
        ->and($restored->nisn)->toBeNull()
        ->and($restored->latitude)->toBeNull()
        ->and($restored->longitude)->toBeNull()
        ->and($restored->remember_token)->not->toBe('remember-lama')
        ->and($restored->email_verified_at)->toBeNull()
        ->and(Hash::check('password-baru123', $restored->password))->toBeTrue();

    $this->assertDatabaseMissing('sessions', ['id' => 'restore-session']);
});

test('registrasi menolak password lemah dan email duplikat', function () {
    $existing = User::factory()->create(['email' => 'duplikat@example.com']);

    $this->post('/register', [
        'name' => 'Duplikat',
        'email' => $existing->email,
        'password' => 'pendek',
        'password_confirmation' => 'pendek',
    ])->assertSessionHasErrors(['email', 'password']);

    $this->assertGuest();
    expect(User::where('email', $existing->email)->count())->toBe(1);
});

test('perubahan password merotasi remember token dan menghapus sesi lain', function () {
    $user = User::factory()->create([
        'password' => Hash::make('password-lama'),
        'remember_token' => 'remember-lama',
    ]);

    securityCreateSessionRow($user->id, 'password-other-session');

    $response = $this
        ->actingAs($user)
        ->from(route('user.profile.edit'))
        ->put('/password', [
            'current_password' => 'password-lama',
            'password' => 'password-baru123',
            'password_confirmation' => 'password-baru123',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('user.profile.edit'));

    $user->refresh();

    expect(Hash::check('password-baru123', $user->password))->toBeTrue()
        ->and($user->remember_token)->not->toBe('remember-lama');

    $this->assertDatabaseMissing('sessions', ['id' => 'password-other-session']);
    $this->assertAuthenticatedAs($user);
});

test('invalidateSessions dapat mengecualikan sesi saat ini', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();

    securityCreateSessionRow($user->id, 'current-session');
    securityCreateSessionRow($user->id, 'other-session');
    securityCreateSessionRow($other->id, 'other-user-session');

    $user->invalidateSessions('current-session');

    $this->assertDatabaseHas('sessions', ['id' => 'current-session']);
    $this->assertDatabaseMissing('sessions', ['id' => 'other-session']);
    $this->assertDatabaseHas('sessions', ['id' => 'other-user-session']);
});

test('logout mengakhiri sesi dan mencabut akses ke halaman terproteksi', function () {
    $user = User::factory()->create(['role' => 'user']);
    $rememberBefore = $user->remember_token;

    $response = $this->actingAs($user)->post('/logout');

    $response->assertRedirect('/');
    $this->assertGuest();

    expect($user->fresh()->remember_token)->not->toBe($rememberBefore);

    $this->get(route('user.profile.edit'))
        ->assertRedirect(route('login'));
});

test('role dan middleware membatasi akses antar halaman sesuai peran', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $petugas = User::factory()->create(['role' => 'petugas']);
    $user = User::factory()->create(['role' => 'user']);
    $other = User::factory()->create(['role' => 'user']);

    $peminjaman = securityCreatePeminjaman($other);

    $submission = IdentitySubmission::create([
        'user_id' => $user->id,
        'nama_lengkap' => 'Nama Uji',
        'nomor_hp' => '081234567890',
        'alamat' => 'Alamat Uji',
        'nisn' => '0123456789',
        'status' => IdentitySubmission::STATUS_PENDING,
    ]);

    // Tamu diarahkan ke login.
    $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
    $this->get(route('petugas.dashboard'))->assertRedirect(route('login'));
    $this->get(route('user.alats.index'))->assertRedirect(route('login'));

    // User tidak dapat mengakses halaman admin maupun petugas.
    $this->actingAs($user)->get(route('admin.dashboard'))->assertForbidden();
    $this->actingAs($user)->get(route('admin.users.index'))->assertForbidden();
    $this->actingAs($user)->get(route('admin.activity-logs.index'))->assertForbidden();
    $this->actingAs($user)->get(route('petugas.dashboard'))->assertForbidden();
    $this->actingAs($user)->get(route('petugas.peminjamans.index'))->assertForbidden();
    $this->actingAs($user)->get(route('petugas.identity-submissions.index'))->assertForbidden();
    $this->actingAs($user)->patch(route('petugas.peminjamans.update-status', $peminjaman), ['status' => 'Disetujui'])->assertForbidden();
    $this->actingAs($user)->patch(route('petugas.identity-submissions.approve', $submission))->assertForbidden();
    $this->actingAs($user)->getJson(route('admin.dashboard'))->assertForbidden();

    // Petugas tidak dapat mengakses halaman admin maupun user.
    $this->actingAs($petugas)->get(route('admin.dashboard'))->assertForbidden();
    $this->actingAs($petugas)->get(route('admin.users.index'))->assertForbidden();
    $this->actingAs($petugas)->get(route('user.alats.index'))->assertForbidden();
    $this->actingAs($petugas)->get(route('user.identity.edit'))->assertForbidden();

    // Admin tidak dapat mengakses halaman khusus petugas atau user.
    $this->actingAs($admin)->get(route('petugas.dashboard'))->assertForbidden();
    $this->actingAs($admin)->get(route('user.profile.edit'))->assertForbidden();

    // Masing-masing role tetap dapat membuka halaman miliknya.
    $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
    $this->actingAs($petugas)->get(route('petugas.dashboard'))->assertOk();
    $this->actingAs($user)->get(route('user.alats.index'))->assertOk();
});

test('admin tidak dapat membuat, mengubah, menghapus, atau menghapus paksa akun admin melalui aplikasi', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $targetAdmin = User::factory()->create(['role' => 'admin']);

    // Tidak dapat membuat admin baru.
    $this->actingAs($admin)->post(route('admin.users.store'), [
        'name' => 'Admin Baru',
        'email' => 'admin-baru@example.com',
        'password' => 'password-baru123',
        'password_confirmation' => 'password-baru123',
        'role' => 'admin',
    ])->assertSessionHasErrors('role');

    $this->assertDatabaseMissing('users', ['email' => 'admin-baru@example.com']);

    // Tidak dapat mengubah role atau data admin lain.
    $this->actingAs($admin)
        ->from(route('admin.users.edit', $targetAdmin))
        ->put(route('admin.users.update', $targetAdmin), [
            'name' => 'Diubah Paksa',
            'email' => $targetAdmin->email,
            'role' => 'user',
        ])
        ->assertSessionHasErrors('role');

    // Tidak dapat menghapus admin lain.
    $this->actingAs($admin)
        ->from(route('admin.users.index'))
        ->delete(route('admin.users.destroy', $targetAdmin))
        ->assertRedirect(route('admin.users.index'))
        ->assertSessionHas('error');

    // Tidak dapat menghapus paksa admin lain.
    $this->actingAs($admin)
        ->from(route('admin.users.index'))
        ->delete(route('admin.users.force-destroy', $targetAdmin))
        ->assertRedirect(route('admin.users.index'))
        ->assertSessionHas('error');

    $targetAdmin->refresh();
    expect($targetAdmin->role)->toBe('admin')
        ->and($targetAdmin->name)->not->toBe('Diubah Paksa')
        ->and($targetAdmin->trashed())->toBeFalse();
});

test('admin terakhir tidak dapat menghapus akunnya sendiri melalui profil', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $response = $this
        ->actingAs($admin)
        ->from(route('admin.profile.edit'))
        ->delete(route('admin.profile.destroy'), [
            'password' => 'password',
        ]);

    $response
        ->assertRedirect(route('admin.profile.edit'))
        ->assertSessionHas('error');

    $this->assertAuthenticatedAs($admin);
    $this->assertDatabaseHas('users', ['id' => $admin->id, 'role' => 'admin']);
});

test('user tidak dapat melihat atau mengajukan pengembalian untuk peminjaman milik user lain', function () {
    $owner = User::factory()->withIdentity()->create();
    $attacker = User::factory()->withIdentity()->create();
    $kategori = securityCreateKategori();
    $alat = securityCreateAlat($kategori);

    $peminjaman = securityCreatePeminjaman($owner, ['status' => 'Disetujui']);
    $detail = DetailPeminjaman::create([
        'peminjaman_id' => $peminjaman->id,
        'alat_id' => $alat->id,
        'jumlah' => 1,
    ]);

    $this->actingAs($attacker)
        ->get(route('user.riwayat-peminjamans.show', $peminjaman))
        ->assertForbidden();

    $this->actingAs($attacker)
        ->get(route('user.riwayat-peminjamans.create', $peminjaman))
        ->assertForbidden();

    $this->actingAs($attacker)
        ->post(route('user.riwayat-peminjamans.store', $peminjaman), [
            'catatan' => 'Percobaan IDOR',
            'details' => [
                $detail->id => [
                    'jumlah_dikembalikan' => 1,
                    'kondisi_alat' => 'Baik',
                    'gambar_bukti' => UploadedFile::fake()->image('bukti.jpg'),
                ],
            ],
        ])
        ->assertForbidden();

    $this->assertDatabaseCount('pengembalians', 0);

    $this->actingAs($attacker)
        ->get(route('user.riwayat-peminjamans.index'))
        ->assertOk()
        ->assertDontSee($alat->nama_alat);
});

test('upload gambar berbahaya atau terlalu besar ditolak dan upload valid disimpan aman', function () {
    Storage::fake('public');

    $admin = User::factory()->create(['role' => 'admin']);
    $kategori = securityCreateKategori();

    $basePayload = [
        'kategori_id' => $kategori->id,
        'nama_alat' => 'Alat Upload',
        'deskripsi' => 'Deskripsi alat upload',
        'kode_alat' => 'UPLOAD-001',
        'stok' => 2,
        'kondisi' => 'Baik',
    ];

    // File PHP yang menyamar sebagai upload ditolak.
    $this->actingAs($admin)->post(route('admin.alats.store'), array_merge($basePayload, [
        'gambar' => UploadedFile::fake()->create('shell.php', 10, 'application/x-php'),
    ]))->assertSessionHasErrors('gambar');

    // File melebihi batas 2 MB ditolak.
    $this->actingAs($admin)->post(route('admin.alats.store'), array_merge($basePayload, [
        'gambar' => UploadedFile::fake()->image('besar.jpg')->size(3000),
    ]))->assertSessionHasErrors('gambar');

    $this->assertDatabaseMissing('alats', ['kode_alat' => 'UPLOAD-001']);

    // Upload gambar valid berhasil dan file tersimpan.
    $this->actingAs($admin)->post(route('admin.alats.store'), array_merge($basePayload, [
        'gambar' => UploadedFile::fake()->image('alat.jpg')->size(100),
    ]))->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.alats.index'));

    $alat = Alat::where('kode_alat', 'UPLOAD-001')->firstOrFail();
    expect($alat->gambar)->toStartWith('alat/');
    Storage::disk('public')->assertExists($alat->gambar);
});

test('upload bukti pengembalian user hanya menerima gambar yang diizinkan dan ukuran wajar', function () {
    Storage::fake('public');

    $user = User::factory()->withIdentity()->create();
    $kategori = securityCreateKategori();
    $alat = securityCreateAlat($kategori);

    $peminjaman = securityCreatePeminjaman($user, ['status' => 'Disetujui']);
    $detail = DetailPeminjaman::create([
        'peminjaman_id' => $peminjaman->id,
        'alat_id' => $alat->id,
        'jumlah' => 2,
    ]);

    $payload = [
        'catatan' => 'Bukti pengembalian',
        'details' => [
            $detail->id => [
                'jumlah_dikembalikan' => 1,
                'kondisi_alat' => 'Baik',
                'gambar_bukti' => UploadedFile::fake()->create('shell.php', 10, 'application/x-php'),
            ],
        ],
    ];

    $this->actingAs($user)
        ->post(route('user.riwayat-peminjamans.store', $peminjaman), $payload)
        ->assertSessionHasErrors();

    $payload['details'][$detail->id]['gambar_bukti'] = UploadedFile::fake()->image('besar.jpg')->size(6000);

    $this->actingAs($user)
        ->post(route('user.riwayat-peminjamans.store', $peminjaman), $payload)
        ->assertSessionHasErrors();

    $this->assertDatabaseCount('pengembalians', 0);
});

test('input filter dan pencarian yang tidak valid ditolak pada halaman admin, petugas, dan user', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $petugas = User::factory()->create(['role' => 'petugas']);
    $user = User::factory()->withIdentity()->create();

    $longSearch = str_repeat('a', 101);

    // Admin
    $this->actingAs($admin)->getJson(route('admin.users.index', ['search' => $longSearch]))->assertUnprocessable();
    $this->actingAs($admin)->getJson(route('admin.alats.index', ['search' => $longSearch]))->assertUnprocessable();
    $this->actingAs($admin)->getJson(route('admin.alats.index', ['kategori_id' => 'bukan-angka']))->assertUnprocessable();
    $this->actingAs($admin)->getJson(route('admin.kategoris.index', ['search' => $longSearch]))->assertUnprocessable();
    $this->actingAs($admin)->getJson(route('admin.peminjamans.index', ['status' => 'Status Palsu']))->assertUnprocessable();
    $this->actingAs($admin)->getJson(route('admin.pengembalians.index', ['kondisi_alat' => 'Hancur']))->assertUnprocessable();
    $this->actingAs($admin)->getJson(route('admin.activity-logs.index', ['role' => 'superadmin']))->assertUnprocessable();
    $this->actingAs($admin)->getJson(route('admin.activity-logs.index', ['search' => $longSearch]))->assertUnprocessable();

    // Petugas
    $this->actingAs($petugas)->getJson(route('petugas.peminjamans.index', ['search' => $longSearch]))->assertUnprocessable();
    $this->actingAs($petugas)->getJson(route('petugas.pengembalians.index', ['search' => $longSearch]))->assertUnprocessable();
    $this->actingAs($petugas)->getJson(route('petugas.identity-submissions.index', ['status' => 'Palsu']))->assertUnprocessable();
    $this->actingAs($petugas)->getJson(route('petugas.laporan.peminjaman', ['search' => $longSearch]))->assertUnprocessable();
    $this->actingAs($petugas)->getJson(route('petugas.laporan.pengembalian', ['search' => $longSearch]))->assertUnprocessable();

    // User dan halaman publik
    $this->actingAs($user)->getJson(route('user.alats.index', ['search' => $longSearch]))->assertUnprocessable();
    $this->actingAs($user)->getJson(route('user.alats.index', ['kategori_id' => 'bukan-angka']))->assertUnprocessable();
    $this->actingAs($user)->getJson(route('user.riwayat-peminjamans.index', ['status' => 'Palsu']))->assertUnprocessable();
    $this->actingAs($user)->getJson(route('user.riwayat-peminjamans.index', ['search' => $longSearch]))->assertUnprocessable();

    // Halaman publik diuji sebagai tamu (tanpa sesi login).
    $this->app['auth']->forgetGuards();
    $this->getJson('/?search='.$longSearch)->assertUnprocessable();
    $this->getJson('/?kategori_id=bukan-angka')->assertUnprocessable();
});

test('nilai teks yang dirender di halaman admin ter-escape dari xss', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $user = User::factory()->create([
        'name' => '<script>alert("xss")</script>',
        'email' => 'xss@example.com',
    ]);

    $response = $this->actingAs($admin)->get(route('admin.users.index'));

    $response
        ->assertOk()
        ->assertDontSee('<script>alert("xss")</script>', false)
        ->assertSee('<script>alert("xss")</script>');
});
