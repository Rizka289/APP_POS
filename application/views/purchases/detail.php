<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="card" style="max-width:860px">
	<div class="card-body">
		<div class="row small mb-3">
			<div class="col-md-4"><b>No. Ref:</b> <?= e($row['ref_no']) ?></div>
			<div class="col-md-4"><b>Tanggal:</b> <?= tgl($row['purchase_date']) ?></div>
			<div class="col-md-4"><b>Toko:</b> <?= e($row['store_name']) ?></div>
			<div class="col-md-4"><b>Supplier:</b> <?= e($row['supplier'] ?: '-') ?></div>
			<div class="col-md-4"><b>Petugas:</b> <?= e($row['user_name']) ?></div>
			<div class="col-md-4"><b>Catatan:</b> <?= e($row['note'] ?: '-') ?></div>
		</div>
		<table class="table table-sm">
			<thead class="table-light"><tr><th>Produk</th><th class="text-end">Qty</th><th class="money">Harga Beli</th><th class="money">Subtotal</th></tr></thead>
			<tbody>
			<?php foreach ($row['items'] as $it): ?>
				<tr><td><?= e($it['name']) ?></td><td class="text-end"><?= (int) $it['qty'] ?> <?= e($it['unit']) ?></td><td class="money"><?= rupiah($it['cost_price']) ?></td><td class="money"><?= rupiah($it['subtotal']) ?></td></tr>
			<?php endforeach; ?>
			</tbody>
			<tfoot><tr class="fw-bold"><td colspan="3" class="text-end">TOTAL</td><td class="money"><?= rupiah($row['total']) ?></td></tr></tfoot>
		</table>
		<button onclick="window.print()" class="btn btn-outline-secondary"><i class="bi bi-printer"></i> Cetak</button>
		<a href="<?= site_url('purchases') ?>" class="btn btn-light">Kembali</a>
	</div>
</div>
