<?php
/**********************************************************************
 * Flamingo
    YIS::Added::19042016::2.3	Report: Inpass after GRN
    YIS::Modified::04082016::#60 - Charges to be deducted
    YIS::Modified::05102016::Req#84 - Save userid and datetime for save and update
    01032017::Removed Misc values, added line comments
    10042017::Ticket#251-Ability to change Supplier while editing Purchase Order
    13042017::Ticket#252 - Enter round of amount, freight cost in Purchase transactions
    26052017::Ticket#232-Filter by project and supplier in PO Inquiry & Outstanding PO search
    01062017::Ticket#284-Create purchase invoice against service order receive
    10062017::Ticket#295: PO Inquiry & Service Order Inquiry - Show Dimension Memo in a column
    12062017::Ticket#299-Ability to do wilcard search with Project Name on all inquiry screens
    01072017::Ticket#325: Purchase Order - Required by should be moved to header
    17082017::Ticket#352 - Ability to create Purchase Order from Sales Order
    12092017::Ticket#406 - Landing inquiry
    15092017::Ticket#412: Service Order Landing - Do not allow landing conditions
    02102017::Ticket#437: Project Inquiry - Show correct progress %
    27102017::Ticket#405: Service Orders Inquiry - Filter by Sales Order Reference & Show Sales Order Reference Column(Applying for PO as well)
    30122017::Ticket#526: Show required by column in PO inquiry & outstanding PO search
    02012018::Ticket#532: Sales order reference being lost on updating a purchase order
    03012018::Ticket#537: Service Invoice from Service Order Delivery not showing the correct quantity
    27032018::Ticket#636: Deleting service/purchase order not written to Audit Trail
    16072018::Ticket#798: Ordered quantity showing wrong value for items with item code non-numeric
    11112018::Ticket#801: Updating PO required by date not updating required by associated with line items
    23112018::Ticket#973: Purchase order inquiry behaving inconsistently
    06032019::Ticket#1025: View Sales order not show all PO details
    16092019::Feature#101::v3 Enhancement - Packing & Stuffing

***********************************************************************/
//----------------------------------------------------------------------------------------
//29092017::Ticket#432: Move Work Flow requests from Trigger to code
//27032018::Ticket#636: Deleting service/purchase order not written to Audit Trail
function delete_po($po)
{
	hook_db_prevoid($po, ST_PURCHORDER);
	$sql = "DELETE FROM ".TB_PREF."purch_orders WHERE order_no=".db_escape($po);
	db_query($sql, "The order header could not be deleted");

	$sql = "DELETE FROM ".TB_PREF."purch_order_details WHERE order_no =".db_escape($po);
	db_query($sql, "The order detail lines could not be deleted");
	
	//Delete any workflow requests associated with this
	delete_wf_request(ST_PURCHORDER, $po);
	
	//YIS Modification
	add_audit_trail(ST_PURCHORDER, $po, Today(), "PO Deleted", ST_AUDIT_DELETE);
}

//----------------------------------------------------------------------------------------
/*
 * 13042014
 * 10012015::Added "charges/Misc" to carry any additional charges
 * 04082016::#60 - Charges to be deducted
 * 05102016::Req#84 - Save userid and datetime for save and update
 * 01032017::Removed charges, added line comments
 * 06032017::Associate projects
 * 20032017::Enabled addition of comments for Misc field
 * 13042017::Ticket#252 - Enter round of amount, freight cost in Purchase transactions
 * 01072017::Ticket#325: Purchase Order - Required by should be moved to header
 * 17072017::Ticket#336: Ability to generate custom document reference number for suppliers
 * 27072017::Ticket#360: Capture item weight in Purchase transactions
 * 18082017::Ticket#352: Ability to create Purchase Order from Sales Order
 */
function add_po(&$po_obj)
{
	global $Refs;

	begin_transaction();
	hook_db_prewrite($po_obj, ST_PURCHORDER);

     /*Insert to purchase order header record */
     $sql = "INSERT INTO ".TB_PREF."purch_orders (supplier_id, Comments, ord_date, required_by, reference, 
     	requisition_no, into_stock_location, delivery_address, total, tax_included, service_charge, passing_charge, freight_cost, roundoff, 
        dimension_id, sales_order, created_by, created_at
             ) VALUES(";
     $sql .= db_escape($po_obj->supplier_id) . "," .
         db_escape($po_obj->Comments) . ",'" .
         date2sql($po_obj->orig_order_date) . "', '" .
         date2sql($po_obj->req_del_date) . "', " .
		 db_escape($po_obj->reference) . ", " .
         db_escape($po_obj->supp_ref) . ", " .
         db_escape($po_obj->Location) . ", " .
         db_escape($po_obj->delivery_address) . ", " .
         db_escape($po_obj->get_trans_total()). ", " .
         db_escape($po_obj->tax_included) . ", " .
     	 db_escape($po_obj->service_charge) . ", " .
         db_escape($po_obj->passing_charge). "," .
         db_escape($po_obj->freight_cost). "," .
         db_escape($po_obj->roundoff) . ", " .
         db_escape($po_obj->dimension_id). "," .
         db_escape($po_obj->sales_order). "," .
            $_SESSION["wa_current_user"]->user . "," .
            "now())";
     
	db_query($sql, "The purchase order header record could not be inserted");

     /*Get the auto increment value of the order number created from the sql above */
     $po_obj->order_no = db_insert_id();

     /*Insert the purchase order detail records */
     foreach ($po_obj->line_items as $line_no => $po_line)
     {
		$sql = "INSERT INTO ".TB_PREF."purch_order_details (order_no, item_code, description, line_comments, delivery_date,	unit_price,	
quantity_ordered, package_qty, unit_weight_ordered) VALUES (";
		$sql .= $po_obj->order_no . ", " . db_escape($po_line->stock_id). "," .
		db_escape($po_line->item_description). "," .
		db_escape($po_line->line_comments). ",'" .
		date2sql($po_obj->req_del_date) . "'," .
		db_escape($po_line->price) . ", " .
		db_escape($po_line->quantity). ", " .
		db_escape($po_line->pkg_quantity). ", " .
		db_escape($po_line->unit_weight). ")";
		
		db_query($sql, "One of the purchase order detail records could not be inserted");
		$po_obj->line_items[$line_no]->po_detail_rec = db_insert_id();
     }

	$Refs->save(ST_PURCHORDER, $po_obj->order_no, $po_obj->reference);
	
	//17072017::Ticket#336: Ability to generate custom document reference number for suppliers
	$Refs->save_supp(ST_PURCHORDER, $po_obj->order_no, $po_obj->reference, $po_obj->supplier_id);
	
	//29092017::Ticket#432: Move Work Flow requests from Trigger to code
	if ($po_obj->reference != 'auto')
	{
	    add_wf_request(ST_PURCHORDER, $po_obj->order_no, $po_obj->supplier_id, $po_obj->dimension_id);
	}

	add_comments(ST_PURCHORDER, $po_obj->order_no, $po_obj->orig_order_date, $po_obj->Comments, $po_obj->Misc);

	//YIS Modification
	//add_audit_trail(ST_PURCHORDER, $po_obj->order_no, $po_obj->orig_order_date);
	add_audit_trail(ST_PURCHORDER, $po_obj->order_no, $po_obj->orig_order_date, '', ST_AUDIT_NEW,'');
	
	hook_db_postwrite($po_obj, ST_PURCHORDER);
	commit_transaction();

	return $po_obj->order_no;
}

//----------------------------------------------------------------------------------------
/*
 * 13042014
 * 10012015::Added "Misc" to carry any additional charges
 * 04082016::#60 - Charges to be deducted
 * 05102016::Req#84 - Save userid and datetime for save and update
 * 01032017::Removed charges, added line comments
 * 06032017::Associated Projects
 * 20032017::Update comments for T&C
 * 10042017::Ticket#251-Ability to change Supplier while editing Purchase Order
 * 13042017::Ticket#252 - Enter round of amount, freight cost in Purchase transactions
 * 01072017::Ticket#325: Purchase Order - Required by should be moved to header
 * 27072017::Ticket#360: Capture item weight in Purchase transactions
 * 18082017::Ticket#352: Ability to create Purchase Order from Sales Order
 * 29092017::Ticket#432: Move Work Flow requests from Trigger to code
 * 02012017::Ticket#532: Sales order reference being lost on updating a purchase order
 * 11112018::Ticket#801: Updating PO required by date not updating required by associated with line items
 */
function update_po(&$po_obj)
{
	begin_transaction();
	hook_db_prewrite($po_obj, ST_PURCHORDER);

    /*Update the purchase order header with any changes */
    $sql = "UPDATE ".TB_PREF."purch_orders SET supplier_id=" . db_escape($po_obj->supplier_id) . ",Comments=" . db_escape($po_obj->Comments) . ",
		requisition_no= ". db_escape( $po_obj->supp_ref). ",
		into_stock_location=" . db_escape($po_obj->Location). ",
		ord_date='" . date2sql($po_obj->orig_order_date) . "',
        required_by='" . date2sql($po_obj->req_del_date) . "',
		delivery_address=" . db_escape($po_obj->delivery_address).",
		total=". db_escape($po_obj->get_trans_total()).",
		tax_included=". db_escape($po_obj->tax_included).",
		service_charge=". db_escape($po_obj->service_charge).",
		passing_charge=". db_escape($po_obj->passing_charge).",
		freight_cost=". db_escape($po_obj->freight_cost).",
		roundoff=". db_escape($po_obj->roundoff).",
		        dimension_id=". db_escape($po_obj->dimension_id).",
		updated_by = " .$_SESSION["wa_current_user"]->user. ",
		updated_at = now()";
		
    $sql .= " WHERE order_no = " . $po_obj->order_no;
	db_query($sql, "The purchase order could not be updated");

	$sql = "DELETE FROM ".TB_PREF."purch_order_details WHERE order_no="
		.db_escape($po_obj->order_no);
	
    db_query($sql, "could not delete old purch order details");

    /*Now Update the purchase order detail records */
    foreach ($po_obj->line_items as $po_line) //YIS::Modified::13042014:::Added package_qty
    {
    	$sql = "INSERT INTO ".TB_PREF."purch_order_details (po_detail_item, order_no, item_code, 
    		description, line_comments, delivery_date, unit_price, quantity_ordered, quantity_received, package_qty, unit_weight_ordered) VALUES ("
			.db_escape($po_line->po_detail_rec ? $po_line->po_detail_rec : 0). ","
			.$po_obj->order_no . ","
			.db_escape($po_line->stock_id). ","
			.db_escape($po_line->item_description). ","
			        .db_escape($po_line->line_comments). ",'"
			                .date2sql($po_obj->req_del_date) . "',"
			.db_escape($po_line->price) . ", "
			.db_escape($po_line->quantity) . ", "
			.db_escape($po_line->qty_received) . ", "
			.db_escape($po_line->pkg_quantity). ", " .
            db_escape($po_line->unit_weight). ")";
			     			
		db_query($sql, "One of the purchase order detail records could not be updated");
    }
    
    //29092017::Ticket#432: Move Work Flow requests from Trigger to code
    if ($po_obj->reference != 'auto')
    {
        update_wf_request(ST_PURCHORDER, $po_obj->order_no, ST_WF_OPEN, $po_obj->supplier_id, $po_obj->dimension_id);
    }
    
	//add_comments(ST_PURCHORDER, $po_obj->order_no, $po_obj->orig_order_date, $po_obj->Comments, $po_obj->Misc);
	update_comments(ST_PURCHORDER, $po_obj->order_no, $po_obj->orig_order_date, $po_obj->Comments, $po_obj->Misc);

	//YIS Modification
	//add_audit_trail($po_obj->trans_type, $po_obj->order_no, Today(), _("Updated."));
	add_audit_trail($po_obj->trans_type, $po_obj->order_no, Today(), _("Updated."), ST_AUDIT_MODIFY);
	
	hook_db_postwrite($po_obj, ST_PURCHORDER);
	commit_transaction();

	return $po_obj->order_no;
}

//----------------------------------------------------------------------------------------

//Comment::YIS::Modified::10012015::Added "charges" to carry any additional charges
//YIS::Modified::04082016::#60 - Charges to be deducted
//01032017::Removed charges
//06032017::Show project details
//20032017::Show T&C in Misc field
//13042017::Ticket#252 - Enter round of amount, freight cost in Purchase transactions
//01072017::Ticket#325: Purchase Order - Required by should be moved to header
function read_po_header($order_no, &$order)
{
   	$sql = "SELECT ".TB_PREF."purch_orders.*, ".TB_PREF."suppliers.supp_name, ".TB_PREF."suppliers.tax_group_id,
   		".TB_PREF."suppliers.curr_code, ".TB_PREF."locations.location_name
		FROM ".TB_PREF."purch_orders, ".TB_PREF."suppliers, ".TB_PREF."locations
		WHERE ".TB_PREF."purch_orders.supplier_id = ".TB_PREF."suppliers.supplier_id
		AND ".TB_PREF."locations.loc_code = into_stock_location
		AND ".TB_PREF."purch_orders.order_no = ".db_escape($order_no);
   	
   	$result = db_query($sql, "The order cannot be retrieved");

	if (db_num_rows($result) == 1)
	{

      	$myrow = db_fetch($result);

      	$order->trans_type = ST_PURCHORDER;
      	$order->order_no = $order_no;
      	
      	$order->set_supplier($myrow["supplier_id"], $myrow["supp_name"], $myrow["curr_code"],
      		$myrow['tax_group_id'], $myrow["tax_included"]);

		$order->credit = get_current_supp_credit($order->supplier_id);

      	$order->orig_order_date = sql2date($myrow["ord_date"]);
      	
      	$order->req_del_date= sql2date($myrow["required_by"]);
      	
      	$order->Comments = $myrow["comments"];
      	$order->Location = $myrow["into_stock_location"];
      	$order->supp_ref = $myrow["requisition_no"];
      	$order->reference = $myrow["reference"];
      	$order->delivery_address = $myrow["delivery_address"];
      	
      	$order->dimension_id = $myrow["dimension_id"];
      	
      	$order->Misc = get_misc_string(ST_PURCHORDER, $order_no);
      	//$order->Misc = $myrow["charges"];
      	
      	$order->service_charge = $myrow["service_charge"];
      	$order->passing_charge = $myrow["passing_charge"];
      	 
      	$order->freight_cost = $myrow["freight_cost"];
      	$order->roundoff = $myrow["roundoff"];
      	 
      	return true;
	}

	display_db_error("FATAL : duplicate purchase order found", "", true);
	return false;
}

//----------------------------------------------------------------------------------------

//YIS::Modified::13042014:::Used in view_po.php for PO inquiry
//YIS::Modified::10092016::#67 - Read already delivered package count
//01032017::Added line comments
//27072017::Ticket#360: Capture item weight in Purchase transactions
function read_po_items($order_no, &$order, $open_items_only=false)
{
	/*now populate the line po array with the purchase order details records */

	$sql = "SELECT ".TB_PREF."purch_order_details.*, units
		FROM ".TB_PREF."purch_order_details
		LEFT JOIN ".TB_PREF."stock_master
		ON ".TB_PREF."purch_order_details.item_code=".TB_PREF."stock_master.stock_id
		WHERE order_no =".db_escape($order_no);

    if ($open_items_only)
 		$sql .= " AND (".TB_PREF."purch_order_details.quantity_ordered > ".TB_PREF."purch_order_details.quantity_received) ";

	$sql .= " ORDER BY po_detail_item";
	$result = db_query($sql, "The lines on the purchase order cannot be retrieved");

    if (db_num_rows($result) > 0)
    {
		while ($myrow = db_fetch($result))
        {
        	$data = get_purchase_data($order->supplier_id, $myrow['item_code']);
        	if ($data !== false)
        	{
        		if ($data['supplier_description'] != "")
        			$myrow['description'] = $data['supplier_description'];
        		//if ($data['suppliers_uom'] != "")
        		//	$myrow['units'] = $data['suppliers_uom'];
        	}		
            if (is_null($myrow["units"]))
            {
		       	$units = "";
            }
            else
            {
                $units = $myrow["units"];
            }
           // add_to_order($line_no, $stock_id, $qty, $item_descr, $price, $uom, $req_del_date,
            //		$qty_inv, $qty_recd, $pkg_qty, $pkg_qty_inv=0, $pkg_qty_recd=0, $qty_landed=0, $qty_passed=0, $qty_rejected=0, $qty_dimension=0)
            if ($order->add_to_order($order->lines_on_order, $myrow["item_code"],
            	$myrow["quantity_ordered"],$myrow["description"],
            	$myrow["unit_price"],$units, sql2date($myrow["delivery_date"]),
            	$myrow["qty_invoiced"], $myrow["quantity_received"] , $myrow["package_qty"], $myrow["package_qty_invoiced"], $myrow["package_qty_received"],
                    0, 0, $myrow["line_comments"], $myrow["unit_weight_ordered"], $myrow["unit_weight_received"], $myrow["unit_weight_invoiced"])) {
            		$newline = &$order->line_items[$order->lines_on_order-1];
					$newline->po_detail_rec = $myrow["po_detail_item"];
					$newline->standard_cost = $myrow["std_cost_unit"];  /*Needed for receiving goods and GL interface */
				// set for later GRN edition
//	   	    	$newline->receive_qty = $newline->quantity - $newline->qty_dispatched;
			}
        } /* line po from purchase order details */
    } //end of checks on returned data set
}

//----------------------------------------------------------------------------------------
//01062017::Ticket#284-Create purchase invoice against service order receive
//03012018::Ticket#537: Service Invoice from Service Order Delivery not showing the correct quantity
function read_so_into_invoice($order_no, &$order, $open_items_only=false)
{
    //First get all SO GRN IDs
    $result = get_so_grn_item_ids();
    //Iterate through the result and check if any of these have been set in session by selecting in the selection screen
    while ($myrow = db_fetch($result)) {
        $value = $_SESSION['selected_so_detail_item'][$myrow['id']];
        //For each grn item id which has value ==1 get the item details
        if ($value == 1) {
            $grni_result = get_so_grn_item_for_invoice($myrow['id']);
        if ($grni_result)
        {
            $item_info = get_item($grni_result["item_ordered"]);
            $quantity_ordered = $item_info['m_size'] * $grni_result["quantity_ordered"];
            $quantity_received = $item_info['m_size'] * $grni_result["qty_recd"];
            $quantity_invoiced = $item_info['m_size'] * $grni_result["quantity_inv"];
            $service_cost = $item_info['m_size'] * $grni_result["unit_service_price"];
//             $order->add_to_order($order->lines_on_order, $grni_result["item_code"],
//                     $quantity_received - $quantity_invoiced,$grni_result["description"],
//                     $grni_result["unit_service_price"],$grni_result["units"], sql2date($grni_result["delivery_date"]),
//                     $quantity_invoiced, $quantity_received , 0, 
//                     0, 0,
//                     $quantity_received, 0, $grni_result["line_comments"]);
            $order->add_to_order($order->lines_on_order, $grni_result["item_code"],
                    $grni_result["qty_recd"] - $grni_result["quantity_inv"],$grni_result["description"],
                    $service_cost, $grni_result["units"], sql2date($grni_result["delivery_date"]),
                    $grni_result["quantity_inv"], $grni_result["qty_recd"] , 0,
                    0, 0, $grni_result["qty_recd"], 0, $grni_result["line_comments"],
                $grni_result["unit_weight_received"]-$grni_result["unit_weight_invoiced"],
                $grni_result["unit_weight_received"], $grni_result["unit_weight_invoiced"]);
        }
            $selected_so_supplier_id = $grni_result["supplier_id"];
        }
    }
    
        $supplier_details_row = get_supplier($selected_so_supplier_id);
        $order->set_supplier($selected_so_supplier_id, $supplier_details_row['supp_name'], $supplier_details_row['curr_code'], $supplier_details_row['tax_group_id'], $supplier_details_row['tax_included']);
        $order->credit = get_current_supp_credit($selected_so_supplier_id);
        $order->dimension_id = $grni_result["dimension_id"];
}
//------------------------------------------------------------------------------------------------------------------
// 16092019::Feature#101::v3 Enhancement - Packing & Stuffing
function read_stuff_into_invoice($order_no, &$order, $open_items_only = false)
{
    $selected_orders = $_SESSION['selected_stuffing'];
    //Get the default service item set in System and General GL setup
    $service_item_code = get_company_pref('default_stuffing_item');
    $stock_item = get_item($service_item_code);
    $service_item_description = $stock_item["description"];
    $service_item_unit = $stock_item["units"];
   
    foreach ($selected_orders as $val) {
        $res = get_stuffing_order_no($val);
        $stuffing_order_header = get_stuffing_order_header($res['order_no'], ST_SALESORDER_STUFFING);
        $result = get_stuffed_order_items_for_invoice($val);
        $myrow = db_fetch($result);
        if ($myrow) {
            $service_cost = $myrow["unit_price"];
            
            $ord_qty = $myrow["package_quantity"] > 0 ? $myrow["package_quantity"] * $myrow["quantity"] : $myrow["quantity"];
            $stuffed_qty = $myrow["package_quantity_stuffed"] > 0 ? $myrow["package_quantity_stuffed"] * $myrow["quantity_stuffed"] : $myrow["quantity_stuffed"];
            $invoiced_qty = $myrow["package_quantity_inv"] > 0 ? $myrow["package_quantity_inv"] * $myrow["quantity_inv"] : $myrow["quantity_inv"];
            
            $order->add_to_order($order->lines_on_order, $service_item_code,$stuffed_qty, 
                $service_item_description,
                $service_cost, $service_item_unit, sql2date($res["tran_date"]), $invoiced_qty,
                $stuffed_qty, $myrow["package_quantity"], 0, 0, 0,
                0, $myrow["line_comments"], 0, 0, 0);
        }
        $selected_so_supplier_id = $stuffing_order_header["supplier_id"];
    }

    $supplier_details_row = get_supplier($selected_so_supplier_id);
    $order->set_supplier($selected_so_supplier_id, $supplier_details_row['supp_name'], $supplier_details_row['curr_code'], $supplier_details_row['tax_group_id'], $supplier_details_row['tax_included']);
    $order->credit = get_current_supp_credit($selected_so_supplier_id);
}


//------------------------------------------------------------------------------------------------------------------

function read_po($order_no, &$order, $open_items_only=false)
{
	$result = read_po_header($order_no, $order);

	if ($result)
		read_po_items($order_no, $order, $open_items_only);
}

//----------------------------------------------------------------------------------------
//YIS::Added::19042016::2.3	Report: Inpass after GRN
function get_po_info($order_no)
{
	$sql = "SELECT ".TB_PREF."purch_orders.*, ".TB_PREF."suppliers.supp_name,  "
			.TB_PREF."suppliers.supp_account_no,".TB_PREF."suppliers.tax_included,".TB_PREF."suppliers.gst_no AS tax_id,
   		".TB_PREF."suppliers.curr_code, ".TB_PREF."suppliers.payment_terms, ".TB_PREF."locations.location_name,
   		".TB_PREF."suppliers.address, ".TB_PREF."suppliers.contact, ".TB_PREF."suppliers.tax_group_id
		FROM ".TB_PREF."purch_orders, ".TB_PREF."suppliers, ".TB_PREF."locations
		WHERE ".TB_PREF."purch_orders.supplier_id = ".TB_PREF."suppliers.supplier_id
		AND ".TB_PREF."locations.loc_code = into_stock_location
		AND ".TB_PREF."purch_orders.order_no = ".db_escape($order_no);
	$result = db_query($sql, "The order cannot be retrieved");
	return db_fetch($result);
}


//YIS::MOdified::10082016::#67 - Return package related quantities as well
//01032017::Added line comments
//27072017::Ticket#360: Capture item weight in Purchase transactions
function get_po_items($order_no)
{
	$sql = "SELECT item_code, quantity_ordered, quantity_received, qty_invoiced, package_qty, package_qty_received, package_qty_invoiced, line_comments,
            unit_weight_ordered, unit_weight_received, unit_weight_invoiced, po_detail_item
		FROM ".TB_PREF."purch_order_details
		WHERE order_no=".db_escape($order_no)
		." ORDER BY po_detail_item";

	$result = db_query($sql, "could not query purch order details");
    check_db_error("Could not check that the details of the purchase order had not been changed by another user ", $sql);
    return $result;
}

//15092017::Ticket#412: Service Order Landing - Do not allow landing conditions
function is_po_landable($order_no, $po_detail_item, $qty_ordered)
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
function get_po_qty_landed_pending_approval($order_no, $po_detail_item)
{
    $sql = "SELECT SUM(qty_landed) as unapproved_sum FROM ".TB_PREF."landing_items WHERE order_no = ".db_escape($order_no) . " AND po_detail_item = ".db_escape($po_detail_item) . " AND approved = 0";
    $result = db_query($sql, "could not query landing details for un-approved");
    $row = db_fetch($result);
    return $row['unapproved_sum'];
}
//15092017::Ticket#412: Service Order Landing - Do not allow landing conditions
function get_po_wht_landed_pending_approval($order_no, $po_detail_item)
{
    $sql = "SELECT SUM(unit_weight_landed) as unapproved_weight FROM ".TB_PREF."landing_items WHERE order_no = ".db_escape($order_no) . " AND po_detail_item = ".db_escape($po_detail_item) . " AND approved = 0";
    $result = db_query($sql, "could not query landing details for un-approved");
    $row = db_fetch($result);
    return $row['unapproved_weight'];
}


//15082017::Ticket#358 - Multi step GRN to trap errors entered by the receiver
function get_po_item($po_detail_item)
{
    $sql = "SELECT item_code, sm.description as name, sm.units, cat.category_id as categoryid, cat.description as categoryname, quantity_ordered, quantity_received, qty_invoiced, package_qty, package_qty_received, package_qty_invoiced, line_comments,
            unit_weight_ordered, unit_weight_received, unit_weight_invoiced, unit_price
		FROM ".TB_PREF."purch_order_details, ".TB_PREF."stock_master sm, ".TB_PREF."stock_category cat
		WHERE po_detail_item=".db_escape($po_detail_item) . " AND sm.stock_id = item_code AND cat.category_id = sm.category_id"
		." ORDER BY po_detail_item";
		$result = db_query($sql, "could not query purch order details");
		if (db_num_rows($result) > 0)
		  return db_fetch($result);
		else 
		    return null;
}

//15082017::Ticket#358 - Multi step GRN to trap errors entered by the receiver
function get_sql_for_po_landings($all=false)//By default return only un-approved landings
{
    $sql = "SELECT ".TB_PREF."purch_orders.*, ".TB_PREF."suppliers.supp_name,  "
            .TB_PREF."suppliers.supp_account_no,".TB_PREF."suppliers.tax_included,".TB_PREF."suppliers.gst_no AS tax_id,
   		".TB_PREF."suppliers.curr_code, ".TB_PREF."suppliers.payment_terms, ".TB_PREF."locations.location_name,
   		".TB_PREF."suppliers.address, ".TB_PREF."suppliers.contact, ".TB_PREF."suppliers.tax_group_id
		FROM ".TB_PREF."purch_orders, ".TB_PREF."suppliers, ".TB_PREF."locations
		WHERE ".TB_PREF."purch_orders.supplier_id = ".TB_PREF."suppliers.supplier_id
		AND ".TB_PREF."locations.loc_code = into_stock_location";
    
     if (!$all)       
         $sql .= " AND ".TB_PREF."purch_orders.order_no  IN (SELECT order_no FROM ".TB_PREF."landing_items  where approved=0)";
     
    return $sql;        
}

function get_landed_item($id)
{
    $sql = "SELECT ".TB_PREF."landing_items.*
		FROM ".TB_PREF."landing_items WHERE 1=1";
    $sql .= " AND id =" . db_escape($id);
    
    $result = db_query($sql, "could not get landed item details");
    if (db_num_rows($result) > 0)
        return db_fetch($result);
    else
        return null;
}

//15082017::Ticket#358 - Multi step GRN to trap errors entered by the receiver
function add_landed_item($landing_no, $order_no, $supplier_id,$landed_by, $landing_date,$loc_code, $po_detail_item,$description,$qty_landed,$unit_weight_landed,$notes='')
{
    $sql = "INSERT INTO " . TB_PREF .
             "landing_items (landing_no, order_no, supplier_id, landed_by, landing_date, loc_code, po_detail_item, description, 
                qty_landed, unit_weight_landed, landing_notes, created_by, created_at) VALUES (" . db_escape($landing_no) .
                "," .
             db_escape($order_no) .
             "," . db_escape($supplier_id). "," . db_escape($landed_by) . ",'" .
             date2sql($landing_date) . "'," .
             db_escape($loc_code) . "," .
             db_escape($po_detail_item). "," . db_escape($description) . ", " . db_escape($qty_landed) . ", " .
             db_escape($unit_weight_landed) .", " . db_escape($notes). "," .
             $_SESSION["wa_current_user"]->user . "," .
             "now())";
    
    db_query($sql, "Could not add into landing_items");
}

//15082017::Ticket#358 - Multi step GRN to trap errors entered by the receiver
function update_landed_item($selected_id, $order_no, $supplier_id,$landed_by, $landing_date,$loc_code, $po_detail_item,$description,$qty_landed,$unit_weight_landed,$notes='')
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

//15082017::Ticket#358 - Multi step GRN to trap errors entered by the receiver
function delete_landed_item($selected_id)
{
    $sql = "DELETE FROM ".TB_PREF."landing_items ";
    $sql .= " WHERE id = " . $selected_id;
    db_query($sql, "The landing details could not be deleted");
}

//15082017::Ticket#358 - Multi step GRN to trap errors entered by the receiver
function approve_landed_item($selected_id, $approved_qty=0, $approved_wht=0)
{
    $sql = "UPDATE ".TB_PREF."landing_items SET approved = 1, qty_approved=" . db_escape($approved_qty) . ", unit_weight_approved=" . db_escape($approved_wht) . ",
		approved_date=now(),
        approved_by=1";
    
    $sql .= " WHERE id = " . $selected_id;
    db_query($sql, "Could not update the landing status");
}

//21082017::Ticket#358 - Multi step GRN to trap errors entered by the receiver
function get_next_landing_no()
{
    $sql = "SELECT MAX(landing_no)+1 FROM ".TB_PREF."landing_items";
    
    
    $result = db_query($sql, "could not get MAX value from landed item");
    if (db_num_rows($result) > 0)
    {
        $row = db_fetch($result);
        if ($row[0] != null)
            return $row[0];
        else 
            return 1;
    } else {
        return 1;
    }
}

//22082017::Ticket#358 - Multi step GRN to trap errors entered by the receiver
function get_po_landings_for_podetailitem($po_detail_item, $approved=false)
{
    $sql = "SELECT ".TB_PREF."landing_items.* FROM ".TB_PREF."landing_items WHERE po_detail_item = ".db_escape($po_detail_item);
    
    if (!$approved)
        $sql .= " AND approved = 0";
    $sql .= " ORDER BY landing_no";
                
                
    $result = db_query($sql, "could not get MAX value from landed item");
    return $result;
}

//----------------------------------------------------------------------------------------
//15082017::Ticket#358 - Multi step GRN to trap errors entered by the receiver
function get_sql_for_landed_po_items($order_no=0, $outstanding=false, $approved=false)
{
//     $sql = "SELECT item_code, quantity_ordered, quantity_received, qty_invoiced, package_qty, package_qty_received, package_qty_invoiced, line_comments,
//             unit_weight_ordered, unit_weight_received, unit_weight_invoiced
// 		FROM ".TB_PREF."purch_order_details WHERE 1=1";
    
//     $sql = "SELECT ".TB_PREF."purch_order_details.*, units
// 		FROM ".TB_PREF."purch_order_details
// 		LEFT JOIN ".TB_PREF."stock_master
// 		ON ".TB_PREF."purch_order_details.item_code=".TB_PREF."stock_master.stock_id";
		
//     $sql = "SELECT ".TB_PREF."landing_items.*, units
// 		FROM ".TB_PREF."landing_items
// 		LEFT JOIN ".TB_PREF."stock_master
// 		ON ".TB_PREF."landing_items.item_code=".TB_PREF."stock_master.stock_id";
    
    $sql = "SELECT ".TB_PREF."landing_items.* FROM ".TB_PREF."landing_items WHERE landing_type = " . ST_PURCHORDER;
    
    if ($order_no != 0)
            $sql .= " AND order_no=".db_escape($order_no);
		if ($outstanding)
		    $sql .= " AND qty_landed - qty_approved > 0";
		
		    if ($approved)
		        $sql .= " AND approved = 1";
	 $sql .= " ORDER BY landing_no";
		
	    return $sql;
}

//12092017::Ticket#406 - Landing inquiry
// function get_sql_for_landed_items()
// {
//     $sql = "SELECT ".TB_PREF."landing_items.*,
// 		supplier.supp_name, IF (landing_type=18, po.reference, so.reference) AS reference,
// 		location.location_name
//         FROM ".TB_PREF."landing_items ";
        
//     $sql .= " LEFT JOIN ".TB_PREF."suppliers as supplier ON ".TB_PREF."landing_items.supplier_id = supplier.supplier_id
//                 LEFT JOIN ".TB_PREF."locations as location ON location.loc_code = ".TB_PREF."landing_items.loc_code
//                 LEFT JOIN ".TB_PREF."purch_orders as po ON po.order_no = ".TB_PREF."landing_items.order_no
//                 LEFT JOIN ".TB_PREF."service_orders as so ON so.order_no = ".TB_PREF."landing_items.order_no";
    
//     $sql .= " WHERE 1=1";
    
//     if (isset($_POST['StockLocation']) && $_POST['StockLocation'] != ALL_TEXT)
//     {
//         $sql .= " AND ".TB_PREF."landing_items.loc_code = ".db_escape($_POST['StockLocation']);
//     }
//     if ($_POST['supplier_id']!= ALL_TEXT)
//     {
//         $sql .= " AND ".TB_PREF."landing_items.supplier_id=".db_escape($_POST['supplier_id'])." ";
//     }
    
//     $data_after = date2sql($_POST['LandingAfterDate']);
//     $date_before = date2sql($_POST['LandingToDate']);
    
//     $sql .= " AND ".TB_PREF."landing_items.landing_date >= '$data_after'";
//     $sql .= " AND ".TB_PREF."landing_items.landing_date <= '$date_before'";
    
    
//     $sql .= " ORDER BY landing_no";
                
//     error_log(sprintf(_("YIS::po_db.inc::get_sql_for_landed_items()::SQL::: %s"), $sql));
                
//     return $sql;
// }

function get_sql_for_landed_items($order_type=0, $all=false)//By default return only un-approved landings
{
    $sql = "SELECT li.landing_type, li.landing_no, li.landing_date, ".TB_PREF."suppliers.supp_name,  ".TB_PREF."suppliers.supp_account_no,".TB_PREF."suppliers.tax_included,
            ".TB_PREF."suppliers.gst_no AS tax_id,".TB_PREF."suppliers.curr_code, ".TB_PREF."suppliers.payment_terms,
            ".TB_PREF."locations.location_name, ".TB_PREF."suppliers.address, ".TB_PREF."suppliers.contact, ".TB_PREF."suppliers.tax_group_id,
                IF(li.landing_type=18, po.reference, so.reference) as reference,
                IF(li.landing_type=18, po.ord_date, so.ord_date) as orddate,
                IF(li.landing_type=18, po.required_by, so.required_by) as requiredby,
                IF(li.landing_type=18, po.dimension_id, so.dimension_id) as dimensionid
            FROM ".TB_PREF."landing_items li
            LEFT JOIN ".TB_PREF."suppliers ON li.supplier_id=".TB_PREF."suppliers.supplier_id
            LEFT JOIN ".TB_PREF."locations ON ".TB_PREF."locations.loc_code=li.loc_code
            LEFT JOIN ".TB_PREF."purch_orders as po ON po.order_no=li.order_no
            LEFT JOIN ".TB_PREF."service_orders as so ON so.order_no=li.order_no
            WHERE 1=1";
    
        if (isset($_POST['StockLocation']) && $_POST['StockLocation'] != ALL_TEXT)
            {
                $sql .= " AND li.loc_code = ".db_escape($_POST['StockLocation']);
            }
            if ($_POST['supplier_id']!= ALL_TEXT)
                {
                    $sql .= " AND li.supplier_id=".db_escape($_POST['supplier_id'])." ";
                }
                
                $data_after = date2sql($_POST['LandingAfterDate']);
                $date_before = date2sql($_POST['LandingToDate']);
            
                $sql .= " AND li.landing_date >= '$data_after'";
                $sql .= " AND li.landing_date <= '$date_before'";
            
    if ($order_type != 0)
    {
        $sql .= " AND li.landing_type = $order_type";
    }
    
    if (!$all)
        $sql .= " AND li.approved = 0";
    
        $sql .= " GROUP BY li.landing_no ORDER BY li.landing_no";
        
        return $sql;
}


//----------------------------------------------------------------------------------------
//YIS::Modify::13042014::Added packages
//YIS::Modified::10082016::#67 -  Use quantity dimension to calculate total quantity
function get_short_info($stock_id)
{
	$sql = "SELECT description, units, mb_flag, packages
		FROM ".TB_PREF."stock_master WHERE stock_id = ".db_escape($stock_id);
	return db_query($sql,"The stock details for " . $stock_id . " could not be retrieved");
}

//06032017::Show project details
//20052017::Ticket#279-Ability to clone a Purchase Order - Filter by Supplier or Project
//26052017::Filter by project and supplier in PO Inquiry & Outstanding PO search
//10062017::Ticket#295: PO Inquiry & Service Order Inquiry - Show Dimension Memo in a column
//12062017::Ticket#299-Ability to do wilcard search with Project Name on all inquiry screens
//01072017::Ticket#325: Purchase Order - Required by should be moved to header
//11092017::Ticket#404-Purchase Orders Inquiry - Filter by Sales Order Reference & Show Sales Order Reference Column (Re-wrote the query)	
//30122017::Ticket#526: Show required by column in PO inquiry & outstanding PO search
//23112018::Ticket#973: Purchase order inquiry behaving inconsistently
// 11072019::Feature#57: New screen for rejection return
function get_sql_for_po_search_completed()
{
    global $order_number, $selected_stock_item;
    
    $sql = "SELECT
		porder.order_no,
		porder.reference, so.reference as sales_ref,
	        dim.name as dimension,
        '' as tmp,
		supplier.supp_name,
		location.location_name,
		porder.requisition_no,
		porder.ord_date, porder.required_by,
		supplier.curr_code,
		Sum(line.unit_price*line.quantity_ordered) AS OrderValue,
		porder.into_stock_location, porder.required_by
		FROM ".TB_PREF."purch_orders as porder";
    
    $sql .= " LEFT JOIN ".TB_PREF."sales_orders as so ON porder.sales_order = so.order_no
                LEFT JOIN ".TB_PREF."purch_order_details as line ON porder.order_no = line.order_no
                LEFT JOIN ".TB_PREF."suppliers as supplier ON porder.supplier_id = supplier.supplier_id
                LEFT JOIN ".TB_PREF."locations as location ON location.loc_code = porder.into_stock_location
                LEFT JOIN ".TB_PREF."dimensions as dim ON dim.id = porder.dimension_id";
    
    $sql .= " WHERE 1=1";
    
    if ($_POST['supplier_id']!= ALL_TEXT) 
    {
        $sql .= " AND porder.supplier_id=".db_escape($_POST['supplier_id'])." ";
    }
    
    if (isset($order_number) && $order_number != "")
    {
        $sql .= " AND porder.order_no =  ".db_escape($order_number);
    }
    if (isset($_POST['order_ref']) && strlen($_POST['order_ref']) > 0)
    {
        $sql .= " AND porder.reference LIKE ".db_escape('%'. $_POST['order_ref'] . '%');
    }
    
    
    if (isset($_POST['sales_ref']) && strlen($_POST['sales_ref']) > 0)
    {
        $sql .= " AND so.reference LIKE ".db_escape('%' . $_POST['sales_ref']. '%');
    }
    if (isset($_POST['dimension']) && strlen($_POST['dimension']) > 0) 
    {
        $sql .= " AND dim.name LIKE ".db_escape('%' . $_POST['dimension']. '%');
    } else if ($_POST['project']!= ALL_TEXT)
    {
        $sql .= " AND porder.dimension_id=".db_escape($_POST['project'])." ";
    }
    if (isset($selected_stock_item))
    {
        $sql .= " AND line.item_code=".db_escape($selected_stock_item);
    }
    if (isset($_POST['StockLocation']) && $_POST['StockLocation'] != ALL_TEXT)
    {
        $sql .= " AND porder.into_stock_location = ".db_escape($_POST['StockLocation']);
    }
            
    		$data_after = date2sql($_POST['OrdersAfterDate']);
    		$date_before = date2sql($_POST['OrdersToDate']);
    
    		$sql .= " AND porder.ord_date >= '$data_after'";
    		$sql .= " AND porder.ord_date <= '$date_before'";
    
    $sql .= " GROUP BY porder.order_no";
    return $sql;
}

//06032017::Show project information
//26052017::Filter by project and supplier in PO Inquiry & Outstanding PO search
//01072017::Ticket#325: Purchase Order - Required by should be moved to header
//27102017::Ticket#405: Service Orders Inquiry - Filter by Sales Order Reference & Show Sales Order Reference Column(Applying for PO as well)
//23112018::Ticket#973: Purchase order inquiry behaving inconsistently
function get_sql_for_po_search()
{
	global $all_items, $order_number, $selected_stock_item;;
	
	$sql = "SELECT 
		porder.order_no, 
		porder.reference,porder.sales_order,porder.dimension_id, '' as tmp,
		supplier.supp_name, 
		location.location_name,
		porder.requisition_no, 
		porder.ord_date, porder.required_by, 
		supplier.curr_code,
		Sum(line.unit_price*line.quantity_ordered) AS OrderValue,
		Sum(line.delivery_date < '". date2sql(Today()) ."'
		AND (line.quantity_ordered > line.quantity_received)) As OverDue
		FROM "
			.TB_PREF."purch_orders as porder, "
			.TB_PREF."purch_order_details as line, "
			.TB_PREF."suppliers as supplier, "
			.TB_PREF."locations as location";
	
			if (isset($_POST['dimension']) && strlen($_POST['dimension']) > 0) {
			    $sql .= "," .TB_PREF."dimensions as dim ";
			}
			
			if (isset($_POST['sales_ref']) && strlen($_POST['sales_ref']) > 0) {
			    $sql .= "," .TB_PREF."sales_orders as so ";
			}
			
		$sql .= " WHERE porder.order_no = line.order_no
		AND porder.supplier_id = supplier.supplier_id
		AND location.loc_code = porder.into_stock_location
		AND (line.quantity_ordered > line.quantity_received) ";
		
		//12062017::Ticket#299-Ability to do wilcard search with Project Name on all inquiry screens
		if (isset($_POST['dimension']) && strlen($_POST['dimension']) > 0) {
		    $sql .= " AND dim.id = porder.dimension_id AND dim.name LIKE ".db_escape('%' . $_POST['dimension']. '%');
		}
		
		if (isset($_POST['sales_ref']) && strlen($_POST['sales_ref']) > 0) {
		    $sql .= " AND so.order_no = porder.sales_order AND so.reference LIKE ".db_escape('%' . $_POST['sales_ref']. '%');
		}
		
	   
    if ($_POST['supplier_id']!= ALL_TEXT)
        $sql .= "AND supplier.supplier_id=".db_escape($_POST['supplier_id'])." ";
			    
        if (isset($order_number) && $order_number != "")
        {
            $sql .= " AND porder.order_no =  ".db_escape($order_number);
        }
        if (isset($_POST['order_ref']) && strlen($_POST['order_ref']) > 0)
        {
            $sql .= " AND porder.reference LIKE ".db_escape('%'. $_POST['order_ref'] . '%');
        }
        
		$data_after = date2sql($_POST['OrdersAfterDate']);
		$data_before = date2sql($_POST['OrdersToDate']);

		$sql .= "  AND porder.ord_date >= '$data_after'";
		$sql .= "  AND porder.ord_date <= '$data_before'";

		if (isset($_POST['StockLocation']) && $_POST['StockLocation'] != $all_items)
		{
			$sql .= " AND porder.into_stock_location = ".db_escape($_POST['StockLocation']);
		}

		if (isset($selected_stock_item))
		{
			$sql .= " AND line.item_code=".db_escape($selected_stock_item);
		}
	
	if (isset($_POST['project']) && $_POST['project'] != ALL_TEXT)
	{
	    $sql .= " AND porder.dimension_id = ".db_escape($_POST['project']);
	}

	$sql .= " GROUP BY porder.order_no";
	
	$sql .= " ORDER BY porder.order_no DESC";
	return $sql;
}

//02102017::Ticket#437: Project Inquiry - Show correct progress %
function get_purchase_order_details_by_dimension($dimension_id, $stock_code=0)
{
    $sql = "SELECT
		porder.order_no, line.item_code, line.description,
		Sum(line.quantity_ordered) as ordered_quantity,
		Sum(line.quantity_received) as received_quantity
		FROM "
            .TB_PREF."purch_orders as porder, "
                    .TB_PREF."purch_order_details as line
		WHERE porder.order_no = line.order_no";
                    
                    $sql .= " AND porder.dimension_id = " . db_escape($dimension_id);
                    
                    if ($stock_code != 0)
                    {
                        $sql .= " AND line.item_code = " . db_escape($stock_code);
                    }
                    $sql .= " GROUP BY item_code";
                    $result = db_query($sql, "Purchase Order details cannot be retrieved");
                    return $result;
}

//23032017::Added::Ticket#196
function get_purchase_orders_view_by_project($project_id, $trans_type, $from='', $to='') {
    $sql = "SELECT ".TB_PREF."purch_orders.*, ".TB_PREF."suppliers.supp_name,  "
            .TB_PREF."suppliers.supp_account_no,".TB_PREF."suppliers.tax_included,".TB_PREF."suppliers.gst_no AS tax_id,
   		".TB_PREF."suppliers.curr_code, ".TB_PREF."suppliers.payment_terms, ".TB_PREF."locations.location_name,
   		".TB_PREF."suppliers.address, ".TB_PREF."suppliers.contact, ".TB_PREF."suppliers.tax_group_id
		FROM ".TB_PREF."purch_orders, ".TB_PREF."suppliers, ".TB_PREF."locations
		WHERE ".TB_PREF."purch_orders.supplier_id = ".TB_PREF."suppliers.supplier_id
		AND ".TB_PREF."locations.loc_code = into_stock_location";
    
            
            if (isset($from) && strlen($from) > 0) {
                $data_after = date2sql($from);
                $sql .= " AND ".TB_PREF."purch_orders.ord_date >= '$data_after'";
            }
            if (isset($to) && strlen($to)) {
                $date_before = date2sql($to);
                $sql .= " AND ".TB_PREF."purch_orders.ord_date <= '$date_before'";
            }
            
            $sql .= " AND ".TB_PREF."purch_orders.dimension_id = " . db_escape($project_id);
            
    $result = db_query($sql, "The order cannot be retrieved");
    return $result;
}

//21042017::Ticket#263-Show person name in inbox approval screen
function get_supplier_details_from_order($type_no)
{
    $sql = "SELECT ".TB_PREF."suppliers.supp_name
		FROM ".TB_PREF."suppliers,".TB_PREF."purch_orders
		WHERE ".TB_PREF."purch_orders.order_no=".db_escape($type_no)."
		AND ".TB_PREF."suppliers.supplier_id = ".TB_PREF."purch_orders.supplier_id";
    $result = db_query($sql, "could not get supplier details from order");
    return db_fetch($result);
}

//25042017-Ticket#254-Project checklist
//Get the quantitiy receieved for an item assocaited with a project
function get_po_available_quantity($dim_id, $stock_code) {
   $sql = "SELECT quantity_received FROM ".TB_PREF."purch_order_details pod, ".TB_PREF."purch_orders po
           WHERE po.order_no = pod.order_no AND po.dimension_id = ".db_escape($dim_id) . " AND pod.item_code = ".db_escape($stock_code);
   
   $result = db_query($sql, "could not get availabile quantity from order");
   return db_fetch($result);
    
}

//17082017::Ticket#352 - Ability to create Purchase Order from Sales Order
function get_po_for_sales_order($sales_order)
{
    $sql = "SELECT ".TB_PREF."purch_orders.*, ".TB_PREF."suppliers.supp_name,  "
            .TB_PREF."suppliers.supp_account_no,".TB_PREF."suppliers.tax_included,".TB_PREF."suppliers.gst_no AS tax_id,
   		".TB_PREF."suppliers.curr_code, ".TB_PREF."suppliers.payment_terms, ".TB_PREF."locations.location_name,
   		".TB_PREF."suppliers.address, ".TB_PREF."suppliers.contact, ".TB_PREF."suppliers.tax_group_id
		FROM ".TB_PREF."purch_orders, ".TB_PREF."suppliers, ".TB_PREF."locations
		WHERE ".TB_PREF."purch_orders.supplier_id = ".TB_PREF."suppliers.supplier_id
		AND ".TB_PREF."locations.loc_code = into_stock_location
		AND ".TB_PREF."purch_orders.sales_order = ".db_escape($sales_order);
    return db_query($sql, "The order cannot be retrieved");
}

//17082017::Ticket#352 - Ability to create Purchase Order from Sales Order
//16072018::Ticket#798: Ordered quantity showing wrong value for items with item code non-numeric
function get_po_details_for_sales_order($sales_order, $item_code='')
{
//     $sql = "SELECT po.*, pod.*
// 		FROM ".TB_PREF."purch_orders po, ".TB_PREF."purch_order_details pod
// 		WHERE po.sales_order=".db_escape($sales_order) . " AND po.order_no = pod.order_no";
    $sql = "SELECT  
        sum(quantity_ordered) as ord_qty, sum(quantity_received) as rcv_qty, sum(unit_weight_ordered) as ord_weight, sum(unit_weight_received) as rcv_weight,
        pod.*, po.*
		FROM ".TB_PREF."purch_orders po, ".TB_PREF."purch_order_details pod
		WHERE po.sales_order=".db_escape($sales_order) . " AND po.order_no = pod.order_no";
    
    if (strlen($item_code) > 0)
        $sql .= " AND pod.item_code = ".db_escape($item_code);
    $sql .= " GROUP BY pod.item_code";
    $result = db_query($sql, "could not query purch order details");
    return $result;
		
}

//06032019::Ticket#1025: View Sales order not show all PO details
function get_po_details_against_sales_order($sales_order, $item_code='')
{
    $sql = "SELECT
        pod.*, po.*
		FROM ".TB_PREF."purch_orders po, ".TB_PREF."purch_order_details pod
		WHERE po.sales_order=".db_escape($sales_order) . " AND po.order_no = pod.order_no";
    
    if (strlen($item_code) > 0)
        $sql .= " AND pod.item_code = ".db_escape($item_code);
        $result = db_query($sql, "could not query purch order details");
        return $result;
        
}

//-----------------

// 11072019::Feature#57: New screen for rejection return
function get_sql_for_po_rejection_search()
{
    global $order_number, $selected_stock_item;
    
    $sql = "SELECT
		porder.order_no,
		preturn.reference as ref, porder.reference,so.reference as sales_ref,
	        dim.name as dimension,supplier.supp_name,location.location_name,
        '' as tmp,porder.ord_date, porder.required_by,
		supplier.curr_code,
		
		
		porder.requisition_no,
		porder.into_stock_location, porder.required_by
		FROM ".TB_PREF."purch_orders as porder";
    
    $sql .= " LEFT JOIN ".TB_PREF."sales_orders as so ON porder.sales_order = so.order_no
                LEFT JOIN ".TB_PREF."purch_order_details as line ON porder.order_no = line.order_no
                LEFT JOIN ".TB_PREF."suppliers as supplier ON porder.supplier_id = supplier.supplier_id
                LEFT JOIN ".TB_PREF."locations as location ON location.loc_code = porder.into_stock_location
                LEFT JOIN ".TB_PREF."dimensions as dim ON dim.id = porder.dimension_id
                LEFT JOIN 0_purchase_returns as preturn ON preturn.order_no  = porder.order_no";
    
    $sql .= " WHERE 1=1";
    
    if ($_POST['supplier_id']!= ALL_TEXT)
    {
        $sql .= " AND porder.supplier_id=".db_escape($_POST['supplier_id'])." ";
    }
    
    if (isset($order_number) && $order_number != "")
    {
        $sql .= " AND porder.order_no =  ".db_escape($order_number);
    }
    if (isset($_POST['order_ref']) && strlen($_POST['order_ref']) > 0)
    {
        $sql .= " AND porder.reference LIKE ".db_escape('%'. $_POST['order_ref'] . '%');
    }
    
    
    if (isset($_POST['sales_ref']) && strlen($_POST['sales_ref']) > 0)
    {
        $sql .= " AND so.reference LIKE ".db_escape('%' . $_POST['sales_ref']. '%');
    }
    if (isset($_POST['dimension']) && strlen($_POST['dimension']) > 0)
    {
        $sql .= " AND dim.name LIKE ".db_escape('%' . $_POST['dimension']. '%');
    } else if ($_POST['project']!= ALL_TEXT)
    {
        $sql .= " AND porder.dimension_id=".db_escape($_POST['project'])." ";
    }
    if (isset($selected_stock_item))
    {
        $sql .= " AND line.item_code=".db_escape($selected_stock_item);
    }
    if (isset($_POST['StockLocation']) && $_POST['StockLocation'] != ALL_TEXT)
    {
        $sql .= " AND porder.into_stock_location = ".db_escape($_POST['StockLocation']);
    }
    
    $data_after = date2sql($_POST['OrdersAfterDate']);
    $date_before = date2sql($_POST['OrdersToDate']);
    
    $sql .= " AND porder.ord_date >= '$data_after'";
    $sql .= " AND porder.ord_date <= '$date_before'";
    
    $sql .= " GROUP BY porder.order_no";
    return $sql;
}
// 11072019::Feature#57: New screen for rejection return
function read_rejection_po($order_no, &$order, $open_items_only=false)
{
//     $result = read_po_header($order_no, $order);
    $result = read_rejection_po_header($order_no, $order);
   
    if ($result)
//         read_po_items($order_no, $order, $open_items_only);
        $res = get_purchase_return(ST_PURCHASERETURNS,$order_no);
        $fetch_data = db_fetch($res);
        read_po_rejection_items($fetch_data['id'], $order, $open_items_only);
}
// 11072019::Feature#57: New screen for rejection return
function read_rejection_po_header($order_no, &$order)
{
    $sql = "SELECT ".TB_PREF."purchase_returns.*, ".TB_PREF."suppliers.supp_name, ".TB_PREF."suppliers.tax_group_id,
   		".TB_PREF."suppliers.curr_code, ".TB_PREF."locations.location_name
		FROM ".TB_PREF."purchase_returns, ".TB_PREF."suppliers, ".TB_PREF."locations,".TB_PREF."purch_orders po
		WHERE ".TB_PREF."purchase_returns.supplier_id = ".TB_PREF."suppliers.supplier_id
		AND ".TB_PREF."locations.loc_code = po.into_stock_location
		AND ".TB_PREF."purchase_returns.order_no = ".db_escape($order_no)."
		AND po.order_no = ".db_escape($order_no);
    
    $result = db_query($sql, "The order cannot be retrieved");
    
    
    if (db_num_rows($result) == 1)
    {
        
        $myrow = db_fetch($result);
        
        $order->trans_type = ST_PURCHASERETURNS;
        $order->order_no = $order_no;
        
        $order->set_supplier($myrow["supplier_id"], $myrow["supp_name"], $myrow["curr_code"],
            $myrow['tax_group_id'], $myrow["tax_included"]);
        
        $order->credit = get_current_supp_credit($order->supplier_id);
        
        $order->orig_order_date = sql2date($myrow["ord_date"]);
        
        $order->req_del_date= sql2date($myrow["required_by"]);
        
        $order->Comments = $myrow["comments"];
        $order->Location = $myrow["into_stock_location"];
        $order->supp_ref = $myrow["requisition_no"];
        $order->reference = $myrow["reference"];
        $order->delivery_address = $myrow["delivery_address"];
        
        $order->dimension_id = $myrow["dimension_id"];
        
        $order->Misc = get_misc_string(ST_PURCHASERETURNS, $order_no);
        //$order->Misc = $myrow["charges"];
        
        $order->service_charge = $myrow["service_charge"];
        $order->passing_charge = $myrow["passing_charge"];
        
        $order->freight_cost = $myrow["freight_cost"];
        $order->roundoff = $myrow["roundoff"];
        
        return true;
    }
    
    display_db_error("FATAL : duplicate purchase order found", "", true);
    return false;
}
// 11072019::Feature#57: New screen for rejection return
function read_po_rejection_items($returns_id, &$order, $open_items_only=false)
{
    /*now populate the line po array with the purchase order details records */
    
    $sql = "SELECT ".TB_PREF."purchase_return_items.*, units
		FROM ".TB_PREF."purchase_return_items
		LEFT JOIN ".TB_PREF."stock_master
		ON ".TB_PREF."purchase_return_items.item_code=".TB_PREF."stock_master.stock_id
		WHERE returns_id =".db_escape($returns_id);
    
    if ($open_items_only)
        $sql .= " AND (".TB_PREF."purchase_return_items.quantity > ".TB_PREF."purchase_return_items.qty_received) ";
        
        $sql .= " ORDER BY id";
        $result = db_query($sql, "The lines on the purchase order cannot be retrieved");
        
        if (db_num_rows($result) > 0)
        {
            while ($myrow = db_fetch($result))
            {
                $data = get_purchase_data($order->supplier_id, $myrow['item_code']);
                if ($data !== false)
                {
                    if ($data['supplier_description'] != "")
                        $myrow['description'] = $data['supplier_description'];
                        //if ($data['suppliers_uom'] != "")
                        //	$myrow['units'] = $data['suppliers_uom'];
                }
                if (is_null($myrow["units"]))
                {
                    $units = "";
                }
                else
                {
                    $units = $myrow["units"];
                }
                // add_to_order($line_no, $stock_id, $qty, $item_descr, $price, $uom, $req_del_date,
                //		$qty_inv, $qty_recd, $pkg_qty, $pkg_qty_inv=0, $pkg_qty_recd=0, $qty_landed=0, $qty_passed=0, $qty_rejected=0, $qty_dimension=0)
                if ($order->add_to_order($order->lines_on_order, $myrow["item_code"],
                    $myrow["quantity_ordered"],$myrow["description"],
                    $myrow["unit_price"],$units, sql2date($myrow["delivery_date"]),
                    $myrow["qty_invoiced"], $myrow["quantity_received"] , $myrow["package_qty"], $myrow["package_qty_invoiced"], $myrow["package_qty_received"],
                    0, 0, $myrow["line_comments"], $myrow["unit_weight_ordered"], $myrow["unit_weight_received"], $myrow["unit_weight_invoiced"])) {
                        $newline = &$order->line_items[$order->lines_on_order-1];
                        $newline->po_detail_rec = $myrow["po_detail_item"];
                        $newline->standard_cost = $myrow["std_cost_unit"];  /*Needed for receiving goods and GL interface */
                        // set for later GRN edition
                        //	   	    	$newline->receive_qty = $newline->quantity - $newline->qty_dispatched;
                    }
            } /* line po from purchase order details */
        } //end of checks on returned data set
}
