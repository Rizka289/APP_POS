<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class User_model extends CI_Model
{
	public function by_username($username)
	{
		return $this->db->select('u.*, s.name AS store_name, s.is_active AS store_active')
			->from('users u')
			->join('stores s', 's.id = u.store_id', 'left')
			->where('u.username', $username)
			->get()->row_array();
	}

	/** @param int $store_id 0 = semua toko */
	public function list_users($store_id = 0)
	{
		$this->db->select('u.*, s.name AS store_name')
			->from('users u')
			->join('stores s', 's.id = u.store_id', 'left');
		if ($store_id) $this->db->where('u.store_id', (int) $store_id);
		return $this->db->order_by('s.name, u.role, u.name')->get()->result_array();
	}

	public function get($id)
	{
		return $this->db->get_where('users', array('id' => (int) $id))->row_array();
	}

	public function username_taken($username, $except_id = 0)
	{
		$this->db->where('username', $username);
		if ($except_id) $this->db->where('id !=', (int) $except_id);
		return $this->db->count_all_results('users') > 0;
	}

	public function save($data, $id = NULL)
	{
		if ( ! empty($data['password'])) {
			$data['password'] = password_hash($data['password'], PASSWORD_BCRYPT);
		} else {
			unset($data['password']);
		}
		if ($id) {
			$this->db->where('id', (int) $id)->update('users', $data);
			return (int) $id;
		}
		$this->db->insert('users', $data);
		return $this->db->insert_id();
	}

	public function has_transactions($id)
	{
		return $this->db->where('user_id', (int) $id)->count_all_results('sales') > 0
			|| $this->db->where('user_id', (int) $id)->count_all_results('journals') > 0;
	}

	public function delete($id)
	{
		return $this->db->delete('users', array('id' => (int) $id));
	}

	public function touch_login($id)
	{
		$this->db->where('id', (int) $id)->update('users', array('last_login' => date('Y-m-d H:i:s')));
	}
}
