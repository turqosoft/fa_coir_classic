<?php
/**********************************************************************
    Copyright (C) FrontAccounting, LLC.
	Released under the terms of the GNU General Public License, GPL,
	as published by the Free Software Foundation, either version 3
	of the License, or (at your option) any later version.
    This program is distributed in the hope that it will be useful,
    but WITHOUT ANY WARRANTY; without even the implied warranty of
    MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
    See the License here <http://www.gnu.org/licenses/gpl-3.0.html>.
***********************************************************************/
/*
 * 23082017::Ticket#387: User Manufacturing UOM for item in Service Order
 * 25102017::Ticket#450: Show total service charge & Sales order ref in View Service Order
 * 27102017::Ticket#455: Tax Invoice for Sales - item tax not calculated properly
 * 06022018::Ticket#527: Export transactions to Tally XML format
 * 11052022::Use HSN code for items
 */

//YIS::Modified::21072013::added packages
//YIS::Modified::09082016::#64 - Dimension for items
//YIS::Modified::10082016::#66 - Package Weight
//10032017::Dimension Units
//13032017::Size and Color
//25032017::#213-Item Base
//13082017::Ticket#354-Auto calculation of Raw materials required to meet a Sales Order
//25102017::Ticket#450: Show total service charge & Sales order ref in View Service Order
function update_item($stock_id, $description, $long_description, $category_id,
	$tax_type_id, $units='', $packages='', $mb_flag='', $item_class, $sales_account, $inventory_account,
	$cogs_account, 	$adjustment_account, $assembly_account, $no_sale, $editable, 
        $unit_weight=0, $item_length=0,$item_width=0, $dimension_units=0, $dimension_weight=0, 
        $item_size='', $item_color='', $item_base='',
        $item_warp=0, $item_weft=0, $finishing=0, $m_units='each', $m_size=0,
    $hsn_code='')
{
    $result = nulll;
    begin_transaction();
    
	$sql = "UPDATE ".TB_PREF."stock_master SET long_description=".db_escape($long_description).",
		description=".db_escape($description).",
		category_id=".db_escape($category_id).",
		sales_account=".db_escape($sales_account).",
		inventory_account=".db_escape($inventory_account).",
		cogs_account=".db_escape($cogs_account).",
		adjustment_account=".db_escape($adjustment_account).",
		assembly_account=".db_escape($assembly_account).",
		tax_type_id=".db_escape($tax_type_id).",
        item_class=".db_escape($item_class).",
		no_sale=".db_escape($no_sale).",
		editable=".db_escape($editable).",
        unit_weight=".db_escape($unit_weight).",
        item_length=".db_escape($item_length).",
        item_width=".db_escape($item_width).",
        dimension_units=".db_escape($dimension_units).",
        dimension_weight=".db_escape($dimension_weight).",
        item_size=".db_escape($item_size).",
        item_color=".db_escape($item_color).", item_base=".db_escape($item_base).", 
        item_warp=".db_escape($item_warp).", item_weft=".db_escape($item_weft).", finishing=".db_escape($finishing).", m_units=".db_escape($m_units)
        .", m_size=".db_escape($m_size)
        .", hsn_code=".db_escape($hsn_code);

	if ($units != '')
		$sql .= ", units='$units'";

	if ($packages != '')
			$sql .= ", packages='$packages'";

	if ($mb_flag != '')
		$sql .= ", mb_flag='$mb_flag'";

	$sql .= " WHERE stock_id=".db_escape($stock_id);

	error_log(sprintf(_("YIS::items_db.inc::update_item()::SQL:: %s "), $sql));
	$result= db_query($sql, "The item could not be updated");

	if ($result) {
	   $result = null;
	   $result = update_item_code(-1, $stock_id, $stock_id, $description, $category_id, 1, 0);
	}
	
    if (!$result) 
        cancel_transaction();
    else
        commit_transaction();
    return $result;
}

//YIS::Modified::21072013::added packages
//YIS::Modified::09082016::#64 - Dimension for items
//YIS::Modified::10082016::#66 - Package Weight
//10032017::Dimension Units
//13032017::Size and Color
//25032017::#213-Item Base
//13082017::Ticket#354-Auto calculation of Raw materials required to meet a Sales Order
//25102017::Ticket#450: Show total service charge & Sales order ref in View Service Order
function add_item($stock_id, $description, 
        $long_description, $category_id, $tax_type_id, 
        $units, $packages, $mb_flag, $item_class,	$sales_account, 
        $inventory_account, $cogs_account, 
        $adjustment_account,	$assembly_account, 
        $no_sale, $editable, $unit_weight=0, $item_length=0, 
        $item_wdith=0, $dimension_units=0, $dimension_weight=0, $item_size='', $item_color='', $item_base='', $item_warp=0,$item_weft=0,$finishing=0,
        $m_units='each', $m_size=0,
        $hsn_code='')
{
    $result = nulll;
    begin_transaction();
    
	$sql = "INSERT INTO ".TB_PREF."stock_master (stock_id, description, long_description, category_id,
		tax_type_id, units, packages, mb_flag, item_class, sales_account, inventory_account, cogs_account,
		adjustment_account, assembly_account, no_sale, editable, unit_weight, item_length,
        item_width, dimension_units,dimension_weight, item_size, item_color, item_base, item_warp, item_weft, finishing, m_units, m_size, hsn_code)
		VALUES (".db_escape($stock_id).", ".db_escape($description).", ".db_escape($long_description).",
		".db_escape($category_id).", ".db_escape($tax_type_id).", "
		.db_escape($units).", ".db_escape($packages).", ".db_escape($mb_flag).",".db_escape($item_class).",
		".db_escape($sales_account).", ".db_escape($inventory_account)
		.", ".db_escape($cogs_account).",".db_escape($adjustment_account)
		.", ".db_escape($assembly_account).", "
		.db_escape($no_sale).","
		.db_escape($editable).","
		.db_escape($unit_weight).","
		        .db_escape($item_length).",".db_escape($item_wdith).",".db_escape($dimension_units).",".db_escape($dimension_weight)."," .db_escape($item_size)
		        ."," .db_escape($item_color)."," .db_escape($item_base)."," .db_escape($item_warp)."," .db_escape($item_weft)."," .db_escape($finishing)."," .db_escape($m_units)."," .db_escape($m_size)
		        ."," .db_escape($hsn_code).")";

    error_log(sprintf(_("YIS::items_db.inc::add_item()::SQL:: %s "), $sql));
		
	$result = db_query($sql, "The item could not be added");

	if ($result) {
	    $result = nulll;
    	$sql = "INSERT INTO ".TB_PREF."loc_stock (loc_code, stock_id)
    		SELECT ".TB_PREF."locations.loc_code, ".db_escape($stock_id)
    		." FROM ".TB_PREF."locations";
    
    		$result = db_query($sql, "The item locstock could not be added");
    
    	if ($result) {
    	    $result = add_item_code($stock_id, $stock_id, $description, $category_id, 1, 0);
    	}
	}
	if (!$result) cancel_transaction();
	else
	   commit_transaction();
	return $result;
}

function delete_item($stock_id)
{
	$sql="DELETE FROM ".TB_PREF."stock_master WHERE stock_id=".db_escape($stock_id);
	db_query($sql, "could not delete stock item");

	/*and cascade deletes in loc_stock */
	$sql ="DELETE FROM ".TB_PREF."loc_stock WHERE stock_id=".db_escape($stock_id);
	db_query($sql, "could not delete stock item loc stock");

	/*and cascade deletes in purch_data */
	$sql ="DELETE FROM ".TB_PREF."purch_data WHERE stock_id=".db_escape($stock_id);
	db_query($sql, "could not delete stock item purch data");

	/*and cascade deletes in prices */
	$sql ="DELETE FROM ".TB_PREF."prices WHERE stock_id=".db_escape($stock_id);
	db_query($sql, "could not delete stock item prices");

	/*and cascade delete the bill of material if any */
	$sql = "DELETE FROM ".TB_PREF."bom WHERE parent=".db_escape($stock_id);
	db_query($sql, "could not delete stock item bom");

	delete_item_kit($stock_id);
}

//YIS::Modified::::17092013
function get_item($stock_id)
{
//	$sql = "SELECT ".TB_PREF."stock_master.*,".TB_PREF."item_tax_types.name AS tax_type_name
//		FROM ".TB_PREF."stock_master,".TB_PREF."item_tax_types
//		WHERE ".TB_PREF."item_tax_types.id=".TB_PREF."stock_master.tax_type_id
//		AND stock_id=".db_escape($stock_id);

	$sql = "SELECT ".TB_PREF."stock_master.*,".TB_PREF."item_tax_types.name AS tax_type_name,".TB_PREF."stock_category.description AS category_description
		FROM ".TB_PREF."stock_master,".TB_PREF."item_tax_types,".TB_PREF."stock_category
		WHERE ".TB_PREF."item_tax_types.id=".TB_PREF."stock_master.tax_type_id AND ".TB_PREF."stock_category.CATEGORY_ID=".TB_PREF."stock_master.CATEGORY_ID
		AND stock_id=".db_escape($stock_id);
	//error_log(sprintf(_("@@@@@@@@@@YIS::items_db.inc::get_item()::SQL:: %s "), $sql));
	$result = db_query($sql,"an item could not be retreived");

	return db_fetch($result);
}

//23082017::Ticket#387: Use Manufacturing UOM for item in Service Order
//25102017::Ticket#450: Show total service charge & Sales order ref in View Service Order
function get_item_line_price_total($stock_id, $quantity, $price)
{
    $item_info = get_item($stock_id);
//     $item_length = $item_info['item_length'];
//     $item_width = $item_info['item_width'];
//     $item_units = $item_info['units'];
//     $item_m_units = $item_info['m_units'];
//     $item_m_size = $item_info['m_size'];
//     if ($item_length > 0 && $item_width > 0 && $item_units != $item_m_units)
//     {
//         $line_total = round($item_length * $item_width * $quantity * $price,  user_price_dec());
//     } else {
//         $line_total = round($quantity * $price,  user_price_dec());
//     }
    
    $line_total = round($item_info['m_size'] * $quantity * $price,  user_price_dec());
    return $line_total;
}

//23082017::Ticket#387: User Manufacturing UOM for item in Service Order
function get_item_service_rate_uom($stock_id)
{
    $item_info = get_item($stock_id);
    if ($item_info['item_length'] > 0 && $item_info['item_width'] > 0 && $item_info['units'] != $item_info['m_units'])
    {
        return $item_info['m_units'];
    } else {
        return $item_info['units'];
    }
}

function get_items()
{
	$sql = "SELECT * FROM ".TB_PREF."stock_master";
	return db_query($sql,"items could not be retreived");
}

//06022018::Ticket#527: Export transactions to Tally XML format
function get_items_for_category($category_id)
{
    $sql = "SELECT * FROM ".TB_PREF."stock_master WHERE category_id=".db_escape($category_id);
    return db_query($sql,"items could not be retreived");
    
}

function item_in_foreign_codes($stock_id)
{
	$sqls=  array(
	"SELECT COUNT(*) FROM "
		.TB_PREF."stock_moves WHERE stock_id=".db_escape($stock_id) =>
	 _('Cannot delete this item because there are stock movements that refer to this item.'),
	"SELECT COUNT(*) FROM "
		.TB_PREF."bom WHERE component=".db_escape($stock_id)=>
	 _('Cannot delete this item record because there are bills of material that require this part as a component.'),
	"SELECT COUNT(*) FROM "
		.TB_PREF."sales_order_details WHERE stk_code=".db_escape($stock_id) =>
	 _('Cannot delete this item because there are existing purchase order items for it.'),
	"SELECT COUNT(*) FROM "
		.TB_PREF."purch_order_details WHERE item_code=".db_escape($stock_id)=>
	 _('Cannot delete this item because there are existing purchase order items for it.')
	);

	$msg = '';

	foreach($sqls as $sql=>$err) {
		$result = db_query($sql, "could not query stock usage");
		$myrow = db_fetch_row($result);
		if ($myrow[0] > 0)
		{
			$msg = $err; break;
		}
	}
	if ($msg == '') {

		$kits = get_where_used($stock_id);
		$num_kits = db_num_rows($kits);
		if ($num_kits) {
			$msg = _("This item cannot be deleted because some code aliases
				or foreign codes was entered for it, or there are kits defined
				using this item as component")
				.':<br>';

			while($num_kits--) {
				$kit = db_fetch($kits);
				$msg .= "'".$kit[0]."'";
				if ($num_kits) $msg .= ',';
			}

		}
	}
	return $msg;
}

//YIS::Added::03102016::#67 -  Use quantity dimension to calculate total quantity
//10032017::dimension_units
//25032017::Ticket#205-packageweight, size, color, base
function get_item_short_info($stock_id)
{
//     $sql = "SELECT description, units, mb_flag, packages, units_dimension, dimension_units,package_weight, item_size, item_color, item_base
// 		FROM ".TB_PREF."stock_master WHERE stock_id = ".db_escape($stock_id);
    $sql = "SELECT sm.description, units, 
mb_flag, item_class, packages, dimension_units,unit_weight, item_size, 
item_color, item_base, sc.description as category, item_length, item_width, unit_weight, 
sc.hscode, tax_type_id, m_size, m_units
		FROM ".TB_PREF."stock_master sm LEFT JOIN ".TB_PREF."stock_category sc on sc.category_id = sm.category_id WHERE stock_id = ".db_escape($stock_id);
    
    //error_log(sprintf(_("YIS::items_db.inc::get_item_short_info()::SQL:: %s "), $sql));
    $result = db_query($sql,"The stock details for " . $stock_id . " could not be retrieved");
    return db_fetch($result);
}

//27102017::Ticket#455: Tax Invoice for Sales - item tax not calculated properly
function get_item_tax_rate($stock_id)
{
    $tax_rate = 0;
    $item_tax_type_for_item = get_item_tax_type_for_item($stock_id);
    
    //Check if retrieved id is available in tax type exemptions
    $exemptions = get_item_tax_type_exemptions($item_tax_type_for_item['id']);
    if (db_num_rows($exemptions) > 0)
    {
        $sql = "SELECT max(rate) as tax_rate
            FROM ".TB_PREF."tax_types
            WHERE
            id NOT IN
                (SELECT tax_type_id FROM ".TB_PREF."item_tax_type_exemptions WHERE item_tax_type_id = " .  $item_tax_type_for_item['id'] . ")";
        error_log(sprintf(_("YIS::items_db.inc::get_item_tax_rate()::SQL:: %s "), $sql));
        $result = db_query($sql,"The tax details for " . $stock_id . " could not be retrieved");
        if (db_num_rows($result) > 0)
        {
            $row = db_fetch($result);
            $tax_rate = $row['tax_rate'];
        } else {
            $tax_rate = 0;
        }
    }
    return $tax_rate;
}

//17032018::Ticket#615: Do not consider service items for order progress calculation in Service Order Inquiry
function is_service_item($stock_id)
{
    $item = get_item($stock_id);
    if ($item['mb_flag'] == 'D')
        return true;
    else 
        return false;
}

?>