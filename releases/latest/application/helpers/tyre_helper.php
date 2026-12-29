<?php
defined('BASEPATH') OR exit('No direct script access allowed');

if (!function_exists('mp_tyre_size_digits')) {
    /**
     * Digits of a typed tyre size, or '' when the text is not a size.
     * "195/65R15", "195 65 15" and "1956515" all return "1956515".
     */
    function mp_tyre_size_digits($term) {
        $term = strtoupper(trim((string)$term));
        if ($term === '' || !preg_match('/^(?:LT|P)?\s*[\d][\d\s\/.\-RXZC]*$/', $term)) return '';
        $digits = preg_replace('/\D/', '', $term);
        $length = strlen($digits);
        return ($length >= 4 && $length <= 10) ? $digits : '';
    }

    /** SQL that strips the punctuation people leave out of a tyre size. */
    function mp_tyre_size_sql($expression) {
        $sql = 'UPPER(COALESCE('.$expression.",''))";
        foreach (array('/', '-', '.', ' ', 'R', 'X', 'Z') as $character) $sql = 'REPLACE('.$sql.",'".$character."','')";
        return $sql;
    }

    /**
     * Read the week/year from a DOT code or a batch ending in one ("DOT 2324").
     * Returns null unless the last four digits are a believable build date.
     */
    function mp_tyre_dot($code) {
        if (!preg_match('/(?:^|\D)(\d{2})(\d{2})\s*$/', trim((string)$code), $match)) return null;
        $week = (int)$match[1];
        $year = 2000 + (int)$match[2];
        if ($week < 1 || $week > 53) return null;
        $built = strtotime(sprintf('%d-01-04 +%d weeks', $year, $week - 1));
        if ($built === false || $built > time()) return null;
        return array('week' => $week, 'year' => $year, 'built' => date('Y-m-d', $built), 'months' => (int)floor((time() - $built) / 2629800));
    }

    /**
     * Put batches in the order tyres should leave: oldest build date first.
     * Batches with no readable date go last, by the day they were received.
     */
    function mp_tyre_oldest_first(array $lots) {
        $built = function ($lot) {
            $dot = mp_tyre_dot($lot->batch_lot ?? '');
            if ($dot) return $dot['built'];
            return is_valid_date($lot->mfg_date ?? null) ? substr($lot->mfg_date, 0, 10) : '9999-12-31';
        };
        usort($lots, function ($a, $b) use ($built) {
            return array($built($a), (string)($a->created_date ?? ''), (int)$a->id) <=> array($built($b), (string)($b->created_date ?? ''), (int)$b->id);
        });
        return $lots;
    }

    /** "8 months" / "2 yrs 3 months" for counter staff. */
    function mp_tyre_age_label($months) {
        $months = max(0, (int)$months);
        if ($months < 1) return 'under 1 month';
        $years = intdiv($months, 12); $rest = $months % 12;
        $parts = array();
        if ($years) $parts[] = $years.($years === 1 ? ' yr' : ' yrs');
        if ($rest) $parts[] = $rest.($rest === 1 ? ' month' : ' months');
        return implode(' ', $parts);
    }

    /** Is this product a tyre, rather than a tube, rim, valve or part sold beside it? */
    function mp_is_tyre($name, $category = '') {
        if (preg_match('/\b(tubes?|flaps?|valves?|rims?|gauges?|sealants?|inflators?|changers?|polish|shine)\b/i', (string)$name)) return false;
        return (bool)preg_match('/\b(tyres?|tires?)\b/i', $name.' '.$category);
    }

    /** "DOT 2324 (2 yrs 6 months)" for the till, or '' outside a tyre shop. */
    function mp_tyre_batch_label($batch) {
        if (!mp_vehicle_register_mode()) return '';
        $dot = mp_tyre_dot($batch->batch_lot ?? '');
        return $dot ? sprintf('DOT %02d%02d (%s)', $dot['week'], $dot['year'] % 100, mp_tyre_age_label($dot['months'])) : '';
    }

    function mp_tyre_tiers() {
        return array('budget' => 'Budget', 'mid' => 'Mid-range', 'premium' => 'Premium');
    }
}

if (!function_exists('mp_quote_vehicle_label')) {
    /** "Toyota Corolla 2018 · KDJ-458HJ" for a quotation, or '' when none was named. */
    function mp_quote_vehicle_label($quotation_id) {
        $CI =& get_instance();
        if (!$CI->db->field_exists('vehicle_id', 'db_quotation') || !$CI->db->table_exists('db_vehicles')) return '';
        $row = $CI->db->select('v.make, v.model, v.year, v.license_plate')->from('db_quotation q')
            ->join('db_vehicles v', 'v.id = q.vehicle_id AND v.store_id = q.store_id', 'inner')
            ->where('q.id', (int)$quotation_id)->get()->row();
        if (!$row) return '';
        $name = trim($row->make.' '.$row->model.((int)$row->year ? ' '.$row->year : ''));
        return implode(' · ', array_filter(array($name, trim((string)$row->license_plate))));
    }
}
