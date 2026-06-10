<?php
session_start();
require_once 'includes/koneksi.php';
requireLogin(); requireAdmin();
$page_title="Manajemen Pengguna"; $page_desc="Kelola akun dan hak akses pengguna sistem";

$pesan='';

if($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['aksi']??'')==='tambah'){
    $username = sanitize($_POST['username']);
    $nama     = sanitize($_POST['nama_lengkap']);
    $role     = sanitize($_POST['role']);
    $pass     = password_hash($_POST['password'], PASSWORD_BCRYPT);
    $stmt     = $koneksi->prepare("INSERT INTO users(username,password,nama_lengkap,role) VALUES(?,?,?,?)");
    $stmt->bind_param("ssss",$username,$pass,$nama,$role);
    $pesan = $stmt->execute()
        ?'<div class="alert alert-success">✅ Pengguna berhasil ditambahkan.</div>'
        :'<div class="alert alert-danger">❌ Gagal: Username mungkin sudah ada.</div>';
}

if($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['aksi']??'')==='edit'){
    $id   = (int)$_POST['id_user'];
    $nama = sanitize($_POST['nama_lengkap']);
    $role = sanitize($_POST['role']);
    if(!empty($_POST['password'])){
        $pass = password_hash($_POST['password'], PASSWORD_BCRYPT);
        $stmt = $koneksi->prepare("UPDATE users SET nama_lengkap=?,role=?,password=? WHERE id_user=?");
        $stmt->bind_param("sssi",$nama,$role,$pass,$id);
    } else {
        $stmt = $koneksi->prepare("UPDATE users SET nama_lengkap=?,role=? WHERE id_user=?");
        $stmt->bind_param("ssi",$nama,$role,$id);
    }
    $pesan = $stmt->execute()
        ?'<div class="alert alert-success">✅ Data pengguna diperbarui.</div>'
        :'<div class="alert alert-danger">❌ Gagal memperbarui data.</div>';
}

// RESET PASSWORD
if($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['aksi']??'')==='reset_pass'){
    $id   = (int)$_POST['id_user'];
    $pass = password_hash('password123', PASSWORD_BCRYPT);
    $koneksi->query("UPDATE users SET password='$pass' WHERE id_user=$id");
    $pesan='<div class="alert alert-warning">⚠️ Password pengguna berhasil direset ke: <strong>password123</strong></div>';
}

if(isset($_GET['hapus'])){
    $id = (int)$_GET['hapus'];
    if($id == $_SESSION['id_user']){
        $pesan='<div class="alert alert-danger">❌ Tidak bisa menghapus akun sendiri.</div>';
    } else {
        $cek = $koneksi->query("SELECT (SELECT COUNT(*) FROM barang_masuk WHERE id_user=$id)+(SELECT COUNT(*) FROM barang_keluar WHERE id_user=$id)+(SELECT COUNT(*) FROM pengajuan_barang WHERE id_staf=$id) c")->fetch_assoc()['c'];
        if($cek > 0)
            $pesan='<div class="alert alert-danger">❌ Pengguna tidak bisa dihapus — memiliki riwayat transaksi.</div>';
        else {
            $koneksi->query("DELETE FROM users WHERE id_user=$id");
            $pesan='<div class="alert alert-success">✅ Pengguna berhasil dihapus.</div>';
        }
    }
}

$users = $koneksi->query("SELECT * FROM users ORDER BY FIELD(role,'admin','kepala_gudang','staf_gudang'), nama_lengkap ASC");
include 'includes/header.php';
?>
<?= $pesan ?>

<div class="toolbar">
  <h3 style="font-size:15px;font-weight:700;">👥 Data Pengguna Sistem</h3>
  <button class="btn btn-primary" onclick="openModal('modal-tambah')">＋ Tambah Pengguna</button>
</div>

<!-- INFO PERAN -->
<div style="display:grid;grid-template-columns:repeat(3,1fr);gap:14px;margin-bottom:20px;">
  <div class="card" style="margin:0;border-top:3px solid var(--primary);">
    <div class="card-body" style="padding:14px 16px;">
      <div style="font-weight:700;color:var(--primary);margin-bottom:6px;">⭐ Administrator</div>
      <div style="font-size:12px;color:var(--muted);line-height:1.7;">
        • Akses penuh ke semua fitur<br>
        • Kelola pengguna & reset password<br>
        • Input barang masuk (eksekusi pengajuan)<br>
        • Kelola supplier & kategori<br>
        • Lihat semua laporan & transaksi
      </div>
    </div>
  </div>
  <div class="card" style="margin:0;border-top:3px solid var(--green-mid);">
    <div class="card-body" style="padding:14px 16px;">
      <div style="font-weight:700;color:var(--green-mid);margin-bottom:6px;">📋 Kepala Gudang</div>
      <div style="font-size:12px;color:var(--muted);line-height:1.7;">
        • Setujui / tolak pengajuan barang<br>
        • Edit stok minimum barang<br>
        • Pantau stok & riwayat transaksi<br>
        • Lihat semua laporan inventori<br>
        • Tidak bisa input transaksi langsung
      </div>
    </div>
  </div>
  <div class="card" style="margin:0;border-top:3px solid var(--orange);">
    <div class="card-body" style="padding:14px 16px;">
      <div style="font-weight:700;color:var(--orange);margin-bottom:6px;">📦 Staf Gudang</div>
      <div style="font-size:12px;color:var(--muted);line-height:1.7;">
        • Input barang masuk (setelah pengajuan disetujui)<br>
        • Input barang keluar<br>
        • Buat & pantau pengajuan barang<br>
        • Cetak surat pengajuan & tanda terima<br>
        • Tambah & edit data barang<br>
        • <strong>Tidak bisa ubah password sendiri</strong><br>
        • Password hanya bisa direset oleh Admin
      </div>
    </div>
  </div>
</div>

<div class="card">
  <div class="card-head">
    <h3>👤 Daftar Pengguna</h3>
    <span>Total: <?=$users->num_rows?> pengguna</span>
  </div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>No</th><th>Username</th><th>Nama Lengkap</th><th>Role</th><th>Dibuat</th><th>Aksi</th></tr></thead>
      <tbody>
        <?php $no=1; while($r=$users->fetch_assoc()): ?>
        <tr>
          <td><?=$no++?></td>
          <td>
            <strong><?=sanitize($r['username'])?></strong>
            <?php if($r['id_user']==$_SESSION['id_user']): ?>
            <span style="font-size:10px;background:var(--primary-lt);color:var(--primary);padding:1px 6px;border-radius:10px;margin-left:4px;">Anda</span>
            <?php endif; ?>
          </td>
          <td><?=sanitize($r['nama_lengkap'])?></td>
          <td><span class="badge <?=getRoleBadgeClass($r['role'])?>"><?=getRoleLabel($r['role'])?></span></td>
          <td style="font-size:12px;color:var(--muted);"><?=date('d/m/Y',strtotime($r['created_at']))?></td>
          <td>
            <div style="display:flex;gap:5px;flex-wrap:wrap;">
              <button class="btn btn-accent btn-xs"
                onclick='editUser(<?=htmlspecialchars(json_encode(["id_user"=>$r["id_user"],"username"=>$r["username"],"nama_lengkap"=>$r["nama_lengkap"],"role"=>$r["role"]]))?>)'>
                ✏ Edit
              </button>
              <!-- Reset Password -->
              <form method="POST" style="margin:0;">
                <input type="hidden" name="aksi" value="reset_pass">
                <input type="hidden" name="id_user" value="<?=$r['id_user']?>">
                <button type="submit" class="btn btn-warning btn-xs"
                  onclick="return confirm('Reset password <?=sanitize($r['username'])?> ke password123?')">
                  🔑 Reset
                </button>
              </form>
              <?php if($r['id_user']!=$_SESSION['id_user']): ?>
              <a href="?hapus=<?=$r['id_user']?>" class="btn btn-danger-soft btn-xs"
                onclick="return confirm('Hapus pengguna ini?')">🗑</a>
              <?php endif; ?>
            </div>
          </td>
        </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- MODAL TAMBAH -->
<div class="modal-overlay" id="modal-tambah">
  <div class="modal">
    <div class="modal-head"><h3>＋ Tambah Pengguna Baru</h3><button class="modal-close" onclick="closeModal('modal-tambah')">✕</button></div>
    <form method="POST">
      <input type="hidden" name="aksi" value="tambah">
      <div class="modal-body">
        <div class="form-grid-2">
          <div class="form-group"><label>Username</label><input type="text" name="username" required placeholder="Unik, tanpa spasi"></div>
          <div class="form-group"><label>Role</label>
            <select name="role">
              <option value="staf_gudang">Staf Gudang</option>
              <option value="kepala_gudang">Kepala Gudang</option>
              <option value="admin">Administrator</option>
            </select>
          </div>
        </div>
        <div class="form-group"><label>Nama Lengkap</label><input type="text" name="nama_lengkap" required></div>
        <div class="form-group"><label>Password</label><input type="password" name="password" required placeholder="Min. 6 karakter"></div>
      </div>
      <div class="modal-foot">
        <button type="button" class="btn btn-outline" onclick="closeModal('modal-tambah')">Batal</button>
        <button type="submit" class="btn btn-primary">💾 Simpan Pengguna</button>
      </div>
    </form>
  </div>
</div>

<!-- MODAL EDIT -->
<div class="modal-overlay" id="modal-edit">
  <div class="modal">
    <div class="modal-head"><h3>✏ Edit Data Pengguna</h3><button class="modal-close" onclick="closeModal('modal-edit')">✕</button></div>
    <form method="POST">
      <input type="hidden" name="aksi" value="edit">
      <input type="hidden" name="id_user" id="e-id">
      <div class="modal-body">
        <div class="form-grid-2">
          <div class="form-group"><label>Username</label><input type="text" id="e-username" readonly></div>
          <div class="form-group"><label>Role</label>
            <select name="role" id="e-role">
              <option value="staf_gudang">Staf Gudang</option>
              <option value="kepala_gudang">Kepala Gudang</option>
              <option value="admin">Administrator</option>
            </select>
          </div>
        </div>
        <div class="form-group"><label>Nama Lengkap</label><input type="text" name="nama_lengkap" id="e-nama" required></div>
        <div class="form-group">
          <label>Password Baru <span style="font-weight:400;text-transform:none;color:var(--muted);">— kosongkan jika tidak diubah</span></label>
          <input type="password" name="password" placeholder="Isi hanya jika ingin mengubah password">
        </div>
      </div>
      <div class="modal-foot">
        <button type="button" class="btn btn-outline" onclick="closeModal('modal-edit')">Batal</button>
        <button type="submit" class="btn btn-primary">💾 Simpan Perubahan</button>
      </div>
    </form>
  </div>
</div>

<script>
function editUser(d){
  document.getElementById('e-id').value      = d.id_user;
  document.getElementById('e-username').value= d.username;
  document.getElementById('e-nama').value    = d.nama_lengkap;
  document.getElementById('e-role').value    = d.role;
  openModal('modal-edit');
}
</script>
<?php include 'includes/footer.php'; ?>
