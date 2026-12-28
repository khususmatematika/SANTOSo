// Label & warna status kehadiran/pelanggaran yang dipakai bersama oleh banyak halaman.

export const STATUS_KEHADIRAN = {
    hadir: { label: 'Hadir', kelas: 'bg-green-100 text-green-700' },
    dispen: { label: 'Dispen', kelas: 'bg-blue-100 text-blue-700' },
    sakit: { label: 'Sakit', kelas: 'bg-yellow-100 text-yellow-700' },
    izin: { label: 'Izin', kelas: 'bg-purple-100 text-purple-700' },
    alpa: { label: 'Alpa', kelas: 'bg-red-100 text-red-700' },
    tidak_masuk: { label: 'Tidak Masuk', kelas: 'bg-orange-100 text-orange-700' },
};

export function labelStatus(status) {
    return STATUS_KEHADIRAN[status]?.label ?? status;
}

export function kelasStatus(status) {
    return STATUS_KEHADIRAN[status]?.kelas ?? 'bg-neutral-100 text-neutral-600';
}

export const KATEGORI_PELANGGARAN = {
    ringan: 'bg-yellow-100 text-yellow-700',
    sedang: 'bg-orange-100 text-orange-700',
    berat: 'bg-red-100 text-red-700',
};

export const NAMA_HARI = { 1: 'Senin', 2: 'Selasa', 3: 'Rabu', 4: 'Kamis', 5: 'Jumat', 6: 'Sabtu' };
