<div class="overflow-x-auto">
    <table class="w-full min-w-[640px] text-left text-sm">
        <thead>
            <tr class="text-xs text-muted">
                <th class="py-3 pr-4 w-24 font-medium">No. antrean</th>
                <th class="py-3 pr-4 font-medium">Pasien</th>
                <th class="py-3 pr-4 w-44 font-medium">Status</th>
                <th class="py-3 w-64 text-right font-medium">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-line border-t border-line">
            <template x-for="row in data.antrean" :key="row.id">
                <tr :class="row.kelompok === 'selesai' ? 'text-muted' : ''">
                    <td class="py-4 pr-4 text-lg font-bold tabular-nums pl-3"
                        :class="row.status === 'dipanggil' ? 'shadow-[inset_3px_0_0_#08CE56]' : ''"
                        x-text="row.nomor_tampil"></td>
                    <td class="py-4 pr-4">
                        <span class="block font-semibold text-ink" x-text="row.nama"></span>
                        <span class="text-xs text-muted tabular-nums" x-text="row.no_rm"></span>
                    </td>
                    <td class="py-4 pr-4">
                        <span class="block" :class="info(row).cls" x-text="info(row).label"></span>
                        <span class="text-xs text-muted" x-text="info(row).sub"></span>
                    </td>
                    <td class="py-4 text-right">
                        <template x-if="row.aksi.length === 0">
                            <span>&ndash;</span>
                        </template>
                        <template x-if="row.aksi.length > 0">
                            <div class="inline-flex items-center gap-0.5 p-0.5 rounded-lg bg-wash border border-line">
                                <template x-for="a in row.aksi" :key="a">
                                    <button type="button" @click="jalankan(a, row)"
                                            :disabled="busy || !tersedia(a)" :title="tersedia(a) ? '' : 'Belum tersedia'"
                                            :class="kelas(a)"
                                            class="px-3 py-1 rounded-md text-xs font-semibold text-muted transition-colors disabled:opacity-40 disabled:cursor-not-allowed"
                                            x-text="label(a)"></button>
                                </template>
                            </div>
                        </template>
                    </td>
                </tr>
            </template>
            <template x-if="!loading && data.antrean.length === 0">
                <tr>
                    <td colspan="4" class="py-10 text-center text-sm text-muted">Tidak ada antrean untuk ditampilkan.</td>
                </tr>
            </template>
        </tbody>
    </table>
</div>