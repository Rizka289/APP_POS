<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Buku kas (pembukuan uang masuk / keluar) */
class Journal_model extends CI_Model
{
	public function list_entries($store_id, $from, $to, $type = '', $category = '')
	{
		$this->db->select('j.*, u.name AS user_name, s.name AS store_name')
			->from('journals j')
			->join('users u', 'u.id = j.user_id')
			->join('stores s', 's.id = j.store_id')
			->where('j.trx_date >=', $from)->where('j.trx_date <=', $to);
		if ($store_id) $this->db->where('j.store_id', (int) $store_id);
		if ($type)     $this->db->where('j.type', $type);
		if ($category) $this->db->where('j.category', $category);
		return $this->db->order_by('j.trx_date ASC, j.id ASC')->get()->result_array();
	}

	/** Saldo kas sebelum tanggal tertentu */
	public function opening_balance($store_id, $before_date)
	{
		$this->db->select("COALESCE(SUM(CASE WHEN type='in' THEN amount ELSE -amount END),0) AS bal", FALSE)
			->where('trx_date <', $before_date);
		if ($store_id) $this->db->where('store_id', (int) $store_id);
		return (float) $this->db->get('journals')->row()->bal;
	}

	public function balance($store_id = 0)
	{
		return $this->opening_balance($store_id, '9999-12-31');
	}

	public function get($id)
	{
		return $this->db->get_where('journals', array('id' => (int) $id))->row_array();
	}

	public function insert($data)
	{
		$this->db->insert('journals', $data);
		return $this->db->insert_id();
	}

	public function update($id, $data)
	{
		return $this->db->where('id', (int) $id)->update('journals', $data);
	}

	public function delete($id)
	{
		return $this->db->delete('journals', array('id' => (int) $id));
	}

	public function categories_used($store_id = 0)
	{
		$this->db->distinct()->select('category');
		if ($store_id) $this->db->where('store_id', (int) $store_id);
		return array_column($this->db->order_by('category')->get('journals')->result_array(), 'category');
	}
}
