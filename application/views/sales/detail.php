<?php defined('BASEPATH') OR exit('No direct script access allowed');
$pm = payment_methods(); $can = is_role(array('superadmin', 'admin')); ?>
<div class="row g-3">
	<div class="col-lg-8">
		<div class="card">
			<div class="card-header bg-white d-flex justify-content-between">
				<span class="fw-semibold"><?= e($sale['invoice_no']) ?></span>
				<span><?php if ( ! empty($sale['queue_no'])): ?><span class="badge bg-primary me-1">Antrian #<?= (int) $sale['queue_no'] ?> · <?= e($sale['order_status']) ?></span><?php endif; ?>
				<?= $sale['status'] === 'paid' ? '<span class="badge bg-success">Lunas</span>' : ($sale['status'] === 'unpaid' ? '<span class="badge bg-warning text-dark">Belum bayar</span>' : '<span class="badge bg-danger">Dibatalkan</span>') ?></span>
			</div>
			<table class="table mb-0">
				<thead class="table-light"><tr><th>Produk</th><th class="text-end">Qty</th><th class="money">Harga</th><?php if ($can): ?><th class="money">Modal</th><?php endif; ?><th class="money">Subtotal</th></tr></thead>
				<tbody>
				<?php foreach ($sale['items'] as $it): ?>
					<tr><td><?= e($it['product_name']) ?></td><td class="text-end"><?= (int) $it['qty'] ?></td><td class="money"><?= rupiah($it['price']) ?></td>
					<?php if ($can): ?><td class="money text-muted"><?= rupiah($it['cost_price']) ?></td><?php endif; ?>
					<td class="money"><?= rupiah($it['subtotal']) ?></td></tr>
				<?php endforeach; ?>
				</tbody>
				<tfoot>
					<?php $cols = $can ? 4 : 3; ?>
					<tr><td colspan="<?= $cols ?>" class="text-end">Subtotal</td><td class="money"><?= rupiah($sale['subtotal']) ?></td></tr>
					<tr><td colspan="<?= $cols ?>" class="text-end">Diskon</td><td class="money">-<?= rupiah($sale['discount']) ?></td></tr>
					<tr><td colspan="<?= $cols ?>" class="text-end">Pajak</td><td class="money"><?= rupiah($sale['tax']) ?></td></tr>
					<tr class="fw-bold"><td colspan="<?= $cols ?>" class="text-end">TOTAL</td><td class="money"><?= rupiah($sale['total']) ?></td></tr>
				</tfoot>
			</table>
		</div>
	</div>
	<div class="col-lg-4">
		<div class="card mb-3"><div class="card-body small">
			<dl class="row mb-0">
				<dt class="col-5">Toko</dt><dd class="col-7"><?= e($sale['store_name']) ?></dd>
				<dt class="col-5">Tanggal</dt><dd class="col-7"><?= tgl($sale['sale_date'], TRUE) ?></dd>
				<dt class="col-5">Kasir</dt><dd class="col-7"><?= e($sale['cashier']) ?></dd>
				<dt class="col-5">Pelanggan</dt><dd class="col-7"><?= e($sale['customer_name'] ?: '-') ?></dd>
				<dt class="col-5">Metode</dt><dd class="col-7"><?= e($pm[$sale['payment_method']]) ?></dd>
				<dt class="col-5">Dibayar</dt><dd class="col-7"><?= rupiah($sale['paid']) ?></dd>
				<dt class="col-5">Kembalian</dt><dd class="col-7"><?= rupiah($sale['change_amount']) ?></dd>
				<dt class="col-5">Catatan</dt><dd class="col-7"><?= e($sale['note'] ?: '-') ?></dd>
				<?php if ($sale['status'] === 'void'): ?>
					<dt class="col-5 text-danger">Alasan void</dt><dd class="col-7 text-danger"><?= e($sale['void_reason']) ?></dd>
				<?php endif; ?>
			</dl>
		</div></div>
		<a target="_blank" href="<?= site_url('pos/receipt/' . $sale['id']) ?>" class="btn btn-outline-secondary w-100 mb-2"><i class="bi bi-printer"></i> Cetak Ulang Struk</a>
		<?php if ($can && $sale['status'] !== 'void'): ?>
			<?= form_open('sales/void_sale/' . $sale['id'], array('data-confirm' => 'Batalkan transaksi ini? Stok akan dikembalikan & kas dikurangi.')) ?>
				<input name="reason" class="form-control mb-2" placeholder="Alasan pembatalan" required>
				<button class="btn btn-outline-danger w-100"><i class="bi bi-x-octagon"></i> Batalkan (Void)</button>
			</form>
		<?php endif; ?>
		<a href="<?= site_url('sales') ?>" class="btn btn-light w-100 mt-2">Kembali</a>
	</div>
</div>
