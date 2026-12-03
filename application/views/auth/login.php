<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?><!DOCTYPE html>
<html lang="id">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Login - POS Multi Toko</title>
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
	<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
	<style>body{min-height:100vh;background:linear-gradient(135deg,#1e3c72,#2a5298)}</style>
</head>
<body class="d-flex align-items-center justify-content-center">
<div class="card shadow-lg border-0" style="width:100%;max-width:380px">
	<div class="card-body p-4">
		<div class="text-center mb-4">
			<i class="bi bi-shop-window text-primary" style="font-size:3rem"></i>
			<h1 class="h4 fw-bold mb-0">POS Multi Toko</h1>
			<small class="text-muted">Silakan login untuk melanjutkan</small>
		</div>
		<?= flash_messages() ?>
		<?= form_open('login') ?>
			<div class="mb-3">
				<label class="form-label">Username</label>
				<div class="input-group">
					<span class="input-group-text"><i class="bi bi-person"></i></span>
					<input type="text" name="username" class="form-control" value="<?= e(set_value('username')) ?>" required autofocus>
				</div>
			</div>
			<div class="mb-4">
				<label class="form-label">Password</label>
				<div class="input-group">
					<span class="input-group-text"><i class="bi bi-lock"></i></span>
					<input type="password" name="password" class="form-control" required>
				</div>
			</div>
			<button class="btn btn-primary w-100"><i class="bi bi-box-arrow-in-right"></i> Masuk</button>
		</form>
	</div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
