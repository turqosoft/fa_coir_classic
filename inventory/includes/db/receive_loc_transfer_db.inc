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
//02092019::Feature#3::Inventory Transfer - NEW
function add_receive_loc_transfer($trans_no, $date_, $reference, $location_from, $location_to, $memo)
{
    add_inv_loc_transfer(ST_LOCTRANSFER, $trans_no, $date_, $reference, $location_from, $location_to, $memo);
    
//     add_stock_transfer_receive_item($trans_no, $stock_id, $location_from,$location_to,
//         $date_, ST_LOCTRANSFER, $reference, $receive_qty,$transfer_type,$send_qty,$memo,$transfer_id);
}
// -------------------------------------------------------------------------------------------------------------
function add_stock_transfer_receive_item($trans_no, $stock_id, $location_from, $location_to,
    $date_, $type, $reference, $receive_qty,$transfer_type,$send_qty,$memo,$transfer_id)
{
    //add to inv_loc_transfer
//      add_inv_loc_transfer(ST_LOCTRANSFER, $trans_no, $date_,$reference, $location_from,
//         $location_to,  $memo, $send_qty,$transfer_type);
    //add to inv_loc_transfer_details
    add_inv_loc_transfer_details(ST_LOCTRANSFER, $stock_id, $transfer_id,$trans_no,$send_qty, $receive_qty);
    
    
    add_stock_move(ST_LOCTRANSFER, $stock_id, $trans_no, $location_from,
        $date_, $reference, -$receive_qty, 0, $transfer_type);
    
    add_stock_move(ST_LOCTRANSFER, $stock_id, $trans_no, $location_to,
        $date_, $reference, $receive_qty, 0, $transfer_type);
}

function get_send_location($trans_no)
{
    $sql = "SELECT DISTINCT ".TB_PREF."inv_loc_transfer.*,
		from_loc.location_name as from_location_name, to_loc.location_name as to_location_name
		FROM ".TB_PREF."inv_loc_transfer, ".TB_PREF."locations from_loc, ".TB_PREF."locations to_loc
		WHERE id=".db_escape($trans_no)."
		AND from_loc.loc_code = ".TB_PREF."inv_loc_transfer.from_loc
        AND to_loc.loc_code = ".TB_PREF."inv_loc_transfer.to_loc";
    
    error_log(sprintf(_("YIS::receive_loc_transfer_db.inc::get_send_location()::SQL# :: %s "), $sql));
    $result = db_query($sql, "Send Location Transfer could not be retrieved");
    return db_fetch($result);
}

?>