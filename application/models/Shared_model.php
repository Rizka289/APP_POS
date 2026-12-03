<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Bahan Gabungan
 * ---------------------------------------------------------------
 * Bahan baku dibeli bersama untuk beberapa toko (mis. 3 lapak takoyaki),
 * lalu biayanya DIBAGI ke tiap toko sesuai persentase omzet (penjualan)
 * toko tsb di bulan yang sama:
 *
 *     bagian toko = total bahan bulan itu x (omzet toko / omzet semua toko peserta)
 *
 * Hanya toko dengan stores.ikut_bahan_gabungan = 1 yang ikut menanggung.
 * Bila dalam sebulan belum ada penjualan sama sekali, bahan dibagi rata.
 * Pembagian tidak disimpan, selalu dihitung ulang (sama seperti Excel),
 * jadi kalau ada transaksi telat dicatat / di-void, pembagian ikut menyesuaikan.
 */
class Shared_model extends CI_Model
{
	private $ready = NULL;

	/** Tabel & kolom sudah dibuat? (database/update_bahan_gabungan.sql) */
	public function is_ready()
	{
		if ($this->ready === NULL) {
			$this->ready = $this->db->table_exists('shared_materials')
				&& $this->db->field_exists('ikut_bahan_gabungan', 'stores');
		}
		return $this->ready;
	}

	// ---------------- CRUD ----------------

	public function list_items($from, $to)
	{
		return $this->db->select('m.*, u.name AS user_name')
			->from('shared_materials m')->join('users u', 'u.id = m.user_id', 'left')
			->where('m.trx_date >=', $from)->where('m.trx_date <=', $to)
			->order_by('m.trx_date ASC, m.id ASC')->get()->result_array();
	}

	public function get($id)
	{
		return $this->db->get_where('shared_materials', array('id' => (int) $id))->row_array();
	}

	public function save($data, $id = NULL)
	{
		if ($id) {
			$this->db->where('id', (int) $id)->update('shared_materials', $data);
			return (int) $id;
		}
		$this->db->insert('shared_materials', $data);
		return $this->db->insert_id();
	}

	public function delete($id)
	{
		return $this->db->delete('shared_materials', array('id' => (int) $id));
	}

	public function member_stores()
	{
		if ( ! $this->is_ready()) return array();
		return $this->db->where('ikut_bahan_gabungan', 1)->order_by('name')->get('stores')->result_array();
	}

	// ---------------- PEMBAGIAN ----------------

	/**
	 * Hitung pembagian bahan gabungan untuk rentang tanggal.
	 * Dihitung per bulan (bagian bulan yang masuk rentang), lalu dijumlah.
	 *
	 * @return array [
	 *   'stores' => [store_id => ['id','name','omzet','pct','bahan']],
	 *   'total_bahan' => float, 'total_omzet' => float,
	 *   'months' => [['label','from','to','bahan','omzet', 'alloc'=>[store_id=>bahan]]]
	 * ]
	 */
	private $cache = array();

	public function allocate($from, $to)
	{
		$key = $from . '|' . $to;
		if (isset($this->cache[$key])) return $this->cache[$key];
		$this->cache[$key] = $this->compute($from, $to);
		return $this->cache[$key];
	}

	private function compute($from, $to)
	{
		$out = array('stores' => array(), 'total_bahan' => 0.0, 'total_omzet' => 0.0, 'months' => array());
		$members = $this->member_stores();
		if (empty($members) || $from > $to) return $out;

		$ids = array();
		foreach ($members as $m) {
			$ids[] = (int) $m['id'];
			$out['stores'][$m['id']] = array('id' => (int) $m['id'], 'name' => $m['name'],
				'omzet' => 0.0, 'pct' => 0.0, 'bahan' => 0.0);
		}

		$cursor = date('Y-m-01', strtotime($from));
		while ($cursor <= $to) {
			$seg_from = max($from, $cursor);
			$seg_to   = min($to, date('Y-m-t', strtotime($cursor)));

			$bahan = (float) $this->db->select('COALESCE(SUM(amount),0) AS t', FALSE)
				->where('trx_date >=', $seg_from)->where('trx_date <=', $seg_to)
				->get('shared_materials')->row()->t;

			$omzet = array_fill_keys($ids, 0.0);
			$rows = $this->db->select('store_id, SUM(subtotal - discount) AS t', FALSE)
				->where('status', 'paid')->where_in('store_id', $ids)
				->where('DATE(sale_date) >=', $seg_from)->where('DATE(sale_date) <=', $seg_to)
				->group_by('store_id')->get('sales')->result_array();
			foreach ($rows as $r) $omzet[(int) $r['store_id']] = (float) $r['t'];
			$tot_omzet = array_sum($omzet);

			$alloc = array();
			foreach ($ids as $sid) {
				$share = $tot_omzet > 0 ? $omzet[$sid] / $tot_omzet : 1 / count($ids);
				$alloc[$sid] = $bahan * $share;
				$out['stores'][$sid]['omzet'] += $omzet[$sid];
				$out['stores'][$sid]['bahan'] += $alloc[$sid];
			}
			$out['total_bahan'] += $bahan;
			$out['total_omzet'] += $tot_omzet;
			$out['months'][] = array(
				'label' => $cursor, 'from' => $seg_from, 'to' => $seg_to,
				'bahan' => $bahan, 'omzet' => $tot_omzet, 'omzet_store' => $omzet, 'alloc' => $alloc,
			);
			$cursor = date('Y-m-01', strtotime($cursor . ' +1 month'));
		}

		foreach ($out['stores'] as &$s) {
			$s['pct'] = $out['total_omzet'] > 0 ? $s['omzet'] / $out['total_omzet'] : (1 / count($ids));
		}
		return $out;
	}

	/** Bagian bahan 1 toko (0 = semua toko) dalam rentang tanggal */
	public function share($store_id, $from, $to)
	{
		$a = $this->allocate($from, $to);
		if ( ! $store_id) return array('bahan' => $a['total_bahan'], 'pct' => $a['total_bahan'] > 0 ? 1 : 0);
		if ( ! isset($a['stores'][$store_id])) return array('bahan' => 0.0, 'pct' => 0.0);
		return array('bahan' => $a['stores'][$store_id]['bahan'], 'pct' => $a['stores'][$store_id]['pct']);
	}

	/** Persentase tiap toko untuk 1 bulan penuh: [store_id => 0..1] */
	private function month_share($month_start)
	{
		$a = $this->allocate($month_start, date('Y-m-t', strtotime($month_start)));
		$out = array();
		if (empty($a['months'])) return $out;
		$m = $a['months'][0];
		$n = count($m['omzet_store']);
		foreach ($m['omzet_store'] as $sid => $o) {
			$out[$sid] = $m['omzet'] > 0 ? $o / $m['omzet'] : ($n ? 1 / $n : 0);
		}
		return $out;
	}

	/**
	 * Baris belanja bahan gabungan untuk Buku Kas.
	 * store_id = 0 (Semua Toko): nominal penuh (uang memang keluar dari kas pemilik).
	 * store_id > 0: bagian toko tsb sesuai % omzet bulan belanja.
	 */
	public function cash_rows($store_id, $from, $to)
	{
		if ( ! $this->is_ready()) return array();
		$rows = array();
		foreach ($this->list_items($from, $to) as $it) {
			$amount = (float) $it['amount'];
			$pct = 1.0;
			if ($store_id) {
				$sh = $this->month_share(date('Y-m-01', strtotime($it['trx_date'])));
				$pct = isset($sh[$store_id]) ? $sh[$store_id] : 0.0;
				$amount = $amount * $pct;
			}
			if ($amount <= 0) continue;
			$rows[] = array(
				'id' => 'bg' . $it['id'], 'store_id' => $store_id, 'trx_date' => $it['trx_date'], 'type' => 'out',
				'category' => 'Bahan Gabungan',
				'description' => $it['name'] . ($store_id ? ' (bagian ' . number_format($pct * 100, 1, ',', '.') . '% dari ' . rupiah($it['amount']) . ')' : ''),
				'amount' => $amount, 'ref_type' => 'shared', 'ref_id' => $it['id'],
				'user_name' => $it['user_name'], 'store_name' => $store_id ? '' : 'Gabungan',
			);
		}
		return $rows;
	}

	/** Total bahan gabungan yang dibebankan sebelum tanggal $date (untuk saldo awal Buku Kas) */
	public function cash_before($store_id, $date)
	{
		if ( ! $this->is_ready()) return 0.0;
		$first = $this->db->select('MIN(trx_date) AS d', FALSE)->get('shared_materials')->row()->d;
		if ( ! $first || $first >= $date) return 0.0;
		return array_sum(array_column($this->cash_rows($store_id, $first, date('Y-m-d', strtotime($date . ' -1 day'))), 'amount'));
	}

	/** Total bahan gabungan yang dibebankan s/d hari ini (mengurangi saldo kas di Dashboard) */
	public function cumulative($store_id)
	{
		return $this->cash_before($store_id, '9999-12-31');
	}
}
