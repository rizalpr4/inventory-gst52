<?php
session_start();
require_once 'includes/koneksi.php';
requireLogin();
if(!isStaf()) redirect('index.php?err=akses');
$page_title="Pengajuan Barang"; $page_desc="Buat dan pantau pengajuan kebutuhan barang";

$pesan='';

if($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['aksi']??'')==='buat'){
    $id_b  = (int)$_POST['id_barang'];
    $jml   = (int)$_POST['jumlah'];
    $alasan= sanitize($_POST['alasan']);
    $no    = generateKodePengajuan($koneksi);
    $tgl   = date('Y-m-d');
    if($jml<=0){
        $pesan='<div class="alert alert-danger">❌ Jumlah harus lebih dari 0.</div>';
    } else {
        $stmt=$koneksi->prepare("INSERT INTO pengajuan_barang(no_pengajuan,id_barang,jumlah,alasan,id_staf,tgl_pengajuan) VALUES(?,?,?,?,?,?)");
        $stmt->bind_param("siisis",$no,$id_b,$jml,$alasan,$_SESSION['id_user'],$tgl);
        $pesan=$stmt->execute()
            ?'<div class="alert alert-success">✅ Pengajuan berhasil dikirim. No: <strong>'.$no.'</strong> — Menunggu persetujuan Kepala Gudang.</div>'
            :'<div class="alert alert-danger">❌ Gagal mengirim pengajuan.</div>';
    }
}

$barang   = $koneksi->query("SELECT id_barang,kode_barang,nama_barang,satuan,ukuran,stok,stok_minimum FROM barang ORDER BY nama_barang");

// Pagination riwayat pengajuan
$per_page = 10;
$page_num = max(1,(int)($_GET['p']??1));
$total_q  = $koneksi->query("SELECT COUNT(*) c FROM pengajuan_barang WHERE id_staf={$_SESSION['id_user']}")->fetch_assoc()['c'];
$total_pg = max(1,ceil($total_q/$per_page));
$page_num = min($page_num,$total_pg);
$offset   = ($page_num-1)*$per_page;
$riwayat  = $koneksi->query("SELECT pj.*,b.nama_barang,b.satuan,b.kode_barang,u.nama_lengkap as nama_kepala FROM pengajuan_barang pj JOIN barang b ON pj.id_barang=b.id_barang LEFT JOIN users u ON pj.id_kepala=u.id_user WHERE pj.id_staf={$_SESSION['id_user']} ORDER BY pj.created_at DESC LIMIT $per_page OFFSET $offset");

include 'includes/header.php';
?>
<?= $pesan ?>

<!-- FORM PENGAJUAN -->
<div class="card">
  <div class="card-head" style="background:var(--primary-lt);">
    <h3 style="color:var(--primary);">📋 Form Pengajuan Barang</h3>
    <span style="color:var(--primary);font-size:12px;">Pengajuan akan diproses oleh Kepala Gudang</span>
  </div>
  <div class="card-body">
    <div class="alert alert-info">
      ℹ️ <strong>Alur Pengajuan Barang:</strong> Setelah pengajuan disetujui Kepala Gudang, Staf Gudang mencetak surat pengajuan lalu langsung menginput penerimaan barang melalui menu <strong>Barang Masuk</strong>.
    </div>
    <form method="POST">
      <input type="hidden" name="aksi" value="buat">
      <div class="form-grid-2">
        <div class="form-group">
          <label>Barang yang Diajukan</label>
          <select name="id_barang" required onchange="updateStok(this)">
            <option value="">-- Pilih Barang --</option>
            <?php while($b=$barang->fetch_assoc()): $s=getStatusStok($b['stok'],$b['stok_minimum']); ?>
            <option value="<?=$b['id_barang']?>" data-stok="<?=$b['stok']?>" data-satuan="<?=sanitize($b['satuan'])?>" data-status="<?=$s['label']?>">
              <?=sanitize($b['kode_barang'])?> — <?=sanitize($b['nama_barang'])?> <?=$b['ukuran']?> (Stok: <?=$b['stok']?>)
            </option>
            <?php endwhile; ?>
          </select>
          <div id="stok-info" style="font-size:12px;margin-top:4px;color:var(--muted);"></div>
        </div>
        <div class="form-group">
          <label>Jumlah yang Diajukan</label>
          <div style="display:flex;gap:8px;align-items:center;">
            <input type="number" name="jumlah" min="1" placeholder="0" required style="flex:1;">
            <span id="sat-label" style="font-weight:600;color:var(--muted);min-width:50px;font-size:13px;">—</span>
          </div>
        </div>
      </div>
      <div class="form-group">
        <label>Alasan / Keterangan Pengajuan</label>
        <textarea name="alasan" placeholder="Jelaskan alasan pengajuan barang ini..." required style="min-height:90px;"></textarea>
      </div>
      <div class="form-actions">
        <button type="reset" class="btn btn-outline">🔄 Reset</button>
        <button type="submit" class="btn btn-primary">📨 Kirim Pengajuan</button>
      </div>
    </form>
  </div>
</div>

<!-- RIWAYAT PENGAJUAN -->
<div class="card">
  <div class="card-head">
    <h3>📋 Riwayat Pengajuan Saya</h3>
    <span>Total: <?=$total_q?> pengajuan — Halaman <?=$page_num?>/<?=$total_pg?></span>
  </div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr><th>No. Pengajuan</th><th>Tanggal</th><th>Barang</th><th>Jumlah</th><th>Status</th><th>Catatan Kepala</th><th>Aksi</th></tr>
      </thead>
      <tbody>
        <?php if($riwayat->num_rows===0): ?>
        <tr><td colspan="7" style="text-align:center;color:var(--muted);padding:24px;">Belum ada pengajuan.</td></tr>
        <?php endif; ?>
        <?php while($r=$riwayat->fetch_assoc()): ?>
        <tr>
          <td><span class="code-badge"><?=sanitize($r['no_pengajuan'])?></span></td>
          <td><?=date('d/m/Y',strtotime($r['tgl_pengajuan']))?></td>
          <td>
            <div style="font-weight:600;"><?=sanitize($r['nama_barang'])?></div>
            <div style="font-size:11px;color:var(--muted);"><?=sanitize($r['kode_barang'])?></div>
          </td>
          <td><strong><?=$r['jumlah']?></strong> <?=sanitize($r['satuan'])?></td>
          <td>
            <?php
            $badge = match($r['status']){
              'menunggu'  => 'badge-menunggu',
              'disetujui' => 'badge-disetujui',
              'ditolak'   => 'badge-ditolak',
              'selesai'   => 'badge-selesai',
              default     => 'badge-menunggu'
            };
            $label = match($r['status']){
              'menunggu'  => '⏳ Menunggu',
              'disetujui' => '✅ Disetujui',
              'ditolak'   => '❌ Ditolak',
              'selesai'   => '🏁 Selesai',
              default     => $r['status']
            };
            ?>
            <span class="badge <?=$badge?>"><?=$label?></span>
          </td>
          <td style="font-size:12px;color:var(--muted);max-width:180px;">
            <?=$r['catatan_kepala']?sanitize($r['catatan_kepala']):'—'?>
          </td>
          <td>
            <?php if($r['status']==='disetujui'): ?>
            <button class="btn btn-outline btn-xs" onclick="cetakSurat(<?=htmlspecialchars(json_encode($r))?>)">🖨 Cetak</button>
            <?php else: ?>
            <span style="color:var(--muted);font-size:12px;">—</span>
            <?php endif; ?>
          </td>
        </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>

  <?php if($total_pg > 1): ?>
  <div class="pagination no-print">
    <?php if($page_num>1): ?>
    <a class="page-btn" href="?p=1">«</a>
    <a class="page-btn" href="?p=<?=$page_num-1?>">‹ Prev</a>
    <?php endif; ?>
    <?php for($i=max(1,$page_num-2);$i<=min($total_pg,$page_num+2);$i++): ?>
    <a class="page-btn <?=$i==$page_num?'active':''?>" href="?p=<?=$i?>"><?=$i?></a>
    <?php endfor; ?>
    <?php if($page_num<$total_pg): ?>
    <a class="page-btn" href="?p=<?=$page_num+1?>">Next ›</a>
    <a class="page-btn" href="?p=<?=$total_pg?>">»</a>
    <?php endif; ?>
  </div>
  <?php endif; ?>
</div>

<!-- TEMPLATE CETAK SURAT PENGAJUAN -->
<div id="surat-cetak" style="display:none;">
  <div style="border:2px solid #000;padding:28px;max-width:700px;margin:0 auto;font-family:'Times New Roman',serif;">
    <div style="text-align:center;border-bottom:2px solid #000;padding-bottom:14px;margin-bottom:18px;">
      <div style="font-size:16px;font-weight:800;text-transform:uppercase;">CV. GLOBAL STAR TEKNINDO</div>
      <div style="font-size:12px;">Jl. Raya Pemda Karadenan, Cibinong, Kabupaten Bogor, Jawa Barat</div>
      <div style="font-size:14px;font-weight:700;margin-top:10px;text-decoration:underline;">SURAT PENGAJUAN BARANG</div>
      <div style="font-size:12px;color:#555;">(Telah Disetujui Kepala Gudang)</div>
    </div>
    <table style="width:100%;border:none;margin-bottom:16px;">
      <tr>
        <td style="width:160px;font-size:13px;padding:4px 0;border:none;">No. Pengajuan</td>
        <td id="sc-no" style="font-size:13px;padding:4px 0;border:none;font-weight:700;"></td>
        <td style="width:160px;font-size:13px;padding:4px 0;border:none;">Tanggal</td>
        <td id="sc-tgl" style="font-size:13px;padding:4px 0;border:none;"></td>
      </tr>
      <tr>
        <td style="font-size:13px;padding:4px 0;border:none;">Diajukan Oleh</td>
        <td style="font-size:13px;padding:4px 0;border:none;"><?=sanitize($_SESSION['nama_lengkap'])?></td>
        <td style="font-size:13px;padding:4px 0;border:none;">Disetujui Oleh</td>
        <td id="sc-kepala" style="font-size:13px;padding:4px 0;border:none;"></td>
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
          <th style="border:1px solid #000;padding:8px;text-align:left;font-size:12px;background:#f0f0f0;">Alasan</th>
        </tr>
      </thead>
      <tbody>
        <tr>
          <td style="border:1px solid #000;padding:8px;text-align:center;font-size:12px;">1</td>
          <td id="sc-kode" style="border:1px solid #000;padding:8px;font-size:12px;"></td>
          <td id="sc-nama" style="border:1px solid #000;padding:8px;font-size:12px;"></td>
          <td id="sc-jml"  style="border:1px solid #000;padding:8px;text-align:center;font-size:13px;font-weight:700;"></td>
          <td id="sc-sat"  style="border:1px solid #000;padding:8px;text-align:center;font-size:12px;"></td>
          <td id="sc-alasan" style="border:1px solid #000;padding:8px;font-size:12px;"></td>
        </tr>
      </tbody>
    </table>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:40px;margin-top:10px;">
      <div style="text-align:center;">
        <div style="font-size:12px;font-weight:600;margin-bottom:60px;">Diajukan Oleh,</div>
        <div style="border-top:1px solid #000;padding-top:4px;font-size:12px;"><?=sanitize($_SESSION['nama_lengkap'])?></div>
        <div style="font-size:11px;color:#555;">Staf Gudang</div>
      </div>
      <div style="text-align:center;">
        <div style="font-size:12px;font-weight:600;margin-bottom:60px;">Menyetujui,</div>
        <div id="sc-ttd-kepala" style="border-top:1px solid #000;padding-top:4px;font-size:12px;"></div>
        <div style="font-size:11px;color:#555;">Kepala Gudang</div>
      </div>
    </div>
    <div style="text-align:center;margin-top:18px;font-size:11px;color:#888;">
      Dicetak pada: <?=date('d/m/Y H:i')?> — Sistem Inventori CV. Global Star Teknindo
    </div>
  </div>
</div>

<script>
function updateStok(s){
  const o=s.options[s.selectedIndex];
  document.getElementById('sat-label').textContent=o.dataset.satuan||'—';
  const stok=o.dataset.stok||0, sat=o.dataset.satuan||'', status=o.dataset.status||'';
  document.getElementById('stok-info').innerHTML=
    `Stok saat ini: <strong>${stok} ${sat}</strong> — Status: <strong>${status}</strong>`;
}

function cetakSurat(d){
  document.getElementById('sc-no').textContent    = d.no_pengajuan;
  document.getElementById('sc-tgl').textContent   = d.tgl_pengajuan;
  document.getElementById('sc-kepala').textContent= d.nama_kepala||'Kepala Gudang';
  document.getElementById('sc-kode').textContent  = d.kode_barang;
  document.getElementById('sc-nama').textContent  = d.nama_barang;
  document.getElementById('sc-jml').textContent   = d.jumlah;
  document.getElementById('sc-sat').textContent   = d.satuan;
  document.getElementById('sc-alasan').textContent= d.alasan||'—';
  document.getElementById('sc-ttd-kepala').textContent = d.nama_kepala||'( .......................... )';
  const el=document.getElementById('surat-cetak');
  el.style.display='block';
  window.print();
  el.style.display='none';
}
</script>
<?php include 'includes/footer.php'; ?>
