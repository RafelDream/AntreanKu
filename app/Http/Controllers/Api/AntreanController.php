<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\BatalAntreanRequest;
use App\Http\Requests\DaftarAntreanRequest;
use App\Http\Requests\UbahStatusRequest;
use App\Services\AntreanService;

class AntreanController extends Controller
{
    public function __construct(private AntreanService $antreanService) {}

    //  pasien (publik, berbasis token)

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

    //  petugas (grup /api/admin, auth:sanctum)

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

    public function panggilUlang(int $id)
    {
        $data = $this->antreanService->panggilUlang($id);

        return response()->json([
            'success' => true,
            'message' => "Nomor {$data['nomor_tampil']} dipanggil ulang (panggilan ke-{$data['jumlah_panggilan']})",
            'data'    => $data,
        ]);
    }

    public function ubahStatus(UbahStatusRequest $request, int $id)
    {
        $hasil = $this->antreanService->ubahStatus($id, $request->validated('status'));

        return response()->json(['success' => true, 'message' => $hasil['pesan'], 'data' => $hasil['data']]);
    }

    public function batalkanOlehAdmin(int $id)
    {
        $antrean = $this->antreanService->batalkanOlehAdmin($id);

        return response()->json([
            'success' => true,
            'message' => "Nomor {$antrean->nomor_tampil} dibatalkan oleh petugas",
            'data'    => ['nomor_antrean' => $antrean->nomor_antrean],
        ]);
    }
}
