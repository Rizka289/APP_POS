<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Pembelian barang / stok masuk */
class Purchases extends MY_Controller
{
	public function __construct()
	{
		parent::__construct();
		$this->require_role(array('superadmin', 'admin'));
		$this->load->model(array('Purchase_model', 'Product_model'));
	}

	public function index()
	{
		list($from, $to) = $this->date_range();
		$rows = $this->Purchase_model->list_purchases($this->store_id, $from, $to);
		$this->render('purchases/index', array(
			'title' => 'Pembelian / Stok Masuk', 'rows' => $rows,
			'total' => array_sum(array_column($rows, 'total')),
			'from' => $from, 'to' => $to,
		));
	}

	public function create()
	{
		$sid = $this->require_store();
		if ($this->input->method() === 'post') {
			$pids  = (array) $this->input->post('product_id');
			$qtys  = (array) $this->input->post('qty');
			$costs = (array) $this->input->post('cost_price');
			$items = array();
			foreach ($pids as $i => $pid) {
				$items[] = array(
					'product_id' => $pid,
					'qty'        => isset($qtys[$i]) ? $qtys[$i] : 0,
					'cost_price' => isset($costs[$i]) ? $costs[$i] : 0,
				);
			}
			$date = $this->input->post('purchase_date');
			if ( ! preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $date)) $date = date('Y-m-d');

			$id = $this->Purchase_model->create($sid, $this->user['id'], array(
				'supplier'       => $this->input->post('supplier', TRUE),
				'purchase_date'  => $date,
				'note'           => $this->input->post('note', TRUE),
				'paid_from_cash' => (bool) $this->input->post('paid_from_cash'),
			), $items, (bool) $this->input->post('update_cost'));

			if ($id) {
				$this->session->set_flashdata('success', 'Pembelian disimpan & stok bertambah.');
				redirect('purchases/detail/' . $id);
			}
			$this->session->set_flashdata('error', 'Minimal 1 item dengan qty > 0.');
			redirect('purchases/create');
		}

		$this->render('purchases/form', array(
			'title'      => 'Input Pembelian',
			'products'   => $this->Product_model->list_products($sid),
			'store_name' => $this->Store_model->name($sid),
		));
	}

	public function detail($id)
	{
		$row = $this->Purchase_model->get($id);
		if ( ! $row) show_404();
		$this->assert_store($row['store_id']);
		$this->render('purchases/detail', array('title' => 'Pembelian ' . $row['ref_no'], 'row' => $row));
	}
}
