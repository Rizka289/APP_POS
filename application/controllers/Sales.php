<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Riwayat transaksi penjualan */
class Sales extends MY_Controller
{
	public function __construct()
	{
		parent::__construct();
		$this->load->model(array('Sale_model', 'User_model'));
	}

	public function index()
	{
		list($from, $to) = $this->date_range();
		$status = in_array($this->input->get('status'), array('paid', 'unpaid', 'void'), TRUE) ? $this->input->get('status') : '';
		$q = trim((string) $this->input->get('q', TRUE));
		// kasir hanya melihat transaksinya sendiri
		$uid = $this->user['role'] === 'kasir' ? $this->user['id'] : (int) $this->input->get('user_id');

		$sales = $this->Sale_model->list_sales($this->store_id, $from, $to, $status, $uid, $q);
		$total = 0;
		foreach ($sales as $s) if ($s['status'] === 'paid') $total += $s['total'];

		$this->render('sales/index', array(
			'title' => 'Riwayat Penjualan',
			'sales' => $sales, 'total' => $total,
			'from' => $from, 'to' => $to, 'status' => $status, 'q' => $q, 'uid' => $uid,
			'cashiers' => $this->user['role'] === 'kasir' ? array() : $this->User_model->list_users($this->store_id),
		));
	}

	public function detail($id)
	{
		$sale = $this->Sale_model->get($id);
		if ( ! $sale) show_404();
		$this->assert_store($sale['store_id']);
		if ($this->user['role'] === 'kasir' && (int) $sale['user_id'] !== $this->user['id']) show_error('Akses ditolak', 403);
		$this->render('sales/detail', array('title' => 'Detail ' . $sale['invoice_no'], 'sale' => $sale));
	}

	public function void_sale($id)
	{
		$this->require_role(array('superadmin', 'admin'));
		if ($this->input->method() !== 'post') show_404();
		$sale = $this->Sale_model->get($id);
		if ( ! $sale) show_404();
		$this->assert_store($sale['store_id']);
		$reason = trim((string) $this->input->post('reason', TRUE));
		if ($reason === '') {
			$this->session->set_flashdata('error', 'Alasan pembatalan wajib diisi.');
		} elseif ($this->Sale_model->void_sale($id, $this->user['id'], $reason)) {
			$this->session->set_flashdata('success', 'Transaksi dibatalkan, stok dikembalikan.');
		} else {
			$this->session->set_flashdata('error', 'Transaksi gagal dibatalkan.');
		}
		redirect('sales/detail/' . (int) $id);
	}
}
