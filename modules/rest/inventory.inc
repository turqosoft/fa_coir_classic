<?php
/**********************************************
Author: Yukti
Date: 02/08/2017
Name: Inventory REST API
***********************************************/
$path_to_root = "../..";

include_once ($path_to_root . "/inventory/includes/inventory_db.inc");
include_once ($path_to_root . "/inventory/includes/db/items_codes_db.inc");
include_once ($path_to_root . "/inventory/includes/db/movement_types_db.inc");
include_once ($path_to_root . "/inventory/includes/db/items_locations_db.inc");
include_once ($path_to_root . "/gl/includes/gl_db.inc");
include_once ($path_to_root . "/includes/ui/items_cart.inc");

    
    //YIS::02082017::Modified for Slim
    function inventory_movementstype_all()
    {
    	$movtypes = get_all_movement_type(false);
    	$ret = array();
    	while ($mov = db_fetch($movtypes)) {
    
    		$ret[] = array(
    			'id' => $mov['id'],
    			'name' => $mov['name']
    		);
    	}
    	return $ret;
    }

    function inventory_all($from = null)
    {
        if ($from == null)
            $from = 0;
            
            $sql = "SELECT * FROM " . TB_PREF . "stock_master LIMIT " . $from . ", " . RESULTS_PER_PAGE;
            
            $query = db_query($sql, "error");
            
            $info = array();
            
            while ($data = db_fetch($query, "error")) {
                $info[] = array(
                        'stock_id' => $data['stock_id'],
                        'category_id' => $data['category_id'],
                        'tax_type_id' => $data['tax_type_id'],
                        'description' => $data['description'],
                        'long_description' => $data['long_description'],
                        'units' => $data['units'],
                        'mb_flag' => $data['mb_flag'],
                        'sales_account' => $data['sales_account'],
                        'cogs_account' => $data['cogs_account'],
                        'inventory_account' => $data['inventory_account'],
                        'sales_account' => $data['sales_account'],
                        'adjustment_account' => $data['adjustment_account'],
                        'actual_cost' => $data['actual_cost'],
                        'material_cost' => $data['material_cost'],
                        'labour_cost' => $data['labour_cost'],
                        'overhead_cost' => $data['overhead_cost'],
                        'inactive' => $data['inactive'],
                        'no_sale' => $data['no_sale']
                );
            }
            return $info;
            //api_success_response(json_encode($info));
    }
    