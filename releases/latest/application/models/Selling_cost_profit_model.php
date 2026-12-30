<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Selling, Cost & Profit Summary: Selling - Cost = Profit, grouped by period,
 * item, category or invoice. Independent of the Profit & Loss report.
 *
 * Selling = final sales less returns, whole-bill discounts, coupons and tax.
 * Cost    = cost saved on each sale line (the item's cost when none was saved).
 * Delivery fees, expenses and stock losses are not part of this report.
 */
class Selling_cost_profit_model extends CI_Model {

	const GROUPS = ['day'=>'Day','week'=>'Week','month'=>'Month','year'=>'Year','item'=>'Item','category'=>'Category','invoice'=>'Invoice'];

	/** Turn raw request input into safe filters. Invalid dates fall back to this year. */
	public function clean_filters($input){
		$input = is_array($input) ? $input : [];
		$date = function($key, $default) use ($input){
			$value = is_string($input[$key] ?? null) ? trim($input[$key]) : '';
			$parsed = DateTime::createFromFormat('!Y-m-d', $value);
			return ($parsed && $parsed->format('Y-m-d') === $value) ? $value : $default;
		};
		$from = $date('from_date', date('Y-01-01'));
		$to = $date('to_date', date('Y-m-d'));
		if($from > $to) list($from, $to) = [$to, $from];
		$group = is_string($input['group_by'] ?? null) ? $input['group_by'] : '';
		return [
			'from_date'    => $from,
			'to_date'      => $to,
			'group_by'     => isset(self::GROUPS[$group]) ? $group : 'month',
			'warehouse_id' => max(0, (int)($input['warehouse_id'] ?? 0)),
			'category_id'  => max(0, (int)($input['category_id'] ?? 0)),
			'search'       => is_string($input['search'] ?? null) ? mb_substr(trim($input['search']), 0, 100) : '',
		];
	}

	/** Branches this user may see. */
	public function warehouses($store_id){
		$sql = 'SELECT id, warehouse_name FROM db_warehouse WHERE store_id = ? AND status = 1';
		$allowed = mp_allowed_warehouse_ids($store_id);
		if($allowed !== null) $sql .= ' AND id IN ('.$this->_ids($allowed).')';
		return $this->db->query($sql.' ORDER BY warehouse_name', [(int)$store_id])->result();
	}

	public function categories($store_id){
		return $this->db->query('SELECT id, category_name FROM db_category WHERE store_id = ? AND status = 1 ORDER BY category_name', [(int)$store_id])->result();
	}

	/** @return array ['rows'=>[[label,qty,selling,cost,profit,margin]], 'total'=>[...]] */
	public function report($store_id, array $filters){
		$groups = [
			'day'      => ['x.d', 'NULL', 'k'],
			'week'     => ['DATE_SUB(x.d, INTERVAL WEEKDAY(x.d) DAY)', 'NULL', 'k'],
			'month'    => ["DATE_FORMAT(x.d,'%Y-%m-01')", 'NULL', 'k'],
			'year'     => ["DATE_FORMAT(x.d,'%Y-01-01')", 'NULL', 'k'],
			'item'     => ['x.item_id', 'MAX(i.item_name)', 'SUM(x.selling)-SUM(x.cost) DESC, k'],
			'category' => ['COALESCE(i.category_id,0)', 'MAX(c.category_name)', 'SUM(x.selling)-SUM(x.cost) DESC, k'],
			'invoice'  => ['x.invoice_key', 'MAX(x.invoice_code)', 'MIN(x.d), k'],
		];
		list($key, $label, $order) = $groups[$filters['group_by']];

		$bind = [];
		$scope = function($alias, $date_column) use ($store_id, $filters, &$bind){
			$bind[] = (int)$store_id; $bind[] = $filters['from_date']; $bind[] = $filters['to_date'];
			$sql = "$alias.store_id = ? AND $alias.$date_column >= ? AND $alias.$date_column <= ?";
			$allowed = mp_allowed_warehouse_ids($store_id);
			if($allowed !== null) $sql .= " AND $alias.warehouse_id IN (".$this->_ids($allowed).")";
			if($filters['warehouse_id'] > 0){ $sql .= " AND $alias.warehouse_id = ?"; $bind[] = $filters['warehouse_id']; }
			return $sql;
		};
		// Tax-inclusive lines carry a tax-inclusive cost, so tax comes out of both sides
		$net_cost = function($cost){ return "(CASE WHEN a.tax_type = 'Exclusive' THEN $cost ELSE $cost / (1 + COALESCE(t.tax,0)/100) END)"; };
		// A whole-bill discount or coupon is shared across the bill's lines by value
		$selling = function($bill){
			return "COALESCE(a.total_cost,0) - COALESCE(a.tax_amt,0) - CASE WHEN b.line_total > 0
				THEN (COALESCE($bill.tot_discount_to_all_amt,0) + COALESCE($bill.coupon_amt,0)) * COALESCE(a.total_cost,0) / b.line_total ELSE 0 END";
		};
		$sale_cost = $net_cost("(CASE WHEN COALESCE(a.purchase_price,0) > 0 THEN a.sales_qty * a.purchase_price
			ELSE COALESCE(ci.purchase_price,0) * (CASE WHEN COALESCE(a.base_unit_qty,0) > 0 THEN a.base_unit_qty ELSE a.sales_qty END) END)");
		$return_cost = $net_cost('a.return_qty * COALESCE(a.purchase_price,0)');

		$sales = "SELECT s.sales_date AS d, a.item_id, CONCAT('S', s.id) AS invoice_key, s.sales_code AS invoice_code,
				a.sales_qty AS qty, {$selling('s')} AS selling, $sale_cost AS cost
			FROM db_sales s
			JOIN db_salesitems a ON a.sales_id = s.id
			JOIN (SELECT l.sales_id, SUM(l.total_cost) AS line_total FROM db_salesitems l JOIN db_sales h ON h.id = l.sales_id
				WHERE h.sales_status = 'Final' AND {$scope('h','sales_date')} GROUP BY l.sales_id) b ON b.sales_id = s.id
			LEFT JOIN db_tax t ON t.id = a.tax_id
			LEFT JOIN db_items ci ON ci.id = a.item_id";
		$returns = "SELECT r.return_date AS d, a.item_id, COALESCE(CONCAT('S', o.id), CONCAT('R', r.id)) AS invoice_key,
				COALESCE(o.sales_code, r.return_code) AS invoice_code,
				-a.return_qty AS qty, -({$selling('r')}) AS selling, -($return_cost) AS cost
			FROM db_salesreturn r
			JOIN db_salesitemsreturn a ON a.return_id = r.id
			JOIN (SELECT l.return_id, SUM(l.total_cost) AS line_total FROM db_salesitemsreturn l JOIN db_salesreturn h ON h.id = l.return_id
				WHERE {$scope('h','return_date')} GROUP BY l.return_id) b ON b.return_id = r.id
			LEFT JOIN db_sales o ON o.id = r.sales_id
			LEFT JOIN db_tax t ON t.id = a.tax_id";

		$where = '';
		if($filters['category_id'] > 0){ $where .= ' AND i.category_id = ?'; $bind[] = $filters['category_id']; }
		if($filters['search'] !== ''){
			$where .= ' AND (i.item_name LIKE ? OR i.item_code LIKE ? OR x.invoice_code LIKE ?)';
			$like = '%'.addcslashes($filters['search'], '\\%_').'%';
			array_push($bind, $like, $like, $like);
		}
		$query = $this->db->query("SELECT $key AS k, $label AS label, MIN(x.d) AS first_date,
				SUM(x.qty) AS qty, SUM(x.selling) AS selling, SUM(x.cost) AS cost
			FROM ($sales UNION ALL $returns) x
			LEFT JOIN db_items i ON i.id = x.item_id
			LEFT JOIN db_category c ON c.id = i.category_id
			WHERE 1=1 $where GROUP BY k ORDER BY $order", $bind);
		if(!$query) throw new RuntimeException('Selling, Cost & Profit query failed.');

		$rows = []; $qty = $selling_total = $cost_total = 0.0;
		foreach($query->result_array() as $r){
			$rows[] = $this->_row($this->_label($r, $filters), (float)$r['qty'], (float)$r['selling'], (float)$r['cost']);
			$qty += (float)$r['qty']; $selling_total += (float)$r['selling']; $cost_total += (float)$r['cost'];
		}
		return ['rows'=>$rows, 'total'=>$this->_row('Total', $qty, $selling_total, $cost_total)];
	}

	private function _row($label, $qty, $selling, $cost){
		$profit = $selling - $cost;
		return ['label'=>$label, 'qty'=>round($qty,4), 'selling'=>round($selling,2), 'cost'=>round($cost,2),
			'profit'=>round($profit,2), 'margin'=>$selling > 0 ? round($profit / $selling * 100, 1) : null];
	}

	private function _label(array $r, array $filters){
		switch($filters['group_by']){
			case 'day':   return date('D, j M Y', strtotime($r['k']));
			case 'week':  // Monday to Sunday, trimmed to the chosen dates
				$start = max($r['k'], $filters['from_date']);
				$end = min(date('Y-m-d', strtotime($r['k'].' +6 days')), $filters['to_date']);
				return date('j M', strtotime($start)).' – '.date('j M Y', strtotime($end));
			case 'month': return date('F Y', strtotime($r['k']));
			case 'year':  return date('Y', strtotime($r['k']));
			case 'invoice': return ($r['label'] ?: 'No invoice number').' · '.date('j M Y', strtotime($r['first_date']));
			case 'category': $name = $r['label'] ?: 'No category'; break;
			default:      $name = $r['label'] ?: 'Deleted item';
		}
		// Older importers saved names as HTML entities
		return html_entity_decode($name, ENT_QUOTES, 'UTF-8');
	}

	private function _ids(array $ids){
		return $ids ? implode(',', array_map('intval', $ids)) : '0';
	}
}
