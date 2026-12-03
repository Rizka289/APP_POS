<?php defined('BASEPATH') OR exit('No direct script access allowed');
$pm = payment_methods(); ?><!DOCTYPE html>
<html lang="id">
<head>
	<meta charset="utf-8">
	<title>Struk <?= e($sale['invoice_no']) ?></title>
	<style>
		* { margin: 0; padding: 0; box-sizing: border-box; }
		body { font-family: 'Courier New', monospace; font-size: 12px; width: 76mm; margin: 0 auto; padding: 4mm; color: #000; }
		.c { text-align: center; } .r { text-align: right; } .b { font-weight: bold; }
		hr { border: 0; border-top: 1px dashed #000; margin: 4px 0; }
		table { width: 100%; border-collapse: collapse; }
		td { vertical-align: top; padding: 1px 0; }
		.void { border: 2px solid #000; padding: 4px; margin: 6px 0; font-size: 16px; }
		@media print { .noprint { display: none; } @page { margin: 0; size: 80mm auto; } }
	</style>
</head>
<body>
	<div class="c b" style="font-size:14px"><?= e($sale['store_name']) ?></div>
	<div class="c"><?= e($sale['store_address']) ?></div>
	<div class="c"><?= e($sale['store_phone']) ?></div>
	<?php if ( ! empty($sale['queue_no'])): ?>
		<hr>
		<div class="c">NOMOR ANTRIAN</div>
		<div class="c b" style="font-size:40px;line-height:1.1"><?= (int) $sale['queue_no'] ?></div>
		<?php if ($sale['customer_name']): ?><div class="c b"><?= e($sale['customer_name']) ?></div><?php endif; ?>
	<?php endif; ?>
	<hr>
	<table>
		<tr><td>No</td><td class="r"><?= e($sale['invoice_no']) ?></td></tr>
		<tr><td>Tanggal</td><td class="r"><?= tgl($sale['sale_date'], TRUE) ?></td></tr>
		<tr><td>Kasir</td><td class="r"><?= e($sale['cashier']) ?></td></tr>
		<?php if ($sale['customer_name']): ?><tr><td>Pelanggan</td><td class="r"><?= e($sale['customer_name']) ?></td></tr><?php endif; ?>
	</table>
	<?php if ($sale['status'] === 'void'): ?><div class="c b void">*** DIBATALKAN ***</div><?php endif; ?>
	<?php if ($sale['status'] === 'unpaid'): ?><div class="c b void">BELUM BAYAR - bayar saat ambil</div><?php endif; ?>
	<hr>
	<table>
		<?php foreach ($sale['items'] as $it): ?>
			<tr><td colspan="2"><?= e($it['product_name']) ?></td></tr>
			<tr><td>&nbsp;<?= (int) $it['qty'] ?> x <?= rupiah($it['price'], FALSE) ?></td><td class="r"><?= rupiah($it['subtotal'], FALSE) ?></td></tr>
		<?php endforeach; ?>
	</table>
	<hr>
	<table>
		<tr><td>Subtotal</td><td class="r"><?= rupiah($sale['subtotal'], FALSE) ?></td></tr>
		<?php if ($sale['discount'] > 0): ?><tr><td>Diskon</td><td class="r">-<?= rupiah($sale['discount'], FALSE) ?></td></tr><?php endif; ?>
		<?php if ($sale['tax'] > 0): ?><tr><td>Pajak</td><td class="r"><?= rupiah($sale['tax'], FALSE) ?></td></tr><?php endif; ?>
		<tr class="b" style="font-size:14px"><td>TOTAL</td><td class="r"><?= rupiah($sale['total'], FALSE) ?></td></tr>
		<?php if ($sale['status'] !== 'unpaid'): ?>
		<tr><td>Bayar (<?= e($pm[$sale['payment_method']]) ?>)</td><td class="r"><?= rupiah($sale['paid'], FALSE) ?></td></tr>
		<tr><td>Kembali</td><td class="r"><?= rupiah($sale['change_amount'], FALSE) ?></td></tr>
		<?php endif; ?>
	</table>
	<hr>
	<div class="c"><?= e($sale['receipt_footer']) ?></div>
	<div class="c noprint" style="margin-top:12px">
		<button onclick="window.print()">Cetak</button> <button onclick="window.close()">Tutup</button>
	</div>
	<?php if ($this->input->get('print')): ?>
	<script>window.onload = function () { window.print(); setTimeout(function () { window.close(); }, 500); };</script>
	<?php endif; ?>
</body>
</html>
