@extends('layouts.crm')

@section('title', 'Riwayat antrean')

@section('content')
    <div x-data="riwayatAntrean('{{ \Carbon\Carbon::now()->format('Y-m-d') }}')">
        <div class="border-t-4 border-ink pt-5 pb-6">
            <h1 class="text-2xl font-bold tracking-tight">Riwayat antrean</h1>
            <p class="mt-1 text-sm text-muted">Pasien yang sudah selesai dilayani, dibatalkan, atau hangus.</p>
        </div>

        <div class="pb-3 text-sm" aria-live="polite">
            <p x-show="offline" x-cloak class="text-warn">Koneksi terputus. Coba muat ulang beberapa saat lagi.</p>
            <p x-show="galat" x-cloak x-text="galat" class="text-danger"></p>
        </div>

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-line">
            <div class="flex flex-wrap gap-3">
                <input type="date" aria-label="Tanggal" x-model="tanggal" @change="muat()"
                       class="px-3 py-1.5 rounded border border-line text-sm">
                <select aria-label="Status" x-model="status" class="px-3 py-1.5 rounded border border-line text-sm">
                    <option value="">Semua status</option>
                    <option value="selesai">Selesai</option>
                    <option value="batal">Batal</option>
                    <option value="hangus">Hangus</option>
                </select>
            </div>
            <input type="search" x-model="q" @input.debounce.300ms="muat()" aria-label="Cari pasien" placeholder="Cari nama atau No. RM"
                   class="w-full sm:w-64 px-3 py-1.5 rounded border border-line text-sm placeholder:text-muted/70">
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[600px] text-left text-sm">
                <thead>
                    <tr class="text-xs text-muted">
                        <th class="py-3 pr-4 w-24 font-medium">No. antrean</th>
                        <th class="py-3 pr-4 font-medium">Pasien</th>
                        <th class="py-3 pr-4 w-44 font-medium">Status</th>
                        <th class="py-3 w-28 text-right font-medium">Waktu</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line border-t border-line">
                    <template x-for="row in tampil" :key="row.id">
                        <tr>
                            <td class="py-4 pr-4 text-lg font-bold tabular-nums" x-text="row.nomor_tampil"></td>
                            <td class="py-4 pr-4">
                                <span class="block font-semibold" x-text="row.nama"></span>
                                <span class="text-xs text-muted tabular-nums" x-text="row.no_rm"></span>
                            </td>
                            <td class="py-4 pr-4">
                                <span class="block" :class="info(row).cls" x-text="info(row).label"></span>
                                <span class="text-xs text-muted" x-text="info(row).sub"></span>
                            </td>
                            <td class="py-4 text-right tabular-nums" x-text="row.waktu ? row.waktu + ' WIB' : '-'"></td>
                        </tr>
                    </template>
                    <template x-if="!loading && tampil.length === 0">
                        <tr>
                            <td colspan="4" class="py-10 text-center text-sm text-muted">Tidak ada riwayat pada tanggal ini.</td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>
@endsection