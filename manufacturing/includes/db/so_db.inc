<?php
/**********************************************************************
 YIS::Added::23022017
 17052017::Ticket#274-Ability to clone a service order
 26052017::Ticket#281-Associate Service order to Workflow approval
 10062017::Ticket#295: PO Inquiry & Service Order Inquiry - Show Dimension Memo in a column
 12062017::Ticket#299-Ability to do wilcard search with Project Name on all inquiry screens
 29072017::Ticket#361:: Capture item weight in Service Order Transactions
 26082017::Ticket#389: Ability to create Service Order from Sales Order
 01092017::Ticket#393: Multi Step GRN for Service Order - NEW method: get_sql_for_landed_so_items($order_no=0, $outstanding=false, $approved=false)
 15092017::Ticket#412: Service Order Landing - Do not allow landing conditions
 02102017::Ticket#437: Project Inquiry - Show correct progress %
 27102017::Ticket#405: Service Orders Inquiry - Filter by Sales Order Reference & Show Sales Order Reference Column
 09012018::Ticket#550: Service order search with Sales reference throwing sql exception
 18012018::Ticket#555: Service order - total ordered quantity wrong
 06022018::Ticket#575: Sales order to Service Order showing wrong ordered quantity
 27032018::Ticket#636: Deleting service/purchase order not written to Audit Trail
 24092018::Ticket#866: Ability to close a service order v2
 08082019::Feature#8::Use Warp & Weft from master in Service Order
 23032020::Bug #222-SMS alert not being sent on manipulating a Service Order(New & Modify)
 12052020::Bug # 257 - [11]SQL error during search outstanding service order.
 ***********************************************************************/

//----------------------------------------------------------------------------------------
//27032018::Ticket#636: Deleting service/purchase order not written to Audit Trail
function delete_so($po)
{
    hook_db_prevoid($po, ST_SERVICEORDER);
    $sql = "DELETE FROM ".TB_PREF."service_orders WHERE order_no=".db_escape($po);
    db_query($sql, "The order header could not be deleted");

    $sql = "DELETE FROM ".TB_PREF."service_order_details WHERE order_no =".db_escape($po);
    db_query($sql, "The order detail lines could not be deleted");
    
    //Delete any workflow requests associated with this
    delete_wf_request(ST_SERVICEORDER, $po);
    
    //YIS Modification
    add_audit_trail(ST_SERVICEORDER, $po, Today(), "Service Order Deleted", ST_AUDIT_DELETE);
}

//24092018::Ticket#866: Ability to close a service order v2
function close_so($po)
{
    hook_db_prevoid($po, ST_SERVICEORDER);
    $sql = "UPDATE ".TB_PREF."service_orders SET is_closed = 1 WHERE order_no=".db_escape($po);
    db_query($sql, "The order header could not be closed");
    
    add_audit_trail(ST_SERVICEORDER, $po, Today(), "Service Order Closed", ST_AUDIT_MODIFY);
}

//----------------------------------------------------------------------------------------
//06032017::Associate projects
//29072017::Ticket#361:: Capture item weight in Service Order Transactions
//26082017::Ticket#389: Ability to create Service Order from Sales Order
//03102017::Ticket#433: Show service tax details in Service Order
//23032020::Bug #222-SMS alert not being sent on manipulating a Service Order
function add_so(&$po_obj)
{
    global $Refs;

    begin_transaction();
    hook_db_prewrite($po_obj, ST_SERVICEORDER);

    /* Insert to service order header record */
    $sql = "INSERT INTO " . TB_PREF . "service_orders (supplier_id, Comments, ord_date, required_by, reference, dimension_id,
     	into_stock_location, delivery_address, total, created_by, created_at, sales_order
             ) VALUES(";
    $sql .= db_escape($po_obj->supplier_id) . "," . db_escape($po_obj->Comments) . ",'" . date2sql($po_obj->orig_order_date) . "', '" . date2sql($po_obj->due_date) . "', " . db_escape($po_obj->reference) . ", " . db_escape($po_obj->dimension_id) . ", " . db_escape($po_obj->Location) . ", " . db_escape($po_obj->delivery_address) . ", " . db_escape($po_obj->get_trans_total()) . ", " . $_SESSION["wa_current_user"]->user . "," . "now()," . db_escape($po_obj->sales_order) . ")";

    db_query($sql, "The service order header record could not be inserted");

    /* Get the auto increment value of the order number created from the sql above */
    $po_obj->order_no = db_insert_id();

    /* Insert the service order detail records */
    foreach ($po_obj->line_items as $line_no => $po_line) {
        $sql = "INSERT INTO " . TB_PREF . "service_order_details (order_no, item_code, description, comments, required_by, 
                        unit_service_price,	quantity_ordered, unit_weight_ordered, service_item_code, service_item_description) VALUES (";
        $sql .= $po_obj->order_no . ", " . db_escape($po_line->stock_id) . "," . db_escape($po_line->item_description) . "," . db_escape($po_line->comments) . ",'" . date2sql($po_obj->due_date) . "'," . db_escape($po_line->price) . ", " . db_escape($po_line->quantity) . ", " . db_escape($po_line->unit_weight) . "," . db_escape($po_line->service_stock_id) . ", " . db_escape($po_line->service_item_description) . ")";

        db_query($sql, "One of the service order detail records could not be inserted");
        $po_obj->line_items[$line_no]->po_detail_rec = db_insert_id();
    }

    $Refs->save(ST_SERVICEORDER, $po_obj->order_no, $po_obj->reference);

    // 30092017::Ticket#432: Move Work Flow requests from Trigger to code
    add_wf_request(ST_SERVICEORDER, $po_obj->order_no, $po_obj->supplier_id, $po_obj->dimension_id);

    add_comments(ST_SERVICEORDER, $po_obj->order_no, $po_obj->orig_order_date, $po_obj->Comments, $po_obj->Misc);
    add_audit_trail(ST_SERVICEORDER, $po_obj->order_no, $po_obj->orig_order_date, _("Added"), ST_AUDIT_NEW);
    hook_db_postwrite($po_obj, ST_SERVICEORDER);
    commit_transaction();

    return $po_obj->order_no;
}

//----------------------------------------------------------------------------------------
//06032017::Associate projects
//29092017::Ticket#432: Move Work Flow requests from Trigger to code
//03102017::Ticket#433: Show service tax details in Service Order
//23032020::Bug #222-SMS alert not being sent on manipulating a Service Order
function update_so(&$po_obj)
{
    begin_transaction();
    hook_db_prewrite($po_obj, ST_SERVICEORDER);

    /* Update the purchase order header with any changes */
    $sql = "UPDATE " . TB_PREF . "service_orders SET comments=" . db_escape($po_obj->Comments) . ",
		        dimension_id= " . db_escape($po_obj->dimension_id) . ",
		into_stock_location=" . db_escape($po_obj->Location) . ",
		ord_date='" . date2sql($po_obj->orig_order_date) . "',
		        required_by='" . date2sql($po_obj->due_date) . "',
		delivery_address=" . db_escape($po_obj->delivery_address) . ",
		total=" . db_escape($po_obj->get_trans_total()) . ",
		updated_by = " . $_SESSION["wa_current_user"]->user . ",
		updated_at = now()";

    $sql .= " WHERE order_no = " . $po_obj->order_no;

    db_query($sql, "The service order could not be updated");

    $sql = "DELETE FROM " . TB_PREF . "service_order_details WHERE order_no=" . db_escape($po_obj->order_no);

    db_query($sql, "could not delete old service order details");

    /* Now Update the purchase order detail records */
    foreach ($po_obj->line_items as $po_line) {
        $sql = "INSERT INTO " . TB_PREF . "service_order_details (so_detail_item, order_no, item_code,
            		description, required_by, unit_service_price, quantity_ordered, quantity_received, comments, unit_weight_ordered
                        , service_item_code, service_item_description) VALUES (" . db_escape($po_line->po_detail_rec ? $po_line->po_detail_rec : 0) . "," . $po_obj->order_no . "," . db_escape($po_line->stock_id) . "," . db_escape($po_line->item_description) . ",'" . date2sql($po_obj->due_date) . "'," . db_escape($po_line->price) . ", " . db_escape($po_line->quantity) . ", " . db_escape($po_line->qty_received) . ", " . db_escape($po_line->comments) . "," . db_escape($po_line->unit_weight) . "," . db_escape($po_line->service_stock_id) . ", " . db_escape($po_line->service_item_description) . ")";

        db_query($sql, "One of the service order detail records could not be updated");
    }

    // 30092017::Ticket#432: Move Work Flow requests from Trigger to code
    update_wf_request(ST_SERVICEORDER, $po_obj->order_no, ST_WF_OPEN, $po_obj->supplier_id, $po_obj->dimension_id);

    // add_comments(ST_SERVICEORDER, $po_obj->order_no, $po_obj->orig_order_date, $po_obj->Comments, $po_obj->Misc);
    update_comments(ST_SERVICEORDER, $po_obj->order_no, $po_obj->orig_order_date, $po_obj->Comments, $po_obj->Misc);

    add_audit_trail($po_obj->trans_type, $po_obj->order_no, Today(), _("Updated."), ST_AUDIT_MODIFY);
    hook_db_postwrite($po_obj, ST_SERVICEORDER);
    commit_transaction();

    return $po_obj->order_no;
}

//06032017::Add projects
function read_so_header($order_no, &$order)
{
   	$sql = "SELECT ".TB_PREF."service_orders.*, ".TB_PREF."suppliers.supp_name, ".TB_PREF."suppliers.tax_group_id,
   		".TB_PREF."suppliers.curr_code, ".TB_PREF."locations.location_name
		FROM ".TB_PREF."service_orders, ".TB_PREF."suppliers, ".TB_PREF."locations
		WHERE ".TB_PREF."service_orders.supplier_id = ".TB_PREF."suppliers.supplier_id
		AND ".TB_PREF."locations.loc_code = into_stock_location
		AND ".TB_PREF."service_orders.order_no = ".db_escape($order_no);
   	
   	$result = db_query($sql, "The order cannot be retrieved");

   	if (db_num_rows($result) == 1)
   	{

   	    $myrow = db_fetch($result);

   	    $order->trans_type = ST_SERVICEORDER;
   	    $order->order_no = $order_no;
   	     
   	    $order->set_supplier($myrow["supplier_id"], $myrow["supp_name"], $myrow["curr_code"],
   	            $myrow['tax_group_id'], $myrow["tax_included"]);

   	    $order->credit = get_current_supp_credit($order->supplier_id);

   	    $order->orig_order_date = sql2date($myrow["ord_date"]);
   	    $order->due_date = sql2date($myrow["required_by"]);
   	    $order->Comments = $myrow["comments"];
   	    $order->Location = $myrow["into_stock_location"];
   	    //$order->supp_ref = $myrow["requisition_no"];
   	    $order->reference = $myrow["reference"];
   	    $order->delivery_address = $myrow["delivery_address"];
   	     
   	    $order->Misc = $myrow["charges"];
   	     
   	    $order->service_charge = $myrow["service_charge"];
   	    $order->passing_charge = $myrow["passing_charge"];
   	    
   	    $order->dimension_id = $myrow["dimension_id"];


   	    return true;
   	}

   	display_db_error("FATAL : duplicate service order found", "", true);
   	return false;
}

//29072017::Ticket#361:: Capture item weight in Service Order Transactions
//05102017::Ticket#433: Show service tax details in Service Order
function read_so_items($order_no, &$order, $open_items_only=false)
{
    /*now populate the line po array with the purchase order details records */

    $sql = "SELECT ".TB_PREF."service_order_details.*, units
		FROM ".TB_PREF."service_order_details
		LEFT JOIN ".TB_PREF."stock_master
		ON ".TB_PREF."service_order_details.item_code=".TB_PREF."stock_master.stock_id
		WHERE order_no =".db_escape($order_no);

    if ($open_items_only)
        $sql .= " AND (".TB_PREF."service_order_details.quantity_ordered > ".TB_PREF."service_order_details.quantity_received) ";

        $sql .= " ORDER BY so_detail_item";
        
        $result = db_query($sql, "The lines on the purchase order cannot be retrieved");

        if (db_num_rows($result) > 0)
        {
            while ($myrow = db_fetch($result))
            {
                if (is_null($myrow["units"]))
                {
                    $units = "";
                }
                else
                {
                    $units = $myrow["units"];
                }
                //error_log(sprintf(_("YIS::so_db.inc::read_so_items()::item_code- %s , unit_service_price- %s"), $myrow["item_code"], $myrow["unit_service_price"]));
                // add_to_order($line_no, $stock_id, $qty, $item_descr, $price, $uom, $req_del_date,
                //		$qty_inv, $qty_recd, $pkg_qty, $pkg_qty_inv=0, $pkg_qty_recd=0, $qty_landed=0, $qty_passed=0, $qty_rejected=0, $qty_dimension=0)
                if ($order->add_to_order($order->lines_on_order, $myrow["item_code"],
                                        $myrow["quantity_ordered"],$myrow["description"],$myrow["comments"],
                                        $myrow["unit_service_price"],$units, sql2date($myrow["required_by"]),
                        $myrow["qty_invoiced"], $myrow["quantity_received"] , $myrow["unit_weight_ordered"], $myrow["unit_weight_received"], 
                        $myrow["unit_weight_invoiced"], $myrow["service_item_code"], $myrow["service_item_description"])) {
                            $newline = &$order->line_items[$order->lines_on_order-1];
                            $newline->po_detail_rec = $myrow["so_detail_item"];
                            $newline->standard_cost = $myrow["unit_service_price"];  /*Needed for receiving goods and GL interface *///YIS::changed from std_cost_unit to unit_service_price
                            // set for later GRN edition
                            //	   	    	$newline->receive_qty = $newline->quantity - $newline->qty_dispatched;
                }
                //error_log(sprintf(_("YIS::so_db.inc::read_so_items()::Completed:: %s "), "add_to_order"));
            } /* line po from purchase order details */
        } //end of checks on returned data set
}

//----------------------------------------------------------------------------------------

//----------------------------------------------------------------------------------------
function read_so($order_no, &$order, $open_items_only=false)
{
    $result = read_so_header($order_no, $order);

    if ($result)
        read_so_items($order_no, $order, $open_items_only);
}

//----------------------------------------------------------------------------------------
//01092017::Added - Ticket#393: Multi Step GRN for Service Order
function get_so_info($order_no)
{
    $sql = "SELECT " . TB_PREF . "service_orders.*, " . TB_PREF . "suppliers.supp_name,  " . TB_PREF . "suppliers.supp_account_no," . TB_PREF . "suppliers.tax_included," . TB_PREF . "suppliers.gst_no AS tax_id,
   		" . TB_PREF . "suppliers.curr_code, " . TB_PREF . "suppliers.payment_terms, " . TB_PREF . "locations.location_name,
   		" . TB_PREF . "suppliers.address, " . TB_PREF . "suppliers.contact, " . TB_PREF . "suppliers.tax_group_id
		FROM " . TB_PREF . "service_orders, " . TB_PREF . "suppliers, " . TB_PREF . "locations
		WHERE " . TB_PREF . "service_orders.supplier_id = " . TB_PREF . "suppliers.supplier_id
		AND " . TB_PREF . "locations.loc_code = into_stock_location
		AND " . TB_PREF . "service_orders.order_no = " . db_escape($order_no);
    $result = db_query($sql, "The service order cannot be retrieved");
    return db_fetch($result);
}

//----------------------------------------------------------------------------------------
// function get_purchase_conversion_factor($supplier_id, $stock_id)
// {
//     $sql = "SELECT conversion_factor FROM ".TB_PREF."purch_data
// 		WHERE supplier_id = ".db_escape($supplier_id)."
// 		AND stock_id = ".db_escape($stock_id);
//     $result = db_query($sql, "The supplier pricing details for " . $stock_id . " could not be retrieved");

//     if (db_num_rows($result) == 1)
//     {
//         $myrow = db_fetch($result);
//         return $myrow['conversion_factor'];
//     }
//     else
//     {
//         return 1;
//     }
// }
//----------------------------------------------------------------------------------------
// function get_short_info($stock_id)
// {
//     $sql = "SELECT description, units, mb_flag, packages, units_dimension
// 		FROM ".TB_PREF."stock_master WHERE stock_id = ".db_escape($stock_id);
//     error_log(sprintf(_("YIS::so_db.inc::get_short_info()::SQL::: %s"), $sql));
//     return db_query($sql,"The stock details for " . $stock_id . " could not be retrieved");
// }

// function get_so_items($order_no)
// {
//     $sql = "SELECT item_code, quantity_ordered, quantity_received, quantity_invoiced
// 		FROM ".TB_PREF."service_order_details
// 		WHERE order_no=".db_escape($order_no)
// 		." ORDER BY so_detail_item";

// 		error_log(sprintf(_("YIS::so_db.inc::get_so_items()::SQL#***:: %s "), $sql));
		
// 		$result = db_query($sql, "could not query service order details");
// 		check_db_error("Could not check that the details of the service order had not been changed by another user ", $sql);
// 		return $result;
// }

function get_so_items($order_no)
{
    $sql = "SELECT item_code, quantity_ordered, quantity_received, quantity_invoiced, comments, unit_service_price, 
            unit_weight_ordered, unit_weight_received, unit_weight_invoiced, so_detail_item
		FROM " . TB_PREF . "service_order_details
		WHERE order_no=" . db_escape($order_no) . " ORDER BY so_detail_item";

    $result = db_query($sql, "could not query service order details");
    check_db_error("Could not check that the details of the service order had not been changed by another user ", $sql);
    return $result;
}

//15092017::Ticket#412: Service Order Landing - Do not allow landing conditions
function is_so_landable($order_no, $po_detail_item, $qty_ordered)
{
    //First get the quantity of items which are landed and approved.
    $sql = "SELECT SUM(qty_approved) as approved_sum FROM ".TB_PREF."landing_items WHERE order_no = ".db_escape($order_no) . " AND po_detail_item = ".db_escape($po_detail_item) . " AND approved = 1";
    $result = db_query($sql, "could not query landing details for approved");
    $row = db_fetch($result);
    $approved_sum = $row['approved_sum'];
    
    //Get the quantity of items which have landed and pending for approval.
    $sql = "SELECT SUM(qty_landed) as unapproved_sum FROM ".TB_PREF."landing_items WHERE order_no = ".db_escape($order_no) . " AND po_detail_item = ".db_escape($po_detail_item) . " AND approved = 0";
    $result = db_query($sql, "could not query landing details for un-approved");
    $row = db_fetch($result);
    $unapproved_sum = $row['unapproved_sum'];
    
    //If the sum of approved quantity and pending approval quantity is equal to the ordered quantity return false, else return true.
    if ($approved_sum + $unapproved_sum >= $qty_ordered)
    {
        return false;
    } else {
        return true;
    }
}

//15092017::Ticket#412: Service Order Landing - Do not allow landing conditions
function get_so_qty_landed_pending_approval($order_no, $po_detail_item)
{
    $sql = "SELECT SUM(qty_landed) as unapproved_sum FROM ".TB_PREF."landing_items WHERE order_no = ".db_escape($order_no) . " AND po_detail_item = ".db_escape($po_detail_item) . " AND approved = 0";
    $result = db_query($sql, "could not query landing details for un-approved");
    $row = db_fetch($result);
    return $row['unapproved_sum'];
}
//15092017::Ticket#412: Service Order Landing - Do not allow landing conditions
function get_so_wht_landed_pending_approval($order_no, $po_detail_item)
{
    $sql = "SELECT SUM(unit_weight_landed) as unapproved_weight FROM ".TB_PREF."landing_items WHERE order_no = ".db_escape($order_no) . " AND po_detail_item = ".db_escape($po_detail_item) . " AND approved = 0";
    $result = db_query($sql, "could not query landing details for un-approved");
    $row = db_fetch($result);
    return $row['unapproved_weight'];
}

// function get_so_item($so_detail_item)
// {
//     $sql = "SELECT sod.item_code, sod.quantity_ordered, sm.dimension_units, sm.units, sod.order_no
// 		FROM ".TB_PREF."service_order_details sod, ".TB_PREF."stock_master sm
// 		WHERE sod.so_detail_item=". db_escape($so_detail_item) . " AND sm.stock_id = sod.item_code";
    
//     error_log(sprintf(_("YIS::so_db.inc::get_so_item()::SQL#***:: %s "), $sql));
//     $result = db_query($sql, "could not query service order detail");
//     $row = db_fetch($result);
//     return $row;
// }

function get_so_item($so_detail_item)
{
    $sql = "SELECT item_code, order_no, sm.description as name, sm.units, sm.m_size, sm.m_units, cat.category_id as categoryid, cat.description as categoryname, 
            quantity_ordered, quantity_received, quantity_invoiced, comments,
            unit_weight_ordered, unit_weight_received, unit_weight_invoiced, unit_service_price
		FROM " . TB_PREF . "service_order_details, " . TB_PREF . "stock_master sm, " . TB_PREF . "stock_category cat
		WHERE so_detail_item=" . db_escape($so_detail_item) . " AND sm.stock_id = item_code AND cat.category_id = sm.category_id" . " ORDER BY so_detail_item";
    $result = db_query($sql, "could not query service order details");
    if (db_num_rows($result) > 0)
        return db_fetch($result);
    else
        return null;
}

//18122017::Ticket#504: Restructure Issue items to service order screen
function get_so_item_details($order_no)
{
    $sql = "SELECT item_code, order_no, sm.description as name, sm.units, sm.m_size, sm.m_units, cat.category_id as categoryid, cat.description as categoryname,
            quantity_ordered, quantity_received, quantity_invoiced, comments,
            unit_weight_ordered, unit_weight_received, unit_weight_invoiced, unit_service_price, so_detail_item
		FROM " . TB_PREF . "service_order_details, " . TB_PREF . "stock_master sm, " . TB_PREF . "stock_category cat
		WHERE order_no =" . db_escape($order_no) . " AND sm.stock_id = item_code AND cat.category_id = sm.category_id" . " ORDER BY so_detail_item";
    $result = db_query($sql, "could not query service order item details");
    return $result;
}

//----------------------------------------------------------------------------------------
function get_sql_for_so_items($order_no)
{
    
//     $sql = "SELECT ".TB_PREF."service_order_details.*, units
// 		FROM ".TB_PREF."service_order_details
// 		LEFT JOIN ".TB_PREF."stock_master
// 		ON ".TB_PREF."service_order_details.item_code=".TB_PREF."stock_master.stock_id
// 		WHERE order_no =".db_escape($order_no);
    
// 		$sql = "SELECT *
// 		FROM ".TB_PREF."service_order_details
// 		WHERE order_no=".db_escape($order_no)
// 				." ORDER BY so_detail_item";

    $sql = "SELECT sod.*, sm.*, sc.description as category_description
    FROM ".TB_PREF."service_order_details sod, ".TB_PREF."stock_master sm, ".TB_PREF."stock_category sc
    WHERE order_no =".db_escape($order_no) . " and sm.stock_id = sod.item_code AND sc.category_id = sm.category_id";
		
    return $sql;
}
//----------------------------------------------------------------------------------------

//06032017::Show projects
//17052017::Ticket#274-Ability to clone a service order
//29052017::Ticket#285-Add "Required By Date" in Service Order Inquiry and Outstanding Service Order Search
//29052017::Ticket#286-Filter by project and supplier in in Service Order Inquiry and Outstanding Service Order Search	
//10062017::Ticket#295: PO Inquiry & Service Order Inquiry - Show Dimension Memo in a column
//12062017::Ticket#299-Ability to do wilcard search with Project Name on all inquiry screens
//10092017::Ticket#403: New Service Invoice - Filter by Sales Order Reference & Show Sales Order Reference Column
//27102017::Ticket#405: Service Orders Inquiry - Filter by Sales Order Reference & Show Sales Order Reference Column
//12122017::Ticket#483: Wrong order Total in Outstanding Service Order Inquiry
//09012018::Ticket#550: Service order search with Sales reference throwing sql exception
//17012019::Ticket#1001: Unable to generate settlement report if search performed by entering Service Order Reference
//24042020::Feature #249 - Phase 3 - Service Order settlement report enhancements
function get_sql_for_so_search_completed ()
{
    global $order_number, $selected_stock_item;
    $order_number = $_POST['order_number'];
    
    $sql = "SELECT
		sorder.order_no,
		sorder.reference,sorder.sales_order,sorder.dimension_id, '' as tmp,
		supplier.supp_name,
		location.location_name,
            sorder.is_closed,
		sorder.ord_date,
        sorder.required_by,
		supplier.curr_code,
		sorder.total AS OrderValue,
		sorder.into_stock_location,
        sorder.supplier_id
		FROM " . TB_PREF .
             "service_orders as sorder, " . TB_PREF .
             "service_order_details as line, " . TB_PREF .
             "suppliers as supplier, " . TB_PREF . "locations as location";
    
    if (isset($_POST['dimension']) && strlen($_POST['dimension']) > 0) {
        $sql .= "," .TB_PREF."dimensions as dim ";
    }
    
    if (isset($_POST['sales_ref']) && strlen($_POST['sales_ref']) > 0) {
        $sql .= "," .TB_PREF."sales_orders as so ";
    }
    
	$sql .= " WHERE sorder.order_no = line.order_no
		AND sorder.supplier_id = supplier.supplier_id
		AND location.loc_code = sorder.into_stock_location ";
    
    if (!$_POST['show_closed']) {
        $sql .= " AND sorder.is_closed=0 AND line.quantity_ordered > line.quantity_received";
    }
    
    //12062017::Ticket#299-Ability to do wilcard search with Project Name on all inquiry screens
    if (isset($_POST['dimension']) && strlen($_POST['dimension']) > 0) {
        $sql .= " AND dim.id = sorder.dimension_id AND dim.name LIKE ".db_escape('%' . $_POST['dimension']. '%');
    }

    if (isset($_POST['sales_ref']) && strlen($_POST['sales_ref']) > 0) {
        $sql .= " AND so.order_no = sorder.sales_order AND so.reference LIKE ".db_escape('%' . $_POST['sales_ref']. '%');
    }
    
//     if (isset($_POST['project']) && $_POST['project'] != ALL_TEXT && $_POST['project'] > 0)
//     {
//         $sql .= " AND sorder.dimension_id = ".db_escape($_POST['project']);
//     }
    if ($_POST['project'] > 0)
    {
        $sql .= " AND sorder.dimension_id = ".db_escape($_POST['project']);
    }

    if (isset($_POST['supplier_id']) && $_POST['supplier_id'] != ALL_TEXT)
        $sql .= " AND sorder.supplier_id=" . @$_POST['supplier_id'] . " ";
    
    if (isset($_GET['supplier_id']))
        $sql .= " AND supplier.supplier_id=" . @$_GET['supplier_id'] . " ";
    
    if (isset($order_number) && $order_number != "") {
        $sql .= " AND sorder.reference LIKE " .
                 db_escape('%' . $order_number . '%');
    } else {
        
        $data_after = date2sql($_POST['OrdersAfterDate']);
        $date_before = date2sql($_POST['OrdersToDate']);
        
        $sql .= " AND sorder.ord_date >= '$data_after'";
        $sql .= " AND sorder.ord_date <= '$date_before'";
        
        if (isset($_POST['StockLocation']) && $_POST['StockLocation'] != ALL_TEXT) {
            $sql .= " AND sorder.into_stock_location = " .
                     db_escape($_POST['StockLocation']);
        }
        if (isset($selected_stock_item)) {
            $sql .= " AND line.item_code=" . db_escape($selected_stock_item);
        }
    } // end not order number selected
    
    $sql .= " GROUP BY sorder.order_no";
    //error_log(sprintf(_("YIS::so_db.inc::get_sql_for_so_search_completed()::SQL#***:: %s "), $sql));
    return $sql;
}

//29052017::Ticket#285-Add "Required By Date" in Service Order Inquiry and Outstanding Service Order Search
//29052017::Ticket#286-Filter by project and supplier in in Service Order Inquiry and Outstanding Service Order Search	
//27102017::Ticket#405: Service Orders Inquiry - Filter by Sales Order Reference & Show Sales Order Reference Column
//12122017::Ticket#483: Wrong order Total in Outstanding Service Order Inquiry
//02022018::Ticket#570: Ability to handle closed service orders in Outstanding service order maintenance
//12052020::Bug # 257 - [11]SQL error during search outstanding service order.
function get_sql_for_so_search()
{
    global $all_items, $order_number, $selected_stock_item;;

    $sql = "SELECT
		sorder.order_no,
		sorder.reference,sorder.sales_order,sorder.dimension_id, '' as tmp,
		supplier.supp_name,
		location.location_name,
            sorder.is_closed,
		sorder.ord_date,
        sorder.required_by,
		supplier.curr_code,
        sorder.total AS OrderValue,
		Sum(line.required_by < '". date2sql(Today()) ."'
		AND (line.quantity_ordered > line.quantity_received)) As OverDue,
        Sum(line.quantity_ordered) as qty_ordered,
        Sum(line.quantity_received) as qty_received
		FROM "
		        .TB_PREF."service_orders as sorder, "
		                .TB_PREF."service_order_details as line, "
		                        .TB_PREF."suppliers as supplier, "
		                                .TB_PREF."locations as location";

    if (isset($_POST['dimension']) && strlen($_POST['dimension']) > 0) {
        $sql .= "," .TB_PREF."dimensions as dim ";
    }
    
    if (isset($_POST['sales_ref']) && strlen($_POST['sales_ref']) > 0) {
        $sql .= "," .TB_PREF."sales_orders as so ";
    }
    $sql .= " WHERE sorder.order_no = line.order_no
		AND sorder.supplier_id = supplier.supplier_id
		AND location.loc_code = sorder.into_stock_location ";
    
//     $sql .= " WHERE sorder.order_no = line.order_no
// 		AND sorder.supplier_id = supplier.supplier_id
// 		AND location.loc_code = sorder.into_stock_location
// 		AND (line.quantity_ordered > line.quantity_received) ";
    
    //12062017::Ticket#299-Ability to do wilcard search with Project Name on all inquiry screens
    if (isset($_POST['dimension']) && strlen($_POST['dimension']) > 0) {
        $sql .= " AND dim.id = sorder.dimension_id AND dim.name LIKE ".db_escape('%' . $_POST['dimension']. '%');
    }
    
    if (isset($_POST['sales_ref']) && strlen($_POST['sales_ref']) > 0) {
        $sql .= " AND so.order_no = sorder.sales_order AND so.reference LIKE ".db_escape('%' . $_POST['sales_ref']. '%');
    }
    
    if ($_POST['supplier_id'] != ALL_TEXT)
        $sql .= "AND supplier.supplier_id=" . db_escape($_POST['supplier_id']) .
                 " ";
    
    if (!$_POST['show_closed']) {
        $sql .= " AND sorder.is_closed=0 AND line.quantity_ordered > line.quantity_received";
    }
        
    if (isset($order_number) && $order_number != "") {
        $sql .= " AND sorder.reference LIKE " .
                 db_escape('%' . $order_number . '%');
    } else {
        $data_after = date2sql($_POST['OrdersAfterDate']);
        $data_before = date2sql($_POST['OrdersToDate']);
        
        $sql .= "  AND sorder.ord_date >= '$data_after'";
        $sql .= "  AND sorder.ord_date <= '$data_before'";
        
        if (isset($_POST['StockLocation']) &&
                 $_POST['StockLocation'] != $all_items) {
            $sql .= " AND sorder.into_stock_location = " .
             db_escape($_POST['StockLocation']);
        }

        if (isset($selected_stock_item)) {
            $sql .= " AND line.item_code=" . db_escape($selected_stock_item);
        }
        
        if (isset($_POST['project']) && $_POST['project'] != ALL_TEXT) {
            $sql .= " AND sorder.dimension_id = " . db_escape($_POST['project']);
        }
    } // end not order number selected
    
    $sql .= " GROUP BY sorder.order_no";
    return $sql;
}

//02102017::Ticket#437: Project Inquiry - Show correct progress %
function get_service_order_details_by_dimension($dimension_id, $stock_code = 0)
{
    $sql = "SELECT
		sorder.order_no, line.item_code, line.description,
		Sum(line.quantity_ordered) as ordered_quantity,
		Sum(line.quantity_received) as received_quantity
		FROM " . TB_PREF . "service_orders as sorder, " . TB_PREF . "service_order_details as line
		WHERE sorder.order_no = line.order_no";

    $sql .= " AND sorder.dimension_id = " . db_escape($dimension_id);

    if ($stock_code != 0) {
        $sql .= " AND line.item_code = " . db_escape($stock_code);
    }
    $sql .= " GROUP BY item_code";
    $result = db_query($sql, "Service Order details cannot be retrieved");
    return $result;
}

//--------------------------------------------------------------------------------------
function get_service_order($soid, $allow_null = false)
{
    $sql = "SELECT so.*,l.location_name,
    		l.delivery_address,l.email, l.contact, sup.supp_name, sup.supp_address
		FROM " . TB_PREF . "service_orders so, " . TB_PREF . "locations l, " . TB_PREF . "suppliers sup
		WHERE l.loc_code=so.into_stock_location AND sup.supplier_id = so.supplier_id
		AND so.order_no=" . db_escape($soid) . "
		GROUP BY so.order_no";
    $result = db_query($sql, "The work order issues could not be retrieved");

    if (! $allow_null && db_num_rows($result) == 0)
        display_db_error("Could not find work order $woid", $sql);

    return db_fetch($result);
}

//--------------------------------------------------------------------------------------
//08082019::Feature#8::Use Warp & Weft from master in Service Order
function get_service_order_details($soid, $allow_null=false)
{
    //YIS::Modified::08082019
    $sql = "SELECT sod.*,st.description As StockItemName,sc.description As StockCategory, st.units, st.packages,st.item_warp,st.item_weft, l.location_name,
    		l.delivery_address,l.email, l.contact, 
            so.supplier_id, so.ord_date, so.reference, so.into_stock_location, so.delivery_address, so.total, so.is_closed
		FROM ".TB_PREF."service_order_details sod, ".TB_PREF."stock_master st, ".TB_PREF."stock_category sc, ".TB_PREF."locations l, ".TB_PREF."service_orders so
		WHERE st.stock_id=sod.item_code AND sc.category_id = st.category_id AND so.order_no = sod.order_no
		AND	l.loc_code=so.into_stock_location
		AND sod.order_no=".db_escape($soid);
    $result = db_query($sql, "The service order issues could not be retrieved");

    if (!$allow_null && db_num_rows($result) == 0)
        display_db_error("Could not find service order details for  $soid", $sql);

    return $result;
}

//--------------------------------------------------------------------------------------

function close_service_order($soid)
{
    $sql = "UPDATE ".TB_PREF."service_orders SET is_closed=1 WHERE order_no = ".db_escape($soid);
    db_query($sql, "could not close service order");
}

//--------------------------------------------------------------------------------------

function service_order_is_closed($soid)
{
    $sql = "SELECT is_closed FROM ".TB_PREF."service_orders WHERE order_no = ".db_escape($soid);
    $result = db_query($sql, "could not query service order");
    $row = db_fetch_row($result);
    return ($row[0] > 0);
}

//23032017::Added::Ticket#196
function get_service_orders_view_by_project ($project_id, $trans_type, $from='', $to='')
{
    $sql = "SELECT
		sorder.order_no,
		sorder.reference,sorder.dimension_id,
		supplier.supp_name,
		location.location_name,
            sorder.is_closed,
		sorder.ord_date,
		supplier.curr_code,
		Sum(line.unit_service_price*line.quantity_ordered) AS OrderValue,
		sorder.into_stock_location
		FROM " . TB_PREF .
		"service_orders as sorder, " . TB_PREF .
		"service_order_details as line, " . TB_PREF .
		"suppliers as supplier, " . TB_PREF . "locations as location
		WHERE sorder.order_no = line.order_no
		AND sorder.supplier_id = supplier.supplier_id
		AND location.loc_code = sorder.into_stock_location";
    //AND location.loc_code = sorder.into_stock_location AND sorder.is_closed=0 AND line.quantity_ordered > line.quantity_received";
    
    if (isset($from) && strlen($from) > 0) {
        $data_after = date2sql($from);
        $sql .= " AND sorder.ord_date >= '$data_after'";
    }
    if (isset($to) && strlen($to)) {
        $date_before = date2sql($to);
        $sql .= " AND sorder.ord_date <= '$date_before'";
    }
    
    $sql .= " AND sorder.dimension_id = " . db_escape($project_id);
    
    $sql .= " GROUP BY sorder.order_no";
    return db_query($sql, "could not query service order");
}

//26052017::Ticket#281-Associate Service order to Workflow approval
function get_supplier_details_from_service_order($type_no)
{
    $sql = "SELECT ".TB_PREF."suppliers.supp_name
		FROM ".TB_PREF."suppliers,".TB_PREF."service_orders
		WHERE ".TB_PREF."service_orders.order_no=".db_escape($type_no)."
		AND ".TB_PREF."suppliers.supplier_id = ".TB_PREF."service_orders.supplier_id";
    $result = db_query($sql, "could not get supplier details from service order");
    return db_fetch($result);
}

//----------------------------------------------------------------------------------------
//01092017::Added - Ticket#393: Multi Step GRN for Service Order
function get_sql_for_landed_so_items($order_no = 0, $outstanding = false, $approved = false)
{
    $sql = "SELECT " . TB_PREF . "landing_items.* FROM " . TB_PREF . "landing_items WHERE landing_type = " . ST_SERVICEORDER;

    if ($order_no != 0)
        $sql .= " AND order_no=" . db_escape($order_no);
    if ($outstanding)
        $sql .= " AND qty_landed - qty_approved > 0";

    if ($approved)
        $sql .= " AND approved = 1";
    $sql .= " ORDER BY landing_no";

    return $sql;
}

//01092017::Added - Ticket#393: Multi Step GRN for Service Order
function add_so_landed_item($landing_no, $order_no, $supplier_id, $landed_by, $landing_date, $loc_code, $po_detail_item, $description, $qty_landed, $unit_weight_landed, $notes = '')
{
    $sql = "INSERT INTO " . TB_PREF . "landing_items (landing_no, order_no, landing_type, supplier_id, landed_by, landing_date, loc_code, po_detail_item, description,
                qty_landed, unit_weight_landed, landing_notes, created_by, created_at) VALUES (" . db_escape($landing_no) . "," . db_escape($order_no) . ", " . ST_SERVICEORDER . "," . db_escape($supplier_id) . "," . db_escape($landed_by) . ",'" . date2sql($landing_date) . "'," . db_escape($loc_code) . "," . db_escape($po_detail_item) . "," . db_escape($description) . ", " . db_escape($qty_landed) . ", " . db_escape($unit_weight_landed) . ", " . db_escape($notes) . "," . $_SESSION["wa_current_user"]->user . "," . "now())";

    db_query($sql, "Could not add into landing_items");
}

//01092017::Added - Ticket#393: Multi Step GRN for Service Order
function update_so_landed_item($selected_id, $order_no, $supplier_id,$landed_by, $landing_date,$loc_code, 
        $po_detail_item,$description,$qty_landed,$unit_weight_landed,$notes='')
{
    $sql = "UPDATE ".TB_PREF."landing_items SET order_no=" . db_escape($order_no) . ",supplier_id=" . db_escape($supplier_id) . ",
		landed_by= ". db_escape($landed_by). ",
		landing_date='" . date2sql($landing_date) . "',
        loc_code=" . db_escape($loc_code). ",
        po_detail_item=" . db_escape($po_detail_item) . ",
		description=" . db_escape($description).",
		qty_landed=". db_escape($qty_landed).",
        landing_notes=". db_escape($notes).",
		unit_weight_landed=". db_escape($unit_weight_landed).",
		updated_by=". $_SESSION["wa_current_user"]->user .",
		updated_at=now()";
    
    $sql .= " WHERE id = " . $selected_id;
    db_query($sql, "The landing details could not be updated");
}

//01092017::Added - Ticket#393: Multi Step GRN for Service Order
function delete_so_landed_item($selected_id)
{
    $sql = "DELETE FROM ".TB_PREF."landing_items ";
    $sql .= " WHERE id = " . $selected_id;
    db_query($sql, "The landing details could not be deleted");
}

//01092017::Added - Ticket#393: Multi Step GRN for Service Order
function approve_so_landed_item($selected_id)
{
    $sql = "UPDATE ".TB_PREF."landing_items SET approved = 1,
		approved_date=now(),
        approved_by=1";
    
    $sql .= " WHERE id = " . $selected_id;
    db_query($sql, "Could not update the landing status");
}
//05102017::Ticket#352 - Ability to create Purchase Order from Sales Order
//06022018::Ticket#575: Sales order to Service Order showing wrong ordered quantity
function get_so_details_for_sales_order($sales_order, $item_code = '')
{
    // $sql = "SELECT po.*, pod.*
    // FROM ".TB_PREF."purch_orders po, ".TB_PREF."purch_order_details pod
    // WHERE po.sales_order=".db_escape($sales_order) . " AND po.order_no = pod.order_no";
    $sql = "SELECT so.*, sod.*,
        sum(quantity_ordered) as ord_qty, sum(quantity_received) as rcv_qty, sum(unit_weight_ordered) as ord_weight, sum(unit_weight_received) as rcv_weight
		FROM " . TB_PREF . "service_orders so, " . TB_PREF . "service_order_details sod
		WHERE so.sales_order=" . db_escape($sales_order) . " AND so.order_no = sod.order_no";

    if (strlen($item_code) > 0)
        $sql .= " AND sod.item_code = " . db_escape($item_code);
    $sql .= " GROUP BY sod.item_code";

    $result = db_query($sql, "could not query service order details");
    return $result;
}

//18012018::Ticket#555: Service order - total ordered quantity wrong
function get_so_details_against_sales_order($sales_order)
{
    $sql = "SELECT so.*, sod.* FROM ".TB_PREF."service_orders so, ".TB_PREF."service_order_details sod
		WHERE so.sales_order=".db_escape($sales_order) . " AND so.order_no = sod.order_no";
    
    $result = db_query($sql, "could not query service order details");
    return $result;
        
}

//12102018::Ticket#869: Handle supplier stock v2
function get_service_orders_by_supplier ($supplier_id)
{
    $sql = "SELECT
		sorder.order_no,
		sorder.reference,sorder.dimension_id,
		supplier.supp_name,
		location.location_name,
            sorder.is_closed,
		sorder.ord_date,
		supplier.curr_code,
		Sum(line.unit_service_price*line.quantity_ordered) AS OrderValue,
		sorder.into_stock_location
		FROM " . TB_PREF .
		"service_orders as sorder, " . TB_PREF .
		"service_order_details as line, " . TB_PREF .
		"suppliers as supplier, " . TB_PREF . "locations as location
		WHERE sorder.order_no = line.order_no
		AND sorder.supplier_id = supplier.supplier_id
		AND location.loc_code = sorder.into_stock_location";
    
    $sql .= " AND sorder.supplier_id = " . db_escape($supplier_id);
    return db_query($sql, "could not query service order");
}
//12102018::Ticket#869: Handle supplier stock v2
function get_so_details_for_service_order($service_order, $item_code='')
{
    $sql = "SELECT so.*, sod.*,
        sum(quantity_ordered) as ord_qty, sum(quantity_received) as rcv_qty, sum(unit_weight_ordered) as ord_weight, sum(unit_weight_received) as rcv_weight
		FROM ".TB_PREF."service_orders so, ".TB_PREF."service_order_details sod
		WHERE so.order_no=".db_escape($service_order) . " AND so.order_no = sod.order_no";
    
    if (strlen($item_code) > 0)
        $sql .= " AND sod.item_code = ".db_escape($item_code);
    $sql .= " GROUP BY sod.item_code";
        
    $result = db_query($sql, "could not query service order details");
    return $result;
        
}

//--------------------------------------------------------------------------------------
