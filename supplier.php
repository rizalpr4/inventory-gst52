<?php
session_start();
require_once 'includes/koneksi.php';
requireLogin(); requireAdmin();
$page_title="Manajemen Supplier"; $page_desc="Kelola data supplier / pemasok barang";

$pesan='';

if($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['aksi']??'')==='tambah'){
    $nama   = sanitize($_POST['nama_supplier']);
    $alamat = sanitize($_POST['alamat']);
    $telp   = sanitize($_POST['telepon']);
    $email  = sanitize($_POST['email']);
    $kode   = generateKodeSupplier($nama, $koneksi);
    $stmt   = $koneksi->prepare("INSERT INTO supplier(kode_supplier,nama_supplier,alamat,telepon,email) VALUES(?,?,?,?,?)");
    $stmt->bind_param("sssss",$kode,$nama,$alamat,$telp,$email);
    $pesan  = $stmt->execute()
        ?'<div class="alert alert-success">✅ Supplier ditambahkan dengan kode: <strong>'.$kode.'</strong></div>'
        :'<div class="alert alert-danger">❌ Gagal menambahkan supplier.</div>';
}

if($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['aksi']??'')==='edit'){
    $id     = (int)$_POST['id_supplier'];
    $nama   = sanitize($_POST['nama_supplier']);
    $alamat = sanitize($_POST['alamat']);
    $telp   = sanitize($_POST['telepon']);
    $email  = sanitize($_POST['email']);
    $stmt   = $koneksi->prepare("UPDATE supplier SET nama_supplier=?,alamat=?,telepon=?,email=? WHERE id_supplier=?");
    $stmt->bind_param("ssssi",$nama,$alamat,$telp,$email,$id);
    $pesan  = $stmt->execute()
        ?'<div class="alert alert-success">✅ Data supplier diperbarui.</div>'
        :'<div class="alert alert-danger">❌ Gagal memperbarui.</div>';
}

if(isset($_GET['hapus'])){
    $id  = (int)$_GET['hapus'];
    $cek = $koneksi->query("SELECT COUNT(*) c FROM barang_masuk WHERE id_supplier=$id")->fetch_assoc()['c'];
    if($cek > 0)
        $pesan='<div class="alert alert-danger">❌ Supplier tidak bisa dihapus — memiliki riwayat transaksi.</div>';
    else {
        $koneksi->query("DELETE FROM supplier WHERE id_supplier=$id");
        $pesan='<div class="alert alert-success">✅ Supplier berhasil dihapus.</div>';
    }
}

$list = $koneksi->query("SELECT s.*,(SELECT COUNT(*) FROM barang_masuk WHERE id_supplier=s.id_supplier) as jml_transaksi FROM supplier s ORDER BY s.id_supplier ASC");
include 'includes/header.php';
?>
<?= $pesan ?>

<div class="toolbar">
  <h3 style="font-size:15px;font-weight:700;">🏭 Data Supplier</h3>
  <button class="btn btn-primary" onclick="openModal('modal-tambah')">＋ Tambah Supplier</button>
</div>

<div class="card">
  <div class="card-head">
    <h3>🏭 Daftar Supplier</h3>
    <span>Total: <?=$list->num_rows?> supplier</span>
  </div>
  <div class="alert alert-info no-print" style="margin:12px 16px 0;font-size:12px;">
    💡 Kode supplier dibuat otomatis dari inisial nama supplier. Contoh: <strong>PT Aerosol Prima → SUP-AP1</strong>
  </div>
  <div class="table-wrap" style="margin-top:12px;">
    <table>
      <thead>
        <tr><th>No</th><th>Kode</th><th>Nama Supplier</th><th>Alamat</th><th>Telepon</th><th>Email</th><th>Transaksi</th><th>Aksi</th></tr>
      </thead>
      <tbody>
        <?php if($list->num_rows===0): ?>
        <tr><td colspan="8" style="text-align:center;color:var(--muted);padding:28px;">Belum ada data supplier.</td></tr>
        <?php else: $no=1; while($r=$list->fetch_assoc()): ?>
        <tr>
          <td><?=$no++?></td>
          <td><span class="code-badge"><?=sanitize($r['kode_supplier'])?></span></td>
          <td><strong><?=sanitize($r['nama_supplier'])?></strong></td>
          <td style="font-size:12px;max-width:200px;"><?=sanitize($r['alamat']??'—')?></td>
          <td><?=sanitize($r['telepon']??'—')?></td>
          <td style="font-size:12px;"><?=sanitize($r['email']??'—')?></td>
          <td><span style="font-weight:700;"><?=$r['jml_transaksi']?></span> kali</td>
          <td>
            <div style="display:flex;gap:6px;">
              <button class="btn btn-accent btn-xs" onclick='editSupplier(<?=htmlspecialchars(json_encode($r))?>)'>✏ Edit</button>
              <a href="?hapus=<?=$r['id_supplier']?>" class="btn btn-danger-soft btn-xs"
                onclick="return confirm('Hapus supplier ini?')">🗑</a>
            </div>
          </td>
        </tr>
        <?php endwhile; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- MODAL TAMBAH -->
<div class="modal-overlay" id="modal-tambah">
  <div class="modal">
    <div class="modal-head"><h3>＋ Tambah Supplier Baru</h3><button class="modal-close" onclick="closeModal('modal-tambah')">✕</button></div>
    <form method="POST">
      <input type="hidden" name="aksi" value="tambah">
      <div class="modal-body">
        <div class="alert alert-info" style="font-size:12px;">Kode supplier akan dibuat otomatis dari inisial nama yang diinput.</div>
        <div class="form-group"><label>Nama Supplier <span style="color:var(--red)">*</span></label>
          <input type="text" name="nama_supplier" placeholder="Nama perusahaan / pemasok" required>
        </div>
        <div class="form-group"><label>Telepon</label>
          <input type="text" name="telepon" placeholder="08xx-xxxx-xxxx">
        </div>
        <div class="form-group"><label>Alamat</label>
          <textarea name="alamat" placeholder="Alamat lengkap supplier"></textarea>
        </div>
        <div class="form-group"><label>Email</label>
          <input type="email" name="email" placeholder="email@supplier.com">
        </div>
      </div>
      <div class="modal-foot">
        <button type="button" class="btn btn-outline" onclick="closeModal('modal-tambah')">Batal</button>
        <button type="submit" class="btn btn-primary">💾 Simpan Supplier</button>
      </div>
    </form>
  </div>
</div>

<!-- MODAL EDIT -->
<div class="modal-overlay" id="modal-edit">
  <div class="modal">
    <div class="modal-head"><h3>✏ Edit Data Supplier</h3><button class="modal-close" onclick="closeModal('modal-edit')">✕</button></div>
    <form method="POST">
      <input type="hidden" name="aksi" value="edit">
      <input type="hidden" name="id_supplier" id="e-id">
      <div class="modal-body">
        <div class="form-grid-2">
          <div class="form-group"><label>Kode Supplier</label><input type="text" id="e-kode" readonly></div>
          <div class="form-group"><label>Telepon</label><input type="text" name="telepon" id="e-telp"></div>
        </div>
        <div class="form-group"><label>Nama Supplier</label><input type="text" name="nama_supplier" id="e-nama" required></div>
        <div class="form-group"><label>Alamat</label><textarea name="alamat" id="e-alamat"></textarea></div>
        <div class="form-group"><label>Email</label><input type="email" name="email" id="e-email"></div>
      </div>
      <div class="modal-foot">
        <button type="button" class="btn btn-outline" onclick="closeModal('modal-edit')">Batal</button>
        <button type="submit" class="btn btn-primary">💾 Simpan Perubahan</button>
      </div>
    </form>
  </div>
</div>
<script>
function editSupplier(d){
  document.getElementById('e-id').value    = d.id_supplier;
  document.getElementById('e-kode').value  = d.kode_supplier;
  document.getElementById('e-nama').value  = d.nama_supplier;
  document.getElementById('e-alamat').value= d.alamat||'';
  document.getElementById('e-telp').value  = d.telepon||'';
  document.getElementById('e-email').value = d.email||'';
  openModal('modal-edit');
}
</script>
<?php include 'includes/footer.php'; ?>
