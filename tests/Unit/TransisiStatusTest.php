<?php

namespace Tests\Unit;

use App\Services\TransisiStatus;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase; // memakai TestCase Laravel karena TransisiStatus memanggil helper abort()

class TransisiStatusTest extends TestCase
{
    public function test_dipanggil_ke_hadir(): void
    {
        $hasil = TransisiStatus::tentukan('dipanggil', 1, 'hadir');

        $this->assertSame('hadir', $hasil['status']);
        $this->assertNull($hasil['is_sisipan']);
    }

    public function test_hadir_ke_selesai(): void
    {
        $this->assertSame('selesai', TransisiStatus::tentukan('hadir', 1, 'selesai')['status']);
    }

    public function test_belum_hadir_memindahkan_ke_sisipan(): void
    {
        $hasil = TransisiStatus::tentukan('dipanggil', 1, 'belum_hadir');

        $this->assertSame('belum_hadir', $hasil['status']);
        $this->assertTrue($hasil['is_sisipan']);
        $this->assertSame('sisipan', $hasil['hasil']);
    }

    public function test_panggilan_ke_2_tidak_hadir_tetap_sisipan(): void
    {
        $this->assertSame('sisipan', TransisiStatus::tentukan('dipanggil', 2, 'belum_hadir')['hasil']);
    }

    public function test_panggilan_ke_3_tidak_hadir_menjadi_hangus(): void
    {
        $hasil = TransisiStatus::tentukan('dipanggil', 3, 'belum_hadir');

        $this->assertSame('hangus', $hasil['status']);
        $this->assertSame('hangus', $hasil['hasil']);
    }

    public function test_hadir_pada_panggilan_ke_3_tidak_hangus(): void
    {
        $this->assertSame('hadir', TransisiStatus::tentukan('dipanggil', 3, 'hadir')['status']);
    }

    public function test_selesai_sebelum_dipanggil_ditolak(): void
    {
        $this->expectException(HttpException::class);
        $this->expectExceptionMessage('Status antrean tidak dapat diubah menjadi Selesai sebelum dipanggil');

        TransisiStatus::tentukan('menunggu', 0, 'selesai');
    }

    public function test_status_selesai_tidak_dapat_diubah_kembali(): void
    {
        $this->expectException(HttpException::class);
        $this->expectExceptionMessage('Status Selesai tidak dapat diubah kembali');

        TransisiStatus::tentukan('selesai', 1, 'hadir');
    }

    public function test_menunggu_langsung_ke_belum_hadir_ditolak(): void
    {
        $this->expectException(HttpException::class);

        TransisiStatus::tentukan('menunggu', 0, 'belum_hadir');
    }

    public function test_hadir_tidak_bisa_menjadi_belum_hadir(): void
    {
        $this->expectException(HttpException::class);

        TransisiStatus::tentukan('hadir', 1, 'belum_hadir');
    }
}
