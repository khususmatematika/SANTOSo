const esc = (t) => String(t ?? '').replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));

let kopCache = null;
async function ambilKop() {
    if (kopCache) return kopCache;
    try {
        kopCache = (await window.axios.get(route('cetak.kop'))).data;
    } catch (e) {
        kopCache = { baris: [], logo: null, tinggi: 62 };
    }
    return kopCache;
}

function htmlKop(kop) {
    const baris = (kop.baris ?? []).map((b) => `<div style="font-size:${b.ukuran}px;font-weight:${b.tebal ? 'bold' : 'normal'};line-height:1.2">${esc(b.teks)}</div>`).join('');
    if (!baris) return '';
    const logo = kop.logo ? `<img src="${kop.logo}" style="height:${kop.tinggi}px">` : '';
    const lebar = kop.logo ? '80px' : '0';
    return `<table style="border:none;border-bottom:3px double #000;margin-bottom:12px"><tr><td style="border:none;width:${lebar};padding:0 0 6px 0;vertical-align:middle">${logo}</td><td style="border:none;text-align:center;vertical-align:middle;padding:0 ${lebar} 6px 0">${baris}</td></tr></table>`;
}

const GAYA = 'body{font-family:Arial,sans-serif;margin:0;color:#111;font-size:12px}h2{margin:0}h3{margin:2px 0 12px;font-weight:normal;color:#444;font-size:12px}table{border-collapse:collapse;width:100%}th,td{border:1px solid #444;padding:4px 6px;text-align:left;vertical-align:top}th{background:#eee}.ttd{display:flex;justify-content:space-around;margin-top:40px;text-align:center}.ttd div{min-width:160px}';

function bukaJendela() {
    const w = window.open('', '_blank', 'width=1000,height=700');
    if (!w) {
        alert('Pop-up diblokir browser. Izinkan pop-up untuk mencetak.');
        return null;
    }
    w.document.write('<p style="font-family:Arial">Menyiapkan cetakan...</p>');
    return w;
}

function tulis(w, judul, isi, ukuranHalaman) {
    w.document.open();
    w.document.write(`<html><head><title>${esc(judul)}</title><style>${GAYA}@page{size:${ukuranHalaman};margin:12mm}</style></head><body>${isi}<script>window.onload=function(){window.print()}<\/script></body></html>`);
    w.document.close();
}

/** Cetak daftar berbentuk tabel (A4 landscape, dengan kop). kolom: [{ k: 'kunci', t: 'Judul' }] */
export async function cetakDaftar({ judul, subjudul = '', kolom, baris, ttd = [] }) {
    const w = bukaJendela();
    if (!w) return;
    const kop = await ambilKop();
    const kepala = `<th style="width:28px">No</th>` + kolom.map((c) => `<th>${esc(c.t)}</th>`).join('');
    const isi = baris.length
        ? baris.map((b, i) => `<tr><td>${i + 1}</td>${kolom.map((c) => `<td>${esc(b[c.k])}</td>`).join('')}</tr>`).join('')
        : `<tr><td colspan="${kolom.length + 1}" style="text-align:center">Tidak ada data.</td></tr>`;
    const tanda = ttd.length ? `<div class="ttd">${ttd.map((t) => `<div>${esc(t)}<br><br><br><br>(................................)</div>`).join('')}</div>` : '';
    tulis(w, judul, `${htmlKop(kop)}<h2 style="text-align:center">${esc(judul)}</h2><h3 style="text-align:center">${esc(subjudul)}</h3><table><thead><tr>${kepala}</tr></thead><tbody>${isi}</tbody></table><p style="margin-top:8px;color:#666">Dicetak ${esc(new Date().toLocaleString('id-ID'))}</p>${tanda}`, 'A4 landscape');
}

/** Cetak satu surat/slip (A4 portrait, dengan kop). baris: [[label, nilai], ...] */
export async function cetakSurat({ judul, pembuka = '', baris, ttd = [] }) {
    const w = bukaJendela();
    if (!w) return;
    const kop = await ambilKop();
    const tabel = baris.map(([l, v]) => `<tr><td style="border:none;padding:4px 12px 4px 0;width:140px">${esc(l)}</td><td style="border:none;padding:4px 0">: ${esc(v)}</td></tr>`).join('');
    const tanda = ttd.length ? `<div class="ttd" style="justify-content:flex-end">${ttd.map((t) => `<div>${esc(t)}<br><br><br><br>(................................)</div>`).join('')}</div>` : '';
    tulis(w, judul, `${htmlKop(kop)}<h2 style="text-align:center;text-decoration:underline">${esc(judul)}</h2>${pembuka ? `<p style="margin-top:14px">${esc(pembuka)}</p>` : ''}<table style="border:none;margin-top:8px">${tabel}</table>${tanda}`, 'A4 portrait');
}

/** Cetak banyak slip sekaligus: A4 portrait, 2 slip per lembar, tiap slip berkop. slips: [{ judul, pembuka, baris:[[l,v]], ttd:[] }] */
export async function cetakSlipBanyak(slips) {
    const w = bukaJendela();
    if (!w) return;
    const kop = await ambilKop();
    const blok = slips.map((sl) => {
        const tabel = sl.baris.map(([l, v]) => `<tr><td style="border:none;padding:3px 12px 3px 0;width:120px">${esc(l)}</td><td style="border:none;padding:3px 0">: ${esc(v)}</td></tr>`).join('');
        const tanda = (sl.ttd ?? []).length ? `<div class="ttd" style="justify-content:flex-end;margin-top:22px">${sl.ttd.map((t) => `<div>${esc(t)}<br><br><br>(................................)</div>`).join('')}</div>` : '';
        return `<div class="slip">${htmlKop(kop)}<h2 style="text-align:center;text-decoration:underline">${esc(sl.judul)}</h2>${sl.pembuka ? `<p style="margin:10px 0 4px">${esc(sl.pembuka)}</p>` : ''}<table style="border:none">${tabel}</table>${tanda}</div>`;
    }).join('');
    tulis(w, slips[0]?.judul ?? 'Slip', `<style>.slip{height:128mm;box-sizing:border-box;padding-bottom:6mm;border-bottom:1px dashed #888;margin-bottom:6mm;page-break-inside:avoid;overflow:hidden}.slip:nth-child(2n){page-break-after:always;border-bottom:none}</style>${blok}`, 'A4 portrait');
}
