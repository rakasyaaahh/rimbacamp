<script>
// Auto-kompresi gambar >2 MB di browser sebelum form dikirim (batas request Vercel 4.5 MB)
(() => {
    const AMBANG_BYTE = 2 * 1024 * 1024;
    const TARGET_MAKS = 450 * 1024;
    const SISI_MAKS = 1280;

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

        const skala = Math.min(1, SISI_MAKS / Math.max(gambar.naturalWidth, gambar.naturalHeight));
        const kanvas = document.createElement('canvas');
        kanvas.width = Math.max(1, Math.round(gambar.naturalWidth * skala));
        kanvas.height = Math.max(1, Math.round(gambar.naturalHeight * skala));
        kanvas.getContext('2d').drawImage(gambar, 0, 0, kanvas.width, kanvas.height);
        URL.revokeObjectURL(gambar.src);

        let blob = null;
        for (const kualitas of [0.75, 0.6, 0.5, 0.42]) {
            blob = await kanvasKeBlob(kanvas, kualitas);
            if (blob && blob.size <= TARGET_MAKS) break;
        }

        // Masih terlalu besar: perkecil dimensi lalu kompres ulang
        if (blob && blob.size > TARGET_MAKS) {
            const kanvasKecil = document.createElement('canvas');
            kanvasKecil.width = Math.round(kanvas.width * 0.75);
            kanvasKecil.height = Math.round(kanvas.height * 0.75);
            kanvasKecil.getContext('2d').drawImage(kanvas, 0, 0, kanvasKecil.width, kanvasKecil.height);
            blob = await kanvasKeBlob(kanvasKecil, 0.6) || blob;
        }

        if (!blob || blob.size >= berkas.size) return berkas;

        return new File([blob], berkas.name.replace(/\.(png|webp|heic)$/i, '.jpg'), {
            type: 'image/jpeg',
            lastModified: Date.now(),
        });
    }

    function kunciTombol(form, terkunci) {
        form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach((tombol) => {
            if (terkunci) {
                if (!tombol.dataset.teksAsli) tombol.dataset.teksAsli = tombol.textContent;
                tombol.disabled = true;
                tombol.textContent = 'Mengompres gambar...';
            } else if (tombol.dataset.teksAsli) {
                tombol.disabled = false;
                tombol.textContent = tombol.dataset.teksAsli;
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

    document.addEventListener('change', async (event) => {
        const masukan = event.target;
        if (!masukan.matches('input[type="file"]')) return;

        const berkas = masukan.files && masukan.files[0];
        const form = masukan.closest('form');
        if (!berkas || !berkas.type.startsWith('image/') || berkas.size <= AMBANG_BYTE) return;

        if (form) kunciTombol(form, true);

        try {
            const hasil = await kompres(berkas);
            const pengalih = new DataTransfer();
            pengalih.items.add(hasil);
            masukan.files = pengalih.files;
            perbaruiPratinjau(masukan, hasil);
        } catch (galat) {
            // Biarkan file asli terkirim; validasi server & kompresi GD yang menangani
            console.warn('Kompresi gambar gagal, file asli dikirim:', galat);
        } finally {
            if (form) kunciTombol(form, false);
        }
    });
})();
</script>
