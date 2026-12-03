<?php defined('BASEPATH') OR exit('No direct script access allowed');
$tv = 0; $ts = 0; foreach ($products as $p) { if ($p['stock'] > 0) { $tv += $p['stock'] * $p['cost_price']; $ts += $p['stock'] * $p['sell_price']; } } ?>
<div class="card">
	<div class="card-header bg-white d-flex justify-content-between">
		<span><b>Laporan Stok</b> — <?= e($scope_name) ?> · per <?= date('d/m/Y H:i') ?></span>
		<button onclick="window.print()" class="btn btn-sm btn-outline-secondary"><i class="bi bi-printer"></i> Cetak</button>
	</div>
	<div class="table-responsive"><table class="table table-sm table-hover mb-0">
		<thead class="table-light"><tr><th>Barcode</th><th>Produk</th><?php if ( ! $scope_store): ?><th>Toko</th><?php endif; ?><th>Kategori</th><th class="text-end">Stok</th><th class="text-end">Min</th><th class="money">Harga Modal</th><th class="money">Nilai Modal</th><th class="money">Nilai Jual</th></tr></thead>
		<tbody>
		<?php foreach ($products as $p): $st = max(0, $p['stock']); ?>
			<tr class="<?= $p['stock'] <= $p['min_stock'] ? 'table-warning' : '' ?>">
				<td><code><?= e($p['barcode']) ?></code></td>
				<td><?= e($p['name']) ?></td>
				<?php if ( ! $scope_store): ?><td><?= e($p['store_name']) ?></td><?php endif; ?>
				<td><?= e($p['category_name']) ?></td>
				<td class="text-end fw-semibold"><?= (int) $p['stock'] ?> <?= e($p['unit']) ?></td>
				<td class="text-end text-muted"><?= (int) $p['min_stock'] ?></td>
				<td class="money"><?= rupiah($p['cost_price']) ?></td>
				<td class="money"><?= rupiah($st * $p['cost_price']) ?></td>
				<td class="money"><?= rupiah($st * $p['sell_price']) ?></td>
			</tr>
		<?php endforeach; ?>
		</tbody>
		<tfoot class="fw-bold table-light"><tr><td colspan="<?= $scope_store ? 6 : 7 ?>" class="text-end">TOTAL NILAI PERSEDIAAN</td><td class="money"><?= rupiah($tv) ?></td><td class="money"><?= rupiah($ts) ?></td></tr></tfoot>
	</table></div>
</div>
