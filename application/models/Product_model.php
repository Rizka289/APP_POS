<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Product_model extends CI_Model
{
	public function list_products($store_id = 0, $q = '', $category_id = 0, $low_only = FALSE)
	{
		$this->db->select('p.*, c.name AS category_name, s.name AS store_name')
			->from('products p')
			->join('categories c', 'c.id = p.category_id', 'left')
			->join('stores s', 's.id = p.store_id');
		if ($store_id)    $this->db->where('p.store_id', (int) $store_id);
		if ($category_id) $this->db->where('p.category_id', (int) $category_id);
		if ($low_only)    $this->db->where('p.stock <= p.min_stock', NULL, FALSE);
		if ($q !== '') {
			$this->db->group_start()->like('p.name', $q)->or_like('p.barcode', $q)->group_end();
		}
		return $this->db->order_by('s.name, p.name')->get()->result_array();
	}

	public function get($id)
	{
		return $this->db->get_where('products', array('id' => (int) $id))->row_array();
	}

	/** Pencarian cepat untuk halaman kasir (hanya produk aktif milik toko) */
	public function search_pos($store_id, $q, $limit = 20)
	{
		$this->db->select('id, barcode, name, unit, sell_price, stock')
			->from('products')
			->where('store_id', (int) $store_id)
			->where('is_active', 1);
		if ($q !== '') {
			$this->db->group_start()->like('name', $q)->or_where('barcode', $q)->group_end();
		}
		return $this->db->order_by('name')->limit($limit)->get()->result_array();
	}

	public function by_barcode($store_id, $barcode)
	{
		return $this->db->get_where('products', array(
			'store_id' => (int) $store_id, 'barcode' => $barcode, 'is_active' => 1
		))->row_array();
	}

	public function barcode_taken($store_id, $barcode, $except_id = 0)
	{
		if ($barcode === '' || $barcode === NULL) return FALSE;
		$this->db->where('store_id', (int) $store_id)->where('barcode', $barcode);
		if ($except_id) $this->db->where('id !=', (int) $except_id);
		return $this->db->count_all_results('products') > 0;
	}

	public function save($data, $id = NULL)
	{
		if (isset($data['barcode']) && $data['barcode'] === '') $data['barcode'] = NULL;
		if ($id) {
			$this->db->where('id', (int) $id)->update('products', $data);
			return (int) $id;
		}
		$this->db->insert('products', $data);
		return $this->db->insert_id();
	}

	public function used_in_transactions($id)
	{
		return $this->db->where('product_id', (int) $id)->count_all_results('sale_items') > 0
			|| $this->db->where('product_id', (int) $id)->count_all_results('purchase_items') > 0;
	}

	public function delete($id)
	{
		return $this->db->delete('products', array('id' => (int) $id));
	}

	public function low_stock($store_id = 0, $limit = 10)
	{
		$this->db->select('p.name, p.stock, p.min_stock, p.unit, s.name AS store_name')
			->from('products p')->join('stores s', 's.id = p.store_id')
			->where('p.is_active', 1)
			->where('p.stock <= p.min_stock', NULL, FALSE);
		if ($store_id) $this->db->where('p.store_id', (int) $store_id);
		return $this->db->order_by('p.stock')->limit($limit)->get()->result_array();
	}

	/** Nilai persediaan (stok x harga modal) */
	public function stock_value($store_id = 0)
	{
		$this->db->select('COALESCE(SUM(stock * cost_price),0) AS total', FALSE)->where('stock >', 0);
		if ($store_id) $this->db->where('store_id', (int) $store_id);
		return (float) $this->db->get('products')->row()->total;
	}
}
