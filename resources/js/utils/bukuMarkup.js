// Penyunting teks Buku Tata Tertib: konversi antara blok terstruktur dan teks sederhana.
//
// Aturan penulisan (satu baris = satu unsur, baris kosong diabaikan):
//   ## Teks            -> subjudul
//   !! Teks            -> kotak informasi
//   1. Teks            -> daftar bernomor (butir berikut otomatis berurutan)
//      - Teks          -> (diawali spasi) anak butir dari butir bernomor di atasnya
//   - Teks             -> daftar poin
//   [] Teks            -> label/chip (satu baris satu label)
//   | A | B |          -> tabel (baris pertama = judul kolom)
//   Teks biasa         -> paragraf

export function blokKeTeks(blok) {
    const out = [];
    (blok || []).forEach((b) => {
        if (b.sub) out.push('## ' + b.sub);
        else if (b.p) out.push(b.p);
        else if (b.info) out.push('!! ' + b.info);
        else if (b.ol) {
            b.ol.forEach((it, i) => {
                if (typeof it === 'string') out.push(`${i + 1}. ${it}`);
                else {
                    out.push(`${i + 1}. ${it.t}`);
                    (it.sub || []).forEach((s) => out.push('   - ' + s));
                }
            });
        } else if (b.ul) b.ul.forEach((it) => out.push('- ' + it));
        else if (b.chips) b.chips.forEach((c) => out.push('[] ' + c));
        else if (b.tabel) {
            out.push('| ' + b.tabel.kepala.join(' | ') + ' |');
            b.tabel.baris.forEach((r) => out.push('| ' + r.join(' | ') + ' |'));
        }
        out.push('');
    });
    // Rapatkan: baris kosong hanya memisahkan blok berbeda jenis, sisanya dibuang saat parse.
    return out.join('\n').trim();
}

export function teksKeBlok(teks) {
    const blok = [];
    let terakhir = null; // { jenis, ref }
    const taruh = (jenis, buat) => {
        if (!terakhir || terakhir.jenis !== jenis) {
            const b = buat();
            blok.push(b);
            terakhir = { jenis, ref: b };
        }
        return terakhir.ref;
    };

    String(teks || '').split(/\r?\n/).forEach((mentah) => {
        if (!mentah.trim()) {
            terakhir = terakhir && ['ol', 'ul', 'chips', 'tabel'].includes(terakhir.jenis) ? terakhir : null;
            return;
        }
        const indent = /^\s{2,}/.test(mentah);
        const baris = mentah.trim();

        let m;
        if (indent && (m = baris.match(/^[-*]\s+(.*)$/)) && terakhir?.jenis === 'ol') {
            const daftar = terakhir.ref.ol;
            const butir = daftar[daftar.length - 1];
            if (typeof butir === 'string') daftar[daftar.length - 1] = { t: butir, sub: [m[1]] };
            else butir.sub.push(m[1]);
        } else if ((m = baris.match(/^##\s+(.*)$/))) {
            blok.push({ sub: m[1] });
            terakhir = null;
        } else if ((m = baris.match(/^!!\s+(.*)$/))) {
            blok.push({ info: m[1] });
            terakhir = null;
        } else if ((m = baris.match(/^\d+[.)]\s+(.*)$/))) {
            taruh('ol', () => ({ ol: [] })).ol.push(m[1]);
        } else if ((m = baris.match(/^[-*]\s+(.*)$/))) {
            taruh('ul', () => ({ ul: [] })).ul.push(m[1]);
        } else if ((m = baris.match(/^\[\]\s+(.*)$/))) {
            taruh('chips', () => ({ chips: [] })).chips.push(m[1]);
        } else if (baris.startsWith('|')) {
            const sel = baris.replace(/^\||\|$/g, '').split('|').map((x) => x.trim());
            if (sel.every((x) => /^:?-{2,}:?$/.test(x))) return; // baris pemisah markdown
            const t = taruh('tabel', () => ({ tabel: { kepala: null, baris: [] } })).tabel;
            if (!t.kepala) t.kepala = sel;
            else t.baris.push(sel);
        } else {
            blok.push({ p: baris });
            terakhir = null;
        }
    });

    return blok;
}
