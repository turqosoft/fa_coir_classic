<?php
/*
 * 06102017::Ticket#439: Modify Item Data Sheet configuration to use % by weight or size
 * 27092018::Ticket#869: Handle supplier stock v2 - View supplier stock status - NEW
 */

//--------------------------------------------------------------------------------------
//06102017::Ticket#439: Modify Item Data Sheet configuration to use % by weight or size
function add_datasheet_item($selected_parent, $component, $quantity, $weight, $quantity_criteria=0, $weight_criteria=0)
{
    $sql = "INSERT INTO ".TB_PREF."item_datasheet (parent, component, quantity, weight, quantity_criteria, weight_criteria)
		VALUES (".db_escape($selected_parent).", ".db_escape($component)
		. ", ". $quantity . ", ". $weight . ", ".db_escape($quantity_criteria) . ", ".db_escape($weight_criteria) . ")";
    error_log(sprintf(_("YIS::datasheet_items.inc::add_datasheet_item()::SQL :: %s"), $sql));
    db_query($sql,"check failed");
}
//--------------------------------------------------------------------------------------
//06102017::Ticket#439: Modify Item Data Sheet configuration to use % by weight or size
function update_datasheet_item($selected_parent, $selected_component, $quantity, $weight, $quantity_criteria=0, $weight_criteria=0)
{
    $sql = "UPDATE ".TB_PREF."item_datasheet SET quantity= " . $quantity . ", weight= " . $weight. ", quantity_criteria= " . db_escape($quantity_criteria) . ", weight_criteria= " . db_escape($weight_criteria) . "
		WHERE parent=".db_escape($selected_parent) . "
		AND id=".db_escape($selected_component);
    check_db_error("Could not update this datasheet component", $sql);
    
    db_query($sql,"could not update bom");
}

function delete_datasheet_item($selected_id)
{
    $sql = "DELETE FROM ".TB_PREF."item_datasheet WHERE id=".db_escape($selected_id);
    db_query($sql,"Could not delete this datasheet component");
}

function get_datasheet_item($item, $type=null)
{
    $sql = "SELECT ".TB_PREF."item_datasheet.*,
    	".TB_PREF."stock_master.description, ".TB_PREF."stock_master.mb_flag AS ResourceType,".TB_PREF."stock_master.item_class AS ItemClass,
    ".TB_PREF."stock_master.item_length, ".TB_PREF."stock_master.item_width, ".TB_PREF."stock_master.unit_weight,
        ".TB_PREF."stock_category.description AS category,
    	".TB_PREF."stock_master.material_cost+ ".TB_PREF."stock_master.labour_cost+".TB_PREF."stock_master.overhead_cost AS standard_cost, units,
    	".TB_PREF."item_datasheet.quantity * (".TB_PREF."stock_master.material_cost+ ".TB_PREF."stock_master.labour_cost+ ".TB_PREF."stock_master.overhead_cost) AS ComponentCost
    	FROM (".TB_PREF."item_datasheet) 
        INNER JOIN ".TB_PREF."stock_master ON ".TB_PREF."item_datasheet.component = ".TB_PREF."stock_master.stock_id
        INNER JOIN ".TB_PREF."stock_category ON ".TB_PREF."stock_master.category_id = ".TB_PREF."stock_category.category_id
    	WHERE ".TB_PREF."item_datasheet.parent = ".db_escape($item);
    
    if ($type != null)
        $sql .= "AND " . TB_PREF."stock_master.item_class= " . db_escape($type);
        
    $sql .= " ORDER BY ".TB_PREF."stock_category.category_id";
    
    error_log(sprintf(_("############YIS::datasheet_items.inc::get_datasheet_item()::SQL :: %s"), $sql));
    return db_query($sql, "The datasheet of item could not be retrieved");
}

// function get_sales_order_requirements($order_no, $type=null)
// {
//     $sql = "SELECT sod.id, sod.stk_code, IF(sod.package_quantity=0,sod.quantity, sod.quantity*sod.package_quantity) as total_quantity, sod.quantity , sod.package_quantity,
//         id.*,sm.description as item_name, sm.item_class, sm.units, sm.item_class, sm.unit_weight, sm.item_length, sm.item_width, sm.dimension_weight, sm.m_units, cat.description as category,
//         SUM(CASE WHEN sod.package_quantity=0 THEN sod.quantity * id.quantity ELSE sod.quantity*sod.package_quantity*id.quantity END) AS required_quantity,
//         SUM(CASE WHEN sod.package_quantity=0 THEN sod.quantity * id.weight ELSE sod.quantity*sod.package_quantity*id.weight END) AS required_weight
//         FROM " . TB_PREF."sales_order_details sod, " . TB_PREF."item_datasheet id , " . TB_PREF."stock_master sm, " . TB_PREF."stock_category cat
//         WHERE order_no = " . db_escape($order_no)." AND trans_type = " . ST_SALESORDER . "
//         AND id.parent = sod.stk_code AND sm.stock_id = id.component AND sm.category_id = cat.category_id";

//     if ($type != null)
//         $sql .= " AND sm.item_class= " . db_escape($type);

//         $sql .= " GROUP BY id.component ORDER BY sm.item_class";
//     error_log(sprintf(_("YIS::datasheet_items.inc::get_sales_order_requirements()::SQL :: %s"), $sql));
//     return db_query($sql, "Sales order requirements could not be retrieved");
// }
//06102017::Ticket#439: Modify Item Data Sheet configuration to use % by weight or size - Re-wrote the above method
//09062018::Ticket#737: Packing management
function get_sales_order_requirements($order_no, $type=null, $component=null)
{
    $sql = "SELECT sod.id, sod.stk_code, IF(sod.package_quantity=0,sod.quantity, sod.quantity*sod.package_quantity) as total_quantity, sod.quantity as item_quantity, sod.package_quantity,
        id.*,sm.description as item_name, sm.item_class, sm.units, sm.unit_weight, sm.item_length, sm.item_width, sm.dimension_weight, sm.m_units, cat.description as category
        FROM " . TB_PREF."sales_order_details sod, " . TB_PREF."item_datasheet id , " . TB_PREF."stock_master sm, " . TB_PREF."stock_category cat
        WHERE order_no = " . db_escape($order_no)." AND trans_type = " . ST_SALESORDER . "
        AND id.parent = sod.stk_code AND sm.stock_id = id.component AND sm.category_id = cat.category_id";
    
    if ($type != null)
        $sql .= " AND sm.item_class= " . db_escape($type);
    
    if ($component != null)
        $sql .= " AND id.component= " . db_escape($component);
        
        $sql .= " ORDER BY sm.item_class, id.component";
        
        //$sql .= " GROUP BY id.component ORDER BY sm.item_class";
        error_log(sprintf(_("@@@@@@@@@@@@@YIS::datasheet_items.inc::get_sales_order_requirements()::SQL :: %s"), $sql));
        return db_query($sql, "Sales order requirements could not be retrieved");
}

function get_sql_for_datasheet_item($item, $type=null)
{
    $sql = "SELECT ".TB_PREF."item_datasheet.*,
    	".TB_PREF."stock_master.description, ".TB_PREF."stock_master.mb_flag AS ResourceType,".TB_PREF."stock_master.item_class AS ItemClass,
    	".TB_PREF."stock_master.material_cost+ ".TB_PREF."stock_master.labour_cost+".TB_PREF."stock_master.overhead_cost AS standard_cost, units,
    	".TB_PREF."item_datasheet.quantity * (".TB_PREF."stock_master.material_cost+ ".TB_PREF."stock_master.labour_cost+ ".TB_PREF."stock_master.overhead_cost) AS ComponentCost
    	FROM (".TB_PREF."item_datasheet) INNER JOIN ".TB_PREF."stock_master ON ".TB_PREF."item_datasheet.component = ".TB_PREF."stock_master.stock_id
    	WHERE ".TB_PREF."item_datasheet.parent = ".db_escape($item);
    
    if ($type != null)
        $sql .= "AND " . TB_PREF."stock_master.item_class= " . db_escape($type);
        
    $sql .= " ORDER BY ".TB_PREF."item_datasheet.datasheet_type";
    error_log(sprintf(_("YIS::datasheet_items.inc::get_sql_for_datasheet_item()::SQL :: %s"), $sql));
    return $sql;
}

//--------------------------------------------------------------------------------------

function is_component_already_on_datasheet($component, $selected_parent)
{
    $sql = "SELECT component FROM ".TB_PREF."item_datasheet
		WHERE parent=".db_escape($selected_parent)."
		AND component=".db_escape($component);
    $result = db_query($sql,"check failed");
    
    return (db_num_rows($result) > 0);
}

//--------------------------------------------------------------------------------------

function check_for_recursive_datasheet($ultimate_parent, $component_to_check)
{
    
    /* returns true ie 1 if the bom contains the parent part as a component
     ie the datasheet is recursive otherwise false ie 0 */
    
    $sql = "SELECT component FROM ".TB_PREF."item_datasheet WHERE parent=".db_escape($component_to_check);
    $result = db_query($sql,"could not check recursive datasheet");
    
    if ($result != 0)
    {
        while ($myrow = db_fetch_row($result))
        {
            if ($myrow[0] == $ultimate_parent)
            {
                return 1;
            }
            
            if (check_for_recursive_datasheet($ultimate_parent, $myrow[0]))
            {
                return 1;
            }
        } //(while loop)
    } //end if $result is true
    
    return 0;
} //end of function check_for_recursive_bom

function get_component_from_datasheet($selected_id)
{
    $sql = "SELECT ".TB_PREF."item_datasheet.*,".TB_PREF."stock_master.description,".TB_PREF."stock_category.description as cd FROM "
            .TB_PREF."item_datasheet,".TB_PREF."stock_master,".TB_PREF."stock_category
		WHERE id=".db_escape($selected_id)."
		AND ".TB_PREF."stock_master.stock_id=".TB_PREF."item_datasheet.component
		AND ".TB_PREF."stock_category.category_id=".TB_PREF."stock_master.category_id";
            
            $result = db_query($sql, "could not get datasheet item");
            return db_fetch($result);
}
//--------------------------------------------------------------------------------------
function clone_datasheet($from_stock_id, $to_stock_id)
{
    $result = get_datasheet_item($from_stock_id);
    if ($result != null && db_num_rows($result) > 0)
    {
        while ($myrow = db_fetch_row($result))
        {
            add_datasheet_item($to_stock_id, $myrow[2], $myrow[4], $myrow[5], $myrow[6], $myrow[7]);
        }
    }
}

//Given and item code and a corresponding datasheet item for it, calculate the requirement by qty or weight
//wht = false, return qty : wht=true, return wht
//27092018::Ticket#869: Handle supplier stock v2 - View supplier stock status - NEW
function get_material_requirement($parent, $component, $quantity=0, $wht=false)
{
    $sql = "SELECT *
    	FROM ".TB_PREF."item_datasheet
    	WHERE parent = ".db_escape($parent) . " AND component = ".db_escape($component);
    
    $result = db_query($sql, "could not get datasheet item");
    $datasheet_item = db_fetch($result);
    
    if (!$wht)
    {
        $quantity_criteria = $datasheet_item['quantity_criteria'];
        $part_quantity = 0;
        switch ($quantity_criteria)
        {
            case 1:
                $part_quantity= $datasheet_item['quantity'];
                break;
            case 2:
                $item_info = get_item($parent);
                $part_quantity= $item_info['m_size'] * $quantity * $datasheet_item['quantity'] * .01;
                break;
            case 3:
                $item_info = get_item($datasheet_item['parent']);
                $part_quantity= $item_info['unit_weight'] * $quantity * $datasheet_item['quantity'] * .01;
                break;
            case 4:
                $part_quantity= $quantity * $datasheet_item['quantity']  * .01;
                break;
        }
        $part_quantity = round($part_quantity);
        return $part_quantity;
    } else {
        $weight_criteria = $datasheet_item['weight_criteria'];
        $part_weight = 0;
        switch ($weight_criteria)
        {
            case 1://Fixed
                $part_weight= $datasheet_item['weight'];
                break;
            case 2://By Size
                $item_info = get_item($parent);
                $part_quantity= $item_info['m_size'] * $quantity * $datasheet_item['quantity']  * .01;
                break;
            case 3://By Weight
                $item_info = get_item($parent);
                $part_weight= $item_info['unit_weight'] * $quantity * $datasheet_item['weight']  * .01;
                break;
            case 4://By Quantity
                $part_weight= $quantity * $datasheet_item['weight']  * .01;
                break;
        }
        $part_weight = round($part_weight);
        return $part_weight;
    }
}
