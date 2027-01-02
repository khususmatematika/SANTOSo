// Isi Buku Tata Tertib Murid SMA Negeri 1 Turen (ditetapkan 1 Juli 2026).
// Tabel skor pelanggaran (O) dan tahapan pembinaan/SP (P) diambil dari database agar selalu mengikuti aturan poin tatib.

export const BUKU = {
    judul: 'Buku Tata Tertib Murid',
    sekolah: 'SMA Negeri 1 Turen',
    penetapan: '1 Juli 2026',
    // Bab A - N (teks). Bab O dan P (skoring, tahapan) disisipkan halaman dari database.
    bab: [
        { id: 'a', huruf: 'A', judul: 'Ketentuan Umum', ikon: 'gavel', blok: [
            { ol: [
                'Tata Tertib murid dalam buku ini adalah peraturan yang berlaku dan wajib ditaati oleh setiap murid SMA Negeri 1 Turen.',
                'Tata Tertib murid dimaksudkan sebagai pedoman bagi murid dalam bersikap, bertingkah laku, bertindak, berbicara dan melaksanakan kegiatan sehari-hari di sekolah dalam menciptakan iklim dan kultur sekolah yang menunjang kegiatan pembelajaran yang efektif.',
                'Tata Tertib murid dibuat berdasarkan nilai-nilai yang dianut sekolah dan masyarakat sekitar yang meliputi nilai ketaqwaan, sopan santun, keamanan dan nilai-nilai yang mendukung kegiatan pembelajaran yang efektif.',
                'Skor adalah nilai tertentu yang diberikan kepada murid terhadap pelanggaran tata tertib maupun penghargaan terhadap prestasi akademik dan non akademik serta penghargaan atas pengabdiannya sebagai pengurus organisasi yang ada di lingkungan sekolah.',
                'Setiap murid wajib melaksanakan ketentuan yang tercantum dalam tata tertib ini secara konsekuen dan penuh tanggung jawab.',
            ] },
        ] },
        { id: 'b', huruf: 'B', judul: 'Pakaian Seragam Sekolah', ikon: 'checkroom', blok: [
            { sub: 'Seragam sekolah' },
            { p: 'Murid wajib mengenakan pakaian seragam sekolah sesuai ketentuan. Model sopan dan sesuai dengan yang ditetapkan sekolah (seragam dari sekolah).' },
            { tabel: { kepala: ['Hari', 'Seragam'], baris: [
                ['Senin dan Kamis', 'Putih-Abu-abu dan dasi abu-abu'],
                ['Selasa', 'Putih-putih dan dasi abu-abu'],
                ['Rabu', 'Batik-Putih (atribut: OSIS, Nama, Lokasi, Mitreka)'],
                ['Jumat', 'Pramuka lengkap'],
            ] } },
            { ul: [
                'Baju dimasukkan ke dalam celana/rok hingga tampak ikat pinggang (kecuali batik dan pramuka untuk putri).',
                'Lebar celana bagian bawah setelah dilingkarkan di pergelangan kaki, lebar lipatan 7-10 cm.',
                'Bagi yang berjilbab, bahan jilbab dari kain berbentuk segi empat bukan sport atau pashmina (bukan paris atau transparan). Jilbab putih untuk Senin-Kamis dan coklat untuk Jumat.',
                'Bagi murid wanita, diwajibkan memakai legging panjang atau sejenisnya.',
                'Murid yang berseragam tidak sesuai ketentuan harus meminta izin dulu pada tatib sebelum mengikuti KBM.',
            ] },
            { sub: 'Perlengkapan lain' },
            { tabel: { kepala: ['Perlengkapan', 'Ketentuan'], baris: [
                ['Pakaian olahraga', 'Wajib memakai pakaian olahraga yang ditetapkan sekolah'],
                ['Sepatu', 'Standar sepatu sekolah, hitam polos'],
                ['Kaos kaki', 'Standar, panjang dan sopan. Senin-Kamis putih polos, Jumat hitam polos. Minimal 10 cm di atas mata kaki'],
                ['Ikat pinggang', 'Hitam polos (bahan bukan kain), lebar 3-4 cm'],
                ['Tas sekolah', 'Model standar dan sopan'],
            ] } },
            { info: 'Murid wajib melepas jaket saat masuk lingkungan sekolah, kecuali karena sakit dan mendapat izin dari petugas Tata Tertib.' },
        ] },
        { id: 'c', huruf: 'C', judul: 'Rambut, Kuku, Tato, Make Up dan Aksesoris', ikon: 'face', blok: [
            { sub: 'Umum: murid dilarang' },
            { ul: [
                'Berkuku panjang, mengecat kuku dan atau menggunakan nail art.',
                'Mengecat rambut selain warna hitam.',
                'Bertato.',
                'Bertindik bagi laki-laki, dan bagi perempuan bertindik selain daun telinga.',
            ] },
            { sub: 'Khusus murid putra' },
            { ul: [
                'Rambut dipotong pendek/wajar (bagian atas tidak lebih dari 7 cm), rapi, tidak menyentuh alis, daun telinga dan krah baju.',
                'Tidak bercukur gundul.',
                'Tidak bermodel bagian samping kanan-kiri tipis sementara bagian atas dan belakang tebal, atau kanan-kiri-belakang tipis sedang bagian atas tebal.',
                'Rambut tidak berkuncir, model punk atau model jambul.',
                'Tidak memakai kalung, anting, gelang atau aksesoris lainnya.',
            ] },
            { sub: 'Khusus murid putri' },
            { ul: [
                'Rambut disisir rapi dan diikat untuk rambut panjang (melebihi bahu).',
                'Bagi yang berjilbab, rambut tidak terurai sehingga keluar dari jilbab.',
                'Rambut tidak dipotong menyerupai laki-laki.',
                'Tidak memakai lipstik, lip balm warna, lip tint, dan sejenisnya.',
                'Tidak memakai make-up yang berlebihan.',
                'Tidak memakai perhiasan secara berlebihan.',
            ] },
        ] },
        { id: 'd', huruf: 'D', judul: 'Masuk dan Pulang Sekolah', ikon: 'schedule', blok: [
            { ol: [
                'Murid hadir di sekolah sebelum bel masuk berbunyi. Saat tiba di sekolah, murid wajib melakukan 5S (Senyum, Sapa, Salam, Sopan dan Santun).',
                'Jam masuk sekolah: Senin-Kamis 06.25 - 15.00 WIB; Jumat 06.25 - 16.30 WIB (termasuk kegiatan ekstrakurikuler).',
                'Murid terlambat (datang lebih dari jam 06.25) menunggu di pintu gerbang sampai dibuka setelah pengibaran bendera. Selanjutnya mengikuti KBM setelah diproses tatib. Bagi yang diantar orang tua/wali, boleh langsung ikut KBM setelah melapor ke petugas tatib bersama orang tua/wali, jika alasan keterlambatan logis. Bila alasan tidak logis, murid tetap diproses tatib.',
                'Pada waktu istirahat tidak diperkenankan berada di area parkir.',
                'Pada waktu pulang sekolah wajib langsung meninggalkan sekolah menuju rumah, kecuali yang mengikuti kegiatan perbaikan, ekstrakurikuler atau kegiatan sekolah lain yang sudah terjadwal bersama guru pendamping.',
                'Pada waktu pulang sekolah murid dilarang duduk-duduk/nongkrong dengan memakai seragam atau atribut sekolah.',
            ] },
        ] },
        { id: 'e', huruf: 'E', judul: 'Izin Tidak Masuk Sekolah', ikon: 'event_busy', blok: [
            { ol: [
                'Karena sakit: orang tua/wali harus datang ke sekolah paling lambat pada hari kedua sakit, dan atau membawa surat keterangan dokter. Bila orang tua/wali berhalangan, harus konfirmasi ke wali kelas.',
                'Karena ada kepentingan: orang tua/wali harus datang ke sekolah (surat izin tidak berlaku), paling lambat 1 (satu) hari sebelumnya, kecuali karena musibah bisa konfirmasi ke wali kelas, kemudian hari berikutnya bisa langsung izin ke sekolah.',
                'Bagi murid yang tinggal di rumah kost, untuk kondisi tertentu boleh pemilik kost yang mengizinkan ke sekolah.',
                'Izin tidak masuk karena ada kepentingan maksimal 2 hari.',
                'Murid yang meninggalkan pelajaran karena sakit untuk istirahat di UKS atau pulang, atau karena tugas sekolah atau hal lain yang dapat dipertanggungjawabkan, harus meminta izin kepada bapak/ibu pendidik, petugas piket KBM dan petugas tatib dengan mengisi blangko yang disediakan tatib.',
                'Blangko izin keluar lingkungan sekolah rangkap 2 yang sudah ditandatangani petugas piket KBM dan petugas tatib: satu untuk di kelas dan satu untuk di pos jaga pintu gerbang.',
                'Karena pernah terjadi murid menghadirkan orang tua/wali yang bukan sebenarnya, setiap orang tua/wali yang menghadiri panggilan tatib atau mengizinkan putra/putrinya yang belum dikenal petugas tatib harap menunjukkan KTP asli.',
            ] },
        ] },
        { id: 'f', huruf: 'F', judul: 'Ekstrakurikuler / Pengembangan Diri', ikon: 'sports_kabaddi', blok: [
            { ol: [
                'Wajib diikuti oleh seluruh murid semester 1 s.d. 4.',
                'Boleh diikuti murid semester 5 dan 6 (tidak wajib).',
                'Jenis ekstrakurikuler dan sifatnya sebagai berikut.',
            ] },
            { chips: ['Basket', 'Bulutangkis', 'PSHT (Pencak Silat)', 'Taekwondo', 'Atletik', 'Seni Tari', 'Seni Musik', 'Paduan Suara', 'Teater', 'Karawitan', 'Baca Tulis Al Quran', 'Kajian Islam', 'Hafidz Quran', 'Lomba Debat Indonesia', 'Bahasa Jerman', 'Bahasa Jepang', 'Bahasa Mandarin', 'PMR', 'Jurnalis', 'e-Sport', 'Paskibra', 'Satgas Greenschool', 'Pustakawan Muda', 'Pramuka', 'OSN (Matematika, Informatika, Biologi, Fisika, Kimia, Ekonomi, Geografi, Kebumian, Astronomi)'] },
            { info: 'Seluruh kegiatan di atas bersifat Wajib Pilihan.' },
        ] },
        { id: 'g', huruf: 'G', judul: 'Kegiatan Keagamaan', ikon: 'mosque', blok: [
            { ol: [
                'Setiap murid wajib melaksanakan ibadah sesuai dengan agama yang dianut.',
                'Setiap murid wajib mengikuti kegiatan keagamaan yang diselenggarakan sekolah sesuai agama yang dianut.',
                { t: 'Murid beragama Islam wajib mengikuti kegiatan shalat:', sub: [
                    'Dhuha dan Ashar sesuai kelas yang terjadwal.',
                    'Dhuhur berjamaah.',
                    'Sholat Jumat bagi laki-laki dan keputrian bagi perempuan.',
                    'Bagi perempuan membawa perlengkapan shalat sendiri.',
                    'Jadwal kelas shalat Dhuha dan Ashar diatur di luar buku tatib ini.',
                ] },
                'Bagi yang beragama non muslim, wajib mengikuti kegiatan ibadah kerohanian sesuai waktu yang ditentukan.',
            ] },
        ] },
        { id: 'h', huruf: 'H', judul: 'Upacara Bendera', ikon: 'flag', blok: [
            { ol: [
                'Upacara setiap hari Senin: setiap murid wajib mengikuti dengan pakaian seragam lengkap sesuai ketentuan sekolah.',
                'Peringatan Hari Besar Nasional: setiap murid wajib mengikuti upacaranya.',
            ] },
        ] },
        { id: 'i', huruf: 'I', judul: 'Kendaraan', ikon: 'two_wheeler', blok: [
            { ol: [
                'Murid menempatkan kendaraan (sepeda/motor) pada area parkir yang disediakan, dikunci, dan melengkapi kendaraannya dengan surat yang sah.',
                'Dilarang membawa/memakai motor yang tidak sesuai standar, tidak lengkap, atau dimodifikasi yang berisiko membahayakan diri maupun orang lain dan atau menyebabkan suara bising.',
                'Larangan motor tidak lengkap atau modifikasi berlaku untuk semua kegiatan sekolah, termasuk sore hari.',
                'Hitungan pelanggaran motor tidak lengkap atau modifikasi berdasarkan jumlah ketidaklengkapan atau modifikasi yang berisiko.',
                'Masuk pintu gerbang sekolah mesin dimatikan dan turun dari motor sampai di tempat parkir.',
                'Murid tidak diperkenankan membawa mobil.',
            ] },
        ] },
        { id: 'j', huruf: 'J', judul: 'Kriteria Ketuntasan Semester dan Kelulusan', ikon: 'workspace_premium', blok: [
            { ol: [
                'Untuk nilai akademik ditetapkan kurikulum.',
                { t: 'Untuk nilai non akademik:', sub: [
                    'Nilai ekstrakurikuler minimal B (Baik).',
                    'Nilai kepribadian (Kelakuan, Kebersihan dan Kerajinan, dan Kerapian) minimal B (Baik).',
                ] },
            ] },
        ] },
        { id: 'k', huruf: 'K', judul: 'Pergaulan', ikon: 'diversity_3', blok: [
            { p: 'Dalam pergaulan sehari-hari murid hendaknya:' },
            { ol: [
                'Mengucapkan salam (assalamualaikum/selamat pagi/selamat siang) jika bertemu pendidik/tenaga kependidikan/teman.',
                'Mengucapkan salam ketika keluar masuk kelas/ruang pendidik/ruang kantor.',
                'Menjaga nilai-nilai kesopanan atau nilai-nilai agama.',
                'Bergaul dengan lawan jenis secara agamis dan sesuai adat ketimuran.',
                'Menjaga nama baik diri sendiri, keluarga, sekolah dan agama yang dianut di manapun berada.',
                'Berani mengakui kesalahan yang terlanjur dilakukan dan meminta maaf apabila melanggar hak orang lain.',
                'Menggunakan bahasa yang sopan dan beradab, tidak menggunakan kata-kata kotor, kasar, cacian dan pornografi, serta tidak memanggil nama teman dengan nama orang tuanya.',
            ] },
        ] },
        { id: 'l', huruf: 'L', judul: 'Pemakaian Gawai (Gadget)', ikon: 'smartphone', blok: [
            { ol: [
                'Gawai wajib dinonaktifkan selama KBM, kecuali jika KBM menggunakan fasilitas gawai atau mendapat izin pendidik karena kepentingan yang sangat mendesak.',
                'Gawai juga wajib dinonaktifkan saat sholat Jumat/keputrian/sosialisasi atau kegiatan sejenis, kecuali ada anjuran penggunaan dari narasumber untuk kelancaran kegiatan.',
                'Murid yang tertangkap mengoperasikan gawai saat KBM, sholat Jumat/keputrian/sosialisasi: pendidik/pendamping berhak menyita dan menyerahkan gawai ke tatib. Gawai diperiksa tatib dan dikembalikan dengan catatan tidak berisi konten pornografi dan yang melanggar tata tertib.',
                'Jika isi gawai berisi konten pornografi dan melanggar tata tertib, gawai disita tim tatib dan diserahkan kembali dengan syarat diambil orang tua/wali.',
                'Jika konten tersebut ada pada gawai pinjaman, peminjam maupun pemilik dianggap sama-sama melanggar tatib sesuai pelanggaran nomor tiga.',
                'Jika gawai disita untuk penyelidikan isi, sementara pemiliknya tidak mau memberikan kode kunci, atau gawai di-reset dari jauh sehingga konten terkait pelanggaran terhapus, yang bersangkutan dikenai sanksi pelanggaran.',
                'Keamanan gawai di sekolah adalah tanggung jawab pribadi murid; bila hilang di lingkungan sekolah, sekolah tidak bertanggung jawab.',
                'Saat berkomunikasi lewat gawai kepada bapak/ibu tenaga kependidikan, wajib mengawali dengan salam, perkenalan diri dan bahasa yang sopan.',
            ] },
        ] },
        { id: 'm', huruf: 'M', judul: 'Kewajiban dan Hak Murid', ikon: 'balance', blok: [
            { sub: 'Kewajiban murid' },
            { ol: [
                'Mentaati Tata Tertib Sekolah yang berlaku.',
                'Menghormati Kepala Sekolah, Guru, Karyawan, Komite dan Tamu Sekolah.',
                'Saling menghargai antar sesama murid.',
                'Menjaga kebersihan sarana, prasarana serta lingkungan sekolah.',
                'Menggunakan seragam sekolah sesuai ketentuan yang berlaku.',
                'Mendukung dan melaksanakan semua kegiatan sekolah, kecuali kegiatan khusus yang pesertanya ditunjuk sekolah.',
                'Memiliki kehadiran KBM dan atau kegiatan lain minimal 90% dalam tiap semester.',
                'Mengikuti KBM atau kegiatan lain dengan sungguh-sungguh.',
                'Melengkapi alat tulis untuk keperluan KBM.',
                'Menegakkan pelaksanaan Tata Tertib di sekolah.',
                'Menjaga penampilan diri agar selalu rapi dan bersih.',
                'Menjaga kehormatan diri, orang tua, guru dan almamater pada umumnya.',
            ] },
            { sub: 'Hak murid' },
            { p: 'Murid yang sudah melaksanakan kewajibannya mempunyai hak:' },
            { ol: [
                'Mendapatkan perlakuan yang baik dan sama dengan murid yang lain.',
                'Menggunakan fasilitas sekolah sesuai ketentuan yang berlaku.',
                'Mengikuti kegiatan belajar mengajar dengan tertib dan sungguh-sungguh.',
                'Mendapatkan nilai sesuai dengan kemampuannya.',
                'Menyampaikan pendapat untuk kemajuan pendidikan di sekolah dengan prosedur yang benar.',
            ] },
        ] },
        { id: 'n', huruf: 'N', judul: 'Pelanggaran dan Sanksi', ikon: 'report', blok: [
            { p: 'Setiap murid yang melanggar tata tertib akan mendapatkan pembinaan dan sanksi dengan sistem skor sesuai bobot pelanggarannya.' },
            { sub: 'Sanksi' },
            { ol: ['Peringatan lisan dan atau tertulis.', 'Skorsing.', 'Dikembalikan kepada orang tua/wali.'] },
        ] },
    ],

    catatanTahapan: [
        'Surat panggilan disiapkan oleh petugas tatib.',
        'Surat pernyataan disiapkan oleh petugas tatib, rangkap 2 (arsip tatib dan yang bersangkutan).',
        'Perhitungan skor pelanggaran dilakukan setiap semester.',
        'Murid yang melakukan pelanggaran kategori B dan C sebanyak 3 kali akan mendapat pembinaan terlebih dahulu.',
        'Murid yang melanggar pertama kali tetapi skor pelanggarannya lebih dari 25, tahapan pembinaannya menyesuaikan skor yang diperoleh.',
        'Pelanggaran yang dilakukan sebelum ujian semester dan prosesnya belum selesai, diproses dan dianggap pelanggaran semester berikutnya.',
        'Pelanggaran pada waktu Ujian Semester dan pasca Ujian Akhir Semester dianggap pelanggaran semester berikutnya apabila skor dijumlahkan dengan skor semester berjalan kurang dari atau sama dengan 120.',
        'Bila sampai akhir semester skor kurang dari 120 dan pembinaan belum selesai, sisa poin yang belum diselesaikan pembinaannya dimasukkan ke semester berikutnya.',
        'Bagi murid di semester terakhir yang belum menyelesaikan proses tatib dan atau sanksi sampai ujian sekolah/ujian nasional, sanksinya diambil sesuai kebijakan sekolah.',
        'Sanksi skorsing adalah tetap mengikuti KBM di kelas dan meminta tugas tambahan kepada guru mata pelajaran, ditambah membaca kitab suci (di luar jam KBM).',
        'Tugas skorsing dilaporkan ke tatib setelah meminta tanda tangan guru mata pelajaran.',
        'Pelaporan tugas skors dilaksanakan setelah KBM berakhir pada hari tugas diberikan, paling lambat hari kedua setelah tugas diberikan.',
        'Bila murid mendapat skorsing tetapi KBM semester berjalan telah berakhir, skorsnya diganti dengan mengkhatam Al-Qur\'an (muslim) atau membaca kitab suci (non muslim) di tempat khusus sejumlah hari skorsing.',
    ],
};
