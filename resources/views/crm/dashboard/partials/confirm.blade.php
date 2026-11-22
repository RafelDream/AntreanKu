<div x-show="dialog.buka" x-cloak @click.self="tutupDialog()"
     class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 px-4"
     role="dialog" aria-modal="true" aria-labelledby="dialog-judul">
    <div class="w-full max-w-sm rounded-lg bg-white border border-line p-6">
        <h2 id="dialog-judul" class="text-lg font-bold" x-text="dialog.judul"></h2>
        <p class="mt-2 text-sm text-muted" x-text="dialog.pesan"></p>
        <div class="mt-6 flex justify-end gap-3">
            <button type="button" x-ref="btnKembali" @click="tutupDialog()"
                    class="px-4 py-2 rounded border border-line text-sm font-semibold hover:bg-wash">Kembali</button>
            <button type="button" @click="dialogYa()"
                    class="px-4 py-2 rounded bg-danger text-white text-sm font-semibold hover:opacity-90" x-text="dialog.tombol"></button>
        </div>
    </div>
</div>
