<?php

namespace App\Services;

/**
 * Aturan transisi status antrean oleh petugas (AC-4.1 s/d AC-4.7).
 * Murni logika, tanpa database, supaya mudah diuji.
 */
class TransisiStatus
{
    public const MAKS_PANGGILAN = 3;

    private const TRANSISI = [
        'dipanggil' => ['hadir', 'belum_hadir'],
        'hadir'     => ['selesai'],
    ];

    /**
     * @return array{status: string, is_sisipan: ?bool, hasil: string}
     *         is_sisipan null = tidak diubah; hasil: hadir | selesai | sisipan | hangus
     */
    public static function tentukan(string $statusSekarang, int $jumlahPanggilan, string $statusBaru): array
    {
        // AC-4.4
        if ($statusSekarang === 'selesai') {
            abort(422, 'Status Selesai tidak dapat diubah kembali');
        }

        // AC-4.3
        if ($statusBaru === 'selesai' && in_array($statusSekarang, ['menunggu', 'belum_hadir'], true)) {
            abort(422, 'Status antrean tidak dapat diubah menjadi Selesai sebelum dipanggil');
        }

        if (! in_array($statusBaru, self::TRANSISI[$statusSekarang] ?? [], true)) {
            abort(422, 'Status ' . strtr($statusSekarang, '_', ' ') . ' tidak dapat diubah menjadi ' . strtr($statusBaru, '_', ' '));
        }

        if ($statusBaru === 'belum_hadir') {
            // AC-4.2 / AC-4.6: pindah ke sisipan; AC-4.7: panggilan ke-3 tetap tidak hadir -> hangus
            return $jumlahPanggilan >= self::MAKS_PANGGILAN
                ? ['status' => 'hangus', 'is_sisipan' => null, 'hasil' => 'hangus']
                : ['status' => 'belum_hadir', 'is_sisipan' => true, 'hasil' => 'sisipan'];
        }

        return ['status' => $statusBaru, 'is_sisipan' => null, 'hasil' => $statusBaru];
    }
}