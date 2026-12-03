<?php
defined('BASEPATH') OR exit('No direct script access allowed');

if ( ! function_exists('e')) {
	/** Escape output HTML */
	function e($str)
	{
		return htmlspecialchars((string) $str, ENT_QUOTES, 'UTF-8');
	}
}

if ( ! function_exists('rupiah')) {
	function rupiah($n, $prefix = TRUE)
	{
		$s = number_format((float) $n, 0, ',', '.');
		return $prefix ? 'Rp ' . $s : $s;
	}
}

if ( ! function_exists('tgl')) {
	function tgl($date, $with_time = FALSE)
	{
		if (empty($date)) return '-';
		$ts = strtotime($date);
		return $with_time ? date('d/m/Y H:i', $ts) : date('d/m/Y', $ts);
	}
}

if ( ! function_exists('user')) {
	/** Ambil data user login dari session */
	function user($key = NULL)
	{
		$CI =& get_instance();
		$u = $CI->session->userdata('auth');
		if ($key === NULL) return $u;
		return isset($u[$key]) ? $u[$key] : NULL;
	}
}

if ( ! function_exists('is_role')) {
	/** is_role('admin') atau is_role(array('admin','superadmin')) */
	function is_role($roles)
	{
		$roles = (array) $roles;
		return in_array(user('role'), $roles, TRUE);
	}
}

if ( ! function_exists('role_label')) {
	function role_label($role)
	{
		$map = array(
			'superadmin' => '<span class="badge bg-danger">Super Admin</span>',
			'admin'      => '<span class="badge bg-primary">Admin Toko</span>',
			'kasir'      => '<span class="badge bg-secondary">Kasir</span>',
		);
		return isset($map[$role]) ? $map[$role] : e($role);
	}
}

if ( ! function_exists('flash_messages')) {
	function flash_messages()
	{
		$CI =& get_instance();
		$out = '';
		foreach (array('success' => 'success', 'error' => 'danger', 'warning' => 'warning') as $k => $cls) {
			$msg = $CI->session->flashdata($k);
			if ($msg) {
				$out .= '<div class="alert alert-' . $cls . ' alert-dismissible fade show">' . e($msg)
					. '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
			}
		}
		$errors = validation_errors('<div>', '</div>');
		if ($errors) {
			$out .= '<div class="alert alert-danger">' . $errors . '</div>';
		}
		return $out;
	}
}

if ( ! function_exists('journal_categories')) {
	/** Kategori pembukuan yang bisa diinput manual */
	function journal_categories($type = NULL)
	{
		$cats = array(
			'in'  => array('Modal', 'Pendapatan Lain', 'Piutang Diterima', 'Lain-lain'),
			'out' => array('Biaya Operasional', 'Gaji Karyawan', 'Sewa Tempat', 'Listrik & Air',
			               'Transportasi', 'Perawatan', 'Prive / Tarik Modal', 'Lain-lain'),
		);
		return $type ? $cats[$type] : $cats;
	}
}

if ( ! function_exists('payment_methods')) {
	function payment_methods()
	{
		return array('cash' => 'Tunai', 'transfer' => 'Transfer', 'qris' => 'QRIS', 'debit' => 'Kartu Debit');
	}
}
