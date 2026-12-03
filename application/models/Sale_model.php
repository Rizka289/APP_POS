<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Sale_model extends CI_Model
{
	/**
	 * Simpan transaksi kasir.
	 * Harga diambil dari database (bukan dari browser) agar tidak bisa dimanipulasi.
	 *
	 * @param int   $store_id
	 * @param int   $user_id
	 * @param array $items   [[product_id, qty], ...]
	 * @param array $pay     discount, tax_percent, paid, payment_method, customer_name, note
	 * @return array ['ok'=>bool, 'message'=>string, 'sale_id'=>int]
	 */
	public function checkout($store_id, $user_id, $items, $pay)
	{
		$store_id = (int) $store_id;
		if (empty($items)) return array('ok' => FALSE, 'message' => 'Keranjang masih kosong.');

		// gabungkan item dengan produk yang sama
		$qtys = array();
		foreach ($items as $it) {
			$pid = (int) (isset($it['product_id']) ? $it['product_id'] : 0);
			$qty = (int) (isset($it['qty']) ? $it['qty'] : 0);
			if ($pid <= 0 || $qty <= 0) continue;
			$qtys[$pid] = (isset($qtys[$pid]) ? $qtys[$pid] : 0) + $qty;
		}
		if (empty($qtys)) return array('ok' => FALSE, 'message' => 'Item tidak valid.');

		$products = $this->db->where('store_id', $store_id)->where('is_active', 1)
			->where_in('id', array_keys($qtys))->get('products')->result_array();
		$map = array();
		foreach ($products as $p) $map[$p['id']] = $p;

		$lines = array();
		$subtotal = 0;
		foreach ($qtys as $pid => $qty) {
			if ( ! isset($map[$pid])) return array('ok' => FALSE, 'message' => 'Produk tidak ditemukan di toko ini.');
			$p = $map[$pid];
			if ($p['stock'] < $qty) {
				return array('ok' => FALSE, 'message' => 'Stok "' . $p['name'] . '" tidak cukup (sisa ' . $p['stock'] . ').');
			}
			$line_total = $qty * (float) $p['sell_price'];
			$subtotal  += $line_total;
			$lines[] = array(
				'product_id'   => $pid,
				'product_name' => $p['name'],
				'qty'          => $qty,
				'cost_price'   => $p['cost_price'],
				'price'        => $p['sell_price'],
				'subtotal'     => $line_total,
			);
		}

		$discount = max(0, (float) $pay['discount']);
		if ($discount > $subtotal) $discount = $subtotal;
		$tax_pct  = max(0, min(100, (float) $pay['tax_percent']));
		$tax      = round(($subtotal - $discount) * $tax_pct / 100);
		$total    = $subtotal - $discount + $tax;
		$paid     = (float) $pay['paid'];
		$method   = array_key_exists($pay['payment_method'], payment_methods()) ? $pay['payment_method'] : 'cash';
		$store    = $this->db->get_where('stores', array('id' => $store_id))->row_array();
		$antrian  = $this->queue_ready() && ! empty($store['pakai_antrian']);
		$later    = ! empty($pay['pay_later']);

		if ($later && ! $antrian) return array('ok' => FALSE, 'message' => 'Bayar nanti hanya untuk toko yang memakai antrian.');
		if ($antrian && trim($pay['customer_name']) === '') {
			return array('ok' => FALSE, 'message' => 'Isi nama pemesan (atas nama) terlebih dahulu.');
		}
		if ($later) {
			$paid = 0;
		} else {
			if ($method !== 'cash') $paid = $total;  // non-tunai dianggap pas
			if ($paid < $total) return array('ok' => FALSE, 'message' => 'Jumlah bayar kurang dari total.');
		}

		$now = date('Y-m-d H:i:s');
		$this->db->trans_begin();

		$extra = array();
		if ($antrian) {
			// nomor antrian harian per toko (dikunci supaya 2 kasir tidak dapat nomor sama)
			$q = $this->db->query('SELECT COALESCE(MAX(queue_no),0) + 1 AS n FROM sales WHERE store_id = ? AND queue_date = ? FOR UPDATE',
				array($store_id, date('Y-m-d')))->row();
			$extra = array('queue_date' => date('Y-m-d'), 'queue_no' => (int) $q->n, 'order_status' => 'menunggu');
		}
		if ($this->queue_ready()) $extra['paid_at'] = $later ? NULL : $now;
		if ($later) $extra['status'] = 'unpaid';

		$this->db->insert('sales', array(
			'store_id'       => $store_id,
			'user_id'        => (int) $user_id,
			'invoice_no'     => 'TMP-' . uniqid('', TRUE),
			'sale_date'      => $now,
			'subtotal'       => $subtotal,
			'discount'       => $discount,
			'tax'            => $tax,
			'total'          => $total,
			'paid'           => $paid,
			'change_amount'  => $later ? 0 : $paid - $total,
			'payment_method' => $method,
			'customer_name'  => $pay['customer_name'] !== '' ? $pay['customer_name'] : NULL,
			'note'           => $pay['note'] !== '' ? $pay['note'] : NULL,
		) + $extra);
		$sale_id = $this->db->insert_id();

		$invoice = 'INV-' . $store['code'] . '-' . date('Ymd') . '-' . str_pad($sale_id, 6, '0', STR_PAD_LEFT);
		$this->db->where('id', $sale_id)->update('sales', array('invoice_no' => $invoice));

		foreach ($lines as $l) {
			$l['sale_id'] = $sale_id;
			$this->db->insert('sale_items', $l);
			// kurangi stok secara atomik, gagal bila stok sudah keburu habis
			$this->db->query(
				'UPDATE products SET stock = stock - ? WHERE id = ? AND store_id = ? AND stock >= ?',
				array($l['qty'], $l['product_id'], $store_id, $l['qty'])
			);
			if ($this->db->affected_rows() !== 1) {
				$this->db->trans_rollback();
				return array('ok' => FALSE, 'message' => 'Stok "' . $l['product_name'] . '" baru saja berubah, coba lagi.');
			}
		}

		// otomatis tercatat di buku kas (bayar nanti -> dicatat saat dilunasi)
		if ( ! $later) $this->journal_sale($store_id, $user_id, $sale_id, $invoice, $method, $total);

		if ($this->db->trans_status() === FALSE) {
			$this->db->trans_rollback();
			return array('ok' => FALSE, 'message' => 'Gagal menyimpan transaksi.');
		}
		$this->db->trans_commit();
		return array('ok' => TRUE, 'message' => 'Transaksi berhasil.', 'sale_id' => $sale_id, 'invoice_no' => $invoice,
			'queue_no' => isset($extra['queue_no']) ? $extra['queue_no'] : NULL, 'unpaid' => $later);
	}

	private function journal_sale($store_id, $user_id, $sale_id, $invoice, $method, $total)
	{
		$this->db->insert('journals', array(
			'store_id'    => (int) $store_id,
			'user_id'     => (int) $user_id,
			'trx_date'    => date('Y-m-d'),
			'type'        => 'in',
			'category'    => 'Penjualan',
			'description' => 'Penjualan ' . $invoice . ' (' . payment_methods()[$method] . ')',
			'amount'      => $total,
			'ref_type'    => 'sale',
			'ref_id'      => (int) $sale_id,
		));
	}

	// ================= ANTRIAN =================

	private $qready = NULL;

	/** Kolom antrian sudah ada? (database/update_antrian.sql) */
	public function queue_ready()
	{
		if ($this->qready === NULL) {
			$this->qready = $this->db->field_exists('queue_no', 'sales') && $this->db->field_exists('pakai_antrian', 'stores');
		}
		return $this->qready;
	}

	/** Pesanan antrian hari ini (aktif + 15 terakhir yang selesai), lengkap dengan item */
	public function queue_list($store_id, $date)
	{
		$base = function () use ($store_id, $date) {
			return $this->db->select('id, invoice_no, queue_no, order_status, status, total, customer_name, note, sale_date, ready_at, done_at')
				->from('sales')->where('store_id', (int) $store_id)->where('queue_date', $date)->where('status !=', 'void');
		};
		$active = $base()->where('order_status !=', 'selesai')->order_by('queue_no', 'ASC')->get()->result_array();
		$done   = $base()->where('order_status', 'selesai')->order_by('done_at', 'DESC')->limit(15)->get()->result_array();
		$rows = array_merge($active, $done);
		if ($rows) {
			$items = $this->db->select('sale_id, product_name, qty')->where_in('sale_id', array_column($rows, 'id'))
				->order_by('id')->get('sale_items')->result_array();
			$map = array();
			foreach ($items as $it) $map[$it['sale_id']][] = $it;
			foreach ($rows as &$r) $r['items'] = isset($map[$r['id']]) ? $map[$r['id']] : array();
		}
		return $rows;
	}

	/** Ubah status pesanan: menunggu -> dimasak -> siap -> selesai (boleh lompat maju / mundur 1 langkah) */
	public function set_order_status($id, $to)
	{
		$valid = array('menunggu', 'dimasak', 'siap', 'selesai');
		if ( ! in_array($to, $valid, TRUE)) return array(FALSE, 'Status tidak dikenal.');
		$s = $this->db->get_where('sales', array('id' => (int) $id))->row_array();
		if ( ! $s || ! $s['order_status']) return array(FALSE, 'Pesanan tidak ditemukan.');
		if ($s['status'] === 'void') return array(FALSE, 'Pesanan sudah dibatalkan.');
		if ($to === 'selesai' && $s['status'] === 'unpaid') {
			return array(FALSE, 'Antrian ' . $s['queue_no'] . ' belum dibayar. Lunasi dulu sebelum diserahkan.');
		}
		$set = array('order_status' => $to);
		if ($to === 'siap' && ! $s['ready_at'])  $set['ready_at'] = date('Y-m-d H:i:s');
		if ($to === 'selesai') {
			$set['done_at'] = date('Y-m-d H:i:s');
			if ( ! $s['ready_at']) $set['ready_at'] = $set['done_at'];
		}
		if (in_array($to, array('menunggu', 'dimasak'), TRUE)) $set['ready_at'] = NULL;
		$this->db->where('id', $s['id'])->update('sales', $set);
		return array(TRUE, 'Antrian ' . $s['queue_no'] . ' -> ' . $to);
	}

	/** Lunasi pesanan "bayar nanti" */
	public function pay_order($id, $user_id, $method, $paid)
	{
		$method = array_key_exists($method, payment_methods()) ? $method : 'cash';
		$this->db->trans_begin();
		$s = $this->db->query('SELECT * FROM sales WHERE id = ? FOR UPDATE', array((int) $id))->row_array();
		if ( ! $s || $s['status'] !== 'unpaid') {
			$this->db->trans_rollback();
			return array(FALSE, 'Pesanan ini sudah lunas atau dibatalkan.');
		}
		$total = (float) $s['total'];
		$paid  = $method === 'cash' ? (float) $paid : $total;
		if ($paid < $total) {
			$this->db->trans_rollback();
			return array(FALSE, 'Jumlah bayar kurang dari total ' . rupiah($total) . '.');
		}
		$this->db->where('id', $s['id'])->update('sales', array(
			'status' => 'paid', 'paid' => $paid, 'change_amount' => $paid - $total,
			'payment_method' => $method, 'paid_at' => date('Y-m-d H:i:s'),
		));
		$this->journal_sale($s['store_id'], $user_id, $s['id'], $s['invoice_no'], $method, $total);
		if ($this->db->trans_status() === FALSE) {
			$this->db->trans_rollback();
			return array(FALSE, 'Gagal menyimpan pembayaran.');
		}
		$this->db->trans_commit();
		return array(TRUE, 'Antrian ' . $s['queue_no'] . ' lunas. Kembalian ' . rupiah($paid - $total) . '.', $paid - $total);
	}

	public function list_sales($store_id, $from, $to, $status = '', $user_id = 0, $q = '')
	{
		$this->db->select('sa.*, u.name AS cashier, st.name AS store_name')
			->from('sales sa')
			->join('users u', 'u.id = sa.user_id')
			->join('stores st', 'st.id = sa.store_id')
			->where('DATE(sa.sale_date) >=', $from)
			->where('DATE(sa.sale_date) <=', $to);
		if ($store_id) $this->db->where('sa.store_id', (int) $store_id);
		if ($status)   $this->db->where('sa.status', $status);
		if ($user_id)  $this->db->where('sa.user_id', (int) $user_id);
		if ($q !== '') $this->db->group_start()->like('sa.invoice_no', $q)->or_like('sa.customer_name', $q)->group_end();
		return $this->db->order_by('sa.sale_date', 'DESC')->get()->result_array();
	}

	public function get($id)
	{
		$sale = $this->db->select('sa.*, u.name AS cashier, st.name AS store_name, st.address AS store_address,
				st.phone AS store_phone, st.receipt_footer, st.code AS store_code')
			->from('sales sa')
			->join('users u', 'u.id = sa.user_id')
			->join('stores st', 'st.id = sa.store_id')
			->where('sa.id', (int) $id)->get()->row_array();
		if ($sale) {
			$sale['items'] = $this->db->get_where('sale_items', array('sale_id' => $sale['id']))->result_array();
		}
		return $sale;
	}

	/** Batalkan transaksi: kembalikan stok & catat jurnal pembalik */
	public function void_sale($id, $user_id, $reason)
	{
		$sale = $this->get($id);
		if ( ! $sale || $sale['status'] === 'void') return FALSE;

		$this->db->trans_start();
		foreach ($sale['items'] as $it) {
			$this->db->set('stock', 'stock + ' . (int) $it['qty'], FALSE)
				->where('id', (int) $it['product_id'])->update('products');
		}
		$this->db->where('id', $sale['id'])->update('sales', array('status' => 'void', 'void_reason' => $reason));
		if ($sale['status'] === 'paid') $this->db->insert('journals', array(
			'store_id'    => $sale['store_id'],
			'user_id'     => (int) $user_id,
			'trx_date'    => date('Y-m-d'),
			'type'        => 'out',
			'category'    => 'Pembatalan Penjualan',
			'description' => 'Void ' . $sale['invoice_no'] . ': ' . $reason,
			'amount'      => $sale['total'],
			'ref_type'    => 'void',
			'ref_id'      => $sale['id'],
		));
		$this->db->trans_complete();
		return $this->db->trans_status();
	}
}
