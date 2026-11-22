<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\BatalAntreanRequest;
use App\Services\AntreanService;
use App\Http\Requests\DaftarAntreanRequest;

class AntreanController extends Controller
{
    public function __construct(private AntreanService $antreanService) {}

    public function status(string $token)
    {
        $data = $this->antreanService->getStatus($token);

        return response()->json(['success' => true, 'data' => $data]);
    }

    public function batalkanOlehPasien(BatalAntreanRequest $request)
    {
        $antrean = $this->antreanService->batalkanOlehPasien($request->token);

        return response()->json([
            'success' => true,
            'message' => 'Antrean berhasil dibatalkan',
            'data'    => ['nomor_antrean' => $antrean->nomor_antrean],
        ]);
    }

    public function batalkanOlehAdmin(int $id)
    {
        $antrean = $this->antreanService->batalkanOlehAdmin($id);

        return response()->json([
            'success' => true,
            'message' => 'Antrean berhasil dibatalkan oleh petugas',
            'data' => ['nomor_antrean' => $antrean->nomor_antrean],
        ]);
    }
    
    public function index(DaftarAntreanRequest $request)
    {
        $data = $this->antreanService->daftarAdmin(
            $request->validated('tanggal'),
            $request->validated('kelompok') ?? 'semua',
            $request->validated('q'),
        );

        return response()->json(['success' => true, 'data' => $data]);
    }

    public function panggil()
    {
        $data = $this->antreanService->panggilBerikutnya();

        return response()->json([
            'success' => true,
            'message' => "Nomor {$data['nomor_tampil']} dipanggil",
            'data'    => $data,
        ]);
    }
}