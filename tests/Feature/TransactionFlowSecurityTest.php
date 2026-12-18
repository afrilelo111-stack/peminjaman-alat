<?php

use App\Models\Alat;
use App\Models\DetailPeminjaman;
use App\Models\DetailPengembalian;
use App\Models\IdentitySubmission;
use App\Models\Kategori;
use App\Models\Peminjaman;
use App\Models\Pengembalian;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

function flowCreateKategori(): Kategori
{
    return Kategori::create([
        'nama_kategori' => 'Kategori Alur',
        'deskripsi' => 'Kategori pengujian alur transaksi.',
    ]);
}

function flowCreateAlat(Kategori $kategori, array $overrides = []): Alat
{
    static $counter = 0;
    $counter++;

    return Alat::create(array_merge([
        'kategori_id' => $kategori->id,
        'nama_alat' => 'Alat Alur '.$counter,
        'deskripsi' => 'Alat pengujian alur.',
        'kode_alat' => 'FLOW-'.$counter.'-'.uniqid(),
        'stok' => 5,
        'kondisi' => 'Baik',
    ], $overrides));
}

function flowCreatePeminjaman(User $peminjam, array $overrides = []): Peminjaman
{
    return Peminjaman::create(array_merge([
        'peminjam_id' => $peminjam->id,
        'disetujui_oleh' => null,
        'tanggal_pinjam' => now()->toDateString(),
        'tanggal_rencana_kembali' => now()->addDay()->toDateString(),
        'status' => 'Menunggu',
    ], $overrides));
}

test('alur pengajuan peminjaman user dan persetujuan petugas memperbarui stok secara benar', function () {
    $petugas = User::factory()->create(['role' => 'petugas']);
    $user = User::factory()->withIdentity()->create(['role' => 'user']);
    $kategori = flowCreateKategori();
    $alat = flowCreateAlat($kategori, ['stok' => 5]);

    $response = $this->actingAs($user)->post(route('user.peminjamans.store', $alat), [
        'jumlah' => 2,
        'tanggal_pinjam' => now()->toDateString(),
        'tanggal_rencana_kembali' => now()->addDay()->toDateString(),
        'keterangan' => 'Pinjam untuk pengujian alur.',
    ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('user.alats.index'))
        ->assertSessionHas('success');

    $peminjaman = Peminjaman::firstOrFail();

    expect($peminjaman->peminjam_id)->toBe($user->id)
        ->and($peminjaman->status)->toBe('Menunggu')
        ->and($peminjaman->detailPeminjaman()->count())->toBe(1)
        ->and($peminjaman->detailPeminjaman()->first()->jumlah)->toBe(2);
    expect($alat->fresh()->stok)->toBe(3);

    $this->actingAs($petugas)
        ->patch(route('petugas.peminjamans.update-status', $peminjaman), [
            'status' => 'Disetujui',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('petugas.peminjamans.index'));

    $peminjaman->refresh();

    expect($peminjaman->status)->toBe('Disetujui')
        ->and($peminjaman->disetujui_oleh)->toBe($petugas->id)
        ->and($alat->fresh()->stok)->toBe(3);

    // Pemrosesan ulang ditolak dan tidak mengubah stok/status.
    $this->actingAs($petugas)
        ->from(route('petugas.peminjamans.index'))
        ->patch(route('petugas.peminjamans.update-status', $peminjaman), [
            'status' => 'Ditolak',
        ])
        ->assertSessionHasErrors('status');

    expect($peminjaman->fresh()->status)->toBe('Disetujui')
        ->and($alat->fresh()->stok)->toBe(3);
});

test('penolakan peminjaman oleh petugas mengembalikan stok alat', function () {
    $petugas = User::factory()->create(['role' => 'petugas']);
    $user = User::factory()->withIdentity()->create(['role' => 'user']);
    $kategori = flowCreateKategori();
    $alat = flowCreateAlat($kategori, ['stok' => 2]);

    $peminjaman = flowCreatePeminjaman($user);
    DetailPeminjaman::create([
        'peminjaman_id' => $peminjaman->id,
        'alat_id' => $alat->id,
        'jumlah' => 3,
    ]);

    $this->actingAs($petugas)
        ->patch(route('petugas.peminjamans.update-status', $peminjaman), [
            'status' => 'Ditolak',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('petugas.peminjamans.index'));

    expect($peminjaman->fresh()->status)->toBe('Ditolak')
        ->and($peminjaman->fresh()->disetujui_oleh)->toBe($petugas->id)
        ->and($alat->fresh()->stok)->toBe(5);

    // Tidak dapat diproses ulang.
    $this->actingAs($petugas)
        ->from(route('petugas.peminjamans.index'))
        ->patch(route('petugas.peminjamans.update-status', $peminjaman), [
            'status' => 'Disetujui',
        ])
        ->assertSessionHasErrors('status');

    expect($peminjaman->fresh()->status)->toBe('Ditolak')
        ->and($alat->fresh()->stok)->toBe(5);
});

test('alur pengembalian user dan persetujuan petugas menambah stok hanya untuk kondisi baik', function () {
    Storage::fake('public');

    $petugas = User::factory()->create(['role' => 'petugas']);
    $user = User::factory()->withIdentity()->create(['role' => 'user']);
    $kategori = flowCreateKategori();
    $alatBaik = flowCreateAlat($kategori, ['stok' => 3]);
    $alatRusak = flowCreateAlat($kategori, ['stok' => 4]);

    $peminjaman = flowCreatePeminjaman($user, [
        'status' => 'Disetujui',
        'disetujui_oleh' => $petugas->id,
    ]);

    $detailBaik = DetailPeminjaman::create([
        'peminjaman_id' => $peminjaman->id,
        'alat_id' => $alatBaik->id,
        'jumlah' => 2,
    ]);

    $detailRusak = DetailPeminjaman::create([
        'peminjaman_id' => $peminjaman->id,
        'alat_id' => $alatRusak->id,
        'jumlah' => 1,
    ]);

    $response = $this->actingAs($user)->post(route('user.riwayat-peminjamans.store', $peminjaman), [
        'catatan' => 'Pengembalian lengkap.',
        'details' => [
            $detailBaik->id => [
                'jumlah_dikembalikan' => 2,
                'kondisi_alat' => 'Baik',
                'gambar_bukti' => UploadedFile::fake()->image('bukti-baik.jpg')->size(100),
            ],
            $detailRusak->id => [
                'jumlah_dikembalikan' => 1,
                'kondisi_alat' => 'Rusak',
                'gambar_bukti' => UploadedFile::fake()->image('bukti-rusak.png')->size(100),
            ],
        ],
    ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('user.riwayat-peminjamans.index'))
        ->assertSessionHas('success');

    $pengembalian = Pengembalian::firstOrFail();

    expect($pengembalian->peminjaman_id)->toBe($peminjaman->id)
        ->and($pengembalian->user_id)->toBe($user->id)
        ->and($pengembalian->status)->toBe('Menunggu')
        ->and($pengembalian->detailPengembalian()->count())->toBe(2);

    foreach (DetailPengembalian::all() as $detailPengembalian) {
        expect($detailPengembalian->gambar_bukti)->not->toBeEmpty();
        Storage::disk('public')->assertExists($detailPengembalian->gambar_bukti);
    }

    // Stok belum berubah sebelum petugas menyetujui.
    expect($alatBaik->fresh()->stok)->toBe(3)
        ->and($alatRusak->fresh()->stok)->toBe(4);

    $this->actingAs($petugas)
        ->patch(route('petugas.pengembalians.update-status', $pengembalian), [
            'status' => 'Disetujui',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('petugas.pengembalians.show', $peminjaman->id));

    expect($pengembalian->fresh()->status)->toBe('Disetujui')
        ->and($pengembalian->fresh()->petugas_id)->toBe($petugas->id)
        ->and($alatBaik->fresh()->stok)->toBe(5)
        ->and($alatRusak->fresh()->stok)->toBe(4)
        ->and($peminjaman->fresh()->status)->toBe('Dikembalikan');

    // Pemrosesan ulang tidak menambah stok lagi.
    $this->actingAs($petugas)
        ->from(route('petugas.pengembalians.show', $peminjaman->id))
        ->patch(route('petugas.pengembalians.update-status', $pengembalian), [
            'status' => 'Ditolak',
        ])
        ->assertSessionHasErrors('status');

    expect($pengembalian->fresh()->status)->toBe('Disetujui')
        ->and($alatBaik->fresh()->stok)->toBe(5)
        ->and($alatRusak->fresh()->stok)->toBe(4)
        ->and($peminjaman->fresh()->status)->toBe('Dikembalikan');
});

test('pengembalian dengan jumlah berlebih ditolak dan penolakan petugas tidak mengubah stok', function () {
    Storage::fake('public');

    $petugas = User::factory()->create(['role' => 'petugas']);
    $user = User::factory()->withIdentity()->create(['role' => 'user']);
    $kategori = flowCreateKategori();
    $alat = flowCreateAlat($kategori, ['stok' => 5]);

    $peminjaman = flowCreatePeminjaman($user, [
        'status' => 'Disetujui',
        'disetujui_oleh' => $petugas->id,
    ]);

    $detail = DetailPeminjaman::create([
        'peminjaman_id' => $peminjaman->id,
        'alat_id' => $alat->id,
        'jumlah' => 2,
    ]);

    // Jumlah melebihi sisa pinjaman.
    $this->actingAs($user)
        ->from(route('user.riwayat-peminjamans.create', $peminjaman))
        ->post(route('user.riwayat-peminjamans.store', $peminjaman), [
            'details' => [
                $detail->id => [
                    'jumlah_dikembalikan' => 3,
                    'kondisi_alat' => 'Baik',
                    'gambar_bukti' => UploadedFile::fake()->image('bukti.jpg'),
                ],
            ],
        ])
        ->assertSessionHasErrors('details.'.$detail->id.'.jumlah_dikembalikan');

    $this->assertDatabaseCount('pengembalians', 0);

    // Pengajuan jumlah valid lalu ditolak petugas.
    $this->actingAs($user)
        ->post(route('user.riwayat-peminjamans.store', $peminjaman), [
            'details' => [
                $detail->id => [
                    'jumlah_dikembalikan' => 1,
                    'kondisi_alat' => 'Baik',
                    'gambar_bukti' => UploadedFile::fake()->image('bukti.jpg'),
                ],
            ],
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('user.riwayat-peminjamans.index'));

    $pengembalian = Pengembalian::firstOrFail();

    $this->actingAs($petugas)
        ->patch(route('petugas.pengembalians.update-status', $pengembalian), [
            'status' => 'Ditolak',
        ])
        ->assertSessionHasNoErrors();

    expect($pengembalian->fresh()->status)->toBe('Ditolak')
        ->and($pengembalian->fresh()->petugas_id)->toBe($petugas->id)
        ->and($alat->fresh()->stok)->toBe(5)
        ->and($peminjaman->fresh()->status)->toBe('Disetujui');
});

test('pengajuan identitas ganda ditolak dan persetujuan petugas menerapkan data user', function () {
    $user = User::factory()->create(['role' => 'user']);
    $petugas = User::factory()->create(['role' => 'petugas']);

    $payload = [
        'nama_lengkap' => 'Budi Santoso',
        'nomor_hp' => '081234567890',
        'alamat' => 'Jl. Contoh No. 1, Bandung',
        'nisn' => '0123456789',
        'latitude' => '-6.2000000',
        'longitude' => '106.8166667',
    ];

    $this->actingAs($user)
        ->put(route('user.identity.update'), $payload)
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('user.identity.edit'));

    expect(IdentitySubmission::where('user_id', $user->id)->count())->toBe(1);

    // Pengajuan kedua selama masih pending harus ditolak.
    $this->actingAs($user)
        ->from(route('user.identity.edit'))
        ->put(route('user.identity.update'), array_merge($payload, [
            'nama_lengkap' => 'Nama Kedua',
        ]))
        ->assertSessionHas('error');

    expect(IdentitySubmission::where('user_id', $user->id)->count())->toBe(1)
        ->and($user->fresh()->nama_lengkap)->toBeNull();

    $submission = IdentitySubmission::where('user_id', $user->id)->firstOrFail();

    $this->actingAs($petugas)
        ->patch(route('petugas.identity-submissions.approve', $submission))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('petugas.identity-submissions.index'));

    $submission->refresh();
    $user->refresh();

    expect($submission->status)->toBe(IdentitySubmission::STATUS_APPROVED)
        ->and($submission->reviewed_by)->toBe($petugas->id)
        ->and($user->nama_lengkap)->toBe('Budi Santoso')
        ->and($user->nomor_hp)->toBe('081234567890')
        ->and($user->alamat)->toBe('Jl. Contoh No. 1, Bandung')
        ->and($user->nisn)->toBe('0123456789')
        ->and($user->latitude)->toEqual(-6.2)
        ->and($user->longitude)->toEqual(106.8166667)
        ->and($user->hasCompletedIdentity())->toBeTrue();

    // Persetujuan ulang ditolak dan tidak mengubah apa pun.
    $this->actingAs($petugas)
        ->from(route('petugas.identity-submissions.show', $submission))
        ->patch(route('petugas.identity-submissions.approve', $submission))
        ->assertSessionHas('error');

    expect($submission->fresh()->status)->toBe(IdentitySubmission::STATUS_APPROVED);
});

test('petugas menolak pengajuan identitas dengan alasan dan data user tidak berubah', function () {
    $user = User::factory()->create(['role' => 'user']);
    $petugas = User::factory()->create(['role' => 'petugas']);

    $this->actingAs($user)->put(route('user.identity.update'), [
        'nama_lengkap' => 'Siti Aminah',
        'nomor_hp' => '081298765432',
        'alamat' => 'Jl. Melati No. 2',
        'nisn' => '0012345678',
    ])->assertSessionHasNoErrors();

    $submission = IdentitySubmission::where('user_id', $user->id)->firstOrFail();

    $this->actingAs($petugas)
        ->from(route('petugas.identity-submissions.show', $submission))
        ->patch(route('petugas.identity-submissions.reject', $submission), [
            'alasan_penolakan' => '   ',
        ])
        ->assertSessionHasErrors('alasan_penolakan');

    expect($submission->fresh()->status)->toBe(IdentitySubmission::STATUS_PENDING);

    $this->actingAs($petugas)
        ->patch(route('petugas.identity-submissions.reject', $submission), [
            'alasan_penolakan' => 'Data alamat tidak sesuai dengan dokumen.',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('petugas.identity-submissions.index'));

    $submission->refresh();
    $user->refresh();

    expect($submission->status)->toBe(IdentitySubmission::STATUS_REJECTED)
        ->and($submission->alasan_penolakan)->toBe('Data alamat tidak sesuai dengan dokumen.')
        ->and($submission->reviewed_by)->toBe($petugas->id)
        ->and($user->nama_lengkap)->toBeNull()
        ->and($user->nisn)->toBeNull();

    // Penolakan ulang ditolak.
    $this->actingAs($petugas)
        ->from(route('petugas.identity-submissions.show', $submission))
        ->patch(route('petugas.identity-submissions.reject', $submission), [
            'alasan_penolakan' => 'Alasan lain.',
        ])
        ->assertSessionHas('error');

    expect($submission->fresh()->status)->toBe(IdentitySubmission::STATUS_REJECTED);
});
