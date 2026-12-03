<?php defined('BASEPATH') OR exit('No direct script access allowed');
$cur_role  = set_value('role', $row ? $row['role'] : 'kasir');
$cur_store = set_value('store_id', $row ? $row['store_id'] : $scope_store);
?>
<div class="card" style="max-width:640px">
	<div class="card-body">
		<?= form_open(current_url()) ?>
			<div class="row g-3">
				<div class="col-12"><label class="form-label">Nama Lengkap *</label>
					<input name="name" class="form-control" value="<?= e(set_value('name', $row ? $row['name'] : '')) ?>" required></div>
				<div class="col-6"><label class="form-label">Username *</label>
					<input name="username" class="form-control" value="<?= e(set_value('username', $row ? $row['username'] : '')) ?>" required></div>
				<div class="col-6"><label class="form-label">Password <?= $row ? '<small class="text-muted">(kosongkan jika tetap)</small>' : '*' ?></label>
					<input type="password" name="password" class="form-control" <?= $row ? '' : 'required' ?> minlength="6"></div>
				<div class="col-6"><label class="form-label">Role *</label>
					<select name="role" id="role" class="form-select">
						<?php foreach ($roles as $r): ?>
							<option value="<?= $r ?>" <?= $cur_role === $r ? 'selected' : '' ?>><?= ucfirst($r === 'admin' ? 'Admin Toko' : $r) ?></option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="col-6" id="storeBox">
					<label class="form-label">Toko *</label>
					<?php if (is_role('superadmin')): ?>
						<select name="store_id" class="form-select">
							<option value="">— pilih toko —</option>
							<?php foreach ($stores as $s): ?>
								<option value="<?= $s['id'] ?>" <?= (int) $cur_store === (int) $s['id'] ? 'selected' : '' ?>><?= e($s['name']) ?></option>
							<?php endforeach; ?>
						</select>
					<?php else: ?>
						<input class="form-control" value="<?= e($user['store_name']) ?>" disabled>
					<?php endif; ?>
				</div>
				<div class="col-12 form-check ms-2">
					<input type="checkbox" class="form-check-input" name="is_active" value="1" id="act" <?= ( ! $row || $row['is_active']) ? 'checked' : '' ?>>
					<label class="form-check-label" for="act">User aktif (boleh login)</label>
				</div>
			</div>
			<div class="alert alert-light border small mt-3 mb-0">
				<b>Super Admin</b>: melihat & mengelola semua toko.<br>
				<b>Admin Toko</b>: kelola produk, pembelian, buku kas, laporan & user di tokonya.<br>
				<b>Kasir</b>: hanya transaksi kasir & riwayat penjualannya sendiri.
			</div>
			<hr>
			<button class="btn btn-primary"><i class="bi bi-save"></i> Simpan</button>
			<a href="<?= site_url('users') ?>" class="btn btn-light">Batal</a>
		</form>
	</div>
</div>
<?php ob_start(); ?>
<script>
(function () {
	var role = document.getElementById('role'), box = document.getElementById('storeBox');
	function t() { box.style.display = role.value === 'superadmin' ? 'none' : ''; }
	role.addEventListener('change', t); t();
})();
</script>
<?php $this->load->vars(array('scripts' => ob_get_clean())); ?>
