<script>
// Auto-kompresi gambar di browser (>250 KB atau >1000px) sebelum form dikirim
// Aman terhadap timeout, multi-file serentak, dan tidak merusak isi tombol submit
(() => {
    const AMBANG_BYTE = 250 * 1024;
    const TARGET_MAKS = 200 * 1024;
    const SISI_MAKS = 1000;
    const TIMEOUT_MS = 6000;

    function kanvasKeBlob(kanvas, kualitas) {
        return new Promise((selesai) => {
            try {
                kanvas.toBlob((blob) => selesai(blob), 'image/jpeg', kualitas);
            } catch {
                selesai(null);
            }
        });
    }

    async function kompresInti(berkas) {
        let objectUrl = null;
        try {
            objectUrl = URL.createObjectURL(berkas);
            const gambar = await new Promise((selesai, gagal) => {
                const el = new Image();
                el.onload = () => selesai(el);
                el.onerror = () => gagal(new Error('Gagal memuat gambar'));
                el.src = objectUrl;
            });

            const sisiTerpanjang = Math.max(gambar.naturalWidth || 0, gambar.naturalHeight || 0);
            if (!sisiTerpanjang || (sisiTerpanjang <= SISI_MAKS && berkas.size <= AMBANG_BYTE)) {
                return berkas;
            }

            const skala = Math.min(1, SISI_MAKS / sisiTerpanjang);
            const kanvas = document.createElement('canvas');
            kanvas.width = Math.max(1, Math.round(gambar.naturalWidth * skala));
            kanvas.height = Math.max(1, Math.round(gambar.naturalHeight * skala));

            const ctx = kanvas.getContext('2d');
            if (!ctx) return berkas;

            ctx.fillStyle = '#FFFFFF';
            ctx.fillRect(0, 0, kanvas.width, kanvas.height);
            ctx.drawImage(gambar, 0, 0, kanvas.width, kanvas.height);

            let blob = null;
            for (const kualitas of [0.75, 0.62, 0.5, 0.4]) {
                blob = await kanvasKeBlob(kanvas, kualitas);
                if (blob && blob.size <= TARGET_MAKS) break;
            }

            if (blob && blob.size > TARGET_MAKS) {
                const kanvasKecil = document.createElement('canvas');
                kanvasKecil.width = Math.max(1, Math.round(kanvas.width * 0.75));
                kanvasKecil.height = Math.max(1, Math.round(kanvas.height * 0.75));
                const ctxKecil = kanvasKecil.getContext('2d');
                if (ctxKecil) {
                    ctxKecil.fillStyle = '#FFFFFF';
                    ctxKecil.fillRect(0, 0, kanvasKecil.width, kanvasKecil.height);
                    ctxKecil.drawImage(kanvas, 0, 0, kanvasKecil.width, kanvasKecil.height);
                    blob = (await kanvasKeBlob(kanvasKecil, 0.6)) || blob;
                }
            }

            if (!blob || blob.size === 0 || blob.size >= berkas.size) {
                return berkas;
            }

            return new File([blob], berkas.name.replace(/\.(png|webp|heic|jpeg)$/i, '.jpg'), {
                type: 'image/jpeg',
                lastModified: Date.now(),
            });
        } finally {
            if (objectUrl) {
                URL.revokeObjectURL(objectUrl);
            }
        }
    }

    async function kompresDenganBatasWaktu(berkas) {
        return Promise.race([
            kompresInti(berkas),
            new Promise((selesai) => window.setTimeout(() => selesai(berkas), TIMEOUT_MS)),
        ]);
    }

    function aturStatusKompresForm(form, delta) {
        if (!form) return;
        const jumlahBaru = Math.max(0, (Number.parseInt(form.dataset.kompresAktif || '0', 10) || 0) + delta);
        form.dataset.kompresAktif = String(jumlahBaru);

        const sedangKompres = jumlahBaru > 0;
        form.dispatchEvent(new CustomEvent('kompres-status', {
            bubbles: true,
            detail: { aktif: sedangKompres },
        }));

        // Jangan timpa DOM tombol pada form dengan handler kustom (seperti checkout)
        if (form.hasAttribute('data-custom-submit')) return;

        form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach((tombol) => {
            if (sedangKompres) {
                tombol.dataset.kompresLocked = '1';
                tombol.disabled = true;
                tombol.setAttribute('aria-busy', 'true');
            } else if (tombol.dataset.kompresLocked === '1') {
                delete tombol.dataset.kompresLocked;
                tombol.disabled = false;
                tombol.removeAttribute('aria-busy');
            }
        });
    }

    function perbaruiPratinjau(masukan, berkas) {
        const label = masukan.closest('label') || masukan.closest('form');
        if (!label || !berkas) return;
        const gambar = label.querySelector('[data-pratinjau-gambar]');
        if (gambar) {
            gambar.src = URL.createObjectURL(berkas);
            gambar.classList.remove('hidden');
        }
        const ikon = label.querySelector('[data-pratinjau-ikon]');
        if (ikon) ikon.classList.add('hidden');
        const nama = label.querySelector('[data-pratinjau-nama]');
        if (nama) nama.textContent = berkas.name;
    }

    document.addEventListener('change', async (event) => {
        const masukan = event.target;
        if (!(masukan instanceof HTMLInputElement) || masukan.type !== 'file') return;

        const berkas = masukan.files && masukan.files[0];
        const form = masukan.closest('form');
        if (!berkas || !berkas.type.startsWith('image/')) return;

        // Tampilkan pratinjau segera agar respons terasa instan
        perbaruiPratinjau(masukan, berkas);

        aturStatusKompresForm(form, 1);

        try {
            const hasil = await kompresDenganBatasWaktu(berkas);
            if (hasil && hasil !== berkas && typeof DataTransfer !== 'undefined') {
                try {
                    const pengalih = new DataTransfer();
                    pengalih.items.add(hasil);
                    if (pengalih.files && pengalih.files.length > 0) {
                        masukan.files = pengalih.files;
                        perbaruiPratinjau(masukan, hasil);
                    }
                } catch (galatTransfer) {
                    // Fallback aman: pertahankan file asli di masukan.files
                    console.warn('DataTransfer tidak didukung penuh, memakai berkas asli:', galatTransfer);
                }
            }
        } catch (galat) {
            console.warn('Kompresi gambar di browser gagal, berkas asli tetap dipakai:', galat);
        } finally {
            aturStatusKompresForm(form, -1);
            masukan.dispatchEvent(new CustomEvent('file-siap', {
                bubbles: true,
                detail: { name: masukan.name, hasFile: Boolean(masukan.files && masukan.files.length > 0) },
            }));
        }
    });
})();
</script>
