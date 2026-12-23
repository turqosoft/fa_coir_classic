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
// 12082019::Feature#2::Material Tracking - NEW
//18112019::Bug #128 - Material return saving each line item as different transaction with same reference but with different trans no.

//18112019::Bug #128 - Material return saving each line item as different transaction with same reference but with different trans no.
function add_return_issue_materials($return_trans_no, $stock_id, $issued_qty, $return_qty, $location_from, $date_, $supplier_id, $reference, $memo, $issue_id, $location_to)
{
    add_return_material_item($return_trans_no, $stock_id, $location_from, $date_, 
        $supplier_id, $reference, $issued_qty, $return_qty, $memo, $issue_id, $location_to);
    add_stock_transfer_return_item($return_trans_no, $stock_id, $location_from,
        $location_to, $date_, ST_ISSUEMATERIAL_RETURN, $reference, $return_qty);
}

// -------------------------------------------------------------------------------------------------------------
function add_return_material_item($trans_no, $stock_id, $location_from, $date_, $supplier_id, $reference, $issued_qty, $return_qty, $memo, $issue_id, $location_to)
{
    add_return_issued_material(ST_ISSUEMATERIAL_RETURN, $location_from, $reference, $date_, $supplier_id, $trans_no, $stock_id, $issued_qty, $return_qty, $memo, $issue_id, $location_to);
}

// add 2 stock_moves entries for a stock transfer
function add_stock_transfer_return_item($transfer_id, $stock_id, $location_from, $location_to,
    $date_, $type, $reference, $quantity)
{
    add_stock_move(ST_ISSUEMATERIAL_RETURN, $stock_id, $transfer_id, $location_from,
        $date_, $reference, -$quantity, 0, $type);
    
    add_stock_move(ST_ISSUEMATERIAL_RETURN, $stock_id, $transfer_id, $location_to,
        $date_, $reference, $quantity, 0, $type);
    
}

?>