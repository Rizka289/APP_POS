<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Sewa extends MY_Controller
{
	public function __construct()
	{
		parent::__construct();
		$this->require_role(array('superadmin', 'admin'));
		$this->load->model('Hr_model');
		if ( ! $this->Hr_model->is_ready()) {
			show_error('Fitur sewa belum aktif. Jalankan database/update_gaji_sewa.sql di phpMyAdmin terlebih dahulu.', 500, 'Perlu update database');
		}
	}

	private function month()
	{
		$m = (string) $this->input->get('bulan');
		return preg_match('/^\d{4}-\d{2}$/', $m) ? $m . '-01' : date('Y-m-01');
	}

	public function index()
	{
		$month = $this->month();
		$stores = $this->store_id ? array($this->Store_model->get($this->store_id)) : $this->Store_model->all();
		$this->render('sewa/index', array(
			'title'   => 'Sewa Lapak',
			'month'   => $month,
			'status'  => $this->Hr_model->rent_status($this->store_id, $month),
			'stores'  => $stores,
			'history' => $this->Hr_model->rent_history($this->store_id),
		));
	}

	/** Atur nominal & tanggal jatuh tempo sewa per toko */
	public function atur($store_id)
	{
		if ($this->input->method() !== 'post') show_404();
		$store = $this->Store_model->get($store_id);
		if ( ! $store) show_404();
		$this->assert_store($store['id']);
		$day = (int) $this->input->post('rent_due_day');
		$this->Store_model->save(array(
			'rent_amount'  => max(0, (float) $this->input->post('rent_amount')),
			'rent_due_day' => ($day >= 1 && $day <= 31) ? $day : NULL,
			'rent_note'    => $this->input->post('rent_note', TRUE),
		), $store['id']);
		$this->session->set_flashdata('success', 'Pengaturan sewa ' . $store['name'] . ' disimpan.');
		redirect('sewa');
	}

	public function bayar($store_id)
	{
		if ($this->input->method() !== 'post') show_404();
		$store = $this->Store_model->get($store_id);
		if ( ! $store) show_404();
		$this->assert_store($store['id']);
		$period = $this->input->post('period');
		$paid   = $this->input->post('paid_date');
		if ( ! preg_match('/^\d{4}-\d{2}-01$/', (string) $period) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $paid)) {
			$this->session->set_flashdata('error', 'Tanggal tidak valid.');
			redirect('sewa');
		}
		$res = $this->Hr_model->pay_rent($store, $period, array(
			'amount' => $this->input->post('amount'), 'paid_date' => $paid,
			'payment_method' => array_key_exists($this->input->post('payment_method'), payment_methods()) ? $this->input->post('payment_method') : 'cash',
			'note' => trim((string) $this->input->post('note', TRUE)),
		), $this->user['id']);
		$this->session->set_flashdata($res[0] ? 'success' : 'error', $res[1]);
		redirect('sewa?bulan=' . substr($period, 0, 7));
	}

	public function hapus($id)
	{
		if ($this->input->method() !== 'post') show_404();
		$r = $this->Hr_model->rent_payment($id);
		if ( ! $r) show_404();
		$this->assert_store($r['store_id']);
		$this->Hr_model->delete_rent($id);
		$this->session->set_flashdata('success', 'Pembayaran sewa dihapus (Buku Kas ikut terhapus).');
		redirect('sewa');
	}
}
