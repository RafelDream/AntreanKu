<div class="min-h-6 pb-3 text-sm" aria-live="polite">
    <p x-show="offline" x-cloak class="text-warn">Koneksi terputus. Data terakhir ditampilkan, mencoba lagi otomatis.</p>
    <p x-show="pesan.teks" x-cloak x-text="pesan.teks"
       :class="pesan.tipe === 'error' ? 'text-danger' : 'text-brand-deep'" class="font-medium"></p>
</div>