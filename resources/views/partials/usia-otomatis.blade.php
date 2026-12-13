{{-- Fungsi Alpine untuk kolom tanggal lahir berformat dd/mm/yyyy dan perhitungan usia otomatis.
     (Hanya tampilan; server tetap memeriksa dan menghitung ulang usianya.)
     Parameter kedua (opsional) = daftar formulir [{nama, min, max}] untuk menampilkan formulir yang cocok. --}}
<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('usiaOtomatis', (awal = '', daftar = []) => ({
            lahir: awal,      // teks yang diketik, bentuknya dd/mm/yyyy
            daftar: daftar,

            // Ambil angka saja, lalu sisipkan garis miring: 15032000 menjadi 15/03/2000
            formatTanggal(teks) {
                const d = String(teks).replace(/\D/g, '').slice(0, 8);
                if (d.length > 4) return d.slice(0, 2) + '/' + d.slice(2, 4) + '/' + d.slice(4);
                if (d.length > 2) return d.slice(0, 2) + '/' + d.slice(2);
                return d;
            },

            // usia dalam angka (null kalau belum lengkap, tidak ada di kalender, atau di masa depan)
            get angka() {
                const m = /^(\d{2})\/(\d{2})\/(\d{4})$/.exec(this.lahir);
                if (!m) return null;
                const d = +m[1], mo = +m[2], y = +m[3];
                const t = new Date(y, mo - 1, d);
                if (t.getFullYear() !== y || t.getMonth() !== mo - 1 || t.getDate() !== d) return null;
                const n = new Date();
                let u = n.getFullYear() - y;
                const sel = (n.getMonth() + 1) - mo;
                if (sel < 0 || (sel === 0 && n.getDate() < d)) u--;
                return u >= 0 ? u : null;
            },

            get usia() {
                return this.angka === null ? '-' : this.angka + ' tahun';
            },

            // null = belum ada yang perlu ditampilkan, objek = formulir cocok, false = usia di luar rentang
            get formulir() {
                if (this.angka === null || this.daftar.length === 0) return null;
                const cocok = this.daftar.find(f =>
                    (f.min === null || this.angka >= f.min) &&
                    (f.max === null || this.angka <= f.max)
                );
                return cocok ?? false;
            },
        }));
    });
</script>
