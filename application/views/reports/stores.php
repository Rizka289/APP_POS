<?php defined('BASEPATH') OR exit('No direct script access allowed');
$this->load->view('reports/_filter');
$sum = array('trx' => 0, 'revenue' => 0, 'gross' => 0, 'net' => 0, 'cash' => 0);
foreach ($rows as $r) foreach ($sum as $k => $v) $sum[$k] += $r[$k]; ?>
<div class="card">
	<div class="card-header bg-white fw-semibold">Perbandingan Kinerja Antar Toko</div>
	<div class="table-responsive"><table class="table table-hover mb-0">
		<thead class="table-light"><tr><th>Toko</th><th class="text-end">Transaksi</th><th class="money">Penjualan</th><th class="money">Laba Kotor</th><th class="money">Laba Bersih</th><th class="money">Saldo Kas (saat ini)</th><th>Kontribusi</th></tr></thead>
		<tbody>
		<?php foreach ($rows as $r): $pct = $sum['revenue'] ? $r['revenue'] / $sum['revenue'] * 100 : 0; ?>
			<tr>
				<td class="fw-semibold"><?= e($r['name']) ?></td>
				<td class="text-end"><?= (int) $r['trx'] ?></td>
				<td class="money"><?= rupiah($r['revenue']) ?></td>
				<td class="money"><?= rupiah($r['gross']) ?></td>
				<td class="money <?= $r['net'] < 0 ? 'text-danger' : 'text-success' ?>"><?= rupiah($r['net']) ?></td>
				<td class="money"><?= rupiah($r['cash']) ?></td>
				<td style="min-width:140px"><div class="progress" style="height:18px"><div class="progress-bar" style="width:<?= round($pct) ?>%"><?= round($pct, 1) ?>%</div></div></td>
			</tr>
		<?php endforeach; ?>
		</tbody>
		<tfoot class="fw-bold table-light"><tr><td>TOTAL</td><td class="text-end"><?= $sum['trx'] ?></td><td class="money"><?= rupiah($sum['revenue']) ?></td><td class="money"><?= rupiah($sum['gross']) ?></td><td class="money"><?= rupiah($sum['net']) ?></td><td class="money"><?= rupiah($sum['cash']) ?></td><td></td></tr></tfoot>
	</table></div>
</div>
