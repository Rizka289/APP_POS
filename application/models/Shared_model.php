<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Bahan Gabungan per KELOMPOK USAHA
 * ---------------------------------------------------------------
 * Toko dikelompokkan per jenis usaha (mis. "Takoyaki", "Penyetan") lewat stores.material_group_id.
 * Belanja bahan bersama dicatat untuk SATU kelompok (shared_materials.group_id), lalu dibagi
 * HANYA ke toko di kelompok itu sesuai persentase omzet bulan yang sama:
 *
 *     bagian toko = bahan kelompok bulan itu x (omzet toko / omzet semua toko di kelompok itu)
 *
 * Kelompok dengan 1 toko -> 100% ke toko itu. Bulan tanpa penjualan -> dibagi rata.
 * Toko tanpa kelompok (material_group_id NULL) tidak menanggung bahan gabungan apa pun.
 * Pembagian tidak disimpan, selalu dihitung ulang dari data penjualan.
 */
class Shared_model extends CI_Model
{
	private $ready = NULL;
	private $cache = array();
	private $store_group = NULL;

	/** Tabel kelompok sudah dibuat? (database/update_kelompok_usaha.sql) */
	public function is_ready()
	{
		if ($this->ready === NULL) {
			$this->ready = $this->db->table_exists('shared_materials')
				&& $this->db->table_exists('material_groups')
				&& $this->db->field_exists('group_id', 'shared_materials')
				&& $this->db->field_exists('material_group_id', 'stores');
		}
		return $this->ready;
	}

	// ---------------- KELOMPOK USAHA ----------------

	public function groups()
	{
		if ( ! $this->is_ready()) return array();
		return $this->db->select('g.*, (SELECT COUNT(*) FROM stores s WHERE s.material_group_id = g.id) AS total_stores,
				(SELECT COUNT(*) FROM shared_materials m WHERE m.group_id = g.id) AS total_items', FALSE)
			->from('material_groups g')->order_by('g.name')->get()->result_array();
	}

	public function group($id)
	{
		return $this->db->get_where('material_groups', array('id' => (int) $id))->row_array();
	}

	/** Buat kelompok (atau kembalikan id kelompok yang namanya sama) */
	public function find_or_create_group($name)
	{
		$name = trim($name);
		if ($name === '') return 0;
		$row = $this->db->where('LOWER(name)', strtolower($name))->get('material_groups')->row_array();
		if ($row) return (int) $row['id'];
		$this->db->insert('material_groups', array('name' => $name));
		return (int) $this->db->insert_id();
	}

	public function rename_group($id, $name)
	{
		$name = trim($name);
		if ($name === '') return array(FALSE, 'Nama kelompok wajib diisi.');
		$dup = $this->db->where('LOWER(name)', strtolower($name))->where('id !=', (int) $id)->count_all_results('material_groups');
		if ($dup) return array(FALSE, 'Nama kelompok "' . $name . '" sudah ada.');
		$this->db->where('id', (int) $id)->update('material_groups', array('name' => $name));
		return array(TRUE, 'Nama kelompok disimpan.');
	}

	public function delete_group($id)
	{
		$g = $this->groups();
		foreach ($g as $x) {
			if ((int) $x['id'] !== (int) $id) continue;
			if ($x['total_stores'] || $x['total_items']) {
				return array(FALSE, 'Kelompok "' . $x['name'] . '" masih dipakai ' . $x['total_stores'] . ' toko / ' . $x['total_items'] . ' catatan bahan.');
			}
			$this->db->delete('material_groups', array('id' => (int) $id));
			return array(TRUE, 'Kelompok dihapus.');
		}
		return array(FALSE, 'Kelompok tidak ditemukan.');
	}

	/** Kelompok tiap toko: [store_id => group_id] */
	private function store_groups()
	{
		if ($this->store_group === NULL) {
			$this->store_group = array();
			foreach ($this->db->select('id, material_group_id')->where('material_group_id IS NOT NULL', NULL, FALSE)->get('stores')->result_array() as $s) {
				$this->store_group[(int) $s['id']] = (int) $s['material_group_id'];
			}
		}
		return $this->store_group;
	}

	/** Toko anggota kelompok (0 = semua toko yang punya kelompok) */
	public function member_stores($group_id = 0)
	{
		if ( ! $this->is_ready()) return array();
		$this->db->select('s.*, g.name AS group_name')->from('stores s')->join('material_groups g', 'g.id = s.material_group_id');
		if ($group_id) $this->db->where('s.material_group_id', (int) $group_id);
		return $this->db->order_by('g.name, s.name')->get()->result_array();
	}

	// ---------------- CRUD BELANJA ----------------

	public function list_items($from, $to, $group_id = 0)
	{
		$this->db->select('m.*, u.name AS user_name, g.name AS group_name')
			->from('shared_materials m')->join('users u', 'u.id = m.user_id', 'left')
			->join('material_groups g', 'g.id = m.group_id', 'left')
			->where('m.trx_date >=', $from)->where('m.trx_date <=', $to);
		if ($group_id) $this->db->where('m.group_id', (int) $group_id);
		return $this->db->order_by('m.trx_date ASC, m.id ASC')->get()->result_array();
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

	// ---------------- PEMBAGIAN ----------------

	/**
	 * Pembagian bahan gabungan untuk rentang tanggal (per bulan, lalu dijumlah).
	 * $group_id = 0 -> semua kelompok digabung (tiap toko tetap hanya menanggung bahan kelompoknya).
	 *
	 * @return array ['stores' => [sid => [id,name,group,omzet,pct,bahan]], 'total_bahan', 'total_omzet',
	 *                'months' => (hanya bila 1 kelompok) [[label,from,to,bahan,omzet,omzet_store,alloc]]]
	 */
	public function allocate($from, $to, $group_id = 0)
	{
		$key = $from . '|' . $to . '|' . (int) $group_id;
		if ( ! isset($this->cache[$key])) {
			if ($group_id) {
				$this->cache[$key] = $this->compute_group((int) $group_id, $from, $to);
			} else {
				$out = array('stores' => array(), 'total_bahan' => 0.0, 'total_omzet' => 0.0, 'months' => array(), 'by_group' => array());
				foreach ($this->groups() as $g) {
					$a = $this->allocate($from, $to, $g['id']);
					$out['stores'] += $a['stores'];
					$out['total_bahan'] += $a['total_bahan'];
					$out['total_omzet'] += $a['total_omzet'];
					$out['by_group'][$g['id']] = $a;
				}
				$this->cache[$key] = $out;
			}
		}
		return $this->cache[$key];
	}

	private function compute_group($group_id, $from, $to)
	{
		$out = array('stores' => array(), 'total_bahan' => 0.0, 'total_omzet' => 0.0, 'months' => array());
		if ( ! $this->is_ready() || $from > $to) return $out;
		$members = $this->member_stores($group_id);

		$ids = array();
		foreach ($members as $m) {
			$ids[] = (int) $m['id'];
			$out['stores'][$m['id']] = array('id' => (int) $m['id'], 'name' => $m['name'], 'group' => $m['group_name'],
				'group_id' => $group_id, 'omzet' => 0.0, 'pct' => 0.0, 'bahan' => 0.0);
		}

		$cursor = date('Y-m-01', strtotime($from));
		while ($cursor <= $to) {
			$seg_from = max($from, $cursor);
			$seg_to   = min($to, date('Y-m-t', strtotime($cursor)));

			$bahan = (float) $this->db->select('COALESCE(SUM(amount),0) AS t', FALSE)
				->where('group_id', $group_id)
				->where('trx_date >=', $seg_from)->where('trx_date <=', $seg_to)
				->get('shared_materials')->row()->t;

			$omzet = $ids ? array_fill_keys($ids, 0.0) : array();
			if ($ids) {
				$rows = $this->db->select('store_id, SUM(subtotal - discount) AS t', FALSE)
					->where('status', 'paid')->where_in('store_id', $ids)
					->where('DATE(sale_date) >=', $seg_from)->where('DATE(sale_date) <=', $seg_to)
					->group_by('store_id')->get('sales')->result_array();
				foreach ($rows as $r) $omzet[(int) $r['store_id']] = (float) $r['t'];
			}
			$tot_omzet = array_sum($omzet);

			$alloc = array();
			foreach ($ids as $sid) {
				$share = $tot_omzet > 0 ? $omzet[$sid] / $tot_omzet : 1 / count($ids);
				$alloc[$sid] = $bahan * $share;
				$out['stores'][$sid]['omzet'] += $omzet[$sid];
				$out['stores'][$sid]['bahan'] += $alloc[$sid];
			}
			// kelompok tanpa toko: bahan tetap tercatat (belum dibebankan ke toko mana pun)
			$out['total_bahan'] += $bahan;
			$out['total_omzet'] += $tot_omzet;
			$out['months'][] = array(
				'label' => $cursor, 'from' => $seg_from, 'to' => $seg_to,
				'bahan' => $bahan, 'omzet' => $tot_omzet, 'omzet_store' => $omzet, 'alloc' => $alloc,
			);
			$cursor = date('Y-m-01', strtotime($cursor . ' +1 month'));
		}

		foreach ($out['stores'] as &$s) {
			$s['pct'] = $out['total_omzet'] > 0 ? $s['omzet'] / $out['total_omzet'] : (count($ids) ? 1 / count($ids) : 0);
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

	/** Persentase tiap toko di kelompoknya untuk 1 bulan penuh: [store_id => 0..1] */
	private function month_share($group_id, $month_start)
	{
		$a = $this->allocate($month_start, date('Y-m-t', strtotime($month_start)), $group_id);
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
	 * store_id > 0: hanya bahan kelompok toko itu, sebesar bagiannya (% omzet bulan belanja).
	 */
	public function cash_rows($store_id, $from, $to)
	{
		if ( ! $this->is_ready()) return array();
		$sg = $this->store_groups();
		if ($store_id && ! isset($sg[$store_id])) return array();  // toko tidak ikut kelompok mana pun
		$rows = array();
		foreach ($this->list_items($from, $to, $store_id ? $sg[$store_id] : 0) as $it) {
			$amount = (float) $it['amount'];
			$pct = 1.0;
			if ($store_id) {
				$sh = $this->month_share((int) $it['group_id'], date('Y-m-01', strtotime($it['trx_date'])));
				$pct = isset($sh[$store_id]) ? $sh[$store_id] : 0.0;
				$amount = $amount * $pct;
			}
			if ($amount <= 0) continue;
			$rows[] = array(
				'id' => 'bg' . $it['id'], 'store_id' => $store_id, 'trx_date' => $it['trx_date'], 'type' => 'out',
				'category' => 'Bahan Gabungan',
				'description' => '[' . $it['group_name'] . '] ' . $it['name']
					. ($store_id ? ' (bagian ' . number_format($pct * 100, 1, ',', '.') . '% dari ' . rupiah($it['amount']) . ')' : ''),
				'amount' => $amount, 'ref_type' => 'shared', 'ref_id' => $it['id'],
				'user_name' => $it['user_name'], 'store_name' => $store_id ? '' : 'Gabungan ' . $it['group_name'],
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
