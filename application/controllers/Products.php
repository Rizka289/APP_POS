<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Products extends MY_Controller
{
	public function __construct()
	{
		parent::__construct();
		$this->load->model(array('Product_model', 'Category_model'));
	}

	public function index()
	{
		$q   = trim((string) $this->input->get('q', TRUE));
		$cat = (int) $this->input->get('category');
		$low = (bool) $this->input->get('low');
		$this->render('products/index', array(
			'title'      => 'Produk & Stok',
			'products'   => $this->Product_model->list_products($this->store_id, $q, $cat, $low),
			'categories' => $this->Category_model->list_by_store($this->store_id),
			'stock_value'=> $this->Product_model->stock_value($this->store_id),
			'q' => $q, 'cat' => $cat, 'low' => $low,
		));
	}

	public function form($id = NULL)
	{
		$this->require_role(array('superadmin', 'admin'));
		$row = $id ? $this->Product_model->get($id) : NULL;
		if ($id && ! $row) show_404();
		if ($row) {
			$this->assert_store($row['store_id']);
			$sid = (int) $row['store_id'];
		} else {
			$sid = $this->require_store();
		}

		if ($this->input->method() === 'post') {
			$this->form_validation->set_rules('name', 'Nama Produk', 'required|trim|max_length[150]');
			$this->form_validation->set_rules('barcode', 'Barcode', 'trim|max_length[50]');
			$this->form_validation->set_rules('unit', 'Satuan', 'required|trim|max_length[20]');
			$this->form_validation->set_rules('cost_price', 'Harga Modal', 'required|numeric|greater_than_equal_to[0]');
			$this->form_validation->set_rules('sell_price', 'Harga Jual', 'required|numeric|greater_than_equal_to[0]');
			$this->form_validation->set_rules('min_stock', 'Stok Minimum', 'integer');
			if ( ! $id) $this->form_validation->set_rules('stock', 'Stok Awal', 'integer|greater_than_equal_to[0]');

			if ($this->form_validation->run()) {
				$barcode = $this->input->post('barcode', TRUE);
				$cat = (int) $this->input->post('category_id');
				if ($cat) {
					$c = $this->Category_model->get($cat);
					if ( ! $c || (int) $c['store_id'] !== $sid) $cat = 0;
				}
				if ($this->Product_model->barcode_taken($sid, $barcode, $id)) {
					$this->session->set_flashdata('error', 'Barcode sudah dipakai produk lain di toko ini.');
					redirect(current_url());
				}
				$data = array(
					'category_id' => $cat ?: NULL,
					'barcode'     => $barcode,
					'name'        => $this->input->post('name', TRUE),
					'unit'        => $this->input->post('unit', TRUE),
					'cost_price'  => $this->input->post('cost_price'),
					'sell_price'  => $this->input->post('sell_price'),
					'min_stock'   => (int) $this->input->post('min_stock'),
					'is_active'   => $this->input->post('is_active') ? 1 : 0,
				);
				if ( ! $id) {
					$data['store_id'] = $sid;
					$data['stock'] = (int) $this->input->post('stock');
				}
				$this->Product_model->save($data, $id);
				$this->session->set_flashdata('success', 'Produk disimpan.');
				redirect('products');
			}
		}

		$this->render('products/form', array(
			'title'      => $id ? 'Edit Produk' : 'Tambah Produk',
			'row'        => $row,
			'categories' => $this->Category_model->list_by_store($sid),
			'store_name' => $this->Store_model->name($sid),
		));
	}

	/** Stok opname: set stok fisik */
	public function adjust($id)
	{
		$this->require_role(array('superadmin', 'admin'));
		if ($this->input->method() !== 'post') show_404();
		$row = $this->Product_model->get($id);
		if ( ! $row) show_404();
		$this->assert_store($row['store_id']);
		$new = (int) $this->input->post('stock');
		if ($new < 0) $new = 0;
		$this->Product_model->save(array('stock' => $new), $id);
		$this->session->set_flashdata('success', 'Stok "' . $row['name'] . '" diubah dari ' . $row['stock'] . ' menjadi ' . $new . '.');
		redirect($this->input->server('HTTP_REFERER') ?: 'products');
	}

	public function delete($id)
	{
		$this->require_role(array('superadmin', 'admin'));
		if ($this->input->method() !== 'post') show_404();
		$row = $this->Product_model->get($id);
		if ( ! $row) show_404();
		$this->assert_store($row['store_id']);
		if ($this->Product_model->used_in_transactions($id)) {
			$this->Product_model->save(array('is_active' => 0), $id);
			$this->session->set_flashdata('warning', 'Produk sudah pernah ditransaksikan, jadi dinonaktifkan (tidak dihapus).');
		} else {
			$this->Product_model->delete($id);
			$this->session->set_flashdata('success', 'Produk dihapus.');
		}
		redirect('products');
	}
}
