<?php defined('BASEPATH') OR exit('No direct script access allowed');
$v = function ($k, $def = '') use ($row) {
	$val = $row ? $row[$k] : $def;
	if (is_numeric($val) && $k !== 'trx_date') $val = (float) $val;
	return e(set_value($k, $val));
}; ?>
<div class="card" style="max-width:680px">
	<div class="card-body">
		<?= form_open(current_url()) ?>
			<div class="row g-3">
				<div class="col-md-4"><label class="form-label">Tanggal *</label>
					<input type="date" name="trx_date" class="form-control" value="<?= $v('trx_date', date('Y-m-d')) ?>" required></div>
				<div class="col-md-8"><label class="form-label">Untuk kelompok usaha *</label>
					<div class="btn-group w-100 flex-wrap" role="group">
						<?php $sel = (int) set_value('group_id', $gid); foreach ($groups as $g): ?>
							<input type="radio" class="btn-check" name="group_id" id="g<?= $g['id'] ?>" value="<?= $g['id'] ?>" <?= $sel === (int) $g['id'] ? 'checked' : '' ?> required>
							<label class="btn btn-outline-primary" for="g<?= $g['id'] ?>"><?= e($g['name']) ?> <small>(<?= (int) $g['total_stores'] ?> toko)</small></label>
						<?php endforeach; ?>
					</div></div>
				<div class="col-12"><label class="form-label">Nama Bahan *</label>
					<input name="name" class="form-control" value="<?= $v('name') ?>" placeholder="mis. Tepung 16 kg, Telur 1 peti, Gas LPG" required autofocus></div>
				<div class="col-md-3"><label class="form-label">Qty</label>
					<input type="number" step="any" min="0" name="qty" id="qty" class="form-control" value="<?= $v('qty') ?>"></div>
				<div class="col-md-4"><label class="form-label">Harga Satuan (Rp)</label>
					<input type="number" step="any" min="0" name="unit_price" id="price" class="form-control" value="<?= $v('unit_price') ?>"></div>
				<div class="col-md-5"><label class="form-label">Total (Rp) *</label>
					<input type="number" step="any" min="0" name="amount" id="amount" class="form-control fw-bold" value="<?= $v('amount') ?>">
					<small class="text-muted">Otomatis dari Qty × Harga, atau ketik langsung.</small></div>
				<div class="col-12"><label class="form-label">Keterangan</label>
					<input name="note" class="form-control" value="<?= $v('note') ?>"></div>
			</div>
			<div class="alert alert-light border small mt-3 mb-0">
				Belanja ini <b>tidak</b> dicatat ke satu toko. Biayanya dibagi otomatis <b>hanya ke toko di kelompok yang dipilih</b>,
				sesuai persentase penjualan masing-masing di bulan tanggal belanja ini.
			</div>
			<hr>
			<button class="btn btn-primary"><i class="bi bi-save"></i> Simpan</button>
			<?php if ( ! $row): ?>
				<button class="btn btn-outline-primary" name="again" value="1"><i class="bi bi-plus-lg"></i> Simpan & Tambah Lagi</button>
			<?php endif; ?>
			<a href="<?= site_url('bahan') ?>" class="btn btn-light">Batal</a>
		</form>
	</div>
</div>
<?php ob_start(); ?>
<script>
(function () {
	var q = document.getElementById('qty'), p = document.getElementById('price'), a = document.getElementById('amount');
	function hit() { var x = parseFloat(q.value), y = parseFloat(p.value); if (x > 0 && y > 0) a.value = Math.round(x * y * 100) / 100; }
	q.addEventListener('input', hit); p.addEventListener('input', hit);
})();
</script>
<?php $this->load->vars(array('scripts' => ob_get_clean())); ?>
