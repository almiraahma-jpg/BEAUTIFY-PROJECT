<?php
session_start();

// ── PATH KONEKSI — otomatis cari koneksi.php ke atas ──────────
$koneksiPath = '';
$paths = [
    __DIR__ . '/koneksi.php',
    __DIR__ . '/../koneksi.php',
    __DIR__ . '/../../koneksi.php',
    $_SERVER['DOCUMENT_ROOT'] . '/beautify/koneksi.php',
];
foreach ($paths as $p) {
    if (file_exists($p)) { $koneksiPath = $p; break; }
}
if (!$koneksiPath) die('<h2 style="font-family:sans-serif;color:red;padding:40px">❌ koneksi.php tidak ditemukan. Taruh dashboard.php di dalam folder beautify.</h2>');
include $koneksiPath;

// Cek login & role admin
if (!isset($_SESSION['user_id'])) {
    header("Location: /beautify/login.php"); exit;
}
if (($_SESSION['user_role'] ?? '') !== 'admin') {
    header("Location: /beautify/index.php"); exit;
}

$adminNama  = $_SESSION['user_nama']  ?? 'Admin';
$adminEmail = $_SESSION['user_email'] ?? '';

// ── Statistik ──────────────────────────────────────────────
$totalProduk  = $conn->query("SELECT COUNT(*) FROM products")->fetch_row()[0] ?? 0;
$totalOrders  = $conn->query("SELECT COUNT(*) FROM orders")->fetch_row()[0] ?? 0;
$totalRevenue = $conn->query("SELECT COALESCE(SUM(total_price),0) FROM orders WHERE status != 'Dibatalkan'")->fetch_row()[0] ?? 0;
$totalUsers   = $conn->query("SELECT COUNT(*) FROM users")->fetch_row()[0] ?? 0;

$recentOrders = $conn->query("
    SELECT o.*, u.nama AS user_nama
    FROM orders o LEFT JOIN users u ON o.users_id = u.id_user
    ORDER BY o.order_date DESC LIMIT 10
");
$allOrders = $conn->query("
    SELECT o.*, u.nama AS user_nama
    FROM orders o LEFT JOIN users u ON o.users_id = u.id_user
    ORDER BY o.order_date DESC
");
$lowStock    = $conn->query("SELECT p.*, c.category_name FROM products p JOIN categories c ON p.category_id = c.id_category WHERE p.stock < 10 ORDER BY p.stock ASC LIMIT 8");
$topProducts = $conn->query("SELECT * FROM products ORDER BY sold_count DESC LIMIT 5");
$allProducts = $conn->query("SELECT p.*, c.category_name FROM products p JOIN categories c ON p.category_id = c.id_category ORDER BY p.id_product DESC");
$allUsers    = $conn->query("SELECT * FROM users ORDER BY id_user DESC");

$statusColor = ['Pending'=>'#F297A0','Dibayar'=>'#B6BB79','Diproses'=>'#F4A261','Dikirim'=>'#4ECDC4','Selesai'=>'#B6BB79','Dibatalkan'=>'#999'];

// Path untuk update_order_status.php — di folder yang sama
$updateStatusUrl = '/beautify/pages/admin/update_order_status.php';
// Cek kalau ada di folder yang sama
if (file_exists(__DIR__ . '/update_order_status.php')) {
    $updateStatusUrl = str_replace($_SERVER['DOCUMENT_ROOT'], '', __DIR__) . '/update_order_status.php';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Admin – Beautify</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Fraunces:ital,wght@0,300;0,600;1,300&display=swap" rel="stylesheet">
    <style>
        :root { --pink:#F297A0; --pink-light:#F9D0CE; --bg:#F3EBD8; --text:#3B2A2B; --text-muted:#8A7070; --border:#EDD9CC; --secondary:#DCDFBA; --secondary-text:#5A5E3A; --sidebar-w:240px; }
        * { box-sizing:border-box; margin:0; padding:0; }
        body { font-family:'Plus Jakarta Sans',sans-serif; background:var(--bg); color:var(--text); display:flex; min-height:100vh; }

        /* SIDEBAR */
        .sidebar { width:var(--sidebar-w); background:white; border-right:1px solid var(--border); display:flex; flex-direction:column; position:fixed; top:0; left:0; height:100vh; z-index:100; box-shadow:2px 0 12px rgba(0,0,0,0.06); }
        .sb-logo { padding:20px 24px; border-bottom:1px solid var(--border); display:flex; align-items:center; gap:10px; }
        .sb-logo-text { font-family:'Fraunces',serif; font-size:22px; font-weight:600; color:var(--pink); }
        .sb-logo-text span { font-style:italic; font-weight:300; }
        .sb-tag { background:var(--pink-light); color:var(--pink); font-size:10px; font-weight:700; padding:2px 7px; border-radius:10px; }
        .sb-admin { padding:14px 20px; border-bottom:1px solid var(--border); display:flex; align-items:center; gap:10px; }
        .sb-avatar { width:36px; height:36px; border-radius:50%; background:var(--pink-light); display:flex; align-items:center; justify-content:center; font-size:15px; font-weight:800; color:var(--pink); flex-shrink:0; }
        .sb-name { font-size:13px; font-weight:700; }
        .sb-email { font-size:11px; color:var(--text-muted); }
        .sb-nav { flex:1; padding:10px 0; overflow-y:auto; }
        .sb-label { font-size:10px; font-weight:700; color:var(--text-muted); text-transform:uppercase; letter-spacing:1px; padding:10px 24px 4px; }
        .sb-item { display:flex; align-items:center; gap:10px; padding:10px 24px; text-decoration:none; color:var(--text-muted); font-size:13px; font-weight:500; transition:background 0.15s,color 0.15s; cursor:pointer; border:none; background:none; width:100%; text-align:left; }
        .sb-item:hover { background:#FFF5F6; color:var(--pink); }
        .sb-item.active { background:#FFF0F1; color:var(--pink); font-weight:700; border-right:3px solid var(--pink); }
        .sb-item .ic { font-size:16px; width:20px; text-align:center; }
        .sb-badge { margin-left:auto; background:var(--pink); color:white; font-size:10px; font-weight:700; padding:1px 6px; border-radius:10px; }
        .sb-foot { padding:14px 20px; border-top:1px solid var(--border); }
        .btn-back { display:flex; align-items:center; gap:8px; padding:9px 14px; background:var(--bg); border:1px solid var(--border); border-radius:8px; text-decoration:none; color:var(--text); font-size:12px; font-weight:600; transition:background 0.15s; width:100%; }
        .btn-back:hover { background:var(--pink-light); }

        /* MAIN */
        .main { margin-left:var(--sidebar-w); flex:1; display:flex; flex-direction:column; }
        .topbar { background:white; border-bottom:1px solid var(--border); padding:14px 28px; display:flex; align-items:center; justify-content:space-between; position:sticky; top:0; z-index:50; }
        .topbar-title { font-size:18px; font-weight:700; }
        .topbar-right { display:flex; align-items:center; gap:12px; }
        .topbar-date { font-size:12px; color:var(--text-muted); }
        .btn-ke-toko { background:var(--pink-light); color:var(--pink); border:none; padding:7px 14px; border-radius:7px; font-size:12px; font-weight:700; cursor:pointer; text-decoration:none; transition:background 0.15s; }
        .btn-ke-toko:hover { background:var(--pink); color:white; }
        .content { padding:24px 28px; flex:1; }

        /* STAT */
        .stat-grid { display:grid; grid-template-columns:repeat(4,1fr); gap:16px; margin-bottom:24px; }
        .stat-card { background:white; border-radius:14px; padding:20px; box-shadow:0 1px 4px rgba(0,0,0,0.06); display:flex; align-items:center; gap:16px; transition:transform 0.2s,box-shadow 0.2s; }
        .stat-card:hover { transform:translateY(-2px); box-shadow:0 4px 16px rgba(0,0,0,0.1); }
        .stat-ic { width:52px; height:52px; border-radius:12px; display:flex; align-items:center; justify-content:center; font-size:24px; flex-shrink:0; }
        .ic-pink{background:#FFF0F1;} .ic-green{background:#F0FFF4;} .ic-blue{background:#F0F8FF;} .ic-yellow{background:#FFFCE8;}
        .stat-label { font-size:12px; color:var(--text-muted); font-weight:500; margin-bottom:4px; }
        .stat-val { font-size:22px; font-weight:800; color:var(--text); }
        .stat-sub { font-size:11px; color:var(--text-muted); margin-top:2px; }

        /* QUICK */
        .quick-grid { display:grid; grid-template-columns:repeat(4,1fr); gap:12px; margin-bottom:24px; }
        .quick-btn { background:white; border:1.5px solid var(--border); border-radius:12px; padding:16px; text-align:center; text-decoration:none; color:var(--text); font-size:12px; font-weight:600; transition:all 0.2s; cursor:pointer; display:flex; flex-direction:column; align-items:center; gap:8px; }
        .quick-btn:hover { background:#FFF0F1; border-color:var(--pink); color:var(--pink); transform:translateY(-2px); }
        .quick-btn .qi { font-size:26px; }

        /* CARD */
        .card { background:white; border-radius:14px; padding:20px; box-shadow:0 1px 4px rgba(0,0,0,0.06); }
        .card-head { display:flex; align-items:center; justify-content:space-between; margin-bottom:16px; padding-bottom:12px; border-bottom:1px solid var(--border); }
        .card-title { font-size:15px; font-weight:700; }
        .card-link { font-size:12px; font-weight:600; color:var(--pink); text-decoration:none; cursor:pointer; }
        .card-link:hover { text-decoration:underline; }
        .g2 { display:grid; grid-template-columns:1fr 1fr; gap:20px; margin-bottom:20px; }
        .g31 { display:grid; grid-template-columns:2fr 1fr; gap:20px; margin-bottom:20px; }

        /* TABLE */
        .tw { overflow-x:auto; }
        table { width:100%; border-collapse:collapse; }
        th { font-size:11px; font-weight:700; color:var(--text-muted); text-align:left; padding:8px 10px; text-transform:uppercase; letter-spacing:0.5px; border-bottom:1px solid var(--border); }
        td { font-size:13px; padding:10px; border-bottom:1px solid #f9f4ef; vertical-align:middle; }
        tr:last-child td { border-bottom:none; }
        tr:hover td { background:#FDFAF7; }
        .badge { display:inline-block; padding:3px 10px; border-radius:20px; font-size:11px; font-weight:700; color:white; }

        /* STOCK */
        .stock-row { display:flex; align-items:center; justify-content:space-between; padding:10px 0; border-bottom:1px solid var(--border); }
        .stock-row:last-child { border-bottom:none; }
        .stock-n { font-size:13px; font-weight:600; }
        .stock-b { font-size:11px; color:var(--text-muted); }
        .stock-num { font-size:13px; font-weight:800; padding:3px 10px; border-radius:20px; }
        .danger{background:#FFE5E5;color:#e07880;} .warning{background:#FFF5E5;color:#c97a00;}

        /* TOP PROD */
        .tp-row { display:flex; align-items:center; gap:12px; padding:8px 0; border-bottom:1px solid var(--border); }
        .tp-row:last-child { border-bottom:none; }
        .tp-rank { width:24px; height:24px; border-radius:50%; background:var(--bg); display:flex; align-items:center; justify-content:center; font-size:11px; font-weight:800; color:var(--text-muted); flex-shrink:0; }
        .gold{background:#FFF0C0;color:#b88a00;} .silver{background:#F0F0F0;color:#888;} .bronze{background:#FFE8D9;color:#b5602a;}
        .tp-info { flex:1; min-width:0; }
        .tp-name { font-size:12px; font-weight:600; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
        .tp-brand { font-size:11px; color:var(--text-muted); }
        .tp-sold { font-size:12px; font-weight:700; color:var(--pink); white-space:nowrap; }

        /* MODAL */
        .modal-bg { display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:500; align-items:center; justify-content:center; }
        .modal-bg.open { display:flex; }
        .modal-box { background:white; border-radius:16px; padding:28px; max-width:400px; width:90%; }
        .modal-title { font-size:16px; font-weight:700; margin-bottom:16px; }
        .modal-select { width:100%; padding:10px 12px; border:1.5px solid var(--border); border-radius:8px; font-family:inherit; font-size:13px; outline:none; margin-bottom:16px; }
        .modal-select:focus { border-color:var(--pink); }
        .modal-btns { display:flex; gap:10px; }
        .btn-ok { flex:1; background:var(--pink); color:white; border:none; padding:10px; border-radius:8px; font-size:13px; font-weight:700; cursor:pointer; }
        .btn-ok:hover { background:#e07880; }
        .btn-cancel { flex:1; background:var(--bg); color:var(--text); border:1px solid var(--border); padding:10px; border-radius:8px; font-size:13px; font-weight:700; cursor:pointer; }

        /* TOAST */
        #toast { position:fixed; bottom:24px; right:24px; background:#3B2A2B; color:white; padding:12px 20px; border-radius:10px; font-size:13px; font-weight:600; display:none; z-index:999; box-shadow:0 4px 16px rgba(0,0,0,0.2); }
        #toast.show { display:block; animation:su 0.3s ease; }
        @keyframes su { from{opacity:0;transform:translateY(10px);}to{opacity:1;transform:translateY(0);} }

        @media(max-width:1200px){.stat-grid{grid-template-columns:repeat(2,1fr)}.quick-grid{grid-template-columns:repeat(2,1fr)}}
        @media(max-width:900px){.g2,.g31{grid-template-columns:1fr}}
    </style>
</head>
<body>

<!-- SIDEBAR -->
<aside class="sidebar">
    <div class="sb-logo">
        <div class="sb-logo-text">Beauti<span>fy</span></div>
        <span class="sb-tag">ADMIN</span>
    </div>
    <div class="sb-admin">
        <div class="sb-avatar"><?= mb_strtoupper(mb_substr($adminNama,0,1)) ?></div>
        <div>
            <div class="sb-name"><?= htmlspecialchars($adminNama) ?></div>
            <div class="sb-email"><?= htmlspecialchars($adminEmail) ?></div>
        </div>
    </div>
    <nav class="sb-nav">
        <div class="sb-label">Menu Utama</div>
        <button class="sb-item active" onclick="show('dashboard')"><span class="ic">📊</span> Dashboard</button>
        <button class="sb-item" onclick="show('orders')">
            <span class="ic">📦</span> Pesanan
            <?php if($totalOrders>0): ?><span class="sb-badge"><?= $totalOrders ?></span><?php endif; ?>
        </button>
        <button class="sb-item" onclick="show('products')"><span class="ic">💄</span> Produk</button>
        <button class="sb-item" onclick="show('users')"><span class="ic">👥</span> Pengguna</button>
        <div class="sb-label" style="margin-top:8px;">Toko</div>
        <a href="/beautify/tambah_produk.php" class="sb-item"><span class="ic">➕</span> Tambah Produk</a>
        <a href="/beautify/index.php" class="sb-item"><span class="ic">🏠</span> Lihat Toko</a>
    </nav>
    <div class="sb-foot">
        <a href="/beautify/logout.php" class="btn-back">🚪 Keluar</a>
    </div>
</aside>

<!-- MAIN -->
<div class="main">
    <div class="topbar">
        <div class="topbar-title" id="pageTitle">📊 Dashboard</div>
        <div class="topbar-right">
            <div class="topbar-date"><?= date('d F Y') ?></div>
            <a href="/beautify/index.php" class="btn-ke-toko">← Kembali ke Toko</a>
        </div>
    </div>

    <div class="content">

        <!-- DASHBOARD -->
        <div id="sec-dashboard">
            <div class="stat-grid">
                <div class="stat-card"><div class="stat-ic ic-pink">💄</div><div><div class="stat-label">Total Produk</div><div class="stat-val"><?= number_format($totalProduk) ?></div><div class="stat-sub">produk aktif</div></div></div>
                <div class="stat-card"><div class="stat-ic ic-green">📦</div><div><div class="stat-label">Total Pesanan</div><div class="stat-val"><?= number_format($totalOrders) ?></div><div class="stat-sub">semua waktu</div></div></div>
                <div class="stat-card"><div class="stat-ic ic-blue">💰</div><div><div class="stat-label">Total Pendapatan</div><div class="stat-val" style="font-size:16px;">Rp <?= number_format($totalRevenue,0,',','.') ?></div><div class="stat-sub">sudah dibayar</div></div></div>
                <div class="stat-card"><div class="stat-ic ic-yellow">👥</div><div><div class="stat-label">Total Pengguna</div><div class="stat-val"><?= number_format($totalUsers) ?></div><div class="stat-sub">terdaftar</div></div></div>
            </div>

            <div class="quick-grid">
                <a href="/beautify/tambah_produk.php" class="quick-btn"><span class="qi">➕</span>Tambah Produk</a>
                <button onclick="show('orders')" class="quick-btn"><span class="qi">📋</span>Kelola Pesanan</button>
                <button onclick="show('products')" class="quick-btn"><span class="qi">💄</span>Kelola Produk</button>
                <button onclick="show('users')" class="quick-btn"><span class="qi">👥</span>Kelola Pengguna</button>
            </div>

            <div class="g31">
                <div class="card">
                    <div class="card-head">
                        <div class="card-title">📦 Pesanan Terbaru</div>
                        <span class="card-link" onclick="show('orders')">Lihat semua →</span>
                    </div>
                    <div class="tw">
                        <table>
                            <thead><tr><th>Kode</th><th>Pembeli</th><th>Total</th><th>Status</th><th>Aksi</th></tr></thead>
                            <tbody>
                            <?php if($recentOrders && $recentOrders->num_rows > 0): while($o=$recentOrders->fetch_assoc()): $sc=$statusColor[$o['status']]??'#999'; ?>
                            <tr>
                                <td><b style="color:var(--pink)"><?= htmlspecialchars($o['kode_order']) ?></b></td>
                                <td><?= htmlspecialchars($o['user_nama']??'-') ?></td>
                                <td>Rp <?= number_format($o['total_price'],0,',','.') ?></td>
                                <td><span class="badge" style="background:<?= $sc ?>"><?= $o['status'] ?></span></td>
                                <td><button onclick="openModal('<?= $o['order_id'] ?>','<?= $o['status'] ?>')" style="background:var(--bg);border:1px solid var(--border);padding:4px 10px;border-radius:6px;font-size:11px;font-weight:600;cursor:pointer;">✏ Update</button></td>
                            </tr>
                            <?php endwhile; else: ?>
                            <tr><td colspan="5" style="text-align:center;color:var(--text-muted);padding:30px;">Belum ada pesanan</td></tr>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="card">
                    <div class="card-head"><div class="card-title">🏆 Produk Terlaris</div></div>
                    <?php $r=1; if($topProducts && $topProducts->num_rows>0): while($p=$topProducts->fetch_assoc()): $rc=$r==1?'gold':($r==2?'silver':($r==3?'bronze':'')); ?>
                    <div class="tp-row">
                        <div class="tp-rank <?= $rc ?>"><?= $r ?></div>
                        <div class="tp-info"><div class="tp-name"><?= htmlspecialchars($p['product_name']) ?></div><div class="tp-brand"><?= htmlspecialchars($p['brand']) ?></div></div>
                        <div class="tp-sold"><?= number_format($p['sold_count']) ?> terjual</div>
                    </div>
                    <?php $r++; endwhile; else: ?>
                    <div style="text-align:center;padding:30px;color:var(--text-muted);font-size:13px;">Belum ada data</div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card">
                <div class="card-head"><div class="card-title">⚠️ Stok Menipis</div><span style="font-size:12px;color:var(--text-muted);">Stok &lt; 10</span></div>
                <div class="g2" style="margin-bottom:0;gap:12px;">
                <?php if($lowStock && $lowStock->num_rows>0): while($p=$lowStock->fetch_assoc()): ?>
                <div class="stock-row">
                    <div><div class="stock-n"><?= htmlspecialchars($p['product_name']) ?></div><div class="stock-b"><?= htmlspecialchars($p['brand']) ?> · <?= htmlspecialchars($p['category_name']) ?></div></div>
                    <span class="stock-num <?= $p['stock']<=3?'danger':'warning' ?>"><?= $p['stock'] ?> sisa</span>
                </div>
                <?php endwhile; else: ?>
                <div style="grid-column:1/-1;text-align:center;padding:20px;color:var(--text-muted);font-size:13px;">✅ Semua stok aman</div>
                <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- ORDERS -->
        <div id="sec-orders" style="display:none;">
            <div class="card">
                <div class="card-head"><div class="card-title">📦 Semua Pesanan</div><span style="font-size:12px;color:var(--text-muted);"><?= $totalOrders ?> pesanan</span></div>
                <div class="tw">
                    <table>
                        <thead><tr><th>Kode</th><th>Pembeli</th><th>Total</th><th>Ongkir</th><th>Bayar</th><th>Tanggal</th><th>Status</th><th>Aksi</th></tr></thead>
                        <tbody>
                        <?php if($allOrders && $allOrders->num_rows>0): while($o=$allOrders->fetch_assoc()): $sc=$statusColor[$o['status']]??'#999'; ?>
                        <tr>
                            <td><b style="color:var(--pink);font-size:12px;"><?= htmlspecialchars($o['kode_order']) ?></b></td>
                            <td><?= htmlspecialchars($o['user_nama']??'Guest') ?></td>
                            <td>Rp <?= number_format($o['total_price'],0,',','.') ?></td>
                            <td><?= $o['shipping_cost']==0 ? '<span style="color:#B6BB79;font-weight:700">GRATIS</span>' : 'Rp '.number_format($o['shipping_cost'],0,',','.') ?></td>
                            <td style="font-size:12px;text-transform:uppercase"><?= htmlspecialchars($o['pembayaran']??'-') ?></td>
                            <td style="font-size:12px"><?= date('d/m/Y H:i',strtotime($o['order_date'])) ?></td>
                            <td><span class="badge" style="background:<?= $sc ?>"><?= $o['status'] ?></span></td>
                            <td><button onclick="openModal('<?= $o['order_id'] ?>','<?= $o['status'] ?>')" style="background:var(--bg);border:1px solid var(--border);padding:4px 10px;border-radius:6px;font-size:11px;font-weight:600;cursor:pointer;">✏ Update</button></td>
                        </tr>
                        <?php endwhile; else: ?>
                        <tr><td colspan="8" style="text-align:center;color:var(--text-muted);padding:40px;">Belum ada pesanan</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- PRODUCTS -->
        <div id="sec-products" style="display:none;">
            <div class="card">
                <div class="card-head">
                    <div class="card-title">💄 Semua Produk</div>
                    <a href="/beautify/tambah_produk.php" style="background:var(--pink);color:white;padding:7px 14px;border-radius:7px;text-decoration:none;font-size:12px;font-weight:700;">+ Tambah Produk</a>
                </div>
                <div class="tw">
                    <table>
                        <thead><tr><th>Produk</th><th>Brand</th><th>Kategori</th><th>Harga</th><th>Stok</th><th>Terjual</th><th>Aksi</th></tr></thead>
                        <tbody>
                        <?php if($allProducts && $allProducts->num_rows>0): while($p=$allProducts->fetch_assoc()): $sc2=$p['stock']<=3?'#e07880':($p['stock']<=10?'#c97a00':'#B6BB79'); ?>
                        <tr>
                            <td style="font-weight:600;max-width:200px"><?= htmlspecialchars($p['product_name']) ?></td>
                            <td><?= htmlspecialchars($p['brand']) ?></td>
                            <td><span style="background:#F9D0CE;color:#b5606b;font-size:10px;font-weight:700;padding:2px 7px;border-radius:4px"><?= htmlspecialchars($p['category_name']) ?></span></td>
                            <td>Rp <?= number_format($p['price'],0,',','.') ?></td>
                            <td><b style="color:<?= $sc2 ?>"><?= $p['stock'] ?></b></td>
                            <td><?= number_format($p['sold_count']??0) ?></td>
                            <td style="display:flex;gap:6px">
                                <a href="/beautify/edit_produk.php?id=<?= $p['id_product'] ?>" style="background:#DCDFBA;color:#5A5E3A;padding:4px 10px;border-radius:6px;font-size:11px;font-weight:600;text-decoration:none">✏ Edit</a>
                                <a href="/beautify/hapus_produk.php?id=<?= $p['id_product'] ?>" onclick="return confirm('Hapus?')" style="background:var(--pink);color:white;padding:4px 10px;border-radius:6px;font-size:11px;font-weight:600;text-decoration:none">🗑 Hapus</a>
                            </td>
                        </tr>
                        <?php endwhile; else: ?>
                        <tr><td colspan="7" style="text-align:center;color:var(--text-muted);padding:40px">Belum ada produk</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- USERS -->
        <div id="sec-users" style="display:none;">
            <div class="card">
                <div class="card-head"><div class="card-title">👥 Semua Pengguna</div><span style="font-size:12px;color:var(--text-muted)"><?= $totalUsers ?> pengguna</span></div>
                <div class="tw">
                    <table>
                        <thead><tr><th>Nama</th><th>Email</th><th>Role</th><th>Bergabung</th></tr></thead>
                        <tbody>
                        <?php if($allUsers && $allUsers->num_rows>0): while($u=$allUsers->fetch_assoc()): ?>
                        <tr>
                            <td style="font-weight:600"><?= htmlspecialchars($u['nama']) ?></td>
                            <td><?= htmlspecialchars($u['email']) ?></td>
                            <td><span style="background:<?= $u['role']==='admin'?'#FFF0F1':'#F0FFF4' ?>;color:<?= $u['role']==='admin'?'var(--pink)':'#2a7a40' ?>;font-size:11px;font-weight:700;padding:2px 8px;border-radius:10px"><?= strtoupper($u['role']) ?></span></td>
                            <td style="font-size:12px;color:var(--text-muted)"><?= isset($u['created_at']) ? date('d M Y',strtotime($u['created_at'])) : '-' ?></td>
                        </tr>
                        <?php endwhile; else: ?>
                        <tr><td colspan="4" style="text-align:center;color:var(--text-muted);padding:40px">Belum ada pengguna</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>
</div>

<!-- MODAL STATUS -->
<div class="modal-bg" id="modalBg">
    <div class="modal-box">
        <div class="modal-title">✏️ Update Status Pesanan</div>
        <input type="hidden" id="mOrderId">
        <select id="mStatus" class="modal-select">
            <option value="Pending">Pending</option>
            <option value="Dibayar">Dibayar</option>
            <option value="Diproses">Diproses</option>
            <option value="Dikirim">Dikirim</option>
            <option value="Selesai">Selesai</option>
            <option value="Dibatalkan">Dibatalkan</option>
        </select>
        <div class="modal-btns">
            <button class="btn-cancel" onclick="closeModal()">Batal</button>
            <button class="btn-ok" onclick="saveStatus()">💾 Simpan</button>
        </div>
    </div>
</div>
<div id="toast"></div>

<script>
const UPDATE_URL = '<?= $updateStatusUrl ?>';

// SECTION NAV
const secs = ['dashboard','orders','products','users'];
const tits = {dashboard:'📊 Dashboard',orders:'📦 Pesanan',products:'💄 Produk',users:'👥 Pengguna'};

function show(name) {
    secs.forEach(s => document.getElementById('sec-'+s).style.display = s===name?'block':'none');
    document.getElementById('pageTitle').textContent = tits[name]||name;
    document.querySelectorAll('.sb-item').forEach(el => el.classList.remove('active'));
    // highlight sidebar item
    document.querySelectorAll('.sb-item').forEach(el => {
        if (el.textContent.trim().toLowerCase().includes(name.toLowerCase().replace('users','pengguna').replace('orders','pesanan').replace('products','produk').replace('dashboard','dashboard'))) {
            el.classList.add('active');
        }
    });
}

// MODAL
function openModal(orderId, status) {
    document.getElementById('mOrderId').value = orderId;
    document.getElementById('mStatus').value  = status;
    document.getElementById('modalBg').classList.add('open');
}
function closeModal() { document.getElementById('modalBg').classList.remove('open'); }
document.getElementById('modalBg').addEventListener('click', e => { if(e.target===document.getElementById('modalBg')) closeModal(); });

function saveStatus() {
    const orderId = document.getElementById('mOrderId').value;
    const status  = document.getElementById('mStatus').value;
    fetch(UPDATE_URL, {
        method:'POST',
        headers:{'Content-Type':'application/json'},
        body: JSON.stringify({order_id: orderId, status})
    })
    .then(r=>r.json())
    .then(res=>{
        closeModal();
        if(res.success){ toast('✅ Status diperbarui!'); setTimeout(()=>location.reload(),1200); }
        else toast('❌ '+(res.message||'Gagal'));
    })
    .catch(()=>{ closeModal(); toast('❌ Koneksi error'); });
}

function toast(msg) {
    const t=document.getElementById('toast');
    t.textContent=msg; t.classList.add('show');
    setTimeout(()=>t.classList.remove('show'),3000);
}
</script>
</body>
</html>