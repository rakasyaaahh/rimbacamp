<script>
// Auto-kompresi gambar di browser (>250 KB atau >1000px) sebelum form dikirim
// Menjaga total payload (KTP + Bukti Bayar) jauh di bawah batas 4,5 MB Vercel Serverless
(() => {
    const AMBANG_BYTE = 250 * 1024;
    const TARGET_MAKS = 200 * 1024;
    const SISI_MAKS = 1000;
    const prosesAktif = new WeakMap();

    function kanvasKeBlob(kanvas, kualitas) {
        return new Promise((selesai) => kanvas.toBlob((blob) => selesai(blob), 'image/jpeg', kualitas));
    }

    async function kompres(berkas) {
        const gambar = await new Promise((selesai, gagal) => {
            const el = new Image();
            el.onload = () => selesai(el);
            el.onerror = gagal;
            el.src = URL.createObjectURL(berkas);
        });

        const sisiTerpanjang = Math.max(gambar.naturalWidth, gambar.naturalHeight);
        if (sisiTerpanjang <= SISI_MAKS && berkas.size <= AMBANG_BYTE) {
            URL.revokeObjectURL(gambar.src);
            return berkas;
        }

        const skala = Math.min(1, SISI_MAKS / sisiTerpanjang);
        const kanvas = document.createElement('canvas');
        kanvas.width = Math.max(1, Math.round(gambar.naturalWidth * skala));
        kanvas.height = Math.max(1, Math.round(gambar.naturalHeight * skala));

        const ctx = kanvas.getContext('2d');
        ctx.fillStyle = '#FFFFFF';
        ctx.fillRect(0, 0, kanvas.width, kanvas.height);
        ctx.drawImage(gambar, 0, 0, kanvas.width, kanvas.height);
        URL.revokeObjectURL(gambar.src);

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
            ctxKecil.fillStyle = '#FFFFFF';
            ctxKecil.fillRect(0, 0, kanvasKecil.width, kanvasKecil.height);
            ctxKecil.drawImage(kanvas, 0, 0, kanvasKecil.width, kanvasKecil.height);
            blob = (await kanvasKeBlob(kanvasKecil, 0.6)) || blob;
        }

        if (!blob || blob.size >= berkas.size) return berkas;

        return new File([blob], berkas.name.replace(/\.(png|webp|heic|jpeg)$/i, '.jpg'), {
            type: 'image/jpeg',
            lastModified: Date.now(),
        });
    }

    function kunciTombol(form, terkunci) {
        if (!form) return;
        form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach((tombol) => {
            if (terkunci) {
                if (!tombol.dataset.teksAsli) tombol.dataset.teksAsli = tombol.textContent;
                tombol.disabled = true;
                tombol.textContent = 'Mengompres gambar...';
            } else if (tombol.dataset.teksAsli) {
                tombol.disabled = false;
                tombol.textContent = tombol.dataset.teksAsli;
                delete tombol.dataset.teksAsli;
            }
        });
    }

    function perbaruiPratinjau(masukan, berkas) {
        const label = masukan.closest('label') || masukan.closest('form');
        if (!label) return;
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

    document.addEventListener('change', (event) => {
        const masukan = event.target;
        if (!(masukan instanceof HTMLInputElement) || masukan.type !== 'file') return;

        const berkas = masukan.files && masukan.files[0];
        const form = masukan.closest('form');
        if (!berkas || !berkas.type.startsWith('image/')) return;

        const tugas = (async () => {
            if (form) kunciTombol(form, true);
            try {
                const hasil = await kompres(berkas);
                if (hasil !== berkas) {
                    const pengalih = new DataTransfer();
                    pengalih.items.add(hasil);
                    masukan.files = pengalih.files;
                }
                perbaruiPratinjau(masukan, hasil);
            } catch (galat) {
                console.warn('Kompresi gambar di browser gagal, file asli dikirim ke server:', galat);
            } finally {
                if (form) kunciTombol(form, false);
                prosesAktif.delete(masukan);
            }
        })();

        prosesAktif.set(masukan, tugas);
    });
})();
</script>
