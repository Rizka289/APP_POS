<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Store_model extends CI_Model
{
	private $cache = array();

	public function all($active_only = FALSE)
	{
		if ($active_only) $this->db->where('is_active', 1);
		return $this->db->order_by('name')->get('stores')->result_array();
	}

	public function get($id)
	{
		return $this->db->get_where('stores', array('id' => (int) $id))->row_array();
	}

	public function name($id)
	{
		if ( ! isset($this->cache[$id])) {
			$row = $this->get($id);
			$this->cache[$id] = $row ? $row['name'] : '-';
		}
		return $this->cache[$id];
	}

	public function save($data, $id = NULL)
	{
		if ($id) {
			$this->db->where('id', (int) $id)->update('stores', $data);
			return (int) $id;
		}
		$this->db->insert('stores', $data);
		return $this->db->insert_id();
	}

	/** Toko hanya bisa dihapus jika belum memiliki transaksi / user */
	public function can_delete($id)
	{
		$id = (int) $id;
		return $this->db->where('store_id', $id)->count_all_results('sales') == 0
			&& $this->db->where('store_id', $id)->count_all_results('users') == 0
			&& $this->db->where('store_id', $id)->count_all_results('journals') == 0;
	}

	public function delete($id)
	{
		return $this->db->delete('stores', array('id' => (int) $id));
	}
}
