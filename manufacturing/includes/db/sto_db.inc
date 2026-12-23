<?php

/**********************************************************************
 YIS::Added::23022017
 * 16092019::Feature#101::v3 Enhancement - Packing & Stuffing
 * 01122019::Bug #143::Unable to cancel/delete a stuffing order
 * 05122019::Bug #146 - Modify stuffing order not updating reference number
 ***********************************************************************/
// ----------------------------------------------------------------------------------------
function delete_sto($po)
{
    begin_transaction();
    hook_db_prevoid($po, ST_SALESORDER_STUFFING);
    $sql = "DELETE FROM ".TB_PREF."stuffing_order_header WHERE order_no=".db_escape($po);
    error_log("sto_db.inc::delete_sto()::SQL1:: " . $sql);
    db_query($sql, "The order header could not be deleted");
    
    $sql = "DELETE FROM ".TB_PREF."stuffing_order_details WHERE order_no =".db_escape($po);
    error_log("sto_db.inc::delete_sto()::SQL2:: " . $sql);
    db_query($sql, "The order detail lines could not be deleted");
    
    //Delete any workflow requests associated with this
    delete_wf_request(ST_SALESORDER_STUFFING, $po);
    
    //YIS Modification
    add_audit_trail(ST_SALESORDER_STUFFING, $po, Today(), "Stuffing Order Deleted", ST_AUDIT_DELETE);
    commit_transaction();
}
// ----------------------------------------------------------------------------------------

function add_sto(&$po_obj)
{
    global $Refs;

    begin_transaction();
    hook_db_prewrite($po_obj, ST_SALESORDER_STUFFING);

    /* Insert to stuffing order header record */

    $sql = "INSERT INTO " . TB_PREF . "stuffing_order_header (trans_type,tran_date,required_by,reference,loc_code,delivery_address,
    supplier_id ,created_by,created_at
             ) VALUES(";
    $sql .= db_escape(ST_SALESORDER_STUFFING) . ",'" . date2sql($po_obj->orig_order_date) . "', '" . date2sql($po_obj->due_date) . "',
 " . db_escape($po_obj->reference) . ",  " . db_escape($po_obj->Location) . ", 
" . db_escape($po_obj->delivery_address) . ", " . db_escape($po_obj->supplier_id) . ", " . $_SESSION["wa_current_user"]->user . "," . "now())";

    db_query($sql, "The stuffing order header record could not be inserted");

    /* Get the auto increment value of the order number created from the sql above */
    $po_obj->order_no = db_insert_id();
    /* Insert the stuffing order detail records */
    foreach ($po_obj->line_items as $line_no => $po_line) {
        $sql = "INSERT INTO " . TB_PREF . "stuffing_order_details (order_no,so_id, sod_id, stk_code,
                         description, unit_price, quantity,package_quantity,
                            units , packages,marks, so_slno,
                                 buyer_order_no) VALUES (";
        $sql .= $po_obj->order_no . "," . $po_line->sales_order_no . "," . $po_line->sales_order_detail_no . ", 
                        " . db_escape($po_line->stock_id) . ",
                    " . db_escape($po_line->item_description) . "," . db_escape($po_line->price) . ", " . db_escape($po_line->quantity) . ",
 " . db_escape($po_line->pkg_quantity) . "," . db_escape($po_line->units) . "," . db_escape($po_line->packages) . ",
 " . db_escape($po_line->comments) . "," . db_escape($po_line->so_slno) . ", " . db_escape($po_line->buyer_order_no) . ")";
        db_query($sql, "service order detail records could not be inserted");
        $po_obj->line_items[$line_no]->po_detail_rec = db_insert_id();
    }
    
    $Refs->save(ST_SALESORDER_STUFFING, $po_obj->order_no, $po_obj->reference);

    add_wf_request(ST_SALESORDER_STUFFING, $po_obj->order_no, $po_obj->supplier_id);

    add_comments(ST_SALESORDER_STUFFING, $po_obj->order_no, $po_obj->orig_order_date, $po_obj->Comments, $po_obj->Misc);
    add_audit_trail(ST_SALESORDER_STUFFING, $po_obj->order_no, $po_obj->orig_order_date);
    hook_db_postwrite($po_obj, ST_SALESORDER_STUFFING);
    commit_transaction();

    return $po_obj->order_no;
}

// //----------------------------------------------------------------------------------------
//05122019::Bug #146 - Modify stuffing order not updating reference number
function update_sto(&$po_obj)
{
    begin_transaction();
    hook_db_prewrite($po_obj, ST_SALESORDER_STUFFING);

        $sql = "UPDATE " . TB_PREF . "stuffing_order_header SET 
    loc_code=" . db_escape($po_obj->Location) . ",
    reference=" . db_escape($po_obj->reference) . ",
    supplier_id=" . db_escape($po_obj->supplier_id) . ",
    tran_date='" . date2sql($po_obj->orig_order_date) . "',
    required_by='" . date2sql($po_obj->due_date) . "',
    delivery_address=" . db_escape($po_obj->delivery_address) . ",
    updated_by = " . $_SESSION["wa_current_user"]->user . ",
    updated_at = now()";

    $sql .= " WHERE order_no = " . $po_obj->order_no;

    // error_log(sprintf(_("YIS::sto_db.inc::update_sto()::SQL#***:: %s "), $sql));
    db_query($sql, "The stuffing order could not be updated");

    $sql = "DELETE FROM " . TB_PREF . "stuffing_order_details WHERE order_no=" . db_escape($po_obj->order_no);

    // error_log(sprintf(_("YIS::sto_db.inc::update_sto()::Delete SQL#***:: %s "), $sql));
    db_query($sql, "could not delete old stuffing order details");

    /* Now Update the stuffing order detail records */
    foreach ($po_obj->line_items as $line_no => $po_line) {
        $sql = "INSERT INTO " . TB_PREF . "stuffing_order_details (order_no,so_id, sod_id, stk_code,
                         description, unit_price, quantity,package_quantity,
                            units , packages,marks, so_slno,
                                 buyer_order_no) VALUES (";
        $sql .= $po_obj->order_no . "," . $po_line->sales_order_no . "," . $po_line->sales_order_detail_no . ",
                        " . db_escape($po_line->stock_id) . ",
                    " . db_escape($po_line->item_description) . "," . db_escape($po_line->price) . ", " . db_escape($po_line->quantity) . ",
 " . db_escape($po_line->pkg_quantity) . "," . db_escape($po_line->units) . "," . db_escape($po_line->packages) . ",
 " . db_escape($po_line->comments) . "," . db_escape($po_line->so_slno) . ", " . db_escape($po_line->buyer_order_no) . ")";
//         error_log(sprintf(_("YIS::so_db.inc::update_so()::Insert SQL#***:: %s "), $sql));
        db_query($sql, "stuffing order detail records could not be inserted");
        
    }
    
    update_wf_request(ST_SALESORDER_STUFFING, $po_obj->order_no, ST_WF_OPEN, $po_obj->supplier_id, $po_obj->dimension_id);

    update_comments(ST_SALESORDER_STUFFING, $po_obj->order_no, $po_obj->orig_order_date, $po_obj->Comments, $po_obj->Misc);

    add_audit_trail($po_obj->trans_type, $po_obj->order_no, Today(), _("Updated."));
    hook_db_postwrite($po_obj, ST_SALESORDER_STUFFING);
    commit_transaction();

    return $po_obj->order_no;
}

function update_sto_stuffing(&$po_obj)
{
    begin_transaction();
    hook_db_prewrite($po_obj, ST_SALESORDER_STUFFING);
    
    /* Now Update the stuffing order detail records */
    foreach ($po_obj->line_items as $line_no => $po_line) {
        if ($po_line->receive_pkg_qty > 0)
        {
            $sql = "UPDATE " . TB_PREF . "stuffing_order_details SET quantity_stuffed = " . $po_line->quantity . 
            " ,package_quantity_stuffed = package_quantity_stuffed + " . $po_line->receive_pkg_qty
            . " WHERE id = " . $po_line->po_detail_rec;
//             error_log(sprintf(_("YIS::so_db.inc::update_sto_stuffing()::UPDATE SQL#***:: %s "), $sql));
            db_query($sql, "stuffing order detail records could not be updated");
            
            //Insert the stuffing details into stuffing history table
            $sql = "INSERT INTO " . TB_PREF . "stuffing_details_history (sto_id,stod_id, so_id, sod_id, stk_code,
                         description, unit_price, quantity,package_quantity,
                            units , packages,marks, so_slno,
                                 buyer_order_no, quantity_stuffed, package_quantity_stuffed, created_by, created_at) VALUES (";
            $sql .= $po_obj->order_no . "," . $po_line->po_detail_rec . "," . $po_line->sales_order_no . "," . $po_line->sales_order_detail_no . ",
                        " . db_escape($po_line->stock_id) . ",
                    " . db_escape($po_line->item_description) . "," . db_escape($po_line->price) . ", " . db_escape($po_line->quantity) . ",
                     " . db_escape($po_line->pkg_quantity) . "," . db_escape($po_line->units) . "," . db_escape($po_line->packages) . ",
                     " . db_escape($po_line->comments) . "," . db_escape($po_line->so_slno) . ", " . db_escape($po_line->buyer_order_no) 
                     . ", " . db_escape($po_line->quantity) . ", " . db_escape($po_line->receive_pkg_qty) . "," 
                         . $_SESSION["wa_current_user"]->user . ",now())";
//             error_log(sprintf(_("YIS::so_db.inc::update_sto_stuffing()::Insert SQL#***:: %s "), $sql));
            db_query($sql, "stuffing order detail history records could not be inserted");
        }
    }
    update_comments(ST_SALESORDER_STUFFING, $po_obj->order_no, $po_obj->orig_order_date, $po_obj->Comments, $po_obj->Misc);
    add_audit_trail($po_obj->trans_type, $po_obj->order_no, Today(), _("Updated."));
    hook_db_postwrite($po_obj, ST_SALESORDER_STUFFING);
    commit_transaction();
}

function get_stuffing_history($order_no)
{
    $sql = "SELECT " . TB_PREF . "stuffing_details_history.*
		FROM " . TB_PREF . "stuffing_details_history
		WHERE sto_id =" . db_escape($order_no);
        $sql .= " ORDER BY sto_id, stod_id";
//     error_log("sto_db.inc::::get_stuffing_history():::::" . $order_no);
    return db_query($sql, "Stuffing details history could not be retrieved");
}

// -------------------
function read_sto($order_no, &$order, $open_items_only = false)
{
    global $Refs;
    $selected_orders = $_SESSION['selected_orders'];

    foreach ($selected_orders as $val) {
        $order->sales_order = $val;
        $order->reference = $Refs->get_next(ST_SALESORDER_STUFFING);
        $order->order_no = 0;
        $order->orig_order_date = new_doc_date();
        $order->req_del_date = add_days(new_doc_date(), 10);
        $order_header = get_sales_order_header($val, ST_SALESORDER);
        $result = get_sales_order_details($val, ST_SALESORDER);
        while ($order_item = db_fetch($result)) {
            $stock_id = $order_item["stk_code"];
            $order_qty = $order_item["quantity"];
            $order_pkg_qty = $order_item["package_quantity"];
            $order_item_name = $order_item["description"];

            $uom = $order_item["units"];
            $req_del_date = new_doc_date();
            $service_item_code = get_company_pref('default_stuffing_item');
            $stock_item = get_item($service_item_code);
            $service_item_description = $stock_item["description"];
            $price = $stock_item["actual_cost"]; // service item price
            $marks = $order_item["marks"];
            $buyer_order_no = $order_header['customer_ref'];
            $so_slno = $order_item['slno'];
            $order->add_to_order($order->lines_on_order, $stock_id, $order_qty, $order_item_name, 
                $marks, $price, $uom, $req_del_date, 0, 0, 0, 0, 0, 
                $service_item_code, $service_item_description, 
                $order_pkg_qty, 0, 0, $order_item["packages"],
                $order->sales_order, $order_item["id"],
                $buyer_order_no, $so_slno);
        }
    }
}

// ---------------------------------------------------------------------------------------------------------------------
function read_sto_header($order_no, &$order)
{
    // error_log("inside of sto_db.inc::::read_sto_header():::::" . $order_no);
    $sql = "SELECT " . TB_PREF . "stuffing_order_header.*, " . TB_PREF . "suppliers.supp_name, " . TB_PREF . "suppliers.tax_group_id,
   		" . TB_PREF . "suppliers.curr_code, " . TB_PREF . "locations.location_name
		FROM " . TB_PREF . "stuffing_order_header, " . TB_PREF . "suppliers, " . TB_PREF . "locations
		WHERE " . TB_PREF . "stuffing_order_header.supplier_id = " . TB_PREF . "suppliers.supplier_id
		AND " . TB_PREF . "locations.loc_code =" . TB_PREF . "stuffing_order_header.loc_code
		AND " . TB_PREF . "stuffing_order_header.order_no = " . db_escape($order_no);

//     error_log(sprintf(_("YIS::so_db.inc::read_sto_header()::SQL#***:: %s "), $sql));

    $result = db_query($sql, "The order cannot be retrieved");

    if (db_num_rows($result) == 1) {

        $myrow = db_fetch($result);

        $order->trans_type = ST_SALESORDER_STUFFING;
        $order->order_no = $order_no;

        $order->set_supplier($myrow["supplier_id"], $myrow["supp_name"], $myrow["curr_code"], $myrow['tax_group_id'], $myrow["tax_included"]);

        $order->credit = get_current_supp_credit($order->supplier_id);

        $order->orig_order_date = sql2date($myrow["tran_date"]);
        $order->due_date = sql2date($myrow["required_by"]);
        // $order->Comments = $myrow["comments"];
        $order->Location = $myrow["loc_code"];
        // $order->supp_ref = $myrow["requisition_no"];
        $order->reference = $myrow["reference"];
        $order->delivery_address = $myrow["delivery_address"];
        
        $misc = get_comments(ST_SALESORDER_STUFFING, $order_no);
        while ($myrow = db_fetch($misc)) {
            $order->misc .= $myrow['misc_'];
            $order->Comments .= $myrow["memo_"];
        }
        

        return true;
    }

    display_db_error("FATAL : duplicate stuffing order found", "", true);
    return false;
}

//01122019::Bug #143::Unable to cancel/delete a stuffing order
function read_sto_items($order_no, &$order, $open_items_only = false)
{
    $sql = "SELECT " . TB_PREF . "stuffing_order_details.*
		FROM " . TB_PREF . "stuffing_order_details
		LEFT JOIN " . TB_PREF . "stock_master
		ON " . TB_PREF . "stuffing_order_details.stk_code=" . TB_PREF . "stock_master.stock_id
		WHERE order_no =" . db_escape($order_no);

    if ($open_items_only)
        $sql .= " ORDER BY id";
    $result = db_query($sql, "The lines on the purchase order cannot be retrieved");

    if (db_num_rows($result) > 0) {

        while ($myrow = db_fetch($result)) {
            if (is_null($myrow["units"])) {
                $units = "";
            } else {
                $units = $myrow["units"];
            }

            $service_item_code = get_company_pref('default_stuffing_item');
            $stock_item = get_item($service_item_code);
            $service_item_description = $stock_item["description"];
            if ($order->add_to_order($order->lines_on_order, $myrow["stk_code"], $myrow["quantity"],
                $myrow["description"], $myrow["marks"], $myrow["unit_price"], $myrow["units"], '', $myrow["quantity_inv"], $myrow["quantity_stuffed"], 0, 0, 0,
                $service_item_code, $service_item_description,
                $myrow["package_quantity"], $myrow["package_quantity_inv"],$myrow["package_quantity_stuffed"], $myrow["packages"],
                $myrow["so_id"], $myrow["sod_id"],
                $myrow["buyer_order_no"], $myrow["so_slno"])) {
                    $newline = &$order->line_items[$order->lines_on_order - 1];
                    $newline->po_detail_rec = $myrow["id"];
                    $newline->standard_cost = $myrow["unit_price"];
                }
        }
    } // end of checks on returned data set
}


// ----------------------------------------------------------------------------------------
function read_stuffing($order_no, &$order, $open_items_only = false)
{
    $result = read_sto_header($order_no, $order);

    if ($result)
        read_sto_items($order_no, $order, $open_items_only);
}
// ----------------------------------------------------------------------------------------

/*
 * Get all sales order details inside a stuffing order
 */
function get_sales_orders_in_sto($sto_id)
{
    $sql = "SELECT DISTINCT(stod.so_id), so.reference FROM ".TB_PREF."stuffing_order_details stod, ".TB_PREF."sales_orders so
		WHERE stod.so_id = so.order_no AND stod.order_no =" . db_escape($sto_id);
    return db_query($sql, "Stuffing order details coult not be retrieved.");
}

/*
 * Get all stuffing orders to which a sales order is associated
 */
function get_stuffing_orders_for_so($so_id)
{
    $sql = "SELECT DISTINCT(stod.order_no), sto.reference FROM ".TB_PREF."stuffing_order_details stod, ".TB_PREF."stuffing_order_header sto
		WHERE stod.order_no = sto.order_no AND stod.so_id =" . db_escape($so_id);
    return db_query($sql, "Stuffing order details coult not be retrieved.");
}

function get_sql_for_stuffing_order($sales_order_no=0)
{
    $sql = "SELECT ".TB_PREF."stuffing_order_header.*, stod.stk_code, stod.order_no as stodordno, loc.location_name, SUM(stod.quantity * stod.package_quantity) as quantity, SUM(stod.quantity_stuffed * stod.package_quantity) as quantity_stuffed
        FROM ".TB_PREF."stuffing_order_header, ".TB_PREF."stuffing_order_details stod,".TB_PREF."locations loc
		WHERE stod.order_no = ".TB_PREF."stuffing_order_header.order_no 
        AND loc.loc_code = ".TB_PREF."stuffing_order_header.loc_code ";
    
    $data_after = date2sql($_POST['StuffingAfterDate']);
    $date_before = date2sql($_POST['StuffingToDate']);
    
    if ($sales_order_no == 0 && strlen($_POST['OrderReference']) == 0) {
        $sql .= " AND ".TB_PREF."stuffing_order_header.tran_date >= '$data_after'";
        $sql .= " AND ".TB_PREF."stuffing_order_header.tran_date <= '$date_before'";
    }
    
    if (isset($_POST['StockLocation']) && $_POST['StockLocation'] != ALL_TEXT)
    {
        $sql .= " AND " .TB_PREF."stuffing_order_header.loc_code = ".db_escape($_POST['StockLocation']);
    }
    if (isset($_POST['OrderNumber']) && strlen($_POST['OrderNumber']) > 0)
    {
        $sql .= " AND " .TB_PREF."stuffing_order_header.order_no = ".db_escape($_POST['OrderNumber']);
    }
    if (isset($_POST['OrderReference']) && strlen($_POST['OrderReference']) > 0)
    {
        $sql .= " AND " .TB_PREF."stuffing_order_header.reference LIKE ".db_escape("%" . $_POST['OrderReference'] . "%");
    }
    
    
    if (isset($_POST['SelectStockFromList']) && $_POST['SelectStockFromList'] != ALL_TEXT)
    {
        $sql .= " AND stod.stk_code=".db_escape($_POST['SelectStockFromList']);
    }
    
    if ($sales_order_no > 0)
    {
        $sql .= " AND stod.so_id = " . $sales_order_no;
    }
    
    $sql .= " GROUP BY  ".TB_PREF."stuffing_order_header.order_no";
    
    $sql .= " ORDER BY  ".TB_PREF."stuffing_order_header.order_no DESC";
    
    
    
    error_log(sprintf(_("!!!!!!!!!!!!YIS::sto_db.inc::get_sql_for_stuffing_order()::SQL::: %s"), $sql));
    return $sql;
    
}

function get_so_ref_detals_for_stuffing($stuffing_order_no)
{
    $so_ref = '';
    $sql = "SELECT DISTINCT(so_id), so.reference
		FROM " . TB_PREF . "stuffing_order_details, " . TB_PREF . "sales_orders so
		WHERE " . TB_PREF . "stuffing_order_details.order_no = " . db_escape($stuffing_order_no)  . " AND so.order_no = " . TB_PREF . "stuffing_order_details.so_id";
    $result = db_query($sql, "Stuffing order details coult not be retrieved.");
    if (db_num_rows($result) > 0) {
        while ($myrow = db_fetch($result)) {
            $so_ref .= $myrow['reference'] . ",";
        }
    }
    return $so_ref;
}
function get_so_num_detals_for_stuffing($stuffing_order_no)
{
    $so_no = '';
    $sql = "SELECT " . TB_PREF . "stuffing_order_details.*
		FROM " . TB_PREF . "stuffing_order_details
		WHERE order_no =" . db_escape($stuffing_order_no);
    $result = db_query($sql, "Stuffing order details coult not be retrieved.");
    if (db_num_rows($result) > 0) {
        while ($myrow = db_fetch($result)) {
            $so_no .= $myrow[''] . ",";
        }
    }
    return $so_no;
}


//--------------------------------------------------------------------------------------
