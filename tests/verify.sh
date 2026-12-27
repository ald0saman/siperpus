#!/usr/bin/env bash
set -euo pipefail

# SIPERPUS Automated Verification Suite (Regression, E2E, Security, PDF, & Performance SLO)
# Jalankan dari root proyek: bash tests/verify.sh

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT_DIR"

ROOT_URL="${SI_ROOT_URL:-http://localhost/pertemuan_12/perpustakaan_web}"
BASE_URL="${SI_BASE_URL:-$ROOT_URL/public}"

PASS_COUNT=0
FAIL_COUNT=0

TMP_DIR="$(mktemp -d /tmp/siperpus_verify.XXXXXX)"
COOKIE_ADM="$TMP_DIR/admin.cookie"
COOKIE_PET="$TMP_DIR/petugas.cookie"

QA_ADMIN_ID=0
QA_PETUGAS_ID=0
QA_KAT_ID=0
QA_BK1_ID=0
QA_BK2_ID=0
QA_BK3_ID=0
QA_ANG_ID=0
QA_PINJAM_ID=0

pass() {
    PASS_COUNT=$((PASS_COUNT + 1))
    printf '[PASS] %s\n' "$1"
}

fail() {
    FAIL_COUNT=$((FAIL_COUNT + 1))
    printf '[FAIL] %s\n' "$1" >&2
    exit 1
}

assert_eq() {
    local actual="$1"
    local expected="$2"
    local label="$3"
    if [ "$actual" = "$expected" ]; then
        pass "$label ($actual)"
    else
        fail "$label (expected '$expected', got '$actual')"
    fi
}

assert_le_float() {
    local actual="$1"
    local max_val="$2"
    local label="$3"
    if awk -v a="$actual" -v m="$max_val" 'BEGIN { exit !(a <= m) }'; then
        pass "$label (${actual}s <= ${max_val}s)"
    else
        fail "$label (${actual}s > ${max_val}s)"
    fi
}

extract_csrf() {
    grep -oP 'name="_csrf_token" value="\K[^"]+' "$1" | head -n1
}

cleanup() {
    php -r '
        require_once "config/database.php";
        $ids = [
            "pinjam"  => (int) ($argv[1] ?? 0),
            "bk1"     => (int) ($argv[2] ?? 0),
            "bk2"     => (int) ($argv[3] ?? 0),
            "bk3"     => (int) ($argv[4] ?? 0),
            "kat"     => (int) ($argv[5] ?? 0),
            "ang"     => (int) ($argv[6] ?? 0),
            "adm"     => (int) ($argv[7] ?? 0),
            "pet"     => (int) ($argv[8] ?? 0),
        ];
        if ($ids["pinjam"] > 0) {
            $pdo->prepare("DELETE FROM detail_peminjaman WHERE peminjaman_id = ?")->execute([$ids["pinjam"]]);
            $pdo->prepare("DELETE FROM peminjaman WHERE id = ?")->execute([$ids["pinjam"]]);
        }
        foreach ([$ids["bk1"], $ids["bk2"], $ids["bk3"]] as $bid) {
            if ($bid > 0) {
                $pdo->prepare("DELETE FROM buku WHERE id = ?")->execute([$bid]);
            }
        }
        if ($ids["kat"] > 0) {
            $pdo->prepare("DELETE FROM kategori WHERE id = ?")->execute([$ids["kat"]]);
        }
        if ($ids["ang"] > 0) {
            $pdo->prepare("DELETE FROM anggota WHERE id = ?")->execute([$ids["ang"]]);
        }
        foreach ([$ids["adm"], $ids["pet"]] as $uid) {
            if ($uid > 0) {
                $pdo->prepare("DELETE FROM audit_logs WHERE user_id = ?")->execute([$uid]);
                $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$uid]);
            }
        }
        $pdo->prepare("DELETE FROM audit_logs WHERE detail LIKE ? OR detail LIKE ?")->execute(["%qa_verify_%", "%QA-BK-%"]);
    ' -- "$QA_PINJAM_ID" "$QA_BK1_ID" "$QA_BK2_ID" "$QA_BK3_ID" "$QA_KAT_ID" "$QA_ANG_ID" "$QA_ADMIN_ID" "$QA_PETUGAS_ID" >/dev/null 2>&1 || true
    rm -rf "$TMP_DIR"
}
trap cleanup EXIT

echo "=== 1. PHP Syntax Lint & Zero-Emoji Audit ==="
if find config includes public reports -name "*.php" -exec php -l {} + >/dev/null; then
    pass "Seluruh file PHP di config/ includes/ public/ reports/ lolos php -l"
else
    fail "Terdapat syntax error PHP"
fi

if php -r '
    $dirs = ["config", "includes", "public", "reports"];
    $found = [];
    foreach ($dirs as $dir) {
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir));
        foreach ($it as $file) {
            if (!$file->isFile()) continue;
            $ext = strtolower($file->getExtension());
            if (!in_array($ext, ["php", "css", "js"], true)) continue;
            $content = file_get_contents($file->getPathname());
            if (preg_match("/[\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}]/u", $content)) {
                $found[] = $file->getPathname();
            }
        }
    }
    if ($found !== []) {
        fwrite(STDERR, "Emoji ditemukan di: " . implode(", ", $found) . "\n");
        exit(1);
    }
'; then
    pass "0 emoji terverifikasi di seluruh config/ includes/ public/ reports/"
else
    fail "Ditemukan emoji di codebase"
fi

echo "=== 2. Keamanan .htaccess, Auth Guard, & OPAC XSS/SQLi ==="
assert_eq "$(curl -s -o /dev/null -w '%{http_code}' "$ROOT_URL/.env")" "403" "Akses langsung /.env diblokir"
assert_eq "$(curl -s -o /dev/null -w '%{http_code}' "$ROOT_URL/config/database.php")" "403" "Akses langsung /config/database.php diblokir"
assert_eq "$(curl -s -o /dev/null -w '%{http_code}' "$ROOT_URL/tests/verify.sh")" "403" "Akses langsung /tests/verify.sh diblokir"

for ep in dashboard.php buku.php kategori.php anggota.php sirkulasi.php laporan.php laporan_pdf.php pengaturan.php petugas.php audit_log.php; do
    assert_eq "$(curl -s -o /dev/null -w '%{http_code}' "$BASE_URL/$ep")" "303" "Unauth $ep dialihkan ke login"
done

OPAC_TIME=$(curl -s -o "$TMP_DIR/opac.html" -w '%{time_total}' "$BASE_URL/index.php")
OPAC_CODE=$(curl -s -o /dev/null -w '%{http_code}' "$BASE_URL/index.php")
assert_eq "$OPAC_CODE" "200" "OPAC publik dapat diakses tanpa login"
assert_le_float "$OPAC_TIME" "0.200" "SLO OPAC latency"

curl -s -G --data-urlencode "q=<script>alert(1)</script>' OR 1=1 --" "$BASE_URL/index.php" -o "$TMP_DIR/opac_xss.html"
if grep -q '<script>alert(1)</script>' "$TMP_DIR/opac_xss.html"; then
    fail "Payload XSS mentah muncul di OPAC"
else
    pass "Payload XSS & SQLi di OPAC aman dan ter-escape"
fi

echo "=== 3. Auth & RBAC (Admin vs Petugas) ==="
QA_ADMIN_ID=$(php -r '
    require_once "config/database.php";
    $s = $pdo->prepare("INSERT INTO users (nama, username, password_hash, role, is_active) VALUES (?, ?, ?, ?, 1)");
    $s->execute(["QA Verify Admin", "qa_verify_admin", password_hash("qaAdminPass123", PASSWORD_DEFAULT), "admin"]);
    echo (int) $pdo->lastInsertId();
')
QA_PETUGAS_ID=$(php -r '
    require_once "config/database.php";
    $s = $pdo->prepare("INSERT INTO users (nama, username, password_hash, role, is_active) VALUES (?, ?, ?, ?, 1)");
    $s->execute(["QA Verify Petugas", "qa_verify_petugas", password_hash("qaPetugasPass123", PASSWORD_DEFAULT), "petugas"]);
    echo (int) $pdo->lastInsertId();
')

# Login Petugas
curl -s -c "$COOKIE_PET" "$BASE_URL/login.php" -o "$TMP_DIR/login_pet.html"
CSRF_PET=$(extract_csrf "$TMP_DIR/login_pet.html")
assert_eq "$(curl -s -b "$COOKIE_PET" -c "$COOKIE_PET" -o /dev/null -w '%{http_code}' -d "_csrf_token=$CSRF_PET" -d "username=qa_verify_petugas" -d "password=qaPetugasPass123" "$BASE_URL/login.php")" "303" "Login petugas berhasil"
assert_eq "$(curl -s -b "$COOKIE_PET" -o /dev/null -w '%{http_code}' "$BASE_URL/dashboard.php")" "200" "Petugas dapat akses dashboard"
assert_eq "$(curl -s -b "$COOKIE_PET" -o /dev/null -w '%{http_code}' "$BASE_URL/pengaturan.php")" "403" "RBAC: petugas ditolak di pengaturan.php"
assert_eq "$(curl -s -b "$COOKIE_PET" -o /dev/null -w '%{http_code}' "$BASE_URL/petugas.php")" "403" "RBAC: petugas ditolak di petugas.php"
assert_eq "$(curl -s -b "$COOKIE_PET" -o /dev/null -w '%{http_code}' "$BASE_URL/audit_log.php")" "403" "RBAC: petugas ditolak di audit_log.php"

# Login Admin
curl -s -c "$COOKIE_ADM" "$BASE_URL/login.php" -o "$TMP_DIR/login_adm.html"
CSRF_ADM=$(extract_csrf "$TMP_DIR/login_adm.html")
assert_eq "$(curl -s -b "$COOKIE_ADM" -c "$COOKIE_ADM" -o /dev/null -w '%{http_code}' -d "_csrf_token=$CSRF_ADM" -d "username=qa_verify_admin" -d "password=qaAdminPass123" "$BASE_URL/login.php")" "303" "Login admin berhasil"

# Uji CSRF kosong ditolak
assert_eq "$(curl -s -b "$COOKIE_ADM" -o /dev/null -w '%{http_code}' -d "action=create" -d "nama=CSRFTest" -d "kode_rak=RAK-Z" "$BASE_URL/kategori.php")" "403" "POST tanpa token CSRF ditolak (403)"

echo "=== 4. Performa SLO Halaman Utama & CRUD Master ==="
for ep in dashboard.php kategori.php buku.php anggota.php sirkulasi.php laporan.php pengaturan.php petugas.php audit_log.php; do
    read -r CODE TIME <<< "$(curl -s -b "$COOKIE_ADM" -o "$TMP_DIR/${ep}.html" -w '%{http_code} %{time_total}' "$BASE_URL/$ep")"
    assert_eq "$CODE" "200" "GET $ep"
    assert_le_float "$TIME" "0.200" "SLO latency $ep"
done

CSRF=$(extract_csrf "$TMP_DIR/kategori.php.html")

# Create Kategori
assert_eq "$(curl -s -b "$COOKIE_ADM" -o /dev/null -w '%{http_code}' --data-urlencode "_csrf_token=$CSRF" --data-urlencode "action=create" --data-urlencode "nama=QA Verify Kategori" --data-urlencode "kode_rak=RAK-QA" "$BASE_URL/kategori.php")" "303" "CRUD Kategori: tambah berhasil"
QA_KAT_ID=$(php -r 'require "config/database.php"; echo (int) $pdo->query("SELECT id FROM kategori WHERE nama = '\''QA Verify Kategori'\''")->fetchColumn();')
[ "$QA_KAT_ID" -gt 0 ] && pass "Kategori QA tersimpan (ID=$QA_KAT_ID)" || fail "Kategori QA tidak ditemukan di DB"

# Create 3 Buku + Validasi stok negatif & harga <= 0 ditolak
curl -s -b "$COOKIE_ADM" -o /dev/null --data-urlencode "_csrf_token=$CSRF" --data-urlencode "action=create" --data-urlencode "kode=QA-BK-NEG" --data-urlencode "judul=Buku Negatif" --data-urlencode "penulis=Tester" --data-urlencode "penerbit=QA" --data-urlencode "tahun_terbit=2025" --data-urlencode "kategori_id=$QA_KAT_ID" --data-urlencode "lokasi_rak=RAK-QA-00" --data-urlencode "harga=50000" --data-urlencode "stok_total=-5" "$BASE_URL/buku.php"
NEG_CNT=$(php -r 'require "config/database.php"; echo (int) $pdo->query("SELECT COUNT(*) FROM buku WHERE kode = '\''QA-BK-NEG'\''")->fetchColumn();')
assert_eq "$NEG_CNT" "0" "Validasi buku: stok negatif ditolak"

curl -s -b "$COOKIE_ADM" -o /dev/null --data-urlencode "_csrf_token=$CSRF" --data-urlencode "action=create" --data-urlencode "kode=QA-BK-PRC" --data-urlencode "judul=Buku Harga Nol" --data-urlencode "penulis=Tester" --data-urlencode "penerbit=QA" --data-urlencode "tahun_terbit=2025" --data-urlencode "kategori_id=$QA_KAT_ID" --data-urlencode "lokasi_rak=RAK-QA-00" --data-urlencode "harga=0" --data-urlencode "stok_total=1" "$BASE_URL/buku.php"
PRC_CNT=$(php -r 'require "config/database.php"; echo (int) $pdo->query("SELECT COUNT(*) FROM buku WHERE kode = '\''QA-BK-PRC'\''")->fetchColumn();')
assert_eq "$PRC_CNT" "0" "Validasi buku: harga <= 0 ditolak"

for idx in 1 2 3; do
    curl -s -b "$COOKIE_ADM" -o /dev/null --data-urlencode "_csrf_token=$CSRF" --data-urlencode "action=create" --data-urlencode "kode=QA-BK-0$idx" --data-urlencode "isbn=978-000-0000-0$idx-1" --data-urlencode "judul=Buku Uji QA $idx" --data-urlencode "penulis=Penulis QA" --data-urlencode "penerbit=Penerbit QA" --data-urlencode "tahun_terbit=2025" --data-urlencode "kategori_id=$QA_KAT_ID" --data-urlencode "lokasi_rak=RAK-QA-0$idx" --data-urlencode "harga=85000" --data-urlencode "stok_total=2" "$BASE_URL/buku.php"
done
QA_BK1_ID=$(php -r 'require "config/database.php"; echo (int) $pdo->query("SELECT id FROM buku WHERE kode = '\''QA-BK-01'\''")->fetchColumn();')
QA_BK2_ID=$(php -r 'require "config/database.php"; echo (int) $pdo->query("SELECT id FROM buku WHERE kode = '\''QA-BK-02'\''")->fetchColumn();')
QA_BK3_ID=$(php -r 'require "config/database.php"; echo (int) $pdo->query("SELECT id FROM buku WHERE kode = '\''QA-BK-03'\''")->fetchColumn();')
[ "$QA_BK1_ID" -gt 0 ] && [ "$QA_BK2_ID" -gt 0 ] && [ "$QA_BK3_ID" -gt 0 ] && pass "CRUD Buku: 3 buku QA tersimpan" || fail "Gagal membuat 3 buku QA"

# Update harga Buku QA 1
curl -s -b "$COOKIE_ADM" -o /dev/null --data-urlencode "_csrf_token=$CSRF" --data-urlencode "action=update" --data-urlencode "id=$QA_BK1_ID" --data-urlencode "kode=QA-BK-01" --data-urlencode "isbn=978-000-0000-01-1" --data-urlencode "judul=Buku Uji QA 1" --data-urlencode "penulis=Penulis QA" --data-urlencode "penerbit=Penerbit QA" --data-urlencode "tahun_terbit=2025" --data-urlencode "kategori_id=$QA_KAT_ID" --data-urlencode "lokasi_rak=RAK-QA-01" --data-urlencode "harga=95000" --data-urlencode "stok_total=2" "$BASE_URL/buku.php"
UPD_PRC=$(php -r "require 'config/database.php'; echo (int) \$pdo->query('SELECT harga FROM buku WHERE id = $QA_BK1_ID')->fetchColumn();")
assert_eq "$UPD_PRC" "95000" "CRUD Buku: update harga berhasil"

# Create Anggota
curl -s -b "$COOKIE_ADM" -o /dev/null --data-urlencode "_csrf_token=$CSRF" --data-urlencode "action=create" --data-urlencode "nomor_anggota=QA9999001" --data-urlencode "nama=Mahasiswa QA Verify" --data-urlencode "email=qa.verify@mahasiswa.ung.ac.id" --data-urlencode "telepon=085200009999" --data-urlencode "prodi=Teknologi Rekayasa Perangkat Lunak" --data-urlencode "status=aktif" "$BASE_URL/anggota.php"
QA_ANG_ID=$(php -r 'require "config/database.php"; echo (int) $pdo->query("SELECT id FROM anggota WHERE nomor_anggota = '\''QA9999001'\''")->fetchColumn();')
[ "$QA_ANG_ID" -gt 0 ] && pass "CRUD Anggota: anggota QA tersimpan (ID=$QA_ANG_ID)" || fail "Gagal membuat anggota QA"

echo "=== 5. Sirkulasi Multi-Buku Atomik, Perpanjangan, Pengembalian (Baik/Rusak/Hilang) ==="
assert_eq "$(curl -s -b "$COOKIE_ADM" -o /dev/null -w '%{http_code}' -d "_csrf_token=$CSRF" -d "action=pinjam" -d "anggota_id=$QA_ANG_ID" -d "buku_ids[]=$QA_BK1_ID" -d "buku_ids[]=$QA_BK2_ID" -d "buku_ids[]=$QA_BK3_ID" -d "catatan=QA Verify Multi-Buku" "$BASE_URL/sirkulasi.php")" "303" "Sirkulasi: pinjam 3 buku atomik"

QA_PINJAM_ID=$(php -r "require 'config/database.php'; echo (int) \$pdo->query('SELECT id FROM peminjaman WHERE anggota_id = $QA_ANG_ID ORDER BY id DESC LIMIT 1')->fetchColumn();")
[ "$QA_PINJAM_ID" -gt 0 ] && pass "Header peminjaman tercatat (ID=$QA_PINJAM_ID)" || fail "Header peminjaman tidak tercatat"

# Cek stok turun jadi 1 untuk ketiga buku
STOCK_AFTER_BORROW=$(php -r "require 'config/database.php'; echo implode(',', \$pdo->query('SELECT stok_tersedia FROM buku WHERE id IN ($QA_BK1_ID,$QA_BK2_ID,$QA_BK3_ID) ORDER BY id')->fetchAll(PDO::FETCH_COLUMN));")
assert_eq "$STOCK_AFTER_BORROW" "1,1,1" "Integritas stok pasca-pinjam 3 buku (masing-masing turun ke 1)"

# Proteksi hapus buku yang sedang dipinjam
curl -s -b "$COOKIE_ADM" -o /dev/null -d "_csrf_token=$CSRF" -d "action=delete" -d "id=$QA_BK1_ID" "$BASE_URL/buku.php"
BK1_EXISTS=$(php -r "require 'config/database.php'; echo (int) \$pdo->query('SELECT COUNT(*) FROM buku WHERE id = $QA_BK1_ID')->fetchColumn();")
assert_eq "$BK1_EXISTS" "1" "Proteksi hapus: buku yang sedang dipinjam tidak dapat dihapus"

read -r DET1_ID DET2_ID DET3_ID <<< "$(php -r "require 'config/database.php'; echo implode(' ', \$pdo->query('SELECT id FROM detail_peminjaman WHERE peminjaman_id = $QA_PINJAM_ID ORDER BY buku_id ASC')->fetchAll(PDO::FETCH_COLUMN));")"

# Perpanjang item 1
curl -s -b "$COOKIE_ADM" -o /dev/null -d "_csrf_token=$CSRF" -d "action=perpanjang" -d "detail_id=$DET1_ID" "$BASE_URL/sirkulasi.php"
EXT_CNT=$(php -r "require 'config/database.php'; echo (int) \$pdo->query('SELECT jumlah_perpanjangan FROM detail_peminjaman WHERE id = $DET1_ID')->fetchColumn();")
assert_eq "$EXT_CNT" "1" "Sirkulasi: perpanjangan item 1 berhasil"

# Kembali item 1 (baik), item 2 (rusak -> auto 50% dari Rp 85.000 = Rp 42.500), item 3 (hilang -> override manual Rp 90.000)
curl -s -b "$COOKIE_ADM" -o /dev/null -d "_csrf_token=$CSRF" -d "action=kembali" -d "detail_id=$DET1_ID" -d "kondisi_kembali=baik" "$BASE_URL/sirkulasi.php"
curl -s -b "$COOKIE_ADM" -o /dev/null -d "_csrf_token=$CSRF" -d "action=kembali" -d "detail_id=$DET2_ID" -d "kondisi_kembali=rusak" "$BASE_URL/sirkulasi.php"
curl -s -b "$COOKIE_ADM" -o /dev/null -d "_csrf_token=$CSRF" -d "action=kembali" -d "detail_id=$DET3_ID" -d "kondisi_kembali=hilang" -d "denda_kondisi=90000" "$BASE_URL/sirkulasi.php"

FINAL_STATE=$(php -r "
    require 'config/database.php';
    \$b1 = \$pdo->query('SELECT stok_total, stok_tersedia FROM buku WHERE id = $QA_BK1_ID')->fetch();
    \$b2 = \$pdo->query('SELECT stok_total, stok_tersedia FROM buku WHERE id = $QA_BK2_ID')->fetch();
    \$b3 = \$pdo->query('SELECT stok_total, stok_tersedia FROM buku WHERE id = $QA_BK3_ID')->fetch();
    \$hdr = \$pdo->query('SELECT status FROM peminjaman WHERE id = $QA_PINJAM_ID')->fetchColumn();
    \$d2 = \$pdo->query('SELECT denda_kondisi FROM detail_peminjaman WHERE id = $DET2_ID')->fetchColumn();
    \$d3 = \$pdo->query('SELECT denda_kondisi FROM detail_peminjaman WHERE id = $DET3_ID')->fetchColumn();
    \$fines = \$pdo->query('SELECT SUM(total_denda) FROM detail_peminjaman WHERE peminjaman_id = $QA_PINJAM_ID')->fetchColumn();
    echo \$b1['stok_total'].'/'.\$b1['stok_tersedia'].','.\$b2['stok_total'].'/'.\$b2['stok_tersedia'].','.\$b3['stok_total'].'/'.\$b3['stok_tersedia'].','.\$hdr.','.\$d2.','.\$d3.','.\$fines;
")
assert_eq "$FINAL_STATE" "2/2,2/2,1/1,selesai,42500,90000,132500" "Integritas stok (baik/rusak/hilang), denda persen & override, auto-close, total Rp 132.500"

echo "=== 6. 5 Dokumen PDF Dompdf & Performa SLO ==="
check_pdf() {
    local url="$1"
    local max_t="$2"
    local label="$3"
    local out="$TMP_DIR/pdf_$(echo "$label" | tr ' /' '__').pdf"
    read -r CODE CTYPE TIME <<< "$(curl -s -b "$COOKIE_ADM" -o "$out" -w '%{http_code} %{content_type} %{time_total}' "$url")"
    assert_eq "$CODE" "200" "PDF $label HTTP 200"
    if [[ "$CTYPE" == application/pdf* ]]; then
        pass "PDF $label Content-Type ($CTYPE)"
    else
        fail "PDF $label Content-Type bukan application/pdf ($CTYPE)"
    fi
    if head -c 5 "$out" | grep -q '%PDF-'; then
        pass "PDF $label valid %PDF-"
    else
        fail "PDF $label tidak memiliki header %PDF-"
    fi
    assert_le_float "$TIME" "$max_t" "SLO PDF $label"
}

check_pdf "$BASE_URL/cetak_kartu.php?id=$QA_ANG_ID" "1.500" "Kartu Anggota"
check_pdf "$BASE_URL/cetak_struk.php?id=$QA_PINJAM_ID" "1.500" "Struk Peminjaman"
check_pdf "$BASE_URL/laporan_pdf.php?jenis=harian" "1.500" "Laporan Harian"
check_pdf "$BASE_URL/laporan_pdf.php?jenis=bulanan&bulan=11&tahun=2026" "1.500" "Laporan Bulanan"
check_pdf "$BASE_URL/laporan_pdf.php?jenis=tahunan&tahun=2026" "3.000" "Laporan Tahunan"

echo "=== 7. Validasi Error & Proteksi Admin (Laporan, Pengaturan, Petugas, Audit Log) ==="
assert_eq "$(curl -s -b "$COOKIE_ADM" -o /dev/null -w '%{http_code}' "$BASE_URL/laporan.php?jenis=harian&tanggal=2026-99-99")" "422" "Laporan: tanggal invalid -> 422"
assert_eq "$(curl -s -b "$COOKIE_ADM" -o /dev/null -w '%{http_code}' "$BASE_URL/audit_log.php?tanggal_mulai=2026-12-10&tanggal_akhir=2026-12-01")" "422" "Audit Log: rentang tanggal terbalik -> 422"

assert_eq "$(curl -s -b "$COOKIE_ADM" -o /dev/null -w '%{http_code}' \
    --data-urlencode "_csrf_token=$CSRF" \
    --data-urlencode "nama_perpustakaan=Test" \
    --data-urlencode "alamat_perpustakaan=Test" \
    --data-urlencode "kepala_perpustakaan=Test" \
    --data-urlencode "lama_pinjam_hari=7" \
    --data-urlencode "max_pinjam_buku=3" \
    --data-urlencode "max_perpanjangan=1" \
    --data-urlencode "denda_per_hari=-100" \
    --data-urlencode "denda_rusak_persen=50" \
    --data-urlencode "denda_hilang_persen=100" \
    "$BASE_URL/pengaturan.php")" "422" "Pengaturan: denda negatif ditolak -> 422"

assert_eq "$(curl -s -b "$COOKIE_ADM" -o /dev/null -w '%{http_code}' \
    --data-urlencode "_csrf_token=$CSRF" \
    --data-urlencode "nama_perpustakaan=Test" \
    --data-urlencode "alamat_perpustakaan=Test" \
    --data-urlencode "kepala_perpustakaan=Test" \
    --data-urlencode "lama_pinjam_hari=7" \
    --data-urlencode "max_pinjam_buku=3" \
    --data-urlencode "max_perpanjangan=1" \
    --data-urlencode "denda_per_hari=1000" \
    --data-urlencode "denda_rusak_persen=12.5" \
    --data-urlencode "denda_hilang_persen=-10" \
    "$BASE_URL/pengaturan.php")" "422" "Pengaturan: persentase desimal/negatif ditolak -> 422"

assert_eq "$(curl -s -b "$COOKIE_ADM" -o /dev/null -w '%{http_code}' \
    --data-urlencode "_csrf_token=$CSRF" \
    --data-urlencode "nama_perpustakaan=Ruang Baca Program Studi Teknologi Rekayasa Perangkat Lunak UNG" \
    --data-urlencode "alamat_perpustakaan=Jl. Prof. Dr. Ing. B. J. Habibie, Tilongkabila, Bone Bolango, Gorontalo" \
    --data-urlencode "kepala_perpustakaan=Dr. Moh. Hidayat Koniyo, S.T., M.Kom." \
    --data-urlencode "lama_pinjam_hari=7" \
    --data-urlencode "max_pinjam_buku=3" \
    --data-urlencode "max_perpanjangan=1" \
    --data-urlencode "denda_per_hari=1000" \
    --data-urlencode "denda_rusak_persen=50" \
    --data-urlencode "denda_hilang_persen=150" \
    "$BASE_URL/pengaturan.php")" "303" "Pengaturan: simpan persentase (>100%) berhasil -> 303"

# Kembalikan default denda_hilang_persen=100 agar konsisten
curl -s -b "$COOKIE_ADM" -o /dev/null \
    --data-urlencode "_csrf_token=$CSRF" \
    --data-urlencode "nama_perpustakaan=Ruang Baca Program Studi Teknologi Rekayasa Perangkat Lunak UNG" \
    --data-urlencode "alamat_perpustakaan=Jl. Prof. Dr. Ing. B. J. Habibie, Tilongkabila, Bone Bolango, Gorontalo" \
    --data-urlencode "kepala_perpustakaan=Dr. Moh. Hidayat Koniyo, S.T., M.Kom." \
    --data-urlencode "lama_pinjam_hari=7" \
    --data-urlencode "max_pinjam_buku=3" \
    --data-urlencode "max_perpanjangan=1" \
    --data-urlencode "denda_per_hari=1000" \
    --data-urlencode "denda_rusak_persen=50" \
    --data-urlencode "denda_hilang_persen=100" \
    "$BASE_URL/pengaturan.php"

curl -s -b "$COOKIE_ADM" -o /dev/null -d "_csrf_token=$CSRF" -d "action=toggle_status" -d "id=$QA_ADMIN_ID" "$BASE_URL/petugas.php"
ADM_ACTIVE=$(php -r "require 'config/database.php'; echo (int) \$pdo->query('SELECT is_active FROM users WHERE id = $QA_ADMIN_ID')->fetchColumn();")
assert_eq "$ADM_ACTIVE" "1" "Petugas: proteksi self-deactivation Admin aktif"

AUDIT_CNT=$(php -r "require 'config/database.php'; echo (int) \$pdo->query('SELECT COUNT(*) FROM audit_logs WHERE user_id = $QA_ADMIN_ID')->fetchColumn();")
[ "$AUDIT_CNT" -ge 5 ] && pass "Audit Log: aktivitas E2E tercatat ($AUDIT_CNT baris)" || fail "Audit Log: aktivitas E2E tidak tercatat lengkap ($AUDIT_CNT baris)"

echo ""
echo "=========================================="
echo "SEMUA PENGUJIAN LULUS: $PASS_COUNT PASS, $FAIL_COUNT FAIL"
echo "=========================================="
