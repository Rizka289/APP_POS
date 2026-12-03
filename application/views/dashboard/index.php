<?php defined('BASEPATH') OR exit('No direct script access allowed');
$cards = array(
	array('Penjualan Hari Ini', rupiah($today['total']), $today['trx'] . ' transaksi', 'cash-coin', 'primary'),
	array('Penjualan Bulan Ini', rupiah($month['total']), $month['trx'] . ' transaksi', 'calendar-check', 'success'),
);
if (is_role(array('superadmin', 'admin'))) {
	$cards[] = array('Laba Bersih Bulan Ini', rupiah($pl_month['net']), 'Laba kotor ' . rupiah($month['gross']), 'graph-up-arrow', 'warning');
	$cards[] = array('Saldo Kas', rupiah($cash), 'dari Buku Kas', 'wallet2', 'info');
}
?>
<div class="mb-3 text-muted small"><i class="bi bi-building"></i> Menampilkan data: <b><?= e($scope_name) ?></b></div>

<?php if ( ! empty($reminders)): ?>
<div class="card mb-3 border-danger">
	<div class="card-header bg-danger text-white fw-semibold py-2"><i class="bi bi-bell"></i> Pengingat Pembayaran Gaji &amp; Sewa</div>
	<ul class="list-group list-group-flush">
		<?php foreach ($reminders as $r): ?>
			<li class="list-group-item d-flex justify-content-between align-items-center small">
				<span><b><?= e($r['type']) ?></b> · <?= e($r['who']) ?> · ± <?= rupiah($r['amount']) ?></span>
				<span>
					<?= $r['late'] ? '<span class="badge bg-danger">Terlambat · ' . tgl($r['due']) . '</span>' : '<span class="badge bg-warning text-dark">Jatuh tempo ' . tgl($r['due']) . '</span>' ?>
					<a href="<?= site_url($r['url']) ?>" class="btn btn-sm btn-outline-primary py-0 ms-1">Bayar</a>
				</span>
			</li>
		<?php endforeach; ?>
	</ul>
</div>
<?php endif; ?>

<div class="row g-3 mb-3">
	<?php foreach ($cards as $c): ?>
	<div class="col-sm-6 col-xl-3">
		<div class="card stat-card h-100"><div class="card-body d-flex gap-3 align-items-center">
			<div class="icon bg-<?= $c[4] ?> bg-opacity-10 text-<?= $c[4] ?>"><i class="bi bi-<?= $c[3] ?>"></i></div>
			<div>
				<div class="text-muted small"><?= $c[0] ?></div>
				<div class="fs-5 fw-bold"><?= $c[1] ?></div>
				<div class="small text-muted"><?= $c[2] ?></div>
			</div>
		</div></div>
	</div>
	<?php endforeach; ?>
</div>

<?php if ( ! empty($per_store)): ?>
<div class="card mb-3">
	<div class="card-header bg-white fw-semibold"><i class="bi bi-buildings"></i> Ringkasan Semua Toko (bulan ini)</div>
	<div class="table-responsive"><table class="table table-sm table-hover mb-0">
		<thead class="table-light"><tr><th>Toko</th><th class="text-end">Transaksi</th><th class="money">Penjualan</th><th class="money">Laba Kotor</th><th class="money">Laba Bersih</th><th class="money">Saldo Kas</th><th></th></tr></thead>
		<tbody>
		<?php foreach ($per_store as $r): ?>
			<tr>
				<td><?= e($r['name']) ?> <?= $r['active'] ? '' : '<span class="badge bg-secondary">nonaktif</span>' ?></td>
				<td class="text-end"><?= (int) $r['trx'] ?></td>
				<td class="money"><?= rupiah($r['revenue']) ?></td>
				<td class="money"><?= rupiah($r['gross']) ?></td>
				<td class="money <?= $r['net'] < 0 ? 'text-danger' : '' ?>"><?= rupiah($r['net']) ?></td>
				<td class="money"><?= rupiah($r['cash']) ?></td>
				<td class="text-end">
					<?= form_open('dashboard/switch_store', array('class' => 'd-inline')) ?>
						<input type="hidden" name="store_id" value="<?= $r['id'] ?>">
						<button class="btn btn-sm btn-outline-primary">Lihat</button>
					</form>
				</td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table></div>
</div>
<?php endif; ?>

<div class="row g-3">
	<div class="col-lg-8">
		<div class="card h-100">
			<div class="card-header bg-white fw-semibold">Penjualan 14 Hari Terakhir</div>
			<div class="card-body"><canvas id="chartSales" height="110"></canvas></div>
		</div>
	</div>
	<div class="col-lg-4">
		<div class="card h-100">
			<div class="card-header bg-white fw-semibold text-danger"><i class="bi bi-exclamation-triangle"></i> Stok Menipis</div>
			<ul class="list-group list-group-flush">
				<?php if (empty($low_stock)): ?><li class="list-group-item text-muted small">Semua stok aman.</li><?php endif; ?>
				<?php foreach ($low_stock as $p): ?>
					<li class="list-group-item d-flex justify-content-between small">
						<span><?= e($p['name']) ?><?php if ( ! $scope_store && is_role('superadmin')): ?><br><span class="text-muted"><?= e($p['store_name']) ?></span><?php endif; ?></span>
						<span class="badge bg-<?= $p['stock'] <= 0 ? 'danger' : 'warning text-dark' ?> align-self-center"><?= (int) $p['stock'] ?> <?= e($p['unit']) ?></span>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
	</div>
	<div class="col-lg-6">
		<div class="card h-100">
			<div class="card-header bg-white fw-semibold">Produk Terlaris (bulan ini)</div>
			<table class="table table-sm mb-0">
				<thead class="table-light"><tr><th>Produk</th><th class="text-end">Qty</th><th class="money">Nilai</th></tr></thead>
				<tbody>
				<?php if (empty($top)): ?><tr><td colspan="3" class="text-muted small">Belum ada penjualan.</td></tr><?php endif; ?>
				<?php foreach ($top as $t): ?>
					<tr><td><?= e($t['product_name']) ?></td><td class="text-end"><?= (int) $t['qty'] ?></td><td class="money"><?= rupiah($t['amount']) ?></td></tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	</div>
	<div class="col-lg-6">
		<div class="card h-100">
			<div class="card-header bg-white fw-semibold d-flex justify-content-between">Transaksi Hari Ini <a href="<?= site_url('sales') ?>" class="small">Semua</a></div>
			<table class="table table-sm mb-0">
				<thead class="table-light"><tr><th>Invoice</th><th>Kasir</th><th class="money">Total</th></tr></thead>
				<tbody>
				<?php if (empty($recent)): ?><tr><td colspan="3" class="text-muted small">Belum ada transaksi hari ini.</td></tr><?php endif; ?>
				<?php foreach ($recent as $s): ?>
					<tr class="<?= $s['status'] === 'void' ? 'text-decoration-line-through text-muted' : '' ?>">
						<td><a href="<?= site_url('sales/detail/' . $s['id']) ?>"><?= e($s['invoice_no']) ?></a><br><small class="text-muted"><?= date('H:i', strtotime($s['sale_date'])) ?> · <?= e($s['store_name']) ?></small></td>
						<td><?= e($s['cashier']) ?></td>
						<td class="money"><?= rupiah($s['total']) ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	</div>
</div>

<?php
$labels = array(); $values = array(); $profit = array();
$map = array();
foreach ($chart as $c) $map[$c['d']] = $c;
for ($i = 13; $i >= 0; $i--) {
	$d = date('Y-m-d', strtotime("-$i days"));
	$labels[] = date('d/m', strtotime($d));
	$values[] = isset($map[$d]) ? (float) $map[$d]['total'] : 0;
	$profit[] = isset($map[$d]) ? (float) $map[$d]['gross'] : 0;
}
ob_start(); ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
new Chart(document.getElementById('chartSales'), {
	type: 'bar',
	data: {
		labels: <?= json_encode($labels) ?>,
		datasets: [
			{ label: 'Penjualan', data: <?= json_encode($values) ?>, backgroundColor: 'rgba(13,110,253,.7)' },
			<?php if (is_role(array('superadmin', 'admin'))): ?>
			{ label: 'Laba Kotor', data: <?= json_encode($profit) ?>, type: 'line', borderColor: '#198754', tension: .3 }
			<?php endif; ?>
		]
	},
	options: { plugins: { tooltip: { callbacks: { label: function (c) { return c.dataset.label + ': ' + rp(c.raw); } } } },
		scales: { y: { ticks: { callback: function (v) { return rp(v); } } } } }
});
</script>
<?php $this->load->vars(array('scripts' => ob_get_clean())); ?>
