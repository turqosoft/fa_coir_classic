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
 * 21122017::Ticket#508: Ability to print inventory location transfer as outpass
 * 10042019::Ticket#12-Stock transactions not showing opening stock value
 * 12082019::Feature#2::Material Tracking
 * 02092019::Feature#100::Inventory Transfer
 */
function add_movement_type($name)
{
	$sql = "INSERT INTO ".TB_PREF."movement_types (name)
		VALUES (".db_escape($name).")";

	db_query($sql, "could not add item movement type");
}

function update_movement_type($type_id, $name)
{
	$sql = "UPDATE ".TB_PREF."movement_types SET name=".db_escape($name)."
			WHERE id=".db_escape($type_id);

	db_query($sql, "could not update item movement type");
}

function get_all_movement_type($all=false)
{
	$sql = "SELECT * FROM ".TB_PREF."movement_types";
	if (!$all) $sql .= " WHERE !inactive";

	return db_query($sql, "could not get all item movement type");
}

function get_movement_type($type_id)
{
	$sql = "SELECT * FROM ".TB_PREF."movement_types WHERE id=".db_escape($type_id);

	$result = db_query($sql, "could not get item movement type");

	return db_fetch($result);
}

function delete_movement_type($type_id)
{
	$sql="DELETE FROM ".TB_PREF."movement_types WHERE id=".db_escape($type_id);

	db_query($sql, "could not delete item movement type");
}

function get_stock_movements($stock_id, $StockLocation,	$BeforeDate, $AfterDate)
{
	$before_date = date2sql($BeforeDate);
	$after_date = date2sql($AfterDate);
  $sql = "SELECT type, trans_no, tran_date, person_id, qty, reference";

	if(!$StockLocation) {
		 $sql .= ", loc_code";
	}
  $sql.=    " FROM ".TB_PREF."stock_moves
		WHERE";

  if ($StockLocation) {
    $sql.= " loc_code=".db_escape($StockLocation)." AND";
	}

	$sql.= " tran_date >= '". $after_date . "'
	AND tran_date <= '" . $before_date . "'";

    if (strlen($stock_id) > 0)
    {
        $sql .= " AND stock_id = ".db_escape($stock_id);
    }
    
    $sql .= " ORDER BY tran_date,trans_id";
	
	
  return db_query($sql, "could not query stock moves");
}

//10042019::Ticket#12-Stock transactions not showing opening stock value
function get_stock_movements_before($stock_id, $StockLocation, $AfterDate)
{
	$after_date = date2sql($AfterDate);
	$sql = "SELECT SUM(qty) FROM ".TB_PREF."stock_moves WHERE stock_id=".db_escape($stock_id) . "
		AND tran_date < '" . $after_date . "'";
	
	if ($StockLocation != '')
	{
	    $sql .= " AND loc_code=".db_escape( $StockLocation);
	}
	$before_qty = db_query($sql, "The starting quantity on hand could not be calculated");

	$before_qty_row = db_fetch_row($before_qty);
	return $before_qty_row[0];
}

function movement_types_in_stock_moves($selected_id)
{
	$sql= "SELECT COUNT(*) FROM ".TB_PREF."stock_moves 
		WHERE type=" . ST_INVADJUST. " AND person_id=".db_escape($selected_id);

	$result = db_query($sql, "could not query stock moves");
	$myrow = db_fetch_row($result);
	return ($myrow[0] > 0); 
}

//21122017::Ticket#508: Ability to print inventory location transfer as outpass
//02092019::Feature#100::Inventory Transfer
function get_sql_for_item_movements($AfterDate, $BeforeDate, $type=0)
{
    $before_date = date2sql($BeforeDate);
    $after_date = date2sql($AfterDate);
    $after_date = date2sql($AfterDate);
    //$sql = "SELECT it.tran_date,it.reference,itd.type as type,it.from_loc,it.to_loc,it.notes,it.trans_qty,it.adj_type,
    $sql = "SELECT it.*, itd.id as trans_det_id, itd.transfer_id, itd.trans_no, itd.stock_id, itd.send_qty, itd.receive_qty
    FROM
    ".TB_PREF."inv_loc_transfer it ,".TB_PREF."inv_loc_transfer_details itd
    WHERE 1=1  AND it.tran_date >= '$after_date'
					AND it.tran_date <= '$before_date' AND it.id = itd.transfer_id ";
    if (isset($_POST['StockLocation']) && $_POST['StockLocation'] != ALL_TEXT) {
        $sql.= " AND it.to_loc=". db_escape($_POST['StockLocation']);
    }

    if ($_POST['filterType'] != ALL_TEXT) {
        if ($_POST['filterType'] == '1') {
            $sql .= " AND (itd.type = " . ST_LOCSEND . ") ";
        } elseif ($_POST['filterType'] == '2') {
            $sql .= " AND (itd.type = " . ST_LOCTRANSFER . ") ";
        }
    }
    
    if (isset($_POST['from']) && $_POST['from'] != ALL_TEXT) {
        $sql.= " AND it.from_loc=". db_escape($_POST['from']);
    }
    if (isset($_POST['stock_id']) && $_POST['stock_id'] != ALL_TEXT) {
        $sql.= " AND itd.stock_id=". db_escape($_POST['stock_id']);
    }
    if (isset($_POST['reference']) && strlen($_POST['reference']) > 0) {
        $sql.= " AND it.reference like ". db_escape("%" . $_POST['reference'] . "%");
    }
    
    
    $sql .= " ORDER BY it.id DESC";
    error_log("get_sql_for_item_movements()::SQL:: " . $sql);
    return $sql;
}

//12082019::Feature#2::Material Tracking
//modified:::26082019
function get_sql_for_material_movements($AfterDate, $BeforeDate, $type=0,$supplier_id=0)
{
    $before_date = date2sql($BeforeDate);
    $after_date = date2sql($AfterDate);
    $sql = "SELECT
    trans_no, reference,type,tran_date,supplier_id,stock_id,type, qty, loc_from,loc_to,returnable,issue_id
    FROM
    ".TB_PREF."issued_materials  WHERE 1=1  AND qty > 0 AND tran_date >= '$after_date'
					AND tran_date <= '$before_date' ";
    
    if (isset($_POST['from']) && $_POST['from'] != ALL_TEXT) {
        $sql.= " AND loc_from=". db_escape($_POST['from']);
    }
    if (isset($_POST['to']) && $_POST['to'] != ALL_TEXT) {
        $sql.= " AND loc_to=". db_escape($_POST['to']);
    }
    if (isset($_POST['stock_id']) && $_POST['stock_id'] != ALL_TEXT) {
        $sql.= " AND stock_id=". db_escape($_POST['stock_id']);
    }
    if (isset($_POST['reference']) && strlen($_POST['reference']) > 0) {
        $sql.= " AND reference like ". db_escape("%" . $_POST['reference'] . "%");
    }
    
    if ($type > 0)
    {
        $sql.= " AND type=". $type;
    }
    if ($supplier_id > 0)
    {
        $sql.= " AND supplier_id=". $supplier_id;
    }
    
    $sql .= " ORDER BY trans_no DESC";
//     error_log("movement_typs_db.inc::get_sql_for_material_movements()::SQL::: " . $sql);
    return $sql;
}


//12082019::Feature#2::Material Tracking
//modified:::26082019
function get_sql_for_return_material_movements($AfterDate, $BeforeDate, $type=0,$supplier_id)
{
    $before_date = date2sql($BeforeDate);
    $after_date = date2sql($AfterDate);
    $sql = "SELECT
    trans_no, reference,type,tran_date,supplier_id,stock_id,type, return_qty, loc_from,issue_id
    FROM
    ".TB_PREF."return_issued_materials  WHERE 1=1  AND return_qty > 0  AND tran_date >= '$after_date'
					AND tran_date <= '$before_date' ";
    
    if (isset($_POST['StockLocation']) && $_POST['StockLocation'] != ALL_TEXT) {
        $sql.= " AND loc_from=". db_escape($_POST['StockLocation']);
    }
    if (isset($_POST['stock_id']) && $_POST['stock_id'] != ALL_TEXT) {
        $sql.= " AND stock_id=". db_escape($_POST['stock_id']);
    }
    
    if ($type > 0)
    {
        $sql.= " AND type=". $type;
    }
    if ($supplier_id > 0)
    {
        $sql.= " AND supplier_id=". $supplier_id;
    }
    
    return $sql;
}

?>
