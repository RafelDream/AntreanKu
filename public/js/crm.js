document.addEventListener("alpine:init", () => {
    const csrf = () =>
        document.querySelector('meta[name="csrf-token"]')?.content ?? "";

    async function api(url, method = "POST", body = null) {
        const headers = { Accept: "application/json", "X-CSRF-TOKEN": csrf() };
        if (body) headers["Content-Type"] = "application/json";

        const res = await fetch(url, {
            method,
            credentials: "same-origin",
            headers,
            body: body ? JSON.stringify(body) : undefined,
        });

        if (res.status === 401) {
            window.location.href = "/admin/login";
            throw new Error("Sesi berakhir, silakan login ulang");
        }
        if (res.status === 419) {
            window.location.reload();
            throw new Error("Sesi diperbarui, memuat ulang halaman");
        }

        let json = {};
        try {
            json = await res.json();
        } catch (_) {
            /* respons bukan JSON */
        }
        if (!res.ok) throw new Error(json.message || "Terjadi kesalahan");

        return json;
    }

    const urlStatus = (r) => `/api/admin/antrean/${r.id}/status`;

    const AKSI = {
        panggil: {
            label: "Panggil",
            url: () => "/api/admin/antrean/panggil",
            hover: "hover:bg-ink hover:text-white",
        },
        batal: {
            label: "Batal",
            url: (r) => `/api/admin/antrean/${r.id}/batal`,
            hover: "hover:bg-red-500 hover:text-white",
            konfirmasi: (r) => ({
                judul: "Batalkan antrean?",
                pesan: `Nomor ${r.nomor_tampil} atas nama ${r.nama} akan dibatalkan.`,
                tombol: "Ya, batalkan",
            }),
        },
        hadir: {
            label: "Hadir",
            url: urlStatus,
            body: { status: "hadir" },
            hover: "hover:bg-[#07b54c] hover:text-white",
        },
        belum_hadir: {
            label: "Belum",
            url: urlStatus,
            body: { status: "belum_hadir" },
            hover: "hover:bg-red-500 hover:text-white",
            // panggilan ke-3 yang tidak hadir menghanguskan nomor (tidak bisa dibalik)
            konfirmasi: (r) =>
                r.jumlah_panggilan >= 3
                    ? {
                          judul: "Hanguskan nomor?",
                          pesan: `Nomor ${r.nomor_tampil} sudah dipanggil 3 kali. Menandai Belum akan menghanguskan nomor ini.`,
                          tombol: "Ya, hanguskan",
                      }
                    : null,
        },
        selesai: {
            label: "Selesai",
            url: urlStatus,
            body: { status: "selesai" },
            hover: "hover:bg-[#07b54c] hover:text-white",
        },
        panggil_ulang: {
            label: "Panggil ulang",
            url: (r) => `/api/admin/antrean/${r.id}/panggil-ulang`,
            hover: "hover:bg-ink hover:text-white",
        },
    };

    Alpine.data("dashboardAntrean", () => ({
        filter: "semua",
        q: "",
        tabs: [
            { key: "semua", label: "Semua" },
            { key: "menunggu", label: "Menunggu" },
            { key: "sisipan", label: "Sisipan" },
            { key: "selesai", label: "Selesai / batal" },
        ],
        data: {
            sedang_dipanggil: null,
            ringkasan: { semua: 0, menunggu: 0, sisipan: 0, selesai: 0 },
            antrean: [],
        },
        loading: true,
        offline: false,
        busy: false,
        pesan: { teks: "", tipe: "ok" },
        dialog: { buka: false, judul: "", pesan: "", tombol: "", ya: null },
        seq: 0,
        timer: null,
        pesanTimer: null,

        init() {
            this.muat();
            this.timer = setInterval(() => {
                if (!document.hidden && !this.busy) this.muat();
            }, 5000);
        },

        destroy() {
            clearInterval(this.timer);
        },

        async muat() {
            const seq = ++this.seq; // abaikan respons lama yang datang terlambat
            const params = new URLSearchParams({ kelompok: this.filter });
            if (this.q.trim()) params.set("q", this.q.trim());

            try {
                const json = await api(`/api/admin/antrean?${params}`, "GET");
                if (seq !== this.seq) return;
                this.data = json.data;
                this.offline = false;
            } catch (e) {
                if (seq !== this.seq) return;
                if (e instanceof TypeError)
                    this.offline = true; // gagal jaringan
                else this.notif(e.message, "error");
            } finally {
                this.loading = false;
            }
        },

        pilihTab(key) {
            this.filter = key;
            this.muat();
        },

        label: (a) => AKSI[a]?.label ?? a,
        tersedia: (a) => !!AKSI[a]?.url,
        kelas: (a) => AKSI[a]?.hover ?? "",

        jalankan(a, row) {
            const def = AKSI[a];
            if (!def?.url || this.busy) return;

            const k = def.konfirmasi?.(row);
            if (k) {
                this.dialog = {
                    buka: true,
                    ...k,
                    ya: () => this.kirim(def, row),
                };
                this.$nextTick(() => this.$refs.btnKembali?.focus());
                return;
            }

            this.kirim(def, row);
        },

        panggilBerikutnya() {
            this.kirim(AKSI.panggil);
        },

        dialogYa() {
            const aksi = this.dialog.ya;
            this.tutupDialog();
            if (aksi) aksi();
        },

        tutupDialog() {
            this.dialog.buka = false;
        },

        async kirim(def, row = null) {
            if (this.busy) return;
            this.busy = true;

            try {
                const json = await api(def.url(row), "POST", def.body ?? null);
                this.notif(json.message || "Berhasil", "ok");
            } catch (e) {
                this.notif(
                    e instanceof TypeError
                        ? "Koneksi terputus, coba lagi"
                        : e.message,
                    "error",
                );
            } finally {
                this.busy = false;
                await this.muat();
            }
        },

        notif(teks, tipe = "ok") {
            this.pesan = { teks, tipe };
            clearTimeout(this.pesanTimer);
            this.pesanTimer = setTimeout(() => {
                this.pesan.teks = "";
            }, 4000);
        },

        info(r) {
            const ke = `Panggilan ke-${r.jumlah_panggilan}`;
            const sisipan = r.kelompok === "sisipan";

            switch (r.status) {
                case "menunggu":
                    return {
                        label: "Menunggu",
                        sub: "Belum dipanggil",
                        cls: "font-medium text-muted",
                    };
                case "dipanggil":
                    return {
                        label: "Dipanggil",
                        sub: sisipan
                            ? `Sisipan, ${ke.toLowerCase()} dari 3`
                            : ke,
                        cls: "font-semibold text-ink",
                    };
                case "hadir":
                    return {
                        label: "Hadir",
                        sub: "Sedang dilayani",
                        cls: "font-semibold text-brand-deep",
                    };
                case "belum_hadir":
                    return sisipan
                        ? {
                              label: "Sisipan",
                              sub: `${ke} dari 3`,
                              cls: "font-semibold text-warn",
                          }
                        : {
                              label: "Belum hadir",
                              sub: "Belum dipindah ke sisipan",
                              cls: "font-semibold text-warn",
                          };
                case "selesai":
                    return {
                        label: "Selesai",
                        sub: "",
                        cls: "font-medium text-brand-deep",
                    };
                case "dibatalkan":
                    return {
                        label: "Batal",
                        sub: "",
                        cls: "font-medium text-danger",
                    };
                case "hangus":
                    return {
                        label: "Hangus",
                        sub: `Dipanggil ${r.jumlah_panggilan} kali`,
                        cls: "font-medium text-muted",
                    };
                default:
                    return { label: r.status, sub: "", cls: "text-muted" };
            }
        },
    }));

    Alpine.data("riwayatAntrean", (tanggalAwal) => ({
        tanggal: tanggalAwal,
        status: "",
        q: "",
        baris: [],
        loading: true,
        offline: false,
        galat: "",
        seq: 0,

        init() {
            this.muat();
        },

        async muat() {
            if (!this.tanggal) return;

            const seq = ++this.seq;
            const params = new URLSearchParams({
                tanggal: this.tanggal,
                kelompok: "selesai",
            });
            if (this.q.trim()) params.set("q", this.q.trim());

            try {
                const json = await api(`/api/admin/antrean?${params}`, "GET");
                if (seq !== this.seq) return;
                this.baris = json.data.antrean;
                this.offline = false;
                this.galat = "";
            } catch (e) {
                if (seq !== this.seq) return;
                if (e instanceof TypeError) this.offline = true;
                else this.galat = e.message;
            } finally {
                this.loading = false;
            }
        },

        kode(r) {
            return r.status === "dibatalkan" ? "batal" : r.status;
        },

        get tampil() {
            return this.status
                ? this.baris.filter((r) => this.kode(r) === this.status)
                : this.baris;
        },

        info(r) {
            const sub =
                r.jumlah_panggilan > 0
                    ? `Dipanggil ${r.jumlah_panggilan} kali`
                    : "Belum dipanggil";
            if (r.status === "selesai")
                return {
                    label: "Selesai",
                    sub,
                    cls: "font-medium text-brand-deep",
                };
            if (r.status === "dibatalkan")
                return { label: "Batal", sub, cls: "font-medium text-danger" };
            return { label: "Hangus", sub, cls: "font-medium text-muted" };
        },
    }));
});
