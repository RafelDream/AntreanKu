<?php

namespace App\Services;

use App\Models\Antrean;
use App\Models\Pasien;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * Logika bisnis registrasi, penerbitan antrean, dan pemanggilan oleh petugas.
 * Dipakai bersama oleh API (Api\PasienController) dan web Blade (Web\PendaftaranController)
 * supaya aturan validasi/duplikasi antrean hanya ada di satu tempat.
 */
class AntreanService
{
    public const STATUS_LABEL = [
        'menunggu'    => 'Menunggu',
        'dipanggil'   => 'Dipanggil',
        'hadir'       => 'Hadir',
        'belum_hadir' => 'Belum hadir',
        'selesai'     => 'Selesai',
        'hangus'      => 'Hangus',
        'dibatalkan'  => 'Dibatalkan',
    ];

    // ---------------------------------------------------------------- pendaftaran

    /** Pasien baru: simpan data, buat No. RM otomatis (RM0001), lalu terbitkan antrean. */
    public function daftarPasienBaru(array $data): array
    {
        return DB::transaction(function () use ($data) {
            $pasien = Pasien::create([
                'nama_lengkap'  => $data['nama_lengkap'],
                'jenis_pasien'  => 'baru',
                'nik'           => $data['nik'],
                'tanggal_lahir' => $data['tanggal_lahir'],
                'no_telepon'    => $data['no_telepon'] ?? null,
                'alamat'        => $data['alamat'] ?? null,
            ]);

            $pasien->update([
                'no_rekam_medis' => 'RM' . str_pad($pasien->id, 4, '0', STR_PAD_LEFT),
            ]);

            return [$pasien, $this->terbitkanNomorAntrean($pasien->id)];
        });
    }

    public function cariPasienLama(string $noRekamMedis, string $tanggalLahir): ?Pasien
    {
        return Pasien::where('no_rekam_medis', $noRekamMedis)
            ->where('tanggal_lahir', $tanggalLahir)
            ->first();
    }

    public function cariByNik(string $nik): ?Pasien
    {
        return Pasien::where('nik', $nik)->first();
    }

    /** 3 digit pertama + 13 'x', mis. 327xxxxxxxxxxxxx. null jika pasien belum punya NIK. */
    public function nikTersamar(Pasien $pasien): ?string
    {
        return $pasien->nik ? substr($pasien->nik, 0, 3) . str_repeat('x', 13) : null;
    }

    public function maskNama(string $nama): string
    {
        return collect(preg_split('/\s+/u', trim($nama), -1, PREG_SPLIT_NO_EMPTY))
            ->map(fn ($kata) => mb_substr($kata, 0, 1) . str_repeat('*', max(mb_strlen($kata) - 1, 0)))
            ->implode(' ');
    }

    /** Sisa detik blokir (0 = boleh mencoba). Maks. 5 gagal per 10 menit per IP. */
    public function sisaBlokirCekIdentitas(string $ip): int
    {
        $kunci = 'cek-identitas:' . $ip;

        return RateLimiter::tooManyAttempts($kunci, 5) ? RateLimiter::availableIn($kunci) : 0;
    }

    public function catatGagalCekIdentitas(string $ip): void
    {
        RateLimiter::hit('cek-identitas:' . $ip, 600);
    }

    /**
     * Terbitkan nomor antrean hari ini. Jika pasien sudah punya antrean hari ini,
     * antrean yang sama dikembalikan (cek ->wasRecentlyCreated untuk membedakan).
     */
    public function terbitkanNomorAntrean(int $pasienId): Antrean
    {
        $hariIni   = now()->toDateString();
        $percobaan = 0;

        while (true) {
            try {
                return DB::transaction(function () use ($pasienId, $hariIni) {
                    // Cegah antrean ganda untuk pasien yang sama hari ini
                    $existing = Antrean::where('pasien_id', $pasienId)
                        ->where('tanggal_antrean', $hariIni)
                        ->lockForUpdate()
                        ->first();

                    if ($existing) {
                        return $existing;
                    }

                    $nomorTerakhir = Antrean::where('tanggal_antrean', $hariIni)
                        ->lockForUpdate()
                        ->max('nomor_antrean');

                    return Antrean::create([
                        'pasien_id'       => $pasienId,
                        'nomor_antrean'   => ($nomorTerakhir ?? 0) + 1,
                        'tanggal_antrean' => $hariIni,
                        'status'          => 'menunggu',
                        'token'           => Str::random(32),
                    ]);
                });
            } catch (UniqueConstraintViolationException $e) {
                // Dua pasien mengambil nomor di detik yang sama -> ulangi (maks. 3x)
                if (++$percobaan >= 3) {
                    throw $e;
                }
            }
        }
    }

    // ---------------------------------------------------------------- sisi pasien

    /** Data ringkas untuk halaman tiket & polling status. */
    public function ringkasan(Antrean $antrean): array
    {
        $hari = $antrean->tanggal_antrean->toDateString();

        $sedangDilayani = Antrean::where('tanggal_antrean', $hari)
            ->whereIn('status', ['dipanggil', 'hadir'])
            ->orderByDesc('updated_at')
            ->value('nomor_antrean');

        $sisaDiDepan = $antrean->status === 'menunggu'
            ? Antrean::where('tanggal_antrean', $hari)
                ->where('status', 'menunggu')
                ->where('nomor_antrean', '<', $antrean->nomor_antrean)
                ->count()
            : null;

        return [
            'nomor_antrean'   => $antrean->nomor_antrean,
            'status'          => $antrean->status,
            'status_label'    => self::STATUS_LABEL[$antrean->status] ?? $antrean->status,
            'sedang_dilayani' => $sedangDilayani,
            'sisa_di_depan'   => $sisaDiDepan,
        ];
    }

    public function getStatus(string $token): array
    {
        $antrean = Antrean::where('token', $token)->first();

        if (! $antrean) {
            abort(404, 'Tiket antrean tidak ditemukan');
        }

        $hariIni = $antrean->tanggal_antrean->toDateString();

        // "Nomor berjalan" = nomor terbesar yang pernah dipanggil hari ini (tidak pernah mundur)
        $nomorBerjalan = Cache::remember("antrean_berjalan_{$hariIni}", 3, function () use ($hariIni) {
            return Antrean::where('tanggal_antrean', $hariIni)
                ->where(fn ($q) => $q->where('jumlah_panggilan', '>', 0)
                    ->orWhereIn('status', ['dipanggil', 'hadir', 'selesai']))
                ->max('nomor_antrean') ?? 0;
        });

        // "Sisa di depan" = jumlah yang masih menunggu dengan nomor lebih kecil
        // (nomor dibatalkan dan sisipan tidak ikut dihitung). Daftar dicache bersama semua pasien.
        $sisaDiDepan = 0;
        if ($antrean->status === 'menunggu') {
            $menunggu = Cache::remember("antrean_menunggu_{$hariIni}", 3, function () use ($hariIni) {
                return Antrean::where('tanggal_antrean', $hariIni)
                    ->where('status', 'menunggu')
                    ->pluck('nomor_antrean')
                    ->all();
            });

            $sisaDiDepan = count(array_filter($menunggu, fn ($n) => $n < $antrean->nomor_antrean));
        }

        return [
            'nomor_saya'       => $antrean->nomor_antrean,
            'nomor_berjalan'   => $nomorBerjalan,
            'sisa_di_depan'    => $sisaDiDepan,
            'status'           => $antrean->status,
            'is_sisipan'       => $antrean->is_sisipan,
            'jumlah_panggilan' => $antrean->jumlah_panggilan,
        ];
    }

    public function batalkanOlehPasien(string $token): Antrean
    {
        $antrean = DB::transaction(function () use ($token) {
            $antrean = Antrean::where('token', $token)->lockForUpdate()->first();

            if (! $antrean) {
                abort(404, 'Tiket antrean tidak ditemukan');
            }

            if ($antrean->status !== 'menunggu') {
                abort(422, 'Antrean sudah dipanggil/diproses, tidak dapat dibatalkan');
            }

            $antrean->update(['status' => 'dibatalkan']);

            return $antrean;
        });

        $this->lupakanCache($antrean->tanggal_antrean->toDateString());

        return $antrean;
    }

    // ---------------------------------------------------------------- sisi petugas

    public function daftarAdmin(?string $tanggal = null, string $kelompok = 'semua', ?string $q = null): array
    {
        $tanggal = $tanggal ?: now()->toDateString();

        $semua = Antrean::with('pasien:id,nama_lengkap,no_rekam_medis')
            ->where('tanggal_antrean', $tanggal)
            ->orderBy('nomor_antrean')
            ->get();

        $sedang = $semua->where('status', 'dipanggil')->sortByDesc('updated_at')->first();
        $adaDipanggil = $sedang !== null;
        $nextId = $adaDipanggil ? null : $semua->firstWhere('status', 'menunggu')?->id;

        $perKelompok = $semua->countBy(fn (Antrean $a) => $this->kelompok($a));

        $baris = $semua
            ->when($kelompok !== 'semua', fn ($c) => $c->filter(fn (Antrean $a) => $this->kelompok($a) === $kelompok))
            ->when($q, fn ($c) => $c->filter(fn (Antrean $a) => $this->cocok($a, $q)))
            ->map(fn (Antrean $a) => $this->formatPanggilan($a) + [
                'status'   => $a->status,
                'kelompok' => $this->kelompok($a),
                'aksi'     => $this->aksi($a, $nextId, $adaDipanggil),
                'waktu'    => $a->updated_at?->format('H:i'),
            ])
            ->values();

        return [
            'sedang_dipanggil' => $sedang ? $this->formatPanggilan($sedang) : null,
            'ringkasan' => [
                'semua'    => $semua->count(),
                'menunggu' => $perKelompok->get('menunggu', 0),
                'sisipan'  => $perKelompok->get('sisipan', 0),
                'selesai'  => $perKelompok->get('selesai', 0),
            ],
            'antrean' => $baris,
        ];
    }

    /** A40: panggil nomor terdepan yang berstatus menunggu. Sisipan dipanggil manual lewat panggilUlang(). */
    public function panggilBerikutnya(): array
    {
        $hariIni = now()->toDateString();

        $antrean = $this->denganKunciPanggilan($hariIni, function () use ($hariIni) {
            $this->pastikanTidakAdaYangDipanggil($hariIni);

            $next = Antrean::where('tanggal_antrean', $hariIni)
                ->where('status', 'menunggu')
                ->orderBy('nomor_antrean')
                ->lockForUpdate()
                ->first();

            if (! $next) {
                $adaSisipan = Antrean::where('tanggal_antrean', $hariIni)
                    ->where('status', 'belum_hadir')->where('is_sisipan', true)->exists();

                abort(404, $adaSisipan
                    ? 'Tidak ada antrean menunggu. Masih ada nomor sisipan, gunakan Panggil ulang pada barisnya'
                    : 'Tidak ada antrean yang menunggu hari ini');
            }

            $next->update(['status' => 'dipanggil', 'jumlah_panggilan' => 1]);

            return $next;
        });

        $this->lupakanCache($hariIni);

        return $this->formatPanggilan($antrean->load('pasien:id,nama_lengkap,no_rekam_medis'));
    }

    /** A45: panggil ulang nomor sisipan (maksimal 3 panggilan termasuk panggilan pertama). */
    public function panggilUlang(int $id): array
    {
        $hariIni = now()->toDateString();

        $antrean = $this->denganKunciPanggilan($hariIni, function () use ($id, $hariIni) {
            $this->pastikanTidakAdaYangDipanggil($hariIni);

            $a = Antrean::lockForUpdate()->find($id);

            if (! $a) {
                abort(404, 'Antrean tidak ditemukan');
            }

            if ($a->status !== 'belum_hadir' || ! $a->is_sisipan) {
                abort(422, 'Hanya nomor sisipan (Belum Hadir) yang dapat dipanggil ulang');
            }

            if ($a->jumlah_panggilan >= TransisiStatus::MAKS_PANGGILAN) {
                abort(422, 'Nomor sudah dipanggil ' . TransisiStatus::MAKS_PANGGILAN . ' kali');
            }

            $a->update(['status' => 'dipanggil', 'jumlah_panggilan' => $a->jumlah_panggilan + 1]);

            return $a;
        });

        return $this->formatPanggilan($antrean->load('pasien:id,nama_lengkap,no_rekam_medis'));
    }

    /** A41-A43: Hadir / Belum Hadir (-> sisipan atau hangus) / Selesai, dengan guard transisi (A42). */
    public function ubahStatus(int $id, string $statusBaru): array
    {
        [$a, $hasil] = DB::transaction(function () use ($id, $statusBaru) {
            $a = Antrean::with('pasien:id,nama_lengkap,no_rekam_medis')->lockForUpdate()->find($id);

            if (! $a) {
                abort(404, 'Antrean tidak ditemukan');
            }

            $t = TransisiStatus::tentukan($a->status, $a->jumlah_panggilan, $statusBaru);

            $ubah = ['status' => $t['status']];
            if ($t['is_sisipan'] !== null) {
                $ubah['is_sisipan'] = $t['is_sisipan'];
            }
            $a->update($ubah);

            return [$a, $t['hasil']];
        });

        $pesan = match ($hasil) {
            'hadir'   => "Nomor {$a->nomor_tampil} ditandai hadir",
            'selesai' => "Nomor {$a->nomor_tampil} selesai dilayani",
            'sisipan' => "Nomor {$a->nomor_tampil} dipindahkan ke antrean sisipan",
            'hangus'  => "Nomor {$a->nomor_tampil} hangus setelah " . TransisiStatus::MAKS_PANGGILAN . ' kali dipanggil',
        };

        return ['pesan' => $pesan, 'data' => $this->formatPanggilan($a) + ['status' => $a->status]];
    }

    /** REQ-08 sisi petugas: hanya nomor yang masih menunggu (batas lain belum dikonfirmasi PO). */
    public function batalkanOlehAdmin(int $antreanId): Antrean
    {
        $antrean = DB::transaction(function () use ($antreanId) {
            $antrean = Antrean::lockForUpdate()->find($antreanId);

            if (! $antrean) {
                abort(404, 'Antrean tidak ditemukan');
            }

            if ($antrean->status !== 'menunggu') {
                abort(422, 'Antrean hanya dapat dibatalkan petugas saat berstatus menunggu');
            }

            $antrean->update(['status' => 'dibatalkan']);

            return $antrean;
        });

        $this->lupakanCache($antrean->tanggal_antrean->toDateString());

        return $antrean;
    }

    // ---------------------------------------------------------------- helper

    /** Lock mencegah dobel-klik / request bersamaan membuat 2 nomor berstatus dipanggil sekaligus. */
    private function denganKunciPanggilan(string $hariIni, callable $aksi)
    {
        try {
            return Cache::lock("panggil_antrean_{$hariIni}", 10)
                ->block(5, fn () => DB::transaction($aksi));
        } catch (LockTimeoutException) {
            abort(429, 'Sedang ada proses panggilan lain, coba lagi sebentar');
        }
    }

    private function pastikanTidakAdaYangDipanggil(string $hariIni): void
    {
        $sedang = Antrean::where('tanggal_antrean', $hariIni)->where('status', 'dipanggil')->first();

        if ($sedang) {
            abort(422, "Nomor {$sedang->nomor_tampil} masih berstatus dipanggil. Tandai Hadir atau Belum Hadir terlebih dahulu");
        }
    }

    /** Dipanggil setelah commit supaya polling pasien langsung melihat perubahan, bukan menunggu TTL 3 detik. */
    private function lupakanCache(string $hariIni): void
    {
        Cache::forget("antrean_berjalan_{$hariIni}");
        Cache::forget("antrean_menunggu_{$hariIni}");
    }

    private function kelompok(Antrean $a): string
    {
        if (in_array($a->status, ['selesai', 'dibatalkan', 'hangus'])) {
            return 'selesai';
        }

        return $a->is_sisipan ? 'sisipan' : 'menunggu';
    }

    private function aksi(Antrean $a, ?int $nextId, bool $adaDipanggil): array
    {
        return match ($a->status) {
            'menunggu'    => array_values(array_filter([$a->id === $nextId ? 'panggil' : null, 'batal'])),
            'dipanggil'   => ['hadir', 'belum_hadir'],
            'hadir'       => ['selesai'],
            'belum_hadir' => ($a->is_sisipan && $a->jumlah_panggilan < TransisiStatus::MAKS_PANGGILAN && ! $adaDipanggil)
                                ? ['panggil_ulang'] : [],
            default       => [],
        };
    }

    private function cocok(Antrean $a, string $q): bool
    {
        $q = mb_strtolower(trim($q));

        return str_contains(mb_strtolower($a->nomor_tampil), $q)
            || str_contains(mb_strtolower($a->pasien->nama_lengkap ?? ''), $q)
            || str_contains(mb_strtolower($a->pasien->no_rekam_medis ?? ''), $q);
    }

    private function formatPanggilan(Antrean $a): array
    {
        return [
            'id'               => $a->id,
            'nomor_tampil'     => $a->nomor_tampil,
            'nama'             => $a->pasien->nama_lengkap,
            'no_rm'            => $a->pasien->no_rekam_medis,
            'jumlah_panggilan' => $a->jumlah_panggilan,
        ];
    }
}