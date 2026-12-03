<?php defined('BASEPATH') OR exit('No direct script access allowed');
$seg = $this->uri->segment(1) ?: 'dashboard';
$seg2 = $this->uri->segment(2);
$menu = function ($url, $icon, $label, $active) {
	return '<li class="nav-item"><a class="nav-link' . ($active ? ' active' : '') . '" href="' . site_url($url) . '">'
		. '<i class="bi bi-' . $icon . ' me-2"></i>' . $label . '</a></li>';
};
?><!DOCTYPE html>
<html lang="id">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?= e(isset($title) ? $title : 'POS') ?> - POS Multi Toko</title>
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
	<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
	<style>
html, body { min-height: 100%; }
body { background: #f4f6f9; font-size: .925rem; }
.app-wrap { min-height: 100vh; }
.main { display: flex; flex-direction: column; min-height: 100vh; }
.sidebar { width: 240px; height: 100vh; position: sticky; top: 0; flex-shrink: 0; overflow-y: auto; }
.sidebar .nav-link { color: #c2c7d0; border-radius: .375rem; padding: .45rem .75rem; }
.sidebar .nav-link:hover { color: #fff; background: rgba(255,255,255,.08); }
.sidebar .nav-link.active { color: #fff; background: #0d6efd; }
.sidebar .nav-header { font-size: .7rem; text-transform: uppercase; letter-spacing: .05em; color: #6c757d; padding: .9rem .75rem .25rem; }
.main { min-width: 0; }
main { flex: 1 0 auto; }
.topbar { position: sticky; top: 0; z-index: 100; }
.stat-card .icon { width: 48px; height: 48px; border-radius: .5rem; display: flex; align-items: center; justify-content: center; font-size: 1.4rem; }
.card { border: 0; box-shadow: 0 1px 3px rgba(0,0,0,.08); }
.table td, .table th { vertical-align: middle; }
.money { text-align: right; white-space: nowrap; }

/* Kasir */
.pos-page main { padding: .75rem !important; }
.product-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(140px, 1fr)); gap: .5rem; max-height: calc(100vh - 260px); overflow-y: auto; }
.product-tile { cursor: pointer; border: 1px solid #e3e6ea; border-radius: .5rem; background: #fff; padding: .6rem; transition: .1s; user-select: none; }
.product-tile:hover { border-color: #0d6efd; box-shadow: 0 0 0 2px rgba(13,110,253,.15); }
.product-tile.out { opacity: .45; cursor: not-allowed; }
.product-tile .name { font-weight: 600; font-size: .85rem; line-height: 1.2; min-height: 2.1em; }
.cart-list { max-height: calc(100vh - 470px); min-height: 150px; overflow-y: auto; }
.cart-total { font-size: 1.8rem; font-weight: 700; }

@media (max-width: 991px) {
	.sidebar { position: fixed; left: -240px; z-index: 1050; transition: left .2s; }
	.sidebar.show { left: 0; }
	.product-grid, .cart-list { max-height: none; }
}
@media print { .sidebar, .topbar, .btn, form.filter { display: none !important; } body { background: #fff; } .card { box-shadow: none; } }
	</style>
	<script>
		window.APP = {
			base: '<?= rtrim(site_url(), '/') ?>/',
			csrfName: '<?= $this->security->get_csrf_token_name() ?>',
			csrfHash: '<?= $this->security->get_csrf_hash() ?>'
		};
	</script>
</head>
<body class="<?= isset($body_class) ? e($body_class) : '' ?>">
<div class="d-flex app-wrap">
	<nav id="sidebar" class="sidebar bg-dark text-white d-print-none">
		<div class="brand px-3 py-3 border-bottom border-secondary">
			<i class="bi bi-shop-window fs-4 me-2"></i><span class="fw-bold">POS Multi Toko</span>
		</div>
		<ul class="nav flex-column p-2">
			<?= $menu('dashboard', 'speedometer2', 'Dashboard', $seg === 'dashboard') ?>
			<?= $menu('pos', 'cart3', 'Kasir', $seg === 'pos') ?>
			<?= $menu('antrian', 'list-ol', 'Antrian Pesanan', $seg === 'antrian') ?>
			<?= $menu('sales', 'receipt', 'Riwayat Penjualan', $seg === 'sales') ?>
			<?= $menu('products', 'box-seam', 'Produk & Stok', $seg === 'products') ?>

			<?php if (is_role(array('superadmin', 'admin'))): ?>
				<li class="nav-header">Persediaan</li>
				<?= $menu('categories', 'tags', 'Kategori', $seg === 'categories') ?>
				<?= $menu('purchases', 'truck', 'Pembelian / Stok Masuk', $seg === 'purchases') ?>

				<li class="nav-header">Pembukuan</li>
				<?= $menu('journals', 'journal-text', 'Buku Kas', $seg === 'journals') ?>
				<?php if (is_role('superadmin')): ?>
					<?= $menu('bahan', 'basket', 'Bahan Gabungan', $seg === 'bahan') ?>
				<?php endif; ?>
				<?= $menu('reports/sales', 'graph-up', 'Laporan Penjualan', $seg === 'reports' && $seg2 === 'sales') ?>
				<?= $menu('reports/profit_loss', 'calculator', 'Laba Rugi', $seg === 'reports' && $seg2 === 'profit_loss') ?>
				<?= $menu('reports/stock', 'clipboard-data', 'Laporan Stok', $seg === 'reports' && $seg2 === 'stock') ?>
				<?php if (is_role('superadmin')): ?>
					<?= $menu('reports/stores', 'bar-chart-steps', 'Perbandingan Toko', $seg === 'reports' && $seg2 === 'stores') ?>
				<?php endif; ?>

				<li class="nav-header">Karyawan &amp; Lapak</li>
				<?= $menu('karyawan', 'people-fill', 'Karyawan', $seg === 'karyawan') ?>
				<?= $menu('gaji', 'cash-stack', 'Gaji Karyawan', $seg === 'gaji') ?>
				<?= $menu('sewa', 'shop', 'Sewa Lapak', $seg === 'sewa') ?>

				<li class="nav-header">Pengaturan</li>
				<?php if (is_role('superadmin')): ?>
					<?= $menu('stores', 'buildings', 'Data Toko', $seg === 'stores') ?>
				<?php endif; ?>
				<?= $menu('users', 'people', 'User', $seg === 'users') ?>
			<?php endif; ?>
		</ul>
	</nav>

	<div class="main flex-grow-1">
		<header class="topbar d-flex align-items-center gap-2 px-3 py-2 bg-white border-bottom d-print-none">
			<button class="btn btn-sm btn-outline-secondary d-lg-none" onclick="document.getElementById('sidebar').classList.toggle('show')">
				<i class="bi bi-list"></i>
			</button>
			<h1 class="h6 mb-0 me-auto"><?= e(isset($title) ? $title : '') ?></h1>

			<?php if (is_role('superadmin')): ?>
				<?= form_open('dashboard/switch_store', array('class' => 'd-flex align-items-center gap-1')) ?>
					<input type="hidden" name="back" value="<?= e(current_url() . ( ! empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '')) ?>">
					<i class="bi bi-building text-muted"></i>
					<select name="store_id" class="form-select form-select-sm" onchange="this.form.submit()" style="min-width:180px">
						<option value="0">— Semua Toko —</option>
						<?php foreach ($stores_all as $s): ?>
							<option value="<?= $s['id'] ?>" <?= (int) $scope_store === (int) $s['id'] ? 'selected' : '' ?>><?= e($s['name']) ?></option>
						<?php endforeach; ?>
					</select>
				</form>
			<?php else: ?>
				<span class="badge bg-light text-dark border"><i class="bi bi-building"></i> <?= e($user['store_name']) ?></span>
			<?php endif; ?>

			<div class="dropdown">
				<button class="btn btn-sm btn-light dropdown-toggle" data-bs-toggle="dropdown">
					<i class="bi bi-person-circle"></i> <?= e($user['name']) ?>
				</button>
				<ul class="dropdown-menu dropdown-menu-end">
					<li class="dropdown-item-text small"><?= role_label($user['role']) ?></li>
					<li><hr class="dropdown-divider"></li>
					<li><a class="dropdown-item text-danger" href="<?= site_url('logout') ?>"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
				</ul>
			</div>
		</header>
		<main class="p-3">
			<?= flash_messages() ?>
