<?php
session_start();
require_once 'includes/koneksi.php';
requireLogin();
if(!isStaf()) redirect('index.php?err=akses');
$page_title="Barang Keluar"; $page_desc="Pencatatan pengeluaran barang — Staf Gudang";

$pesan=''; $data_tersimpan=null;

if($_SERVER['REQUEST_METHOD']==='POST'){
    $id_b = (int)$_POST['id_barang'];
    $jml  = (int)$_POST['jumlah'];
    $tgl  = sanitize($_POST['tanggal_keluar']);
    $tuj  = sanitize($_POST['tujuan']);
    $kep  = sanitize($_POST['keperluan']);
    $ket  = sanitize($_POST['keterangan']);
    $no   = generateKodeKeluar($koneksi);

    $stok_ada = $koneksi->query("SELECT stok FROM barang WHERE id_barang=$id_b")->fetch_assoc()['stok'];

    if($jml <= 0){
        $pesan = '<div class="alert alert-danger">❌ Jumlah harus lebih dari 0.</div>';
    } elseif($jml > $stok_ada){
        $pesan = '<div class="alert alert-danger">❌ Stok tidak mencukupi! Tersedia: <strong>'.$stok_ada.'</strong> unit.</div>';
    } else {
        $koneksi->begin_transaction();
        try {
            $stmt = $koneksi->prepare("INSERT INTO barang_keluar(no_pengeluaran,id_barang,jumlah,tujuan,keperluan,tanggal_keluar,keterangan,id_user) VALUES(?,?,?,?,?,?,?,?)");
            $stmt->bind_param("siissssi",$no,$id_b,$jml,$tuj,$kep,$tgl,$ket,$_SESSION['id_user']);
            $stmt->execute();
            $koneksi->query("UPDATE barang SET stok=stok-$jml WHERE id_barang=$id_b");
            $koneksi->commit();

            // Ambil data yang baru tersimpan
            $data_tersimpan = $koneksi->query("SELECT bk.*,b.nama_barang,b.kode_barang,b.satuan,b.stok as stok_kini FROM barang_keluar bk JOIN barang b ON bk.id_barang=b.id_barang WHERE bk.no_pengeluaran='$no'")->fetch_assoc();
            $pesan = '<div class="alert alert-success">✅ Barang keluar berhasil dicatat. No: <strong>'.$no.'</strong></div>';
        } catch(Exception $e){
            $koneksi->rollback();
            $pesan = '<div class="alert alert-danger">❌ Gagal: '.$e->getMessage().'</div>';
        }
    }
}

$no_baru  = generateKodeKeluar($koneksi);
$barang   = $koneksi->query("SELECT id_barang,kode_barang,nama_barang,satuan,ukuran,stok FROM barang WHERE stok>0 ORDER BY nama_barang");
$search   = sanitize($_GET['search']??'');
$pg_r     = max(1,(int)($_GET['p']??1));
$per_r    = 10;
$where    = $search ? "WHERE b.nama_barang LIKE '%$search%' OR bk.no_pengeluaran LIKE '%$search%'" : "";
$total_r  = $koneksi->query("SELECT COUNT(*) c FROM barang_keluar bk JOIN barang b ON bk.id_barang=b.id_barang $where")->fetch_assoc()['c'];
$total_pr = max(1,ceil($total_r/$per_r));
$pg_r     = min($pg_r,$total_pr);
$off_r    = ($pg_r-1)*$per_r;
$riwayat  = $koneksi->query("SELECT bk.*,b.nama_barang,b.satuan,u.nama_lengkap FROM barang_keluar bk JOIN barang b ON bk.id_barang=b.id_barang JOIN users u ON bk.id_user=u.id_user $where ORDER BY bk.created_at DESC LIMIT $per_r OFFSET $off_r");

include 'includes/header.php';
?>
<?= $pesan ?>

<?php if($data_tersimpan): ?>
<!-- KONFIRMASI DATA TERSIMPAN -->
<div class="card no-print" style="border:2px solid var(--red-mid);">
  <div class="card-head" style="background:var(--red-lt);">
    <h3 style="color:var(--red-mid);">✅ Barang Keluar Berhasil Dicatat</h3>
    <button class="btn btn-outline btn-sm" onclick="cetakTandaTerima()">🖨 Cetak Tanda Terima</button>
  </div>
  <div class="card-body">
    <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:16px;margin-bottom:16px;">
      <div style="background:var(--table-head);border-radius:6px;padding:14px;">
        <div style="font-size:10px;text-transform:uppercase;letter-spacing:0.5px;color:var(--muted);font-weight:600;margin-bottom:4px;">No. Pengeluaran</div>
        <div style="font-size:15px;font-weight:700;color:var(--text);"><?= sanitize($data_tersimpan['no_pengeluaran']) ?></div>
      </div>
      <div style="background:var(--table-head);border-radius:6px;padding:14px;">
        <div style="font-size:10px;text-transform:uppercase;letter-spacing:0.5px;color:var(--muted);font-weight:600;margin-bottom:4px;">Tanggal Keluar</div>
        <div style="font-size:15px;font-weight:700;color:var(--text);"><?= date('d/m/Y',strtotime($data_tersimpan['tanggal_keluar'])) ?></div>
      </div>
      <div style="background:var(--table-head);border-radius:6px;padding:14px;">
        <div style="font-size:10px;text-transform:uppercase;letter-spacing:0.5px;color:var(--muted);font-weight:600;margin-bottom:4px;">Keperluan</div>
        <div style="font-size:15px;font-weight:700;color:var(--text);"><?= sanitize($data_tersimpan['keperluan']) ?></div>
      </div>
    </div>
    <table>
      <thead><tr><th>Kode Barang</th><th>Nama Barang</th><th>Jumlah Keluar</th><th>Satuan</th><th>Stok Tersisa</th><th>Tujuan</th></tr></thead>
      <tbody>
        <tr>
          <td><span class="code-badge"><?= sanitize($data_tersimpan['kode_barang']) ?></span></td>
          <td><strong><?= sanitize($data_tersimpan['nama_barang']) ?></strong></td>
          <td><strong style="font-size:16px;color:var(--red-mid);">-<?= $data_tersimpan['jumlah'] ?></strong></td>
          <td><?= sanitize($data_tersimpan['satuan']) ?></td>
          <td><strong><?= $data_tersimpan['stok_kini'] ?></strong> <?= sanitize($data_tersimpan['satuan']) ?></td>
          <td><?= sanitize($data_tersimpan['tujuan']) ?></td>
        </tr>
      </tbody>
    </table>
  </div>
</div>

<!-- TANDA TERIMA (hanya muncul saat cetak) -->
<div id="tanda-terima" style="display:none;">
  <div style="border:2px solid #000;padding:28px;max-width:700px;margin:0 auto;font-family:'Times New Roman',serif;">
    <div style="text-align:center;border-bottom:2px solid #000;padding-bottom:14px;margin-bottom:18px;">
      <div style="font-size:16px;font-weight:800;text-transform:uppercase;">CV. GLOBAL STAR TEKNINDO</div>
      <div style="font-size:12px;">Jl. Raya Pemda Karadenan, Cibinong, Kabupaten Bogor, Jawa Barat</div>
      <div style="font-size:14px;font-weight:700;margin-top:10px;text-decoration:underline;">TANDA TERIMA BARANG KELUAR</div>
    </div>
    <table style="width:100%;border:none;margin-bottom:16px;">
      <tr>
        <td style="width:160px;font-size:13px;padding:4px 0;border:none;">No. Pengeluaran</td>
        <td style="font-size:13px;padding:4px 0;border:none;">: <strong><?= sanitize($data_tersimpan['no_pengeluaran']) ?></strong></td>
        <td style="width:160px;font-size:13px;padding:4px 0;border:none;">Tanggal</td>
        <td style="font-size:13px;padding:4px 0;border:none;">: <strong><?= date('d/m/Y',strtotime($data_tersimpan['tanggal_keluar'])) ?></strong></td>
      </tr>
      <tr>
        <td style="font-size:13px;padding:4px 0;border:none;">Keperluan</td>
        <td style="font-size:13px;padding:4px 0;border:none;">: <?= sanitize($data_tersimpan['keperluan']) ?></td>
        <td style="font-size:13px;padding:4px 0;border:none;">Tujuan / Penerima</td>
        <td style="font-size:13px;padding:4px 0;border:none;">: <?= sanitize($data_tersimpan['tujuan']) ?></td>
      </tr>
      <tr>
        <td style="font-size:13px;padding:4px 0;border:none;">Dicatat Oleh</td>
        <td colspan="3" style="font-size:13px;padding:4px 0;border:none;">: <?= sanitize($_SESSION['nama_lengkap']) ?></td>
      </tr>
    </table>
    <table style="width:100%;border-collapse:collapse;margin-bottom:24px;">
      <thead>
        <tr>
          <th style="border:1px solid #000;padding:8px;text-align:center;font-size:12px;background:#f0f0f0;">No</th>
          <th style="border:1px solid #000;padding:8px;text-align:left;font-size:12px;background:#f0f0f0;">Kode Barang</th>
          <th style="border:1px solid #000;padding:8px;text-align:left;font-size:12px;background:#f0f0f0;">Nama Barang</th>
          <th style="border:1px solid #000;padding:8px;text-align:center;font-size:12px;background:#f0f0f0;">Jumlah</th>
          <th style="border:1px solid #000;padding:8px;text-align:center;font-size:12px;background:#f0f0f0;">Satuan</th>
          <th style="border:1px solid #000;padding:8px;text-align:center;font-size:12px;background:#f0f0f0;">Keterangan</th>
        </tr>
      </thead>
      <tbody>
        <tr>
          <td style="border:1px solid #000;padding:8px;text-align:center;font-size:12px;">1</td>
          <td style="border:1px solid #000;padding:8px;font-size:12px;"><?= sanitize($data_tersimpan['kode_barang']) ?></td>
          <td style="border:1px solid #000;padding:8px;font-size:12px;"><?= sanitize($data_tersimpan['nama_barang']) ?></td>
          <td style="border:1px solid #000;padding:8px;text-align:center;font-size:13px;font-weight:700;"><?= $data_tersimpan['jumlah'] ?></td>
          <td style="border:1px solid #000;padding:8px;text-align:center;font-size:12px;"><?= sanitize($data_tersimpan['satuan']) ?></td>
          <td style="border:1px solid #000;padding:8px;font-size:12px;"><?= sanitize($data_tersimpan['keterangan']??'—') ?></td>
        </tr>
        <!-- Baris kosong untuk tambahan jika diperlukan -->
        <tr><td style="border:1px solid #000;padding:8px;height:30px;"></td><td style="border:1px solid #000;"></td><td style="border:1px solid #000;"></td><td style="border:1px solid #000;"></td><td style="border:1px solid #000;"></td><td style="border:1px solid #000;"></td></tr>
      </tbody>
    </table>
    <!-- TANDA TANGAN -->
    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:20px;margin-top:10px;">
      <div style="text-align:center;">
        <div style="font-size:12px;font-weight:600;margin-bottom:60px;">Diserahkan Oleh,</div>
        <div style="border-top:1px solid #000;padding-top:4px;font-size:12px;"><?= sanitize($_SESSION['nama_lengkap']) ?></div>
        <div style="font-size:11px;color:#555;">Staf Gudang</div>
      </div>
      <div style="text-align:center;">
        <div style="font-size:12px;font-weight:600;margin-bottom:60px;">Diketahui Oleh,</div>
        <div style="border-top:1px solid #000;padding-top:4px;font-size:12px;">( ................................ )</div>
        <div style="font-size:11px;color:#555;">Kepala Gudang</div>
      </div>
      <div style="text-align:center;">
        <div style="font-size:12px;font-weight:600;margin-bottom:60px;">Diterima Oleh,</div>
        <div style="border-top:1px solid #000;padding-top:4px;font-size:12px;">( ................................ )</div>
        <div style="font-size:11px;color:#555;">Penerima Barang</div>
      </div>
    </div>
    <div style="text-align:center;margin-top:18px;font-size:11px;color:#888;">
      Dicetak pada: <?= date('d/m/Y H:i') ?> — Sistem Inventori CV. Global Star Teknindo
    </div>
  </div>
</div>
<?php endif; ?>

<!-- FORM BARANG KELUAR -->
<div class="card">
  <div class="card-head" style="background:var(--red-lt);">
    <h3 style="color:var(--red-mid);">📤 Form Pengeluaran Barang</h3>
  </div>
  <div class="card-body">
    <form method="POST">
      <div class="form-grid-2">
        <div class="form-group">
          <label>No. Pengeluaran (otomatis)</label>
          <input type="text" value="<?= $no_baru ?>" readonly>
        </div>
        <div class="form-group">
          <label>Tanggal Keluar</label>
          <input type="date" name="tanggal_keluar" value="<?= date('Y-m-d') ?>" required>
        </div>
      </div>
      <div class="form-grid-2">
        <div class="form-group">
          <label>Pilih Barang</label>
          <select name="id_barang" required onchange="updateInfo(this)">
            <option value="">-- Pilih Barang --</option>
            <?php while($b=$barang->fetch_assoc()): ?>
            <option value="<?= $b['id_barang'] ?>" data-satuan="<?= sanitize($b['satuan']) ?>" data-stok="<?= $b['stok'] ?>">
              <?= sanitize($b['kode_barang']) ?> — <?= sanitize($b['nama_barang']) ?> <?= $b['ukuran'] ?> (Stok: <?= $b['stok'] ?>)
            </option>
            <?php endwhile; ?>
          </select>
        </div>
        <div class="form-group">
          <label>Jumlah</label>
          <div style="display:flex;gap:8px;align-items:center;">
            <input type="number" name="jumlah" id="jml-in" min="1" placeholder="0" required style="flex:1;">
            <span id="sat-label" style="font-weight:600;color:var(--muted);min-width:50px;font-size:13px;">—</span>
          </div>
          <div id="stok-info" style="font-size:12px;color:var(--muted);margin-top:4px;"></div>
        </div>
      </div>
      <div class="form-grid-2">
        <div class="form-group">
          <label>Tujuan / Penerima</label>
          <input type="text" name="tujuan" placeholder="Nama klien / toko / divisi" required>
        </div>
        <div class="form-group">
          <label>Keperluan</label>
          <select name="keperluan" required>
            <option value="Penjualan">Penjualan</option>
            <option value="Pemakaian Internal">Pemakaian Internal</option>
            <option value="Retur">Retur</option>
          </select>
        </div>
      </div>
      <div class="form-group">
        <label>Keterangan</label>
        <textarea name="keterangan" placeholder="Catatan tambahan (opsional)"></textarea>
      </div>
      <div class="form-actions">
        <button type="reset" class="btn btn-outline" onclick="document.getElementById('stok-info').textContent=''">🔄 Reset</button>
        <button type="submit" class="btn btn-primary">✔ Simpan Pengeluaran</button>
      </div>
    </form>
  </div>
</div>

<!-- RIWAYAT -->
<div class="toolbar">
  <h3 style="font-size:14px;font-weight:700;">Riwayat Barang Keluar</h3>
  <form method="GET" style="display:flex;gap:8px;">
    <div class="search-box"><span>🔍</span><input type="text" name="search" placeholder="Cari..." value="<?= $search ?>"></div>
    <button class="btn btn-outline">Cari</button>
    <?php if($search): ?><a href="barang_keluar.php" class="btn btn-outline">✕</a><?php endif; ?>
  </form>
</div>
<div class="card">
  <div class="card-head">
    <h3>📋 Riwayat Pengeluaran Barang</h3>
    <span>Total: <?=$total_r?> data — Halaman <?=$pg_r?>/<?=$total_pr?></span>
  </div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>No. Keluar</th><th>Tanggal</th><th>Barang</th><th>Jumlah</th><th>Tujuan</th><th>Keperluan</th><th>Dicatat Oleh</th></tr></thead>
      <tbody>
        <?php if($riwayat->num_rows===0): ?>
        <tr><td colspan="7" style="text-align:center;color:var(--muted);padding:24px;">Belum ada data.</td></tr>
        <?php endif; ?>
        <?php while($r=$riwayat->fetch_assoc()): ?>
        <tr>
          <td><span class="badge badge-out"><?= sanitize($r['no_pengeluaran']) ?></span></td>
          <td><?= date('d/m/Y',strtotime($r['tanggal_keluar'])) ?></td>
          <td><?= sanitize($r['nama_barang']) ?></td>
          <td><strong><?= $r['jumlah'] ?></strong> <?= sanitize($r['satuan']) ?></td>
          <td><?= sanitize($r['tujuan']) ?></td>
          <td><span class="badge badge-admin"><?= sanitize($r['keperluan']) ?></span></td>
          <td style="font-size:12px;color:var(--muted);"><?= sanitize($r['nama_lengkap']) ?></td>
        </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>
  <?php if($total_pr > 1): ?>
  <div class="pagination no-print">
    <?php $qs=http_build_query(['search'=>$search]); ?>
    <?php if($pg_r>1): ?>
    <a class="page-btn" href="?<?=$qs?>&p=1">«</a>
    <a class="page-btn" href="?<?=$qs?>&p=<?=$pg_r-1?>">‹ Prev</a>
    <?php endif; ?>
    <?php for($i=max(1,$pg_r-2);$i<=min($total_pr,$pg_r+2);$i++): ?>
    <a class="page-btn <?=$i==$pg_r?'active':''?>" href="?<?=$qs?>&p=<?=$i?>"><?=$i?></a>
    <?php endfor; ?>
    <?php if($pg_r<$total_pr): ?>
    <a class="page-btn" href="?<?=$qs?>&p=<?=$pg_r+1?>">Next ›</a>
    <a class="page-btn" href="?<?=$qs?>&p=<?=$total_pr?>">»</a>
    <?php endif; ?>
  </div>
  <?php endif; ?>
</div>

<script>
function updateInfo(s){
  const o=s.options[s.selectedIndex];
  const sat=o.dataset.satuan||'—', stok=o.dataset.stok||0;
  document.getElementById('sat-label').textContent=sat;
  document.getElementById('jml-in').max=stok;
  document.getElementById('stok-info').innerHTML=stok>0
    ?`Stok tersedia: <strong style="color:var(--green-mid)">${stok} ${sat}</strong>`
    :'<span style="color:var(--red-mid)">Stok habis</span>';
}

function cetakTandaTerima(){
  const el = document.getElementById('tanda-terima');
  el.style.display='block';
  window.print();
  el.style.display='none';
}
</script>
<?php include 'includes/footer.php'; ?>
