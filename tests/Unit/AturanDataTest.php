<?php

use App\Rules\PinIjazah;
use App\Support\Normalisasi;
use App\Support\Tanggal;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

uses(TestCase::class);

function cekPin(?string $pin, string $prodi = '14301', ?int $tahun = 2026, ?string $lama = null): bool
{
    return Validator::make(['pin' => $pin], ['pin' => [new PinIjazah('405025', $prodi, $tahun, $lama)]])->passes();
}

it('menerima PIN 21 digit dengan prefiks benar', function () {
    expect(cekPin('405025143012026100007'))->toBeTrue();
    expect(cekPin(null))->toBeTrue();
    expect(cekPin(''))->toBeTrue();
});

it('menolak PIN salah', function (string $pin) {
    expect(cekPin($pin))->toBeFalse();
})->with([
    'teks' => 'Belum ada PIN',
    'pendek' => '4050251430120',
    'prodi lain' => '405025484012026100007',
    'tahun lain' => '405025143012025100007',
]);

it('menolak PIN baru yang sama dengan PIN lama', function () {
    expect(cekPin('405025484012025100057', '48401', 2025, '405025484012025100057'))->toBeFalse();
});

it('mengubah angka serial Excel menjadi tanggal', function () {
    expect(Tanggal::dariSerialExcel(38669)->toDateString())->toBe('2005-11-13');
    expect(Tanggal::indo(Tanggal::dariSerialExcel('38669')))->toBe('13 November 2005');
});

it('membaca tanggal teks Indonesia', function (string $teks, string $iso) {
    expect(Tanggal::baca($teks)?->toDateString())->toBe($iso);
})->with([
    ['13 Januari 2004', '2004-01-13'],
    ['09 Oktober 2003', '2003-10-09'],
    ['23 oktober 2004', '2004-10-23'],
    ["9 Januari \n2005", '2005-01-09'],
]);

it('memisahkan tempat dan tanggal lahir dari lampiran SK', function (string $ttl, string $tempat, string $iso) {
    $h = Tanggal::pisahTtl($ttl);
    expect($h['tempat'])->toBe($tempat);
    expect($h['tanggal']?->toDateString())->toBe($iso);
})->with([
    ['Manado, 14 Maret 2004', 'Manado', '2004-03-14'],
    ['Kotamobagu,17 Mei 2004', 'Kotamobagu', '2004-05-17'],
    ['Manado25 April 2005', 'Manado', '2005-04-25'],
    ['Mili – Mili, 04 Oktober 2002', 'Mili – Mili', '2002-10-04'],
    ['Kab. Semarang,13 Mei 2005', 'Kab. Semarang', '2005-05-13'],
]);

it('menormalkan jenis kelamin, agama, IPK, NIM, NIK, PIN, WA', function () {
    expect(Normalisasi::jk('Wanita'))->toBe('P');
    expect(Normalisasi::jk('Laki-Laki'))->toBe('L');
    expect(Normalisasi::agama('Kristen Protestan'))->toBe('Kristen');
    expect(Normalisasi::agama('ISLAM'))->toBe('Islam');
    expect(Normalisasi::ipk('3,95'))->toBe(3.95);
    expect(Normalisasi::ipk(3.8859649122807016))->toBe(3.89);
    expect(Normalisasi::nim('711345322004.0'))->toBe('711345322004');
    expect(Normalisasi::nik('P'))->toBeNull();
    expect(Normalisasi::kolomNikBergeser('P'))->toBeTrue();
    expect(Normalisasi::nik('7104124108040001.0'))->toBe('7104124108040001');
    expect(Normalisasi::pin('Belum ada PIN'))->toBeNull();
    expect(Normalisasi::wa('0822 7110 4853'))->toBe('6282271104853');
    expect(Normalisasi::saranEmail('alumni3@gamil.com'))->toBe('alumni3@gmail.com');
});
