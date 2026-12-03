<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Pembelian / stok masuk dari supplier */
class Purchase_model extends CI_Model
{
	public function create($store_id, $user_id, $header, $items, $update_cost = TRUE)
	{
		$store_id = (int) $store_id;
		$lines = array();
		$total = 0;
		foreach ($items as $it) {
			$pid  = (int) $it['product_id'];
			$qty  = (int) $it['qty'];
			$cost = (float) $it['cost_price'];
			if ($pid <= 0 || $qty <= 0 || $cost < 0) continue;
			$p = $this->db->get_where('products', array('id' => $pid, 'store_id' => $store_id))->row_array();
			if ( ! $p) continue;
			$lines[] = array('product_id' => $pid, 'qty' => $qty, 'cost_price' => $cost, 'subtotal' => $qty * $cost);
			$total += $qty * $cost;
		}
		if (empty($lines)) return FALSE;

		$this->db->trans_start();
		$this->db->insert('purchases', array(
			'store_id'      => $store_id,
			'user_id'       => (int) $user_id,
			'ref_no'        => 'TMP-' . uniqid('', TRUE),
			'supplier'      => $header['supplier'],
			'purchase_date' => $header['purchase_date'],
			'total'         => $total,
			'note'          => $header['note'],
		));
		$pid_header = $this->db->insert_id();
		$ref = 'PB-' . date('Ymd', strtotime($header['purchase_date'])) . '-' . str_pad($pid_header, 5, '0', STR_PAD_LEFT);
		$this->db->where('id', $pid_header)->update('purchases', array('ref_no' => $ref));

		foreach ($lines as $l) {
			$l['purchase_id'] = $pid_header;
			$this->db->insert('purchase_items', $l);
			$this->db->set('stock', 'stock + ' . (int) $l['qty'], FALSE);
			if ($update_cost) $this->db->set('cost_price', $l['cost_price']);
			$this->db->where('id', $l['product_id'])->update('products');
		}

		if ($header['paid_from_cash']) {
			$this->db->insert('journals', array(
				'store_id'    => $store_id,
				'user_id'     => (int) $user_id,
				'trx_date'    => $header['purchase_date'],
				'type'        => 'out',
				'category'    => 'Pembelian Stok',
				'description' => 'Pembelian ' . $ref . ($header['supplier'] ? ' - ' . $header['supplier'] : ''),
				'amount'      => $total,
				'ref_type'    => 'purchase',
				'ref_id'      => $pid_header,
			));
		}
		$this->db->trans_complete();
		return $this->db->trans_status() ? $pid_header : FALSE;
	}

	public function list_purchases($store_id, $from, $to)
	{
		$this->db->select('p.*, u.name AS user_name, s.name AS store_name')
			->from('purchases p')
			->join('users u', 'u.id = p.user_id')
			->join('stores s', 's.id = p.store_id')
			->where('p.purchase_date >=', $from)->where('p.purchase_date <=', $to);
		if ($store_id) $this->db->where('p.store_id', (int) $store_id);
		return $this->db->order_by('p.purchase_date DESC, p.id DESC')->get()->result_array();
	}

	public function get($id)
	{
		$row = $this->db->select('p.*, u.name AS user_name, s.name AS store_name')
			->from('purchases p')->join('users u', 'u.id = p.user_id')->join('stores s', 's.id = p.store_id')
			->where('p.id', (int) $id)->get()->row_array();
		if ($row) {
			$row['items'] = $this->db->select('pi.*, pr.name, pr.unit')
				->from('purchase_items pi')->join('products pr', 'pr.id = pi.product_id')
				->where('pi.purchase_id', $row['id'])->get()->result_array();
		}
		return $row;
	}
}
