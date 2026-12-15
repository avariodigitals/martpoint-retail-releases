<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Both price catalogues quote the standard retail POS price (no customer override). */
class Price_catalogue_model extends CI_Model {
    public function products($store_id, $category_id = 0, $search = '') {
        $this->db->select('a.*, b.category_name, c.brand_name')
            ->from('db_items a')
            ->join('db_category b', 'b.id = a.category_id', 'left')
            ->join('db_brands c', 'c.id = a.brand_id', 'left')
            ->where('a.store_id', (int)$store_id)->where('a.status', 1)
            ->group_start()->where('a.item_group', null)->or_where('a.item_group !=', 'Variants')->group_end()
            ->group_start()->where('a.service_bit', null)->or_where('a.service_bit !=', 1)->group_end();
        if ($category_id) $this->db->where('a.category_id', (int)$category_id);
        if ($search !== '') {
            $this->db->group_start()->like('a.item_name', $search)->or_like('a.item_code', $search)->group_end();
        }
        $items = $this->db->order_by('a.item_name', 'asc')->get()->result();

        $retail_markup_enabled = mp_feature_enabled_for_store('auto_retail_markup', $store_id);
        $has_units = mp_feature_enabled_for_store('multi_unit_selling', $store_id)
            && $this->db->table_exists('db_item_selling_units');
        $default_units = [];
        if ($has_units) {
            $this->load->model('Item_selling_units_model', 'catalogue_units');
            $default_units = $this->catalogue_units->get_default_units(array_column($items, 'id'), $store_id);
        }
        $has_promotions = $this->db->table_exists('db_promotions');
        if ($has_promotions) {
            $this->load->model('Promotions_model', 'catalogue_promotions');
            $this->catalogue_promotions->prime_effective_item_cache($store_id, $items);
        }
        $today = date('Y-m-d');
        foreach ($items as $item) {
            $base = mp_item_pos_base_price($item, 'retail', $retail_markup_enabled);
            $item->catalogue_unit_name = '';
            if (!empty($item->is_bundle)) {
                $this->load->model('Extras_model', 'catalogue_extras');
                $base = $this->catalogue_extras->bundleUnitPrice($item, $store_id);
            } elseif (isset($default_units[$item->id])) {
                $unit = $default_units[$item->id];
                $base = (float)$unit->selling_price;
                $item->catalogue_unit_name = $unit->unit_name;
            }
            $item->retail_price = (float)$base;
            $effective = mp_item_discount_price($item, $base, $today);
            $item->has_item_discount = $effective < $base;
            $item->promo_name = '';
            if ($has_promotions) {
                $promo = $this->catalogue_promotions->compute_effective_price($item->id, $effective, $store_id);
                if ($promo['has_promo']) {
                    $effective = $promo['price'];
                    $item->promo_name = $promo['promo_name'];
                }
            }
            $item->effective_price = (float)$effective;
            $item->has_discount = $effective < $base;
        }
        return $items;
    }
}
