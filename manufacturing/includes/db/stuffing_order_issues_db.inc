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
 * 16092019::Feature#101::v3 Enhancement - Packing & Stuffing
 */
function add_stuffing_order_issue($so_stuffed_id, $ref, $issue_type, $items, $location, $date_, $memo_='')
{
    global $Refs;

    begin_transaction();
    $args = func_get_args();
    $args = (object) array_combine(array(
        'woid',
        'ref',
        'to_work_order',
        'items',
        'location',
        'date_',
        'memo_'
    ), $args);
    $args->trans_no = 0;
    hook_db_prewrite($args, ST_STUFFINGORDER_ISSUE);
    // $stuffed_id = get_next_trans_no(ST_STUFFINGORDER_ISSUE);
    $trans_type = ST_STUFFINGORDER_ISSUE;
    // insert the actual Stuffing Order issue
    $sql = "INSERT INTO " . TB_PREF . "stuffing_order_issue (so_stuffed_id, 
        reference, trans_type ,issue_date, loc_code, issue_type,notes, created_by, created_at)
		VALUES (" . db_escape($so_stuffed_id) . ", " . db_escape($ref) . ", " . db_escape($trans_type) . ", '" . date2sql($date_) . "',
 " . db_escape($location) . ", " . db_escape($issue_type) . "," . db_escape($memo_) . "," . $_SESSION["wa_current_user"]->user . "," . "now())";

    db_query($sql, "The stuffing  order issue could not be added");

    $number = db_insert_id();

    foreach ($items as $item) {
        
        $items = get_item($item->stock_id);
        $item_class = $items['item_class'];

        $sql = "INSERT INTO " . TB_PREF . "stuffing_order_issue_items (issue_id, stock_id, qty_issued,rate)
			VALUES (" . db_escape($number) . ", " . db_escape($item->stock_id) . ", " . db_escape($item->quantity) . "," . db_escape($item->standard_cost) . ")";
        
//         if ($issue_type == 0)
//             $item->quantity = -1 * $item->quantity;

        // Chaitanya: Stamp the standard_cost
        $standard_cost = get_standard_cost($item->stock_id);
        
        if ($item_class != 'F') {//Anything other than finished goods
            // insert a -ve stock move for each item
            //location is the from location where items are issued
            add_stock_move(ST_STUFFINGORDER_ISSUE, $item->stock_id, $number, $location, $date_, $memo_, -1 * $item->quantity, $standard_cost);
        } else {
            add_stock_move(ST_STUFFINGORDER_ISSUE, $item->stock_id, $number, $location, $date_, $memo_,  -1 * $item->quantity, $standard_cost);
            //tolocation will be the location available in the stuffing order
            $sto_header = get_stuffing_order_header($so_stuffed_id, ST_SALESORDER_STUFFING);
            add_stock_move(ST_STUFFINGORDER_ISSUE, $item->stock_id, $number, $sto_header['loc_code'], $date_, $memo_,  $item->quantity, $standard_cost);
        }
        // error_log("0_stuffing_order_issue_items SQL::$$$$$$$$$$$$$$$$$:::".$sql);
        db_query($sql, "A stuffing order issue item could not be added");
    }

    if ($memo_)
        add_comments(ST_STUFFINGORDER_ISSUE, $number, $date_, $memo_);

    $Refs->save(ST_STUFFINGORDER_ISSUE, $number, $ref);
    add_audit_trail(ST_STUFFINGORDER_ISSUE, $number, $date_, _("Issue against Stuffing Order"), ST_AUDIT_NEW);
    $args->trans_no = $number;
    hook_db_postwrite($args, ST_STUFFINGORDER_ISSUE);
    commit_transaction();
    return $number;
}

function add_stuffing_order_return_header($so_stuffed_id, $reference, $date_, $location, $issue_type, $memo_="")
{
    global $Refs;
    
    $trans_type = ST_STUFFINGORDER_ISSUE_RETURN;
    // insert the actual Stuffing Order issue
    $sql = "INSERT INTO " . TB_PREF . "stuffing_order_issue (so_stuffed_id,
        reference, trans_type ,issue_date, loc_code, issue_type,notes, created_by, created_at)
		VALUES (" . db_escape($so_stuffed_id) . ", " . db_escape($reference) . ", " . db_escape($trans_type) . ", '" . date2sql($date_) . "',
 " . db_escape($location) . ", " . db_escape($issue_type) . "," . db_escape($memo_) . "," . $_SESSION["wa_current_user"]->user . "," . "now())";
    
    // error_log("stuffing_order_issue_return SQL::#################::11111:".$sql);
    db_query($sql, "The stuffing  order return could not be added");
    
    $trans_no = db_insert_id();
    
    if ($memo_)
        add_comments(ST_STUFFINGORDER_ISSUE_RETURN, $trans_no, $date_, $memo_);
        
    $Refs->save(ST_STUFFINGORDER_ISSUE_RETURN, $trans_no, $reference);
        
    add_audit_trail(ST_STUFFINGORDER_ISSUE_RETURN, $trans_no, $date_, _("Stuffing Order Issue Return "), ST_AUDIT_NEW);
    
    return $trans_no;
}
// --------------------------------------------------------------------------------------------------------------------
function add_stuffing_order_return($issue_detail_id, $location, $date_, $memo_, $stock_id, $qty_issued, $return_qty, $trans_no, $standard_cost = 0)
{
    // // insert a -ve stock move for each item
    add_stock_move(ST_STUFFINGORDER_ISSUE_RETURN, $stock_id, $trans_no, $location, $date_, $memo_, $return_qty, $standard_cost);

    $sql = "INSERT INTO " . TB_PREF . "stuffing_order_issue_items (issue_id, stock_id, qty_issued,return_qty,rate)
			VALUES (" . db_escape($trans_no) . ", " . db_escape($stock_id) . ", " . db_escape($qty_issued) . ",
             " . db_escape($return_qty) . "," . db_escape($standard_cost) . ")";
    // error_log("0_stuffing_order_issue_items SQL::$$$$$$$$$$$$$$$$$:::".$sql);
    db_query($sql, "A stuffing order issue item could not be added");

    // Update the return quantity in the corresponding issue
    $sql = "UPDATE " . TB_PREF . "stuffing_order_issue_items SET  return_qty = return_qty + " . db_escape($return_qty) 
    . " WHERE id = " . db_escape($issue_detail_id);
//     error_log("stuffing_order_issues_db.inc::add_stuffing_order_return()::SQL:: " . $sql);
    db_query($sql, "A stuffing order issue detail item for return quantity could not be updated");
}

// --------------------------------------------------------------------------------------------------------------------
function get_stuffing_orders_header($order_no)
{
    $sql = "SELECT soh.*,location_name,supp_name
            FROM " . TB_PREF . "stuffing_order_header soh," . TB_PREF . "suppliers supp 
 , " . TB_PREF . "locations loc  WHERE soh.order_no=" . db_escape($order_no) . " 
   AND loc.loc_code= soh.loc_code AND supp.supplier_id= soh.supplier_id GROUP BY  soh.order_no  ";

    // error_log(sprintf(_("YIS::stuffing_order_issues_db.inc::get_stuffing_orders_header()::SQL:: %s "), $sql));
    return db_query($sql, "The stuffing order issue items could not be retrieved");
}

function get_stuffing_order_issued($issue_no, $type)
{
    // error_log("inside get_stuffing_order_issue-----issue number------".$issue_no);
    $sql = "SELECT soi.*,loc.location_name FROM " . TB_PREF . "stuffing_order_issue soi," . TB_PREF . "locations loc
   WHERE soi.issue_no=" . db_escape($issue_no) . " AND soi.trans_type=" . db_escape($type) . " AND loc.loc_code = soi.loc_code  ";
//     error_log(sprintf(_("YIS::stuffing_order_issues_db.inc::get_stuffing_order_issue()::SQL:: %s "), $sql));

    $result = db_query($sql, "The stuffing order issue items could not be retrieved");
    return db_fetch($result);
}

function get_stuffing_order_issue_items($issue_no)
{
    $sql = "SELECT soit.*,sm.description,sm.units  
    FROM " . TB_PREF . "stuffing_order_issue_items soit," . TB_PREF . "stock_master sm
   WHERE soit.issue_id=" . db_escape($issue_no) . " AND sm.stock_id = soit.stock_id";
//     error_log(sprintf(_("YIS::stuffing_order_issues_db.inc::get_stuffing_order_issue_items()::SQL:: %s "), $sql));
    return db_query($sql, "The stuffing order issue items could not be retrieved");
}

function get_stuffing_order_issue_items_return_details($issue_no)
{
    $sql = "SELECT soh.order_no as order_no,soh.reference as ref ,soh.supplier_id,soi.*, soit.* 
    FROM " . TB_PREF . "stuffing_order_header soh, " . TB_PREF . "stuffing_order_issue soi, " . TB_PREF . "stuffing_order_issue_items soit
   WHERE soit.issue_id=" . db_escape($issue_no) . "AND soi.issue_no = soit.issue_id  AND soh.order_no = soi.so_stuffed_id ";
//     error_log(sprintf(_("YIS::stuffing_order_issues_db.inc::get_stuffing_order_issue_items_return_details()::SQL:: %s "), $sql));
    return db_query($sql, "The stuffing order issue items could not be retrieved");
}

// 16092019::Feature#4:Packing and stuffing
function get_sql_for_issued_stuffing_order()
{
    $sql = "SELECT soh.order_no as order_no,soh.reference as ref ,soh.supplier_id,soi.*, soit.*
        FROM " . TB_PREF . "stuffing_order_header soh, " . TB_PREF . "stuffing_order_issue soi, " . TB_PREF . "stuffing_order_issue_items soit
		WHERE soi.so_stuffed_id = soh.order_no ";

    $data_after = date2sql($_POST['StuffingAfterDate']);
    $date_before = date2sql($_POST['StuffingToDate']);

    $sql .= " AND soh.tran_date >= '$data_after'";
    $sql .= " AND soh.tran_date <= '$date_before'";

    if (isset($_POST['StockLocation']) && $_POST['StockLocation'] != ALL_TEXT) {
        $sql .= " AND loc_code = " . db_escape($_POST['StockLocation']);
    }
    if (isset($_POST['OrderNumber']) && strlen($_POST['OrderNumber']) > 0) {
        $sql .= " AND order_no = " . db_escape($_POST['OrderNumber']);
    }

    if (isset($_POST['SelectStockFromList']) && $_POST['SelectStockFromList'] != ALL_TEXT) {
        $sql .= " AND stock_id=" . db_escape($_POST['SelectStockFromList']);
    }
    
    $sql .= " GROUP BY  soi.issue_no";
    
    $sql .= " ORDER BY  soi.issue_no DESC";
    

    // error_log(sprintf(_("!!!!!!!!!!!!YIS::stuffing_order_issues_db.inc::get_sql_for_issued_stuffing_order()::SQL::: %s"), $sql));
    return $sql;
}

function get_stuffing_order_issue_items_return($id = 0)
{
    $sql = "SELECT soit.qty_issued as qty_issued ,SUM(soit.return_qty) as returned_qty,soit.issue_id
    FROM " . TB_PREF . "stuffing_order_issue_items soit
    WHERE soit.issue_id=" . db_escape($id) . "
    ORDER BY soit.issue_id  ";

    // error_log("inventory_db.inc::::get_return_materials()::SQL:##############::" . $sql);
    return db_query($sql, "Could not get return materials");
}

function get_stuffing_order_issue($issue_id)
{
    $sql = "SELECT soi.*, soit.*, sm.description as itemname, sm.units as itemunits, sc.description as categoryname
            FROM " . TB_PREF . "stuffing_order_issue soi," . TB_PREF . "stuffing_order_issue_items soit, " . TB_PREF . "stock_master sm," . TB_PREF . "stock_category sc
                    WHERE soi.so_stuffed_id =" . db_escape($issue_id) . " AND soit.issue_id = soi.issue_no AND sm.stock_id= soit.stock_id AND sc.category_id = sm.category_id";

//     error_log(sprintf(_("YIS::sto_db.inc::get_stuffing_order_issue()::SQL:: %s "), $sql));
    return db_query($sql, "The stuffing order issue items could not be retrieved");
}
?>