<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Category_model extends CI_Model
{
	public function list_by_store($store_id = 0)
	{
		$this->db->select('c.*, s.name AS store_name, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id) AS total_products')
			->from('categories c')
			->join('stores s', 's.id = c.store_id');
		if ($store_id) $this->db->where('c.store_id', (int) $store_id);
		return $this->db->order_by('s.name, c.name')->get()->result_array();
	}

	public function get($id)
	{
		return $this->db->get_where('categories', array('id' => (int) $id))->row_array();
	}

	public function save($data, $id = NULL)
	{
		if ($id) {
			$this->db->where('id', (int) $id)->update('categories', $data);
			return (int) $id;
		}
		$this->db->insert('categories', $data);
		return $this->db->insert_id();
	}

	public function delete($id)
	{
		return $this->db->delete('categories', array('id' => (int) $id));
	}
}
