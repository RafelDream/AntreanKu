<?php

namespace App\Console\Commands;

use App\Models\Antrean;
use Illuminate\Console\Command;
use App\Services\AntreanService;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class SimulasiPanggilAntrean extends Command
{
    protected $signature = 'antrean:panggil';
    protected $description = 'Simulasi admin memanggil nomor antrean berikutnya (dipakai sebelum Dashboard Admin Sprint 4 jadi)';

    public function handle(AntreanService $service): int
    {
        try {
            $a = $service->panggilBerikutnya();
            $this->info("Nomor {$a['nomor_tampil']} dipanggil.");
        } catch (HttpExceptionInterface $e) {
            $this->warn($e->getMessage());
        }

        return self::SUCCESS;
    }
}