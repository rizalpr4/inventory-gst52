<?php
$current = basename($_SERVER['PHP_SELF']);
// Dark mode dari session
$dark = isset($_SESSION['dark_mode']) && $_SESSION['dark_mode'];
// Handle toggle
if(isset($_GET['toggle_dark'])){
    $_SESSION['dark_mode'] = !$dark;
    redirect(strtok($_SERVER['REQUEST_URI'],'?'));
}
$notif_kepala = (isKepala() || isAdmin()) ? countPengajuanMenunggu($koneksi) : 0;
$notif_staf   = isStaf() ? countPengajuanStaf($koneksi, $_SESSION['id_user']) : 0;
?>
<!DOCTYPE html>
<html lang="id" data-theme="<?= $dark ? 'dark' : 'light' ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= isset($page_title) ? $page_title.' — ' : '' ?>Inventory GST52</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.28/jspdf.plugin.autotable.min.js"></script>
<style>
/* ══ LIGHT & DARK THEME VARIABLES ══ */
:root {
  --primary:#1565C0; --primary-dk:#0D47A1; --primary-lt:#E3F2FD;
  --accent:#F5C518;  --accent-dk:#c9a010;
  --green:#1B5E20;   --green-lt:#E8F5E9;   --green-mid:#2e7d32;
  --orange:#BF360C;  --orange-lt:#FBE9E7;
  --red:#B71C1C;     --red-lt:#FFEBEE;     --red-mid:#C62828;
  --sidebar-w:240px; --topbar-h:60px;
  --radius:8px;
  --shadow-sm:0 1px 4px rgba(0,0,0,0.10);
  --shadow-md:0 4px 14px rgba(0,0,0,0.13);
}
[data-theme="light"] {
  --bg:          #F0F2F5;
  --white:       #FFFFFF;
  --sidebar-bg:  #1A237E;
  --sidebar-txt: rgba(255,255,255,0.80);
  --sidebar-act: rgba(255,255,255,0.15);
  --topbar-bg:   #FFFFFF;
  --card-bg:     #FFFFFF;
  --border:      #DDE2EA;
  --text:        #111827;
  --text-sub:    #374151;
  --muted:       #6B7280;
  --input-bg:    #F9FAFB;
  --table-head:  #F3F4F6;
  --hover-row:   #F0F7FF;
}
[data-theme="dark"] {
  --bg:          #0F1117;
  --white:       #1E2130;
  --sidebar-bg:  #090D1A;
  --sidebar-txt: rgba(255,255,255,0.75);
  --sidebar-act: rgba(255,255,255,0.10);
  --topbar-bg:   #161A27;
  --card-bg:     #1E2130;
  --border:      #2A3050;
  --text:        #F1F5F9;
  --text-sub:    #CBD5E1;
  --muted:       #94A3B8;
  --input-bg:    #252B3B;
  --table-head:  #252B3B;
  --hover-row:   #1A2340;
}

/* ══ RESET & BASE ══ */
*{margin:0;padding:0;box-sizing:border-box;}
body{font-family:'Inter',sans-serif;background:var(--bg);color:var(--text);display:flex;min-height:100vh;font-size:14px;transition:background 0.2s,color 0.2s;}
a{color:inherit;text-decoration:none;}

/* ══ SIDEBAR ══ */
.sidebar{width:var(--sidebar-w);min-height:100vh;background:var(--sidebar-bg);display:flex;flex-direction:column;position:fixed;top:0;left:0;bottom:0;z-index:200;}
.sidebar-logo{height:var(--topbar-h);padding:0 18px;display:flex;align-items:center;gap:10px;border-bottom:1px solid rgba(255,255,255,0.08);}
.logo-box{width:40px;height:40px;border-radius:50%;overflow:hidden;flex-shrink:0;border:2px solid rgba(255,255,255,0.25);background:#fff;display:flex;align-items:center;justify-content:center;}
.logo-title{font-size:13px;font-weight:700;color:#fff;line-height:1.2;}
.logo-sub{font-size:10px;color:rgba(255,255,255,0.40);font-weight:400;}
.sidebar-nav{padding:10px 0;flex:1;overflow-y:auto;}
.nav-section{font-size:10px;text-transform:uppercase;letter-spacing:1px;color:rgba(255,255,255,0.30);padding:12px 18px 4px;font-weight:600;}
.nav-item{display:flex;align-items:center;gap:9px;padding:9px 18px;font-size:13px;font-weight:500;color:var(--sidebar-txt);border-left:3px solid transparent;transition:all 0.15s;cursor:pointer;position:relative;}
.nav-item:hover{color:#fff;background:var(--sidebar-act);}
.nav-item.active{color:#fff;background:rgba(255,255,255,0.14);border-left-color:var(--accent);}
.nav-item .ni{font-size:15px;width:18px;text-align:center;flex-shrink:0;}
.nav-badge{background:#ef5350;color:#fff;border-radius:10px;font-size:10px;font-weight:700;padding:1px 6px;margin-left:auto;}
.sidebar-footer{padding:12px 18px;border-top:1px solid rgba(255,255,255,0.07);font-size:11px;color:rgba(255,255,255,0.30);}

/* ══ MAIN ══ */
.main{margin-left:var(--sidebar-w);flex:1;display:flex;flex-direction:column;min-height:100vh;}

/* ══ TOPBAR ══ */
.topbar{height:var(--topbar-h);background:var(--topbar-bg);border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;padding:0 24px;position:sticky;top:0;z-index:100;box-shadow:var(--shadow-sm);}
.topbar-left h1{font-size:16px;font-weight:700;color:var(--text);}
.topbar-left p{font-size:12px;color:var(--muted);margin-top:1px;}
.topbar-right{display:flex;align-items:center;gap:10px;}
.dark-toggle{background:var(--input-bg);border:1px solid var(--border);border-radius:20px;padding:5px 12px;font-size:12px;font-weight:600;cursor:pointer;color:var(--text);display:flex;align-items:center;gap:6px;transition:all 0.2s;}
.dark-toggle:hover{border-color:var(--primary);}
.user-pill{display:flex;align-items:center;gap:8px;background:var(--input-bg);border-radius:20px;padding:5px 12px 5px 6px;border:1px solid var(--border);}
.user-avatar{width:28px;height:28px;border-radius:50%;background:var(--primary);color:#fff;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:700;flex-shrink:0;}
.user-avatar.ka{background:var(--green-mid);}
.user-avatar.st{background:var(--orange);}
.uname{font-size:13px;font-weight:600;color:var(--text);}
.urole{font-size:10px;color:var(--muted);}

/* ══ CONTENT ══ */
.content{padding:22px;flex:1;}

/* ══ CARDS ══ */
.card{background:var(--card-bg);border-radius:var(--radius);border:1px solid var(--border);box-shadow:var(--shadow-sm);overflow:hidden;margin-bottom:20px;}
.card-head{padding:13px 18px;display:flex;align-items:center;justify-content:space-between;border-bottom:1px solid var(--border);}
.card-head h3{font-size:14px;font-weight:700;color:var(--text);}
.card-head span{font-size:12px;color:var(--muted);}
.card-body{padding:18px;}

/* ══ TABLES ══ */
.table-wrap{overflow-x:auto;}
table{width:100%;border-collapse:collapse;}
thead th{padding:10px 14px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.6px;color:var(--muted);background:var(--table-head);border-bottom:2px solid var(--border);white-space:nowrap;}
tbody td{padding:11px 14px;font-size:13px;color:var(--text-sub);border-bottom:1px solid var(--border);vertical-align:middle;}
tbody tr:last-child td{border-bottom:none;}
tbody tr:hover td{background:var(--hover-row);}
tfoot td{padding:10px 14px;background:var(--table-head);font-size:13px;font-weight:600;border-top:2px solid var(--accent);}

/* ══ BADGES ══ */
.badge{display:inline-block;padding:3px 9px;border-radius:12px;font-size:11px;font-weight:700;}
.badge-green {background:var(--green-lt); color:var(--green);}
.badge-yellow{background:var(--orange-lt);color:var(--orange);}
.badge-red   {background:var(--red-lt);   color:var(--red);}
.badge-habis {background:#E0E0E0;         color:#424242;}
.badge-in    {background:var(--green-lt); color:var(--green);}
.badge-out   {background:var(--red-lt);   color:var(--red);}
.badge-admin {background:#E8EAF6;         color:#283593;}
.badge-kepala{background:var(--green-lt); color:var(--green);}
.badge-staf  {background:var(--orange-lt);color:var(--orange);}
.badge-menunggu  {background:#FFF8E1;color:#F57F17;}
.badge-disetujui {background:var(--green-lt);color:var(--green);}
.badge-ditolak   {background:var(--red-lt);color:var(--red);}
.badge-selesai   {background:#E8EAF6;color:#283593;}

/* ══ BUTTONS ══ */
.btn{padding:8px 16px;border:none;border-radius:6px;font-family:'Inter',sans-serif;font-size:13px;font-weight:600;cursor:pointer;transition:all 0.15s;display:inline-flex;align-items:center;gap:6px;text-decoration:none;white-space:nowrap;}
.btn-primary  {background:var(--primary);   color:#fff;}
.btn-primary:hover{background:var(--primary-dk);}
.btn-success  {background:var(--green-mid); color:#fff;}
.btn-success:hover{background:var(--green);}
.btn-accent   {background:var(--accent);    color:#111;}
.btn-accent:hover{background:var(--accent-dk);}
.btn-outline  {background:var(--card-bg);   color:var(--text-sub);border:1.5px solid var(--border);}
.btn-outline:hover{background:var(--table-head);}
.btn-danger-soft{background:var(--red-lt);color:var(--red);border:1px solid #FFCDD2;}
.btn-danger-soft:hover{background:var(--red);color:#fff;}
.btn-warning  {background:#FFF8E1;color:#F57F17;border:1px solid #FFE082;}
.btn-warning:hover{background:#F57F17;color:#fff;}
.btn-sm{padding:5px 10px;font-size:12px;}
.btn-xs{padding:3px 8px;font-size:11px;}

/* ══ FORMS ══ */
.form-grid-2{display:grid;grid-template-columns:1fr 1fr;gap:16px;}
.form-grid-3{display:grid;grid-template-columns:1fr 1fr 1fr;gap:16px;}
.form-group{margin-bottom:14px;}
.form-group label{display:block;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.5px;color:var(--muted);margin-bottom:5px;}
.form-group input,.form-group select,.form-group textarea{width:100%;padding:9px 12px;border:1.5px solid var(--border);border-radius:6px;font-family:'Inter',sans-serif;font-size:13px;color:var(--text);background:var(--input-bg);outline:none;transition:border-color 0.15s;}
.form-group input:focus,.form-group select:focus,.form-group textarea:focus{border-color:var(--primary);box-shadow:0 0 0 3px rgba(21,101,192,0.10);}
.form-group input[readonly]{opacity:0.6;cursor:not-allowed;}
.form-group textarea{resize:vertical;min-height:70px;line-height:1.5;}
.form-actions{display:flex;justify-content:flex-end;gap:10px;padding-top:12px;border-top:1px solid var(--border);margin-top:4px;}

/* ══ TOOLBAR ══ */
.toolbar{display:flex;align-items:center;justify-content:space-between;margin-bottom:16px;gap:12px;flex-wrap:wrap;}
.toolbar-left{display:flex;align-items:center;gap:10px;flex-wrap:wrap;}
.search-box{display:flex;align-items:center;gap:8px;background:var(--card-bg);border:1.5px solid var(--border);border-radius:6px;padding:7px 12px;}
.search-box input{border:none;outline:none;font-family:'Inter',sans-serif;font-size:13px;background:transparent;color:var(--text);min-width:200px;}
.search-box:focus-within{border-color:var(--primary);}

/* ══ MODAL ══ */
.modal-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,0.55);z-index:999;align-items:center;justify-content:center;backdrop-filter:blur(2px);}
.modal-overlay.show{display:flex;}
.modal{background:var(--card-bg);border-radius:var(--radius);width:540px;max-width:96vw;max-height:92vh;overflow-y:auto;box-shadow:0 20px 60px rgba(0,0,0,0.30);animation:popIn 0.2s ease;}
@keyframes popIn{from{opacity:0;transform:scale(0.95) translateY(8px)}to{opacity:1;transform:scale(1) translateY(0)}}
.modal-head{padding:15px 20px;display:flex;align-items:center;justify-content:space-between;border-bottom:1px solid var(--border);position:sticky;top:0;background:var(--card-bg);z-index:1;}
.modal-head h3{font-size:15px;font-weight:700;color:var(--text);}
.modal-close{border:none;background:none;font-size:18px;cursor:pointer;color:var(--muted);padding:2px 6px;border-radius:4px;}
.modal-close:hover{background:var(--table-head);}
.modal-body{padding:20px;}
.modal-foot{padding:13px 20px;background:var(--table-head);border-top:1px solid var(--border);display:flex;justify-content:flex-end;gap:10px;}

/* ══ ALERTS ══ */
.alert{padding:11px 16px;border-radius:6px;margin-bottom:16px;font-size:13px;font-weight:500;display:flex;align-items:center;gap:8px;}
.alert-success{background:var(--green-lt);color:var(--green);border-left:4px solid var(--green);}
.alert-danger {background:var(--red-lt);  color:var(--red);  border-left:4px solid var(--red);}
.alert-warning{background:#FFF8E1;color:#E65100;border-left:4px solid #FFA000;}
.alert-info   {background:var(--primary-lt);color:var(--primary);border-left:4px solid var(--primary);}

/* ══ STAT CARDS ══ */
.stat-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:20px;}
.stat-card{background:var(--card-bg);border-radius:var(--radius);padding:18px;border:1px solid var(--border);box-shadow:var(--shadow-sm);display:flex;align-items:center;gap:14px;}
.stat-icon{width:44px;height:44px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:20px;flex-shrink:0;}
.stat-icon.blue  {background:var(--primary-lt);}
.stat-icon.green {background:var(--green-lt);}
.stat-icon.yellow{background:var(--orange-lt);}
.stat-icon.red   {background:var(--red-lt);}
.stat-val{font-size:26px;font-weight:800;line-height:1;color:var(--text);}
.stat-lbl{font-size:12px;color:var(--muted);margin-top:2px;}

/* ══ PROGRESS BAR ══ */
.prog-wrap{display:flex;align-items:center;gap:8px;}
.prog-bar{flex:1;height:7px;background:var(--border);border-radius:4px;overflow:hidden;min-width:80px;}
.prog-fill{height:100%;border-radius:4px;transition:width 0.4s ease;}
.prog-val{font-size:11px;font-weight:700;min-width:32px;text-align:right;}

/* ══ CODE BADGE ══ */
.code-badge{background:var(--table-head);padding:2px 7px;border-radius:4px;font-size:11px;font-family:monospace;color:var(--text-sub);border:1px solid var(--border);}

/* ══ PAGINATION ══ */
.pagination{display:flex;align-items:center;gap:6px;justify-content:center;padding:14px 0 4px;}
.page-btn{padding:6px 12px;border-radius:6px;border:1.5px solid var(--border);background:var(--card-bg);color:var(--text);font-size:13px;font-weight:600;cursor:pointer;transition:all 0.15s;text-decoration:none;display:inline-flex;align-items:center;}
.page-btn:hover{border-color:var(--primary);color:var(--primary);}
.page-btn.active{background:var(--primary);color:#fff;border-color:var(--primary);}
.page-btn:disabled{opacity:0.4;cursor:not-allowed;}

/* ══ PRINT ══ */
@media print{
  .sidebar,.topbar,.toolbar,.btn,.modal-overlay,.no-print,.dark-toggle{display:none!important;}
  .main{margin-left:0!important;}
  .content{padding:0!important;}
  body{background:white;color:black;}
  .card{box-shadow:none;border:1px solid #ccc;}
  table{border-collapse:collapse;}
  td,th{border:1px solid #999!important;padding:6px 10px!important;}
  #print-header{display:block!important;}
}
#print-header{display:none;}
</style>
</head>
<body>

<!-- SIDEBAR -->
<aside class="sidebar">
  <div class="sidebar-logo">
    <div class="logo-box"><img src="data:image/png;base64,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" style="width:100%;height:100%;object-fit:cover;" alt="GST52"></div>
    <div><div class="logo-title">Global Star</div><div class="logo-sub">Inventory System</div></div>
  </div>
  <nav class="sidebar-nav">
    <div class="nav-section">Menu Utama</div>
    <a class="nav-item <?= $current==='index.php'?'active':'' ?>" href="index.php">
      <span class="ni">🏠</span> Dashboard
    </a>
    <a class="nav-item <?= $current==='data_barang.php'?'active':'' ?>" href="data_barang.php">
      <span class="ni">📦</span> Data Barang
    </a>

    <?php if(isStaf()): ?>
    <a class="nav-item <?= $current==='barang_masuk.php'?'active':'' ?>" href="barang_masuk.php">
      <span class="ni">📥</span> Barang Masuk
    </a>
    <a class="nav-item <?= $current==='barang_keluar.php'?'active':'' ?>" href="barang_keluar.php">
      <span class="ni">📤</span> Barang Keluar
    </a>
    <a class="nav-item <?= $current==='pengajuan.php'?'active':'' ?>" href="pengajuan.php">
      <span class="ni">📋</span> Pengajuan Barang
      <?php if($notif_staf > 0): ?><span class="nav-badge"><?= $notif_staf ?></span><?php endif; ?>
    </a>
    <?php endif; ?>

    <?php if(isAdminOrKepala()): ?>
    <a class="nav-item <?= $current==='approval.php'?'active':'' ?>" href="approval.php">
      <span class="ni">✅</span> Approval Pengajuan
      <?php if($notif_kepala > 0): ?><span class="nav-badge"><?= $notif_kepala ?></span><?php endif; ?>
    </a>
    <a class="nav-item <?= $current==='transaksi.php'?'active':'' ?>" href="transaksi.php">
      <span class="ni">🔄</span> Riwayat Transaksi
    </a>
    <?php endif; ?>

    <a class="nav-item <?= $current==='stok.php'?'active':'' ?>" href="stok.php">
      <span class="ni">📊</span> Pantau Stok
    </a>
    <a class="nav-item <?= $current==='laporan.php'?'active':'' ?>" href="laporan.php">
      <span class="ni">📋</span> Laporan
    </a>

    <?php if(isAdmin()): ?>
    <div class="nav-section" style="margin-top:8px">Master Data</div>
    <a class="nav-item <?= $current==='kategori.php'?'active':'' ?>" href="kategori.php">
      <span class="ni">🏷️</span> Kategori Barang
    </a>
    <a class="nav-item <?= $current==='supplier.php'?'active':'' ?>" href="supplier.php">
      <span class="ni">🏭</span> Supplier
    </a>
    <a class="nav-item <?= $current==='users.php'?'active':'' ?>" href="users.php">
      <span class="ni">👥</span> Pengguna
    </a>
    <?php endif; ?>

    <div class="nav-section" style="margin-top:8px">Akun</div>
    <a class="nav-item" href="logout.php"><span class="ni">🚪</span> Keluar</a>
  </nav>
  <div class="sidebar-footer"><?= APP_VER ?> &bull; Localhost &copy; 2026</div>
</aside>

<!-- MAIN -->
<div class="main">
  <div class="topbar">
    <div class="topbar-left">
      <h1><?= $page_title ?? 'Dashboard' ?></h1>
      <?php if(isset($page_desc)): ?><p><?= $page_desc ?></p><?php endif; ?>
    </div>
    <div class="topbar-right">
      <!-- Dark/Light Toggle -->
      <a href="?toggle_dark=1" class="dark-toggle no-print">
        <?= $dark ? '☀️ Mode Terang' : '🌙 Mode Gelap' ?>
      </a>
      <?php
        $av_class = isAdmin() ? '' : (isKepala() ? 'ka' : 'st');
        $initial  = strtoupper(mb_substr($_SESSION['nama_lengkap'],0,1));
      ?>
      <div class="user-pill">
        <div class="user-avatar <?= $av_class ?>"><?= $initial ?></div>
        <div>
          <div class="uname"><?= sanitize($_SESSION['nama_lengkap']) ?></div>
          <div class="urole"><?= getRoleLabel($_SESSION['role']) ?></div>
        </div>
      </div>
    </div>
  </div>
  <div class="content">
