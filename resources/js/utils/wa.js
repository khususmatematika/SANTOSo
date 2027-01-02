/** Nomor WhatsApp -> tautan wa.me (awalan 0 diubah menjadi 62). Kosong bila nomor tidak ada. */
export function waLink(nomor) {
    const digit = String(nomor ?? '').replace(/\D/g, '');
    if (!digit) return '';
    return 'https://wa.me/' + (digit.startsWith('0') ? '62' + digit.slice(1) : digit);
}

/** Tampilan nomor: +62812... */
export function waTampil(nomor) {
    const digit = String(nomor ?? '').replace(/\D/g, '');
    return digit ? '+' + (digit.startsWith('0') ? '62' + digit.slice(1) : digit) : '-';
}
