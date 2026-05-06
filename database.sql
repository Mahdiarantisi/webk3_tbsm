CREATE DATABASE webk3_tbsm;
USE webk3_tbsm;

-- Tabel users (siswa & guru/admin)
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nis_nip VARCHAR(50) NOT NULL UNIQUE,
    nama_lengkap VARCHAR(100) NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('siswa', 'guru') DEFAULT 'siswa',
    kelas VARCHAR(20),
    jurusan VARCHAR(50) DEFAULT 'TBSM',
    foto VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabel materi K3 TBSM
CREATE TABLE materi_k3 (
    id INT AUTO_INCREMENT PRIMARY KEY,
    judul VARCHAR(200) NOT NULL,
    konten TEXT NOT NULL,
    jenis ENUM('teori', 'video', 'infografis') DEFAULT 'teori',
    url_media VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabel SOP bengkel sepeda motor
CREATE TABLE sop_bengkel (
    id INT AUTO_INCREMENT PRIMARY KEY,
    judul VARCHAR(200) NOT NULL,
    deskripsi TEXT NOT NULL,
    alat_terkait VARCHAR(255),
    langkah_langkah TEXT NOT NULL,
    bahaya_if_salah TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabel nilai pre-test/post-test
CREATE TABLE nilai_test (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    jenis_test ENUM('pre_test', 'post_test') DEFAULT 'pre_test',
    nilai INT NOT NULL,
    jawaban TEXT,
    tanggal DATE DEFAULT (CURRENT_DATE),
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Tabel jobsheet praktik TBSM
CREATE TABLE jobsheet_tbsm (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    judul_praktik VARCHAR(200) NOT NULL,
    komponen_motor VARCHAR(100),
    langkah_kerja TEXT NOT NULL,
    foto_sebelum VARCHAR(255),
    foto_sesudah VARCHAR(255),
    catatan TEXT,
    status ENUM('draft', 'submit', 'dinilai') DEFAULT 'draft',
    nilai INT,
    komentar_guru TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Tabel identifikasi bahaya (untuk latihan)
CREATE TABLE identifikasi_bahaya (
    id INT AUTO_INCREMENT PRIMARY KEY,
    gambar VARCHAR(255),
    titik_bahaya VARCHAR(255) NOT NULL,
    deskripsi_bahaya TEXT,
    solusi_k3 TEXT
);

-- Tabel laporan insiden bengkel
CREATE TABLE laporan_insiden (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    judul_laporan VARCHAR(200) NOT NULL,
    lokasi_kejadian VARCHAR(100),
    deskripsi_kejadian TEXT NOT NULL,
    penyebab TEXT,
    tindakan_pencegahan TEXT,
    tanggal_kejadian DATE,
    status ENUM('laporan', 'diproses', 'selesai') DEFAULT 'laporan',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Tabel database alat & APD (Alat Pelindung Diri) untuk TBSM
CREATE TABLE alat_apd (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_alat VARCHAR(100) NOT NULL,
    jenis ENUM('alat_utama', 'apd', 'alat_bantu') DEFAULT 'alat_utama',
    fungsi TEXT,
    cara_penggunaan_aman TEXT,
    risiko_salah_pakai TEXT,
    gambar VARCHAR(255)
);

-- ===== DATA AWAL (SEEDER) =====

-- Insert Guru/Admin (password: guru123)
INSERT INTO users (nis_nip, nama_lengkap, password, role) VALUES
('198001012005011001', 'Bambang Suharto, S.Pd.', MD5('guru123'), 'guru');

-- Insert contoh siswa (password: siswa123)
INSERT INTO users (nis_nip, nama_lengkap, password, role, kelas) VALUES
('TBSM001', 'Ahmad Rizki', MD5('siswa123'), 'siswa', 'XII TBSM 1'),
('TBSM002', 'Budi Santoso', MD5('siswa123'), 'siswa', 'XII TBSM 1');

-- Tambah data materi K3 TBSM
INSERT INTO materi_k3 (judul, konten, jenis, url_media) VALUES
('Pengertian K3 di Bengkel Sepeda Motor', 
 'K3 (Keselamatan dan Kesehatan Kerja) adalah upaya untuk mencegah kecelakaan kerja dan penyakit akibat kerja di lingkungan bengkel. Prinsip utama K3 adalah melindungi pekerja, menjaga alat kerja, dan memastikan lingkungan kerja aman. Di bengkel sepeda motor, penerapan K3 sangat penting karena risiko seperti kebakaran, ledakan, terpeleset, dan tersengat listrik sering terjadi.', 
 'teori', NULL),

('5 Alat Pelindung Diri (APD) Wajib Mekanik', 
 'Berikut adalah 5 APD yang wajib digunakan mekanik bengkel sepeda motor:
1. Helm Bengkel - Melindungi kepala dari benturan
2. Kacamata Safety - Melindungi mata dari percikan oli dan serpihan
3. Masker - Melindungi saluran pernapasan dari debu dan asap
4. Sarung Tangan Mekanik - Melindungi tangan dari gesekan dan bahan kimia
5. Sepatu Safety - Melindungi kaki dari benda jatuh dan oli licin', 
 'teori', NULL),

('Video: Cara Memakai APD yang Benar', 
 'Video tutorial cara memakai APD dengan benar sebelum memulai pekerjaan di bengkel sepeda motor. Pastikan semua APD terpasang dengan rapi dan nyaman digunakan.', 
 'video', 'https://www.youtube.com/watch?v=UbYutqoTkV0'),

('Infografis Rambu Keselamatan Bengkel', 
 'Rambu-rambu keselamatan yang wajib ada di bengkel sepeda motor: dilarang merokok, wajib pakai helm, area rawan kebakaran, pintu darurat, dan titik kumpul evakuasi.', 
 'infografis', 'safety_signs.jpg'),

('Prosedur Darurat Kebakaran', 
 'Jika terjadi kebakaran di bengkel:
1. Tetap tenang dan jangan panik
2. Matikan sumber listrik utama
3. Gunakan APAR (Alat Pemadam Api Ringan) dengan metode PASS (Pull, Aim, Squeeze, Sweep)
4. Evakuasi keluar gedung melalui pintu darurat
5. Hubungi pemadam kebakaran (113)', 
 'teori', NULL),

('Video: Cara Aman Menggunakan Dongkrak Motor', 
 'Video panduan cara menggunakan dongkrak hidrolik untuk sepeda motor dengan aman. Pastikan posisi motor stabil sebelum bekerja.', 
 'video', 'https://www.youtube.com/watch?v=xNcs8oO1TLM'),

('Poster K3: Area Berbahaya di Bengkel', 
 'Poster yang menunjukkan titik-titik berbahaya di bengkel sepeda motor seperti area pengisian bahan bakar, area pengelasan, dan area penyimpanan oli bekas.', 
 'infografis', 'danger_area.jpg');

-- Insert contoh SOP bengkel
INSERT INTO sop_bengkel (judul, alat_terkait, langkah_langkah, bahaya_if_salah) VALUES
('SOP Penggunaan Dongkrak Motor', 'Dongkrak hidrolik, ganjelan', '1. Parkir motor di area datar\n2. Pasang ganjelan roda depan\n3...', 'Motor jatuh, patah kaki, kebakaran oli'),
('SOP Ganti Oli Motor', 'Kunci ring, bak penampung oli, corong, oli baru', '1. Panaskan motor 3 menit\n2. Buka tutup oli\n3. Buka baut pembuangan...', 'Luka bakar kena oli panas, tumpahan oli licin');

-- Insert contoh identifikasi bahaya
INSERT INTO identifikasi_bahaya (titik_bahaya, deskripsi_bahaya, solusi_k3) VALUES
('Kabel busi terbuka', 'Resiko korsleting dan tersengat listrik', 'Lapisi dengan isolasi, matikan kontak sebelum servis'),
('Oli tumpah di lantai', 'Licin, bisa menyebabkan terpeleset', 'Segera bersihkan dengan pasir atau kain lap'),
('Alat berserakan', 'Menimbulkan bahaya tersandung', 'Gunakan papan alat (tool box)');

-- Insert contoh alat & APD
INSERT INTO alat_apd (nama_alat, jenis, fungsi, cara_penggunaan_aman, risiko_salah_pakai) VALUES
('Kunci Shock', 'alat_utama', 'Membuka baut kencang', 'Gunakan ukuran yang pas', 'Baut tirus, tangan tergesek'),
('Helm Bengkel', 'apd', 'Melindungi kepala dari benturan', 'Pastikan kencang dan tidak longgar', 'Cedera kepala'),
('Sarung Tangan Mekanik', 'apd', 'Melindungi tangan dari oli dan gesekan', 'Pilih ukuran pas', 'Lepuh, tergores'),
('Jas Lab/Bengkel', 'apd', 'Melindungi badan dari percikan oli', 'Kancingkan dengan rapi', 'Baju kotor, kulit iritasi');

-- Tabel setting kuis Google Form
CREATE TABLE setting_kuis (
    id INT AUTO_INCREMENT PRIMARY KEY,
    link_google_form TEXT NOT NULL,
    nilai_minimal INT DEFAULT 75,
    deskripsi TEXT,
    status ENUM('aktif', 'nonaktif') DEFAULT 'aktif',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Insert default setting
INSERT INTO setting_kuis (link_google_form, nilai_minimal, deskripsi, status) VALUES
('https://forms.gle/example', 75, 'Kuis K3 TBSM - Keselamatan dan Kesehatan Kerja', 'aktif');