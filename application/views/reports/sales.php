<?php defined('BASEPATH') OR exit('No direct script access allowed');
$this->load->view('reports/_filter', array('csv' => TRUE));
$pm = payment_methods(); $s = $summary; ?>
<div class="row g-3 mb-3">
	<?php foreach (array(
		array('Jumlah Transaksi', number_format($s['trx'], 0, ',', '.'), ''),
		array('Item Terjual', number_format($s['items'], 0, ',', '.'), ''),
		array('Penjualan Bersih', rupiah($s['revenue']), 'text-primary'),
		array('HPP (Modal)', rupiah($s['hpp']), 'text-danger'),
		array('Laba Kotor', rupiah($s['gross']), 'text-success'),
		array('Rata-rata / Transaksi', rupiah($s['trx'] ? $s['revenue'] / $s['trx'] : 0), ''),
	) as $c): ?>
	<div class="col-6 col-md-4 col-xl-2"><div class="card h-100"><div class="card-body">
		<div class="small text-muted"><?= $c[0] ?></div><div class="fs-6 fw-bold <?= $c[2] ?>"><?= $c[1] ?></div>
	</div></div></div>
	<?php endforeach; ?>
</div>

<div class="row g-3">
	<div class="col-lg-7">
		<div class="card"><div class="card-header bg-white fw-semibold">Penjualan Harian</div>
		<div class="table-responsive"><table class="table table-sm table-hover mb-0">
			<thead class="table-light"><tr><th>Tanggal</th><th class="text-end">Trx</th><th class="money">Penjualan</th><th class="money">HPP</th><th class="money">Laba Kotor</th></tr></thead>
			<tbody>
			<?php if (empty($daily)): ?><tr><td colspan="5" class="text-muted text-center py-3">Tidak ada data.</td></tr><?php endif; ?>
			<?php foreach ($daily as $d): ?>
				<tr><td><?= tgl($d['d']) ?></td><td class="text-end"><?= (int) $d['trx'] ?></td><td class="money"><?= rupiah($d['revenue']) ?></td><td class="money"><?= rupiah($d['hpp']) ?></td><td class="money"><?= rupiah($d['gross']) ?></td></tr>
			<?php endforeach; ?>
			</tbody>
			<tfoot class="fw-bold"><tr><td>TOTAL</td><td class="text-end"><?= (int) $s['trx'] ?></td><td class="money"><?= rupiah($s['revenue']) ?></td><td class="money"><?= rupiah($s['hpp']) ?></td><td class="money"><?= rupiah($s['gross']) ?></td></tr></tfoot>
		</table></div></div>
	</div>
	<div class="col-lg-5">
		<div class="card mb-3"><div class="card-header bg-white fw-semibold">Per Metode Pembayaran</div>
			<table class="table table-sm mb-0"><tbody>
			<?php foreach ($payments as $p): ?>
				<tr><td><?= e($pm[$p['payment_method']]) ?></td><td class="text-end"><?= (int) $p['trx'] ?> trx</td><td class="money"><?= rupiah($p['total']) ?></td></tr>
			<?php endforeach; ?>
			</tbody></table></div>
		<div class="card mb-3"><div class="card-header bg-white fw-semibold">Per Kasir</div>
			<table class="table table-sm mb-0"><tbody>
			<?php foreach ($cashiers as $c): ?>
				<tr><td><?= e($c['name']) ?><?php if ( ! $scope_store): ?><br><small class="text-muted"><?= e($c['store_name']) ?></small><?php endif; ?></td><td class="text-end"><?= (int) $c['trx'] ?> trx</td><td class="money"><?= rupiah($c['total']) ?></td></tr>
			<?php endforeach; ?>
			</tbody></table></div>
		<div class="card"><div class="card-header bg-white fw-semibold">Produk Terlaris</div>
			<table class="table table-sm mb-0">
			<thead class="table-light"><tr><th>Produk</th><th class="text-end">Qty</th><th class="money">Nilai</th><th class="money">Laba</th></tr></thead><tbody>
			<?php foreach ($top as $t): ?>
				<tr><td><?= e($t['product_name']) ?></td><td class="text-end"><?= (int) $t['qty'] ?></td><td class="money"><?= rupiah($t['amount']) ?></td><td class="money"><?= rupiah($t['profit']) ?></td></tr>
			<?php endforeach; ?>
			</tbody></table></div>
	</div>
</div>
