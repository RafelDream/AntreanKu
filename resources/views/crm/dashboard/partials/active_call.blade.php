<section class="border-t-4 border-ink pt-5 pb-8 flex flex-col md:flex-row md:items-center justify-between gap-6" aria-live="polite">
    <template x-if="data.sedang_dipanggil">
        <div class="flex items-center gap-6">
            <p class="text-6xl font-bold tabular-nums tracking-tight" x-text="data.sedang_dipanggil.nomor_tampil"></p>
            <div>
                <p class="text-xl font-semibold" x-text="data.sedang_dipanggil.nama"></p>
                <p class="text-sm text-muted tabular-nums"
                   x-text="`${data.sedang_dipanggil.no_rm ?? '-'}, dipanggil ${data.sedang_dipanggil.jumlah_panggilan} kali`"></p>
            </div>
        </div>
    </template>
    <template x-if="!data.sedang_dipanggil">
        <div>
            <p class="text-2xl font-semibold text-muted">Belum ada nomor yang dipanggil</p>
            <p class="text-sm text-muted">Tekan "Panggil berikutnya" untuk memanggil antrean terdepan.</p>
        </div>
    </template>

    <div>
        <div class="flex gap-3">
            <button type="button" disabled title="Belum tersedia"
                    class="px-4 py-2.5 rounded border border-line text-sm font-semibold hover:bg-wash disabled:opacity-40 disabled:cursor-not-allowed">Panggil ulang</button>
            <button type="button" @click="panggilBerikutnya()" :disabled="busy || !!data.sedang_dipanggil"
                    class="px-4 py-2.5 rounded bg-ink text-white text-sm font-semibold hover:bg-black disabled:opacity-40 disabled:cursor-not-allowed">Panggil berikutnya</button>
        </div>
        <p x-show="data.sedang_dipanggil" x-cloak class="mt-2 text-xs text-muted md:text-right">Tandai Hadir atau Belum dulu sebelum memanggil nomor berikutnya.</p>
    </div>
</section>