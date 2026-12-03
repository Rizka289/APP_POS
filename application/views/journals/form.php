<?php defined('BASEPATH') OR exit('No direct script access allowed');
$cur_type = set_value('type', $type);
$cur_cat  = set_value('category', $row ? $row['category'] : '');
?>
<div class="card" style="max-width:600px">
	<div class="card-header bg-white small">Toko: <b><?= e($row ? $this->Store_model->name($row['store_id']) : $scope_name) ?></b></div>
	<div class="card-body">
		<?= form_open(current_url()) ?>
			<div class="row g-3">
				<div class="col-6"><label class="form-label">Tanggal *</label>
					<input type="date" name="trx_date" class="form-control" value="<?= e(set_value('trx_date', $row ? $row['trx_date'] : date('Y-m-d'))) ?>" required></div>
				<div class="col-6"><label class="form-label">Jenis *</label>
					<select name="type" id="type" class="form-select">
						<option value="in" <?= $cur_type === 'in' ? 'selected' : '' ?>>Pemasukan (uang masuk)</option>
						<option value="out" <?= $cur_type === 'out' ? 'selected' : '' ?>>Pengeluaran (uang keluar)</option>
					</select></div>
				<div class="col-6"><label class="form-label">Kategori *</label>
					<input name="category" id="category" list="catlist" class="form-control" value="<?= e($cur_cat) ?>" required>
					<datalist id="catlist"></datalist></div>
				<div class="col-6"><label class="form-label">Nominal (Rp) *</label>
					<input type="number" step="any" min="1" name="amount" class="form-control" value="<?= e(set_value('amount', $row ? (float) $row['amount'] : '')) ?>" required></div>
				<div class="col-12"><label class="form-label">Keterangan</label>
					<input name="description" class="form-control" value="<?= e(set_value('description', $row ? $row['description'] : '')) ?>"></div>
			</div>
			<hr>
			<button class="btn btn-primary"><i class="bi bi-save"></i> Simpan</button>
			<a href="<?= site_url('journals') ?>" class="btn btn-light">Batal</a>
		</form>
	</div>
</div>
<?php ob_start(); ?>
<script>
(function () {
	var cats = <?= json_encode(journal_categories()) ?>;
	var type = document.getElementById('type'), dl = document.getElementById('catlist');
	function fill() { dl.innerHTML = cats[type.value].map(function (c) { return '<option value="' + c + '">'; }).join(''); }
	type.addEventListener('change', fill); fill();
})();
</script>
<?php $this->load->vars(array('scripts' => ob_get_clean())); ?>
