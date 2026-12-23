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
// -------------------------------------------------------------------------------------------------------------
// 12082019::Feature#2::Material Tracking
function add_issue_materials($Items, $location_from, $location_to, $date_, $supplier_id, $reference, $memo_)
{
    // error_log("issuing_materials_db.inc:::::add_issue_materials()::22222::");
    global $Refs;

    begin_transaction();
    $args = func_get_args();
    $args = (object) array_combine(array(
        'Items',
        'location_from',
        'location_to',
        'date_',
        'supplier_id',
        'reference',
        'memo_'
    ), $args);
    $args->trans_no = 0;
    hook_db_prewrite($args, ST_ISSUEMATERIAL);

    $issue_id = get_next_trans_no(ST_ISSUEMATERIAL);
    foreach ($Items as $line_item) {
        add_issue_material_item($issue_id, $line_item->stock_id, $location_from, $location_to, $date_, 
            $supplier_id, $reference, $memo_, $line_item->quantity, $line_item->returnable);
        add_stock_transfer_issue_item($issue_id, $line_item->stock_id, $location_from,
            $location_to, $date_, ST_ISSUEMATERIAL, $reference, $line_item->quantity);
    }

    add_comments(ST_ISSUEMATERIAL, $issue_id, $date_, $memo_);

    $Refs->save(ST_ISSUEMATERIAL, $issue_id, $reference);

    add_wf_request(ST_ISSUEMATERIAL, $issue_id);
    add_audit_trail(ST_ISSUEMATERIAL, $issue_id, $date_);

    $args->trans_no = $issue_id;
    hook_db_postwrite($args, ST_ISSUEMATERIAL);

    commit_transaction();

    return $issue_id;
}

// -------------------------------------------------------------------------------------------------------------

// add 2 stock_moves entries for a stock transfer
// $date_ is display date (not sql)
// std_cost is in HOME currency
// it seems the standard_cost field is not used at all
function add_issue_material_item($issue_id, $stock_id, $location_from, $location_to, $date_, $supplier_id, $reference, $memo_, $quantity, $returnable)
{
    add_issued_material(ST_ISSUEMATERIAL, $location_from, $location_to, $reference, $memo_, $date_, $supplier_id, $issue_id, $stock_id, $quantity, $returnable);
}

// add 2 stock_moves entries for a stock transfer
function add_stock_transfer_issue_item($transfer_id, $stock_id, $location_from, $location_to,
    $date_, $type, $reference, $quantity)
{
    add_stock_move(ST_ISSUEMATERIAL, $stock_id, $transfer_id, $location_from,
        $date_, $reference, -$quantity, 0, $type);
    
    add_stock_move(ST_ISSUEMATERIAL, $stock_id, $transfer_id, $location_to,
        $date_, $reference, $quantity, 0, $type);
    
}

// -------------------------------------------------------------------------------------------------------------
function get_issuing_material($trans_no)
{
    $result = get_issuing_items($trans_no);

    if (db_num_rows($result) < 1) {
        display_db_error("transfer with less than 2 items : $trans_no", "");
    }

    // // this function is very bad that it assumes that 1st record and 2nd record contain the
    // // from and to locations - if get_stock_moves uses a different ordering than trans_no then
    // // it will bomb
    $move1 = db_fetch($result);
    $move2 = db_fetch($result);

    // return an array of (From, To)
    if ($move1['qty'] < 0)
        return array(
            $move1,
            $move2
        );
    else
        return array(
            $move2,
            $move1
        );
}

function get_material_issue($trans_no)
{
    $sql = "SELECT DISTINCT ".TB_PREF."issued_materials.*,
		loc_from.location_name as from_location_name, loc_to.location_name as to_location_name 
		FROM ".TB_PREF."issued_materials, ".TB_PREF."locations loc_from, ".TB_PREF."locations loc_to
		WHERE trans_no=".db_escape($trans_no)."
		AND loc_from.loc_code = ".TB_PREF."issued_materials.loc_from
        AND loc_to.loc_code = ".TB_PREF."issued_materials.loc_to";
		    
    $result = db_query($sql, "A material issue could not be retrieved");
    return db_fetch($result);
}

// //-------------------------------------------------------------------------------------------------------------
function get_issuing_items($trans_no)
{
    $result = get_issued_materials(ST_ISSUEMATERIAL, $trans_no);

    if (db_num_rows($result) == 0) {
        return null;
    }
    return $result;
}

// -------------------------------------------------------------------------------------------------------------

?>