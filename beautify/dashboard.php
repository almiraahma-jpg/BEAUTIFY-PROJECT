<?php
session_start();
include __DIR__ . '/koneksi.php';

// Hanya admin yang boleh akses
if (($_SESSION['user_role'] ?? '') !== 'admin') {
    header("Location: /beautify/index.php");
    exit;
}

$adminNama  = $_SESSION['user_nama']  ?? 'Admin';
$adminEmail = $_SESSION['user_email'] ?? '';

// ── Statistik ─────────────────────────────────────────────────
// Total produk
$totalProduk = $conn->query("SELECT COUNT(*) FROM products")->fetch_row()[0] ?? 0;

// Total orders
$totalOrders = $conn->query("SELECT COUNT(*) FROM orders")->fetch_row()[0] ?? 0;

// Total revenue
$totalRevenue = $conn->query("SELECT SUM(total_price) FROM orders WHERE status != 'Dibatalkan'")->fetch_row()[0] ?? 0;

// Total users
$totalUsers = $conn->query("SELECT COUNT(*) FROM users")->fetch_row()[0] ?? 0;

// Pesanan terbaru (10 terakhir)
$recentOrders = $conn->query("
    SELECT o.*, u.username as user_nama
    FROM orders o
    LEFT JOIN users u ON o.users_id = u.users_id
    ORDER BY o.order_date DESC
    LIMIT 10
");

// Produk stok menipis (stok < 10)
$lowStock = $conn->query("
    SELECT p.*, c.category_name
    FROM products p
    JOIN categories c ON p.category_id = c.id_category
    WHERE p.stock < 10
    ORDER BY p.stock ASC
    LIMIT 8
");

// Top produk terlaris
$topProducts = $conn->query("
    SELECT * FROM products
    ORDER BY sold_count DESC
    LIMIT 5
");

$statusColor = [
    'Pending'    => '#F297A0',
    'Dibayar'    => '#B6BB79',
    'Diproses'   => '#F4A261',
    'Dikirim'    => '#4ECDC4',
    'Selesai'    => '#B6BB79',
    'Dibatalkan' => '#999',
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Admin – Beautify</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Fraunces:ital,wght@0,300;0,600;1,300&display=swap" rel="stylesheet">
    <style>
        :root {
            --pink: #F297A0;
            --pink-light: #F9D0CE;
            --bg: #F3EBD8;
            --text: #3B2A2B;
            --text-muted: #8A7070;
            --border: #EDD9CC;
            --secondary: #DCDFBA;
            --secondary-text: #5A5E3A;
            --sidebar-w: 240px;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: var(--bg); color: var(--text); display: flex; min-height: 100vh; }

        /* ── SIDEBAR ── */
        .sidebar {
            width: var(--sidebar-w);
            background: white;
            border-right: 1px solid var(--border);
            display: flex;
            flex-direction: column;
            position: fixed;
            top: 0; left: 0;
            height: 100vh;
            z-index: 100;
            box-shadow: 2px 0 12px rgba(0,0,0,0.06);
        }
        .sidebar-logo {
            padding: 20px 24px;
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .sidebar-logo .logo-text {
            font-family: 'Fraunces', serif;
            font-size: 22px;
            font-weight: 600;
            color: var(--pink);
        }
        .sidebar-logo .logo-text span { font-style: italic; font-weight: 300; }
        .sidebar-logo .admin-tag {
            background: var(--pink-light);
            color: var(--pink);
            font-size: 10px;
            font-weight: 700;
            padding: 2px 7px;
            border-radius: 10px;
        }

        .sidebar-admin {
            padding: 16px 20px;
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .admin-avatar {
            width: 38px; height: 38px;
            border-radius: 50%;
            background: var(--pink-light);
            display: flex; align-items: center; justify-content: center;
            font-size: 16px; font-weight: 700; color: var(--pink);
            flex-shrink: 0;
        }
        .admin-info .admin-name  { font-size: 13px; font-weight: 700; }
        .admin-info .admin-email { font-size: 11px; color: var(--text-muted); }

        .sidebar-nav { flex: 1; padding: 12px 0; overflow-y: auto; }
        .nav-section-label {
            font-size: 10px; font-weight: 700; color: var(--text-muted);
            text-transform: uppercase; letter-spacing: 1px;
            padding: 8px 24px 4px;
        }
        .nav-item {
            display: flex; align-items: center; gap: 10px;
            padding: 10px 24px;
            text-decoration: none;
            color: var(--text-muted);
            font-size: 13px; font-weight: 500;
            transition: background 0.15s, color 0.15s;
            border-radius: 0;
            cursor: pointer;
            border: none; background: none; width: 100%; text-align: left;
        }
        .nav-item:hover { background: #FFF5F6; color: var(--pink); }
        .nav-item.active { background: #FFF0F1; color: var(--pink); font-weight: 700; border-right: 3px solid var(--pink); }
        .nav-item .nav-icon { font-size: 16px; width: 20px; text-align: center; }
        .nav-item .nav-badge {
            margin-left: auto;
            background: var(--pink);
            color: white;
            font-size: 10px; font-weight: 700;
            padding: 1px 6px; border-radius: 10px;
        }

        .sidebar-footer {
            padding: 16px 20px;
            border-top: 1px solid var(--border);
        }
        .btn-back-store {
            display: flex; align-items: center; gap: 8px;
            padding: 9px 14px;
            background: var(--bg);
            border: 1px solid var(--border);
            border-radius: 8px;
            text-decoration: none;
            color: var(--text);
            font-size: 12px; font-weight: 600;
            transition: background 0.15s;
            width: 100%;
        }
        .btn-back-store:hover { background: var(--pink-light); }

        /* ── MAIN ── */
        .main {
            margin-left: var(--sidebar-w);
            flex: 1;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }

        /* ── TOPBAR ── */
        .admin-topbar {
            background: white;
            border-bottom: 1px solid var(--border);
            padding: 14px 28px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 50;
        }
        .topbar-title { font-size: 18px; font-weight: 700; }
        .topbar-right { display: flex; align-items: center; gap: 14px; }
        .topbar-date { font-size: 12px; color: var(--text-muted); }
        .btn-logout {
            background: var(--pink-light); color: var(--pink);
            border: none; padding: 7px 14px; border-radius: 7px;
            font-size: 12px; font-weight: 700; cursor: pointer;
            text-decoration: none;
            transition: background 0.15s;
        }
        .btn-logout:hover { background: var(--pink); color: white; }

        /* ── CONTENT ── */
        .content { padding: 24px 28px; flex: 1; }

        /* ── STAT CARDS ── */
        .stat-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 16px;
            margin-bottom: 24px;
        }
        .stat-card {
            background: white;
            border-radius: 14px;
            padding: 20px;
            box-shadow: 0 1px 4px rgba(0,0,0,0.06);
            display: flex;
            align-items: center;
            gap: 16px;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .stat-card:hover { transform: translateY(-2px); box-shadow: 0 4px 16px rgba(0,0,0,0.1); }
        .stat-icon {
            width: 52px; height: 52px;
            border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            font-size: 24px;
            flex-shrink: 0;
        }
        .stat-icon.pink   { background: #FFF0F1; }
        .stat-icon.green  { background: #F0FFF4; }
        .stat-icon.blue   { background: #F0F8FF; }
        .stat-icon.yellow { background: #FFFCE8; }
        .stat-label { font-size: 12px; color: var(--text-muted); font-weight: 500; margin-bottom: 4px; }
        .stat-value { font-size: 22px; font-weight: 800; color: var(--text); }
        .stat-sub   { font-size: 11px; color: var(--text-muted); margin-top: 2px; }

        /* ── GRID 2 COL ── */
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px; }
        .grid-3-1 { display: grid; grid-template-columns: 2fr 1fr; gap: 20px; margin-bottom: 20px; }

        /* ── CARD ── */
        .card {
            background: white;
            border-radius: 14px;
            padding: 20px;
            box-shadow: 0 1px 4px rgba(0,0,0,0.06);
        }
        .card-header {
            display: flex; align-items: center; justify-content: space-between;
            margin-bottom: 16px;
            padding-bottom: 12px;
            border-bottom: 1px solid var(--border);
        }
        .card-title { font-size: 15px; font-weight: 700; }
        .card-link {
            font-size: 12px; font-weight: 600; color: var(--pink);
            text-decoration: none;
        }
        .card-link:hover { text-decoration: underline; }

        /* ── TABLE ── */
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th { font-size: 11px; font-weight: 700; color: var(--text-muted); text-align: left; padding: 8px 10px; text-transform: uppercase; letter-spacing: 0.5px; border-bottom: 1px solid var(--border); }
        td { font-size: 13px; padding: 10px 10px; border-bottom: 1px solid #f9f4ef; vertical-align: middle; }
        tr:last-child td { border-bottom: none; }
        tr:hover td { background: #FDFAF7; }

        .status-badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            color: white;
        }

        /* ── LOW STOCK ── */
        .stock-item {
            display: flex; align-items: center; justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid var(--border);
        }
        .stock-item:last-child { border-bottom: none; }
        .stock-name  { font-size: 13px; font-weight: 600; }
        .stock-brand { font-size: 11px; color: var(--text-muted); }
        .stock-num {
            font-size: 13px; font-weight: 800;
            padding: 3px 10px; border-radius: 20px;
        }
        .stock-num.danger  { background: #FFE5E5; color: #e07880; }
        .stock-num.warning { background: #FFF5E5; color: #c97a00; }

        /* ── TOP PRODUCTS ── */
        .top-prod-item {
            display: flex; align-items: center; gap: 12px;
            padding: 8px 0;
            border-bottom: 1px solid var(--border);
        }
        .top-prod-item:last-child { border-bottom: none; }
        .top-prod-rank {
            width: 24px; height: 24px; border-radius: 50%;
            background: var(--bg); display: flex; align-items: center; justify-content: center;
            font-size: 11px; font-weight: 800; color: var(--text-muted);
            flex-shrink: 0;
        }
        .top-prod-rank.gold   { background: #FFF0C0; color: #b88a00; }
        .top-prod-rank.silver { background: #F0F0F0; color: #888; }
        .top-prod-rank.bronze { background: #FFE8D9; color: #b5602a; }
        .top-prod-info { flex: 1; min-width: 0; }
        .top-prod-name  { font-size: 12px; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .top-prod-brand { font-size: 11px; color: var(--text-muted); }
        .top-prod-sold  { font-size: 12px; font-weight: 700; color: var(--pink); white-space: nowrap; }

        /* ── QUICK ACTIONS ── */
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 12px;
            margin-bottom: 24px;
        }
        .quick-btn {
            background: white;
            border: 1.5px solid var(--border);
            border-radius: 12px;
            padding: 16px;
            text-align: center;
            text-decoration: none;
            color: var(--text);
            font-size: 12px;
            font-weight: 600;
            transition: all 0.2s;
            cursor: pointer;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 8px;
        }
        .quick-btn .qb-icon { font-size: 26px; }
        .quick-btn:hover { background: #FFF0F1; border-color: var(--pink); color: var(--pink); transform: translateY(-2px); }

        /* ── UPDATE STATUS MODAL ── */
        .modal-overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 500; align-items: center; justify-content: center; }
        .modal-overlay.open { display: flex; }
        .modal-box { background: white; border-radius: 16px; padding: 28px; max-width: 400px; width: 90%; }
        .modal-title { font-size: 16px; font-weight: 700; margin-bottom: 16px; }
        .modal-select {
            width: 100%; padding: 10px 12px;
            border: 1.5px solid var(--border); border-radius: 8px;
            font-family: inherit; font-size: 13px; color: var(--text);
            outline: none; margin-bottom: 16px;
        }
        .modal-select:focus { border-color: var(--pink); }
        .modal-actions { display: flex; gap: 10px; }
        .btn-modal-ok  { flex: 1; background: var(--pink); color: white; border: none; padding: 10px; border-radius: 8px; font-size: 13px; font-weight: 700; cursor: pointer; }
        .btn-modal-ok:hover { background: #e07880; }
        .btn-modal-cancel { flex: 1; background: var(--bg); color: var(--text); border: 1px solid var(--border); padding: 10px; border-radius: 8px; font-size: 13px; font-weight: 700; cursor: pointer; }

        /* TOAST */
        #toast { position: fixed; bottom: 24px; right: 24px; background: #3B2A2B; color: white; padding: 12px 20px; border-radius: 10px; font-size: 13px; font-weight: 600; display: none; z-index: 999; box-shadow: 0 4px 16px rgba(0,0,0,0.2); }
        #toast.show { display: block; animation: slideUp 0.3s ease; }
        @keyframes slideUp { from{opacity:0;transform:translateY(10px);} to{opacity:1;transform:translateY(0);} }

        @media (max-width: 1200px) { .stat-grid { grid-template-columns: repeat(2,1fr); } .quick-actions { grid-template-columns: repeat(2,1fr); } }
        @media (max-width: 900px) { .grid-2,.grid-3-1 { grid-template-columns: 1fr; } }
    </style>
</head>
<body>

<!-- ── SIDEBAR ── -->
<aside class="sidebar">
    <div class="sidebar-logo">
        <div>
            <div class="logo-text">Beauti<span>fy</span></div>
        </div>
        <span class="admin-tag">ADMIN</span>
    </div>

    <div class="sidebar-admin">
        <div class="admin-avatar"><?= mb_strtoupper(mb_substr($adminNama, 0, 1)) ?></div>
        <div class="admin-info">
            <div class="admin-name"><?= htmlspecialchars($adminNama) ?></div>
            <div class="admin-email"><?= htmlspecialchars($adminEmail) ?></div>
        </div>
    </div>

    <nav class="sidebar-nav">
        <div class="nav-section-label">Menu Utama</div>
        <a class="nav-item active" onclick="showSection('dashboard')">
            <span class="nav-icon">📊</span> Dashboard
        </a>
        <a class="nav-item" onclick="showSection('orders')">
            <span class="nav-icon">📦</span> Pesanan
            <?php if($totalOrders > 0): ?><span class="nav-badge"><?= $totalOrders ?></span><?php endif; ?>
        </a>
        <a class="nav-item" onclick="showSection('products')">
            <span class="nav-icon">💄</span> Produk
        </a>
        <a class="nav-item" onclick="showSection('users')">
            <span class="nav-icon">👥</span> Pengguna
        </a>

        <div class="nav-section-label" style="margin-top:8px;">Toko</div>
        <a href="/beautify/tambah_produk.php" class="nav-item">
            <span class="nav-icon">➕</span> Tambah Produk
        </a>
        <a href="/beautify/index.php" class="nav-item">
            <span class="nav-icon">🏠</span> Lihat Toko
        </a>
    </nav>

    <div class="sidebar-footer">
        <a href="/beautify/logout.php" class="btn-back-store">
            🚪 Keluar
        </a>
    </div>
</aside>

<!-- ── MAIN ── -->
<div class="main">
    <div class="admin-topbar">
        <div class="topbar-title" id="topbarTitle">📊 Dashboard</div>
        <div class="topbar-right">
            <div class="topbar-date"><?= date('l, d F Y') ?></div>
           <a href="/beautify/index.php" class="btn-logout">← Kembali ke Toko</a>
        </div>
    </div>

    <div class="content">

        <!-- ══ SECTION: DASHBOARD ══ -->
        <div id="sec-dashboard">

            <!-- Stat Cards -->
            <div class="stat-grid">
                <div class="stat-card">
                    <div class="stat-icon pink">💄</div>
                    <div>
                        <div class="stat-label">Total Produk</div>
                        <div class="stat-value"><?= number_format($totalProduk) ?></div>
                        <div class="stat-sub">produk aktif</div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon green">📦</div>
                    <div>
                        <div class="stat-label">Total Pesanan</div>
                        <div class="stat-value"><?= number_format($totalOrders) ?></div>
                        <div class="stat-sub">semua waktu</div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon blue">💰</div>
                    <div>
                        <div class="stat-label">Total Pendapatan</div>
                        <div class="stat-value" style="font-size:17px;">Rp <?= number_format($totalRevenue, 0, ',', '.') ?></div>
                        <div class="stat-sub">sudah dibayar</div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon yellow">👥</div>
                    <div>
                        <div class="stat-label">Total Pengguna</div>
                        <div class="stat-value"><?= number_format($totalUsers) ?></div>
                        <div class="stat-sub">terdaftar</div>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="quick-actions">
                <a href="/beautify/tambah_produk.php" class="quick-btn">
                    <span class="qb-icon">➕</span> Tambah Produk
                </a>
                <a onclick="showSection('orders')" class="quick-btn">
                    <span class="qb-icon">📋</span> Kelola Pesanan
                </a>
                <a onclick="showSection('products')" class="quick-btn">
                    <span class="qb-icon">💄</span> Kelola Produk
                </a>
                <a onclick="showSection('users')" class="quick-btn">
                    <span class="qb-icon">👥</span> Kelola Pengguna
                </a>
            </div>

            <!-- Pesanan Terbaru + Top Produk -->
            <div class="grid-3-1">
                <div class="card">
                    <div class="card-header">
                        <div class="card-title">📦 Pesanan Terbaru</div>
                        <a onclick="showSection('orders')" class="card-link">Lihat semua →</a>
                    </div>
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>Kode</th>
                                    <th>Pembeli</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if($recentOrders && $recentOrders->num_rows > 0):
                                    while($o = $recentOrders->fetch_assoc()):
                                        $sc = $statusColor[$o['status']] ?? '#999';
                                ?>
                                <tr>
                                    <td><b style="color:var(--pink)"><?= htmlspecialchars($o['kode_order']) ?></b></td>
                                    <td><?= htmlspecialchars($o['user_nama'] ?? '-') ?></td>
                                    <td>Rp <?= number_format($o['total_price'], 0, ',', '.') ?></td>
                                    <td><span class="status-badge" style="background:<?= $sc ?>"><?= $o['status'] ?></span></td>
                                    <td>
                                        <button onclick="openUpdateStatus('<?= $o['order_id'] ?>','<?= $o['status'] ?>')"
                                                style="background:var(--bg);border:1px solid var(--border);padding:4px 10px;border-radius:6px;font-size:11px;font-weight:600;cursor:pointer;">
                                            ✏ Update
                                        </button>
                                    </td>
                                </tr>
                                <?php endwhile; else: ?>
                                <tr><td colspan="5" style="text-align:center;color:var(--text-muted);padding:30px;">Belum ada pesanan</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <div class="card-title">🏆 Produk Terlaris</div>
                    </div>
                    <?php
                    $rank = 1;
                    if($topProducts && $topProducts->num_rows > 0):
                        while($p = $topProducts->fetch_assoc()):
                            $rankClass = $rank == 1 ? 'gold' : ($rank == 2 ? 'silver' : ($rank == 3 ? 'bronze' : ''));
                    ?>
                    <div class="top-prod-item">
                        <div class="top-prod-rank <?= $rankClass ?>"><?= $rank ?></div>
                        <div class="top-prod-info">
                            <div class="top-prod-name"><?= htmlspecialchars($p['product_name']) ?></div>
                            <div class="top-prod-brand"><?= htmlspecialchars($p['brand']) ?></div>
                        </div>
                        <div class="top-prod-sold"><?= number_format($p['sold_count']) ?> terjual</div>
                    </div>
                    <?php $rank++; endwhile; else: ?>
                    <div style="text-align:center;padding:30px;color:var(--text-muted);font-size:13px;">Belum ada data</div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Stok Menipis -->
            <div class="card">
                <div class="card-header">
                    <div class="card-title">⚠️ Stok Menipis</div>
                    <span style="font-size:12px;color:var(--text-muted);">Produk dengan stok < 10</span>
                </div>
                <div class="grid-2" style="margin-bottom:0;gap:12px;">
                    <?php
                    if($lowStock && $lowStock->num_rows > 0):
                        while($p = $lowStock->fetch_assoc()):
                            $numClass = $p['stock'] <= 3 ? 'danger' : 'warning';
                    ?>
                    <div class="stock-item">
                        <div>
                            <div class="stock-name"><?= htmlspecialchars($p['product_name']) ?></div>
                            <div class="stock-brand"><?= htmlspecialchars($p['brand']) ?> · <?= htmlspecialchars($p['category_name']) ?></div>
                        </div>
                        <span class="stock-num <?= $numClass ?>"><?= $p['stock'] ?> sisa</span>
                    </div>
                    <?php endwhile; else: ?>
                    <div style="grid-column:1/-1;text-align:center;padding:20px;color:var(--text-muted);font-size:13px;">✅ Semua stok aman</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- ══ SECTION: ORDERS ══ -->
        <div id="sec-orders" style="display:none;">
            <div class="card">
                <div class="card-header">
                    <div class="card-title">📦 Semua Pesanan</div>
                    <span style="font-size:12px;color:var(--text-muted);"><?= $totalOrders ?> total pesanan</span>
                </div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Pembeli</th>
                                <th>Total</th>
                                <th>Ongkir</th>
                                <th>Pembayaran</th>
                                <th>Tanggal</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="ordersTableBody">
                            <?php
                            $allOrders = $conn->query("
                                SELECT o.*, u.username as user_nama
                                FROM orders o
                                LEFT JOIN users u ON o.users_id = u.users_id
                                ORDER BY o.order_date DESC
                            ");
                            if($allOrders && $allOrders->num_rows > 0):
                                while($o = $allOrders->fetch_assoc()):
                                    $sc = $statusColor[$o['status']] ?? '#999';
                            ?>
                            <tr>
                                <td><b style="color:var(--pink);font-size:12px;"><?= htmlspecialchars($o['kode_order']) ?></b></td>
                                <td><?= htmlspecialchars($o['user_nama'] ?? 'Guest') ?></td>
                                <td>Rp <?= number_format($o['total_price'], 0, ',', '.') ?></td>
                                <td><?= $o['shipping_cost'] == 0 ? '<span style="color:#B6BB79;font-weight:700;">GRATIS</span>' : 'Rp '.number_format($o['shipping_cost'],0,',','.') ?></td>
                                <td style="text-transform:uppercase;font-size:12px;"><?= htmlspecialchars($o['pembayaran'] ?? '-') ?></td>
                                <td style="font-size:12px;"><?= date('d/m/Y H:i', strtotime($o['order_date'])) ?></td>
                                <td><span class="status-badge" style="background:<?= $sc ?>"><?= $o['status'] ?></span></td>
                                <td>
                                    <button onclick="openUpdateStatus('<?= $o['order_id'] ?>','<?= $o['status'] ?>')"
                                            style="background:var(--bg);border:1px solid var(--border);padding:4px 10px;border-radius:6px;font-size:11px;font-weight:600;cursor:pointer;">
                                        ✏ Update
                                    </button>
                                </td>
                            </tr>
                            <?php endwhile; else: ?>
                            <tr><td colspan="8" style="text-align:center;color:var(--text-muted);padding:40px;">Belum ada pesanan</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- ══ SECTION: PRODUCTS ══ -->
        <div id="sec-products" style="display:none;">
            <div class="card">
                <div class="card-header">
                    <div class="card-title">💄 Semua Produk</div>
                    <a href="/beautify/tambah_produk.php" style="background:var(--pink);color:white;padding:7px 14px;border-radius:7px;text-decoration:none;font-size:12px;font-weight:700;">+ Tambah Produk</a>
                </div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Produk</th>
                                <th>Brand</th>
                                <th>Kategori</th>
                                <th>Harga</th>
                                <th>Stok</th>
                                <th>Terjual</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $allProducts = $conn->query("
                                SELECT p.*, c.category_name
                                FROM products p
                                JOIN categories c ON p.category_id = c.id_category
                                ORDER BY p.id_product DESC
                            ");
                            if($allProducts && $allProducts->num_rows > 0):
                                while($p = $allProducts->fetch_assoc()):
                                    $stockColor = $p['stock'] <= 3 ? '#e07880' : ($p['stock'] <= 10 ? '#c97a00' : '#B6BB79');
                            ?>
                            <tr>
                                <td style="font-weight:600;max-width:200px;"><?= htmlspecialchars($p['product_name']) ?></td>
                                <td><?= htmlspecialchars($p['brand']) ?></td>
                                <td><span style="background:#F9D0CE;color:#b5606b;font-size:10px;font-weight:700;padding:2px 7px;border-radius:4px;"><?= htmlspecialchars($p['category_name']) ?></span></td>
                                <td>Rp <?= number_format($p['price'], 0, ',', '.') ?></td>
                                <td><b style="color:<?= $stockColor ?>"><?= $p['stock'] ?></b></td>
                                <td><?= number_format($p['sold_count'] ?? 0) ?></td>
                                <td style="display:flex;gap:6px;">
                                    <a href="/beautify/edit_produk.php?id=<?= $p['id_product'] ?>"
                                       style="background:#DCDFBA;color:#5A5E3A;padding:4px 10px;border-radius:6px;font-size:11px;font-weight:600;text-decoration:none;">✏ Edit</a>
                                    <a href="/beautify/hapus_produk.php?id=<?= $p['id_product'] ?>"
                                       onclick="return confirm('Hapus produk ini?')"
                                       style="background:var(--pink);color:white;padding:4px 10px;border-radius:6px;font-size:11px;font-weight:600;text-decoration:none;">🗑 Hapus</a>
                                </td>
                            </tr>
                            <?php endwhile; else: ?>
                            <tr><td colspan="7" style="text-align:center;color:var(--text-muted);padding:40px;">Belum ada produk</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- ══ SECTION: USERS ══ -->
        <div id="sec-users" style="display:none;">
            <div class="card">
                <div class="card-header">
                    <div class="card-title">👥 Semua Pengguna</div>
                    <span style="font-size:12px;color:var(--text-muted);"><?= $totalUsers ?> pengguna terdaftar</span>
                </div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Username</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Bergabung</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $allUsers = $conn->query("SELECT * FROM users ORDER BY users_id DESC");
                            if($allUsers && $allUsers->num_rows > 0):
                                while($u = $allUsers->fetch_assoc()):
                            ?>
                            <tr>
                                <td style="font-weight:600;"><?= htmlspecialchars($u['username']) ?></td>
                                <td><?= htmlspecialchars($u['email']) ?></td>
                                <td>
                                    <span style="background:<?= $u['role']==='admin' ? '#FFF0F1' : '#F0FFF4' ?>;color:<?= $u['role']==='admin' ? 'var(--pink)' : '#2a7a40' ?>;font-size:11px;font-weight:700;padding:2px 8px;border-radius:10px;">
                                        <?= strtoupper($u['role']) ?>
                                    </span>
                                </td>
                                <td style="font-size:12px;color:var(--text-muted);"><?= isset($u['created_at']) ? date('d M Y', strtotime($u['created_at'])) : '-' ?></td>
                            </tr>
                            <?php endwhile; else: ?>
                            <tr><td colspan="4" style="text-align:center;color:var(--text-muted);padding:40px;">Belum ada pengguna</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>
</div>

<!-- UPDATE STATUS MODAL -->
<div class="modal-overlay" id="statusModal">
    <div class="modal-box">
        <div class="modal-title">✏️ Update Status Pesanan</div>
        <input type="hidden" id="modalOrderId">
        <select id="modalStatus" class="modal-select">
            <option value="Pending">Pending</option>
            <option value="Dibayar">Dibayar</option>
            <option value="Diproses">Diproses</option>
            <option value="Dikirim">Dikirim</option>
            <option value="Selesai">Selesai</option>
            <option value="Dibatalkan">Dibatalkan</option>
        </select>
        <div class="modal-actions">
            <button class="btn-modal-cancel" onclick="closeModal()">Batal</button>
            <button class="btn-modal-ok" onclick="saveStatus()">💾 Simpan</button>
        </div>
    </div>
</div>

<!-- TOAST -->
<div id="toast"></div>

<script>
// ── SECTION NAVIGATION ───────────────────────────────────────
const sections = ['dashboard','orders','products','users'];
const titles   = {
    dashboard: '📊 Dashboard',
    orders:    '📦 Pesanan',
    products:  '💄 Produk',
    users:     '👥 Pengguna'
};

function showSection(name) {
    sections.forEach(s => {
        document.getElementById('sec-' + s).style.display = s === name ? 'block' : 'none';
    });
    document.getElementById('topbarTitle').textContent = titles[name] || name;
    document.querySelectorAll('.nav-item').forEach(el => el.classList.remove('active'));
    document.querySelectorAll('.nav-item').forEach(el => {
        if (el.textContent.includes(titles[name]?.split(' ')[1] || name)) el.classList.add('active');
    });
}

// ── UPDATE STATUS ─────────────────────────────────────────────
function openUpdateStatus(orderId, currentStatus) {
    document.getElementById('modalOrderId').value = orderId;
    document.getElementById('modalStatus').value  = currentStatus;
    document.getElementById('statusModal').classList.add('open');
}

function closeModal() {
    document.getElementById('statusModal').classList.remove('open');
}

function saveStatus() {
    const orderId = document.getElementById('modalOrderId').value;
    const status  = document.getElementById('modalStatus').value;

    const formData = new FormData();
    formData.append('payload', JSON.stringify({ order_id: orderId, status }));

    fetch('/beautify/pages/admin/update_order_status.php', {
        method: 'POST',
        body  : formData
    })
    .then(r => r.json())
    .then(res => {
        closeModal();
        if (res.success) {
            showToast('✅ Status pesanan diperbarui!');
            setTimeout(() => location.reload(), 1200);
        } else {
            showToast('❌ ' + (res.message || 'Gagal update'));
        }
    })
    .catch(() => { closeModal(); showToast('❌ Koneksi error'); });
}

document.getElementById('statusModal').addEventListener('click', function(e) {
    if (e.target === this) closeModal();
});

// ── TOAST ─────────────────────────────────────────────────────
function showToast(msg) {
    const t = document.getElementById('toast');
    t.textContent = msg;
    t.classList.add('show');
    setTimeout(() => t.classList.remove('show'), 3000);
}
</script>
</body>
</html>