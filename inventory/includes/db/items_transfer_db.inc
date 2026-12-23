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
 * 02092019::Feature#100::Inventory Transfer
 * 06092019::Feature#100::Inventory Transfer
 */
//-------------------------------------------------------------------------------------------------------------
//02092019::Feature#100::Inventory Transfer
//06092019::Feature#100::Inventory Transfer
function add_stock_transfer($Items, $location_from, $location_to, $date_, $adj_type, $reference, $memo_)
{
    
	global $Refs;

	begin_transaction();
	$args = func_get_args();
	$args = (object)array_combine(array('Items', 'location_from', 'location_to', 
	'date_', 'adj_type', 'reference', 'memo_'), $args);
	$args->trans_no = 0;
	hook_db_prewrite($args, ST_LOCSEND);

	//First add to the master table
	$transfer_id = add_inv_loc_transfer(ST_LOCSEND, 0, $date_, $reference, $location_from, $location_to, $memo_, $adj_type);

	foreach ($Items as $line_item)
	{
		add_stock_transfer_item($transfer_id, $line_item->stock_id, $line_item->quantity);
	}

	add_comments(ST_LOCSEND, $transfer_id, $date_, $memo_);

	$Refs->save(ST_LOCSEND, $transfer_id, $reference);
	
	add_wf_request(ST_LOCSEND, $transfer_id);
	
	add_audit_trail(ST_LOCSEND, $transfer_id, $date_);

	
	$args->trans_no = $transfer_id;
	hook_db_postwrite($args, ST_LOCSEND);

	commit_transaction();

	return $transfer_id;
}

//-------------------------------------------------------------------------------------------------------------

// add 2 stock_moves entries for a stock transfer
// $date_ is display date (not sql)
// std_cost is in HOME currency
// it seems the standard_cost field is not used at all
//02092019::Feature#100::Inventory Transfer - NEW
function add_stock_transfer_item($transfer_id, $stock_id, $quantity)
{
    //add to inv_loc_transfer_details
    add_inv_loc_transfer_details(ST_LOCSEND, $stock_id, $transfer_id, 0, $quantity);
}


function get_inv_loc_transfer($trans_no, $trans_type=ST_LOCSEND)
{
    $result = get_inv_loc_transfer_items($trans_no, $trans_type);
    if (db_num_rows($result) < 1)
    {
        display_db_error("transfer with less than 2 items : $trans_no", "");
    }
    
    // this function is very bad that it assumes that 1st record and 2nd record contain the
    // from and to locations - if get_stock_moves uses a different ordering than trans_no then
    // it will bomb
    $move1 = db_fetch($result);
    $move2 = db_fetch($result);
    
    // return an array of (From, To)
    if ($move1['trans_qty'] < 0)
        return array($move1, $move2);
        else
            return array($move2, $move1);
}


//-------------------------------------------------------------------------------------------------------------

function get_inv_loc_transfer_items($trans_no, $trans_type=ST_LOCSEND)
{
    $result = get_inv_loc_transfer_moves($trans_type, $trans_no);
    error_log("db_num_rows()-222---".db_num_rows($result));
    if (db_num_rows($result) == 0)
    {
        return null;
    }
    
    return $result;
}

//-------------------------------------------------------------------------------------------------------------
//Void stock transfer send
function void_stock_transfer($type_no)
{
    hook_db_prevoid(ST_LOCSEND, $type_no);
    //update quantities in 0_inv_loc_transfer_details
    reset_loc_transfer_details(ST_LOCSEND, $type_no);
}
//-------------------------------------------------------------------------------------------------------------

?>