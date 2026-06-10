<?php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'inventory_gst52');
define('APP_NAME','Inventory GST52');
define('APP_VER', 'v3.0');

$koneksi = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($koneksi->connect_error) {
    die('<div style="font-family:sans-serif;padding:40px;background:#fef3cd;border:2px solid #f5c518;border-radius:8px;margin:60px auto;max-width:520px;">
        <h2 style="color:#856404;">⚠️ Koneksi Database Gagal</h2>
        <p>'.$koneksi->connect_error.'</p>
        <p style="font-size:13px;color:#888;">Pastikan XAMPP aktif dan database <strong>inventory_gst52</strong> sudah diimport.</p>
    </div>');
}
$koneksi->set_charset("utf8mb4");

// ── Auth Helpers ──────────────────────────────────────────
function redirect($url)        { header("Location: $url"); exit(); }
function isLoggedIn()          { return isset($_SESSION['id_user']); }
function requireLogin()        { if (!isLoggedIn()) redirect('login.php'); }
function isAdmin()             { return ($_SESSION['role'] ?? '') === 'admin'; }
function isKepala()            { return ($_SESSION['role'] ?? '') === 'kepala_gudang'; }
function isStaf()              { return ($_SESSION['role'] ?? '') === 'staf_gudang'; }
function isAdminOrKepala()     { return in_array($_SESSION['role'] ?? '', ['admin','kepala_gudang']); }
function requireAdmin()        { if (!isAdmin())         redirect('index.php?err=akses'); }
function requireAdminOrKepala(){ if (!isAdminOrKepala()) redirect('index.php?err=akses'); }

function sanitize($d) { return htmlspecialchars(strip_tags(trim((string)$d))); }

function getRoleLabel($role) {
    return match($role) {
        'admin'         => 'Administrator',
        'kepala_gudang' => 'Kepala Gudang',
        'staf_gudang'   => 'Staf Gudang',
        default         => $role
    };
}
function getRoleBadgeClass($role) {
    return match($role) {
        'admin'         => 'badge-admin',
        'kepala_gudang' => 'badge-kepala',
        'staf_gudang'   => 'badge-staf',
        default         => 'badge-staf'
    };
}

// ── Kode Generator ───────────────────────────────────────
function generateKodeMasuk($koneksi) {
    $y = date('Y');
    $r = $koneksi->query("SELECT COUNT(*) c FROM barang_masuk WHERE YEAR(tanggal_masuk)=$y")->fetch_assoc();
    return "MSK-$y-".str_pad($r['c']+1,3,'0',STR_PAD_LEFT);
}
function generateKodeKeluar($koneksi) {
    $y = date('Y');
    $r = $koneksi->query("SELECT COUNT(*) c FROM barang_keluar WHERE YEAR(tanggal_keluar)=$y")->fetch_assoc();
    return "KLR-$y-".str_pad($r['c']+1,3,'0',STR_PAD_LEFT);
}
function generateKodePengajuan($koneksi) {
    $y = date('Y');
    $r = $koneksi->query("SELECT COUNT(*) c FROM pengajuan_barang WHERE YEAR(tgl_pengajuan)=$y")->fetch_assoc();
    return "PJN-$y-".str_pad($r['c']+1,3,'0',STR_PAD_LEFT);
}
function generateKodeSupplier($nama, $koneksi) {
    // Ambil huruf pertama tiap kata dari nama supplier
    $words = explode(' ', preg_replace('/[^a-zA-Z ]/', '', $nama));
    $inisial = '';
    foreach ($words as $w) {
        if (!empty($w)) $inisial .= strtoupper($w[0]);
        if (strlen($inisial) >= 2) break;
    }
    if (strlen($inisial) < 2) $inisial = strtoupper(substr(preg_replace('/[^a-zA-Z]/','',$nama),0,2));
    // Cari nomor urut
    $r = $koneksi->query("SELECT COUNT(*) c FROM supplier WHERE kode_supplier LIKE 'SUP-{$inisial}%'")->fetch_assoc();
    $no = $r['c'] + 1;
    return "SUP-{$inisial}{$no}";
}

// ── Status Stok ───────────────────────────────────────────
function getStatusStok($stok, $minimum) {
    if ($stok <= 0)          return ['label'=>'Habis',   'class'=>'badge-habis',  'color'=>'#424242','pct'=>0];
    if ($stok <= $minimum)   return ['label'=>'Kritis',  'class'=>'badge-red',    'color'=>'#e53935','pct'=>max(2,round($stok/$minimum*30))];
    if ($stok <= $minimum*2) return ['label'=>'Menipis', 'class'=>'badge-yellow', 'color'=>'#f9a825','pct'=>round($stok/($minimum*2)*60)];
    return                          ['label'=>'Aman',    'class'=>'badge-green',  'color'=>'#43a047','pct'=>min(100,round($stok/($minimum*5)*100))];
}

// ── Upload Dokumen ────────────────────────────────────────
function uploadDokumen($file, $prefix = 'DOK') {
    if (empty($file['name'])) return null;
    $allowed = ['pdf','jpg','jpeg','png'];
    $ext     = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed)) return false;
    if ($file['size'] > 5 * 1024 * 1024) return false; // max 5MB
    $nama    = $prefix.'_'.date('YmdHis').'_'.rand(100,999).'.'.$ext;
    $tujuan  = __DIR__.'/../uploads/dokumen/'.$nama;
    if (!is_dir(dirname($tujuan))) mkdir(dirname($tujuan), 0755, true);
    return move_uploaded_file($file['tmp_name'], $tujuan) ? $nama : false;
}

// ── Notifikasi count untuk badge menu ────────────────────
function countPengajuanMenunggu($koneksi) {
    $r = $koneksi->query("SELECT COUNT(*) c FROM pengajuan_barang WHERE status='menunggu'");
    return $r ? $r->fetch_assoc()['c'] : 0;
}
function countPengajuanStaf($koneksi, $id_staf) {
    $r = $koneksi->query("SELECT COUNT(*) c FROM pengajuan_barang WHERE id_staf=$id_staf AND status IN ('disetujui','ditolak') AND created_at >= DATE_SUB(NOW(), INTERVAL 3 DAY)");
    return $r ? $r->fetch_assoc()['c'] : 0;
}
?>
