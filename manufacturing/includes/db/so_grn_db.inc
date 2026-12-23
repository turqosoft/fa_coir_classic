<?php
/**********************************************************************
 YIS::Added::25022017
 29052017::Ticket#284-Create purchase invoice against service order receive
 29072017::Ticket#361:: Capture item weight in Service Order Transactions
 09092017::Ticket#401: Filter by Project in Service Invoices screen
 10092017::Ticket#403: New Service Invoice - Filter by Sales Order Reference & Show Sales Order Reference Column
 05102017::Ticket#433: Show service tax details in Service Order
 29122017::Ticket#518: On voiding a service order advance payment, update the service order receipt table to cancel the payment link
 29122017::Ticket#520: Weight not saved on receiving service order items
 10012018::Ticket#551: Service Order receipts - sort by receipt number in descending order
 30012018::Ticket#553: Ability to modify service order receipts
 02022018::Ticket#570: Ability to handle closed service orders in Outstanding service order maintenance
 27042018::Ticket#678: Voiding Service Order Receipt not actually voiding the transaction
 11072018::Ticket#711: Show invoice number in service order inquiry, if already invoiced
 03032019::Ticket#1023: Unable to return service order items if quantity greater than 999
 12082019::Bug#97: Voiding SO GRN not working fully
 19042020::Feature #242 - Phase 3 - [B15]Return status should be marked separately in Jute Rugs landing other than in comment box.
 24042020::Feature #249 - Phase 3 - Service Order settlement report enhancements
***********************************************************************/

//30072017::Ticket#361:: Capture item weight in Service Order Transactions
//05102017::Ticket#433: Show service tax details in Service Order
//29122017::Ticket#520: Weight not saved on receiving service order items
//19042020::Feature #242 - Phase 3 - [B15]Return status should be marked separately in Jute Rugs landing other than in comment box.
function add_so_grn(&$po, $close=false)
{
	global $Refs;

	$date_ = $po->orig_order_date;

	begin_transaction();
	hook_db_prewrite($po, ST_SORECEIVE);

	$grn = add_so_grn_batch($po->order_no, $po->supplier_id, $po->reference, $po->Location, $date_, 
	        $po->service_charge, $po->passing_charge, $po->delivered_by, $po->delivery_notes,
	    $po->type);

	add_comments(ST_SORECEIVE, $grn, $date_, $po->Comments, $po->Misc);

    $clearing_act = get_company_pref('grn_clearing_act');
	if ($clearing_act) {	// otherwise GRN clearing account is not used
	    $total = 0;
	}
	foreach ($po->line_items as $line_no => $order_line)
	{
		if ($order_line->receive_qty != 0 && $order_line->receive_qty != "" && isset($order_line->receive_qty))
		{
			$stock_gl_code = get_stock_gl_code($order_line->stock_id);

			/*
			 * Ticket#546
			 * Following code has to be enabled to enter GL details.
			 * Need to find a logic to calculate the price of the received item.
			 * This code is working fine in grn_db.inc
			 */
			
			/*Update sales_order_details for the new quantity received and the standard cost used for postings to GL and recorded in the stock movements for FIFO/LIFO stocks valuations*/
			//------------------- update average material cost and clearing account ----- Joe Hunt Mar-03-2008
// 			if (is_inventory_item($order_line->stock_id))
// 			{
// 			    if ($clearing_act)
// 			        $total += add_gl_trans_supplier(ST_SUPPRECEIVE, $grn, $date_, $stock_gl_code["inventory_account"],
// 			                $stock_gl_code['dimension_id'], $stock_gl_code['dimension2_id'],
// 			                $order_line->receive_qty * $order_line->taxfree_charge_price($po), $po->supplier_id, '', 0, $order_line->stock_id);
// 			        update_average_material_cost($po->supplier_id, $order_line->stock_id, $order_line->price,
// 			                $order_line->receive_qty, $date_);
// 			}
			//----------------------------------------------------------------------------------------------------------------
			if ($order_line->qty_received == 0)
			{
 				/*This must be the first receipt of goods against this line */
 			   	/*Need to get the standard cost as it is now so we can process GL jorunals later*/
			   	$order_line->standard_cost = get_standard_cost($order_line->stock_id);
			}
			
			//YIS Added
// 			if (is_inventory_item($order_line->stock_id))
// 			{
// 			    if ($clearing_act)
// 			        $stockitem = get_item($order_line->stock_id);
			        
// 			        $total_cost += add_gl_trans_std_cost(ST_SERVICEORDER, $po->order_no, $date_, $stock_gl_code["inventory_account"], 
// 			                $stock_gl_code['dimension_id'], $stock_gl_code['dimension2_id'],
// 			                $date_.": "._("Receipt of")." ".$stockitem["description"], $order_line->receive_qty * $order_line->standard_cost);
// 			}
			
			
// 			// added 2008-12-08 Joe Hunt. Update the purchase data table
// 			add_or_update_purchase_data($po->supplier_id, $order_line->stock_id, $order_line->price,
// 				$order_line->item_description);

			/*Need to insert a grn item */ // also need to check for over-receive.(within allowance)
			if ($order_line->receive_qty + $order_line->qty_received > $order_line->quantity)
				$order_line->quantity = $order_line->receive_qty + $order_line->qty_received;
			
// 			$grn_item = add_so_grn_detail_item($grn, $order_line->po_detail_rec,
// 				$order_line->stock_id, $order_line->item_description,
// 				$order_line->standard_cost,	$order_line->receive_qty, $order_line->price, $order_line->quantity, 
// 			        $order_line->receive_pkg_qty, $order_line->qty_landed, $order_line->qty_passed, $order_line->qty_rejected);

//29122017::Ticket#520: Weight not saved on receiving service order items
			$grn_item = add_so_grn_detail_item($grn, $order_line->po_detail_rec,
			        $order_line->stock_id, $order_line->item_description, $order_line->comments,
			        $order_line->standard_cost,	$order_line->receive_qty, $order_line->price, $order_line->quantity, $order_line->receive_unit_weight,
			        $order_line->service_stock_id, $order_line->service_item_description);
			
			$po->line_items[$line_no]->grn_item_id = $grn_item;
			/* Update location stock records - NB  a po cannot be entered for a service/kit parts done automatically */
			add_stock_move(ST_SORECEIVE, $order_line->stock_id, $grn, $po->Location, $date_, "",
				$order_line->receive_qty, $order_line->standard_cost,
            		$po->supplier_id, 1, $order_line->taxfree_charge_price($po));

		} /*quantity received is != 0 */
	} /*end of order_line loop */
	// update wo quantity and close wo if requested
	if ($close)
	   service_order_update_finished($po->order_no, 1);
	

	$Refs->save(ST_SORECEIVE, $grn, $po->reference);

	add_audit_trail(ST_SORECEIVE, $grn, $date_, "New SO Receive", ST_AUDIT_NEW);

	$po->trans_no = $grn;
	hook_db_postwrite($po, ST_SORECEIVE);
	
	commit_transaction();

	return $grn;
}

//30012018::Ticket#553: Ability to modify service order receipts
//19042020::Feature #242 - Phase 3 - [B15]Return status should be marked separately in Jute Rugs landing other than in comment box.
function update_so_grn(&$po, $selected_so_grn_id, $close=false)
{
    $date_ = $po->delivery_date;
    
    begin_transaction();
    hook_db_prewrite($po, ST_SORECEIVE);
    update_so_grn_batch($selected_so_grn_id, $po->Location, $date_, $po->delivered_by, $po->Misc, $po->type);
    
    update_comments(ST_SORECEIVE, $selected_so_grn_id, $date_, $po->Comments, $po->Misc);
    
    $clearing_act = get_company_pref('grn_clearing_act');
    if ($clearing_act) {	// otherwise GRN clearing account is not used
        $total = 0;
    }
    foreach ($po->line_items as $line_no => $order_line)
    {
        if ($order_line->receive_qty != 0 && $order_line->receive_qty != "" && isset($order_line->receive_qty))
        {
            $stock_gl_code = get_stock_gl_code($order_line->stock_id);
            
            update_so_grn_detail_item($order_line->po_detail_rec, $selected_so_grn_id, $order_line->stock_id, $order_line->receive_qty, $order_line->receive_unit_weight);
            
            update_stock_move(ST_SORECEIVE, $selected_so_grn_id, $order_line->stock_id, $cost, $order_line->receive_qty, $order_line->receive_unit_weight);
        }
    }
    add_audit_trail(ST_SORECEIVE, $selected_so_grn_id, $date_, 'Modified SO GRN', ST_AUDIT_MODIFY);
    commit_transaction();
}

//24012018::Ticket#562: Save Return Reason & Print Service Order Returns
//02022018::Ticket#570: Ability to handle closed service orders in Outstanding service order maintenance
//03032019::Ticket#1023: Unable to return service order items if quantity greater than 999
function return_so_grn($order, $return_date, $return_reason, $return_notes)
{
    $success = false;
    $so_grns = get_so_grns($order);
    $so = get_service_order($order);
    begin_transaction();
    $date = date2sql($return_date);
    $supplier_id = $so['supplier_id'];
    
    $sql = "INSERT INTO ".TB_PREF."purchase_returns (supplier_id, order_no, return_date, order_type, reason_code, return_notes, returned_by, created_on)
			VALUES (".db_escape($supplier_id).", ".db_escape($order).", ".db_escape($date).", "
			        .db_escape(ST_SERVICEORDER).", ".db_escape($return_reason).", ".db_escape($return_notes). "," 
			                . $_SESSION["wa_current_user"]->user . "," ."now())";
    db_query($sql, "Could not insert returns.");
    $return_id = db_insert_id();
    while ($so_grns_row = db_fetch($so_grns))
    {
        $result = get_so_grn_items($so_grns_row["id"]);
        while ($myrow = db_fetch($result))
        {
            $n = $myrow["id"];
            if ($_POST['this_quantity_ret'.$n] > 0)
            {
                //return_so_grn_items($return_id, $n, $_POST['this_quantity_ret'.$n], $_POST['this_weight_ret'.$n] > 0 ? $_POST['this_weight_ret'.$n] : 0);
                return_so_grn_items($return_id, $n, input_num('this_quantity_ret'.$n), input_num('this_weight_ret'.$n) > 0 ? input_num('this_weight_ret'.$n) : 0);
            }
        }
        $success = true;
    }
    if ($success)
    {
        //Check if the service order is already closed, if so re-open it.
        $sql = "UPDATE ".TB_PREF."service_orders SET is_closed=0 WHERE order_no = ".db_escape($order);
        db_query($sql, "Service order status could not be updated");
        commit_transaction();
        return $return_id;
    }
    return 0;
}
//Feature #244 - Phase 3 - Service Order Enhancements receipt enhancements
function approve_so_grn($trans_no)
{
    $sql = "UPDATE ".TB_PREF."so_grn_batch SET approved = 1, approved_by = " . $_SESSION["wa_current_user"]->user . ", approved_on=now() WHERE id = ".db_escape($trans_no);
//     error_log(sprintf(_("YIS::so_grn_db.inc::service_order_update_finished()::SQL..:: %s "), $sql));
    $result = db_query($sql, "The service order receipt couldn't be approved");
    return $result;
}


//25092017::Ticket#410: Return approved service order landings posted into inventory
function return_so_grn_items($return_id, $grn_items_id, $qty_rejected=0, $wht_rejected=0)
{
    //begin_transaction();
    //Get the GRN Item record and purchase order price
    $grn_item_details = get_so_grn_item_detail($grn_items_id);
    
    $sql = "INSERT INTO ".TB_PREF."purchase_return_items (returns_id, grn_id, grn_item_id, item_code, quantity, weight)
			VALUES (".db_escape($return_id).", ".db_escape($grn_item_details["so_grn_batch_id"]).", "
			        .db_escape($grn_items_id).", ".db_escape($grn_item_details["item_code"]).", ".db_escape($qty_rejected)
			        .", ".db_escape($wht_rejected) . ")";
    db_query($sql, "Could not insert return items.");
    
    //Deduct the quantity delivered in 0_service_order_details
    $sql = "UPDATE " . TB_PREF . "service_order_details SET quantity_received = quantity_received - " . $qty_rejected .
    ", unit_weight_received = unit_weight_received - " . $wht_rejected . " WHERE so_detail_item = " . $grn_item_details["so_detail_item"];
//     error_log(sprintf(_("YIS::so_grn_db.inc::return_so_grn_items()::SQL-1A:: %s "), $sql));
    db_query($sql, "Could not update service_order_details.");
    //Update qty_rejected in 0_grn_items
//     $sql = "UPDATE " . TB_PREF . "grn_items SET qty_recd = qty_recd - " . $qty_rejected . ", qty_rejected = qty_rejected + " . $qty_rejected .
//     ", unit_weight_received = unit_weight_received - " . $wht_rejected. ", unit_weight_rejected = unit_weight_rejected + " . $wht_rejected.
//     " WHERE id = " . $grn_items_id;
    $sql = "UPDATE " . TB_PREF . "so_grn_items SET qty_recd = qty_recd - " . $qty_rejected . ", unit_weight_received = unit_weight_received - " . $wht_rejected. 
    " WHERE id = " . $grn_items_id;
//     error_log(sprintf(_("YIS::so_grn_db.inc::return_so_grn_items()::SQL-2:: %s "), $sql));
    db_query($sql, "Could not update so_grn_items.");
    //Update stock move by reducing the quantity moved
    add_stock_move(ST_SORECEIVE, $grn_item_details["item_code"], $grn_item_details["so_grn_batch_id"], $grn_item_details["location"], 
            sql2date($grn_item_details[date_]), "",
            -1 * $qty_rejected, $grn_item_details["unit_service_price"],
            $grn_item_details["supplier"], 1, $grn_item_details["unit_service_price"], 0, '', -1 * $wht_rejected);
    $clearing_act = get_company_pref('grn_clearing_act');
    if ($clearing_act) {	// otherwise GRN clearing account is not used
        $total = 0;
    }
    $stock_gl_code = get_stock_gl_code($grn_item_details["item_code"]);
    
    if ($clearing_act) {
        $total += add_gl_trans_supplier(ST_SORECEIVE, $grn_item_details["so_grn_batch_id"], sql2date($grn_item_details[date_]), $clearing_act,
                0, 0, $qty_rejected * $grn_item_details["unit_service_price"], null);
    }
    if (is_inventory_item($grn_item_details["item_code"]))
    {
        if ($clearing_act && $total != 0.0)
            $total += add_gl_trans_supplier(ST_SORECEIVE, $grn_item_details["so_grn_batch_id"], sql2date($grn_item_details[date_]), $stock_gl_code["inventory_account"],
                    $stock_gl_code['dimension_id'], $stock_gl_code['dimension2_id'],
                    -$total, $grn_item_details["supplier"], '', 0, $grn_item_details["item_code"]);
    }
    //commit_transaction();
}

//24012018::Ticket#562: Save Return Reason & Print Service Order Returns
function get_so_grn_returns($order_no)
{
    $sql = "SELECT pr.*, pri.*, ".TB_PREF."stock_master.description as item_description, units, packages, sc.description as category_description
    	FROM ".TB_PREF."purchase_returns pr, ".TB_PREF."purchase_return_items pri, ".TB_PREF."stock_master, ".TB_PREF."stock_category sc";
    	        $sql .= " WHERE pri.returns_id = pr.id AND pr.order_type = " . ST_SERVICEORDER;
    	        $sql .= " AND ".TB_PREF."stock_master.stock_id=pri.item_code AND sc.category_id =".TB_PREF."stock_master.category_id 
        AND pr.order_no = ".db_escape($order_no);
//     error_log(sprintf(_("YIS::so_grn_db.inc::get_so_grn_returns()::SQL..:: %s "), $sql));
    return db_query($sql, "Could not query SO return details");
}

function service_order_update_finished($order_no, $close_wo)
{
    
    $sql = "UPDATE ".TB_PREF."service_orders SET is_closed = ".db_escape($close_wo)."
		WHERE order_no = ".db_escape($order_no);
//     error_log(sprintf(_("YIS::so_grn_db.inc::service_order_update_finished()::SQL..:: %s "), $sql));
    db_query($sql, "The servie order couldn't be updated");
}
//----------------------------------------------------------------------------------------
//19042020::Feature #242 - Phase 3 - [B15]Return status should be marked separately in Jute Rugs landing other than in comment box.
function add_so_grn_batch($po_number, $supplier_id, $reference, $location, $date_, $service_charge=0, $passing_charge=0, 
    $delivered_by=0, $delivery_notes='',
    $trans_type=0)
{
	$date = date2sql($date_);

			$sql = "INSERT INTO ".TB_PREF."so_grn_batch (service_order_no, delivery_date, supplier_id, reference, type, loc_code, service_charge, 
			        passing_charge, delivered_by, delivery_notes, created_by, created_at)
			VALUES (".db_escape($po_number).", ".db_escape($date).", "
			    .db_escape($supplier_id).", ".db_escape($reference).", ".db_escape($trans_type).", ".db_escape($location).", 0, 0, ".db_escape($delivered_by).", "
								                .db_escape($delivery_notes). "," .
                                        $_SESSION["wa_current_user"]->user . "," .
                                            "now())";
								        
									
			
// 	error_log(sprintf(_("YIS::so_grn_db.inc::add_so_grn_batch()::SQL:: %s "), $sql));
			
	db_query($sql, "A so grn batch record could not be inserted.");

	return db_insert_id();
}

//30012018::Ticket#553: Ability to modify service order receipts
//19042020::Feature #242 - Phase 3 - [B15]Return status should be marked separately in Jute Rugs landing other than in comment box.
function update_so_grn_batch($so_grn_batch_id, $location, $date_, $delivered_by=0, $delivery_notes='', $type=0)
{
    $date = date2sql($date_);
    
    $sql = "UPDATE ".TB_PREF."so_grn_batch SET delivery_date = ".db_escape($date).", loc_code = ".db_escape($location).",
                delivered_by = ".db_escape($delivered_by).", delivery_notes = ".db_escape($delivery_notes)
                .", type = ".db_escape($type)
                .", updated_by = ". $_SESSION["wa_current_user"]->user .", updated_at = now() WHERE
            id = ".db_escape($so_grn_batch_id);
    db_query($sql, "A so grn batch record could not be updated.");
}


//30072017::Ticket#361:: Capture item weight in Service Order Transactions
//05102017::Ticket#433: Show service tax details in Service Order
function add_so_grn_detail_item($grn_batch_id, $po_detail_item, $item_code, $description, $comments, $standard_unit_cost,
        $quantity_received, $price, $quantity, $unit_weight, $service_item_code=0, $service_item_description='')
{
	$sql = "UPDATE ".TB_PREF."service_order_details
        SET quantity_received = quantity_received + ".db_escape($quantity_received).",
        unit_weight_received = unit_weight_received + ".db_escape($unit_weight).",
        quantity_ordered=".db_escape($quantity)."
        WHERE so_detail_item = ".db_escape($po_detail_item);
// 	error_log(sprintf(_("YIS::so_grn_db.inc::add_so_grn_detail_item()::SQL#***:: %s "), $sql));
	db_query($sql, "a service order details record could not be updated. This receipt of goods has not been processed ");

	$sql = "INSERT INTO ".TB_PREF."so_grn_items (so_grn_batch_id, so_detail_item, item_code, description, comments, qty_recd, unit_weight_received, 
            service_item_code, service_item_description)
		VALUES (".db_escape($grn_batch_id).", "
		.db_escape($po_detail_item).", ".db_escape($item_code).", ".db_escape($description).", ".db_escape($comments)
		.", ".db_escape($quantity_received) .", ".db_escape($unit_weight).", ".db_escape($service_item_code).", ".db_escape($service_item_description) .")";
	
// 	error_log(sprintf(_("YIS::so_grn_db.inc::add_so_grn_detail_item()::SQL:: %s "), $sql));

	db_query($sql, "A GRN detail item could not be inserted.");

	return db_insert_id();
}

//30012018::Ticket#553: Ability to modify service order receipts
function update_so_grn_detail_item($so_detail_item, $grn_batch_id, $item_code, $receive_qty, $receive_unit_weight=0)
{
    //First get the quantity details from current delivery
    $sql = "SELECT * FROM ".TB_PREF."so_grn_items WHERE so_grn_batch_id = " .db_escape($grn_batch_id)
    . " AND so_detail_item = " .db_escape($so_detail_item) . " AND item_code = ".db_escape($item_code);
//     error_log(sprintf(_("YIS::so_grn_db.inc::update_so_grn_detail_item()::SQL 1#***:: %s "), $sql));
    $result = db_query($sql, "Could not query GRN details");
    $row = db_fetch($result);
    
    $current_quantity = $row['qty_recd'];
    $current_weight = $row['unit_weight_received'];
//     error_log(sprintf(_("YIS::so_grn_db.inc::update_so_grn_detail_item()::Current Qty#***:: %s, Current Weight:: %s "), $current_quantity, $current_weight));
    
    //Deduct this quantity/weight from service order details and add the new quantity/weight
    $sql = "UPDATE ".TB_PREF."service_order_details
        SET quantity_received = quantity_received - ".db_escape($current_quantity).",
        unit_weight_received = unit_weight_received - ".db_escape($current_weight)."
         WHERE so_detail_item = ".db_escape($so_detail_item);
//     error_log(sprintf(_("YIS::so_grn_db.inc::update_so_grn_detail_item()::SQL 2#***:: %s "), $sql));
    db_query($sql, "a service order details record could not be updated. This receipt of goods has not been processed ");
    
    $sql = "UPDATE ".TB_PREF."service_order_details
        SET quantity_received = quantity_received + ".db_escape($receive_qty).",
        unit_weight_received = unit_weight_received + ".db_escape($receive_unit_weight)."
         WHERE so_detail_item = ".db_escape($so_detail_item);
//     error_log(sprintf(_("YIS::so_grn_db.inc::update_so_grn_detail_item()::SQL 3#***:: %s "), $sql));
    db_query($sql, "a service order details record could not be updated. This receipt of goods has not been processed ");
    
    //Update this quantity/weight from so_grn_items
    $sql = "UPDATE ".TB_PREF."so_grn_items SET qty_recd = " .db_escape($receive_qty) . ",  unit_weight_received = " .db_escape($receive_unit_weight) 
            . "WHERE so_grn_batch_id = " .db_escape($grn_batch_id)
            . " AND so_detail_item = " .db_escape($so_detail_item) . " AND item_code = ".db_escape($item_code);
//     error_log(sprintf(_("YIS::so_grn_db.inc::update_so_grn_detail_item()::SQL 4#***:: %s "), $sql));
    db_query($sql, "Could not Update SO GRN items");
}
//----------------------------------------------------------------------------------------
function get_so_grn_batch_from_item($item)
{
	$sql = "SELECT so_grn_batch_id FROM ".TB_PREF."so_grn_items WHERE id=".db_escape($item);
	$result = db_query($sql, "Could not retreive SO GRN batch id");
	$row = db_fetch_row($result);
	return $row[0];
}

function get_so_grn_batch($grn)
{
	$sql = "SELECT * FROM ".TB_PREF."so_grn_batch WHERE id=".db_escape($grn);
	$result = db_query($sql, "Could not retreive SO GRN batch id");
	return db_fetch($result);
}

//YIS::Added::19042016::2.3	Report: Inpass after GRN
function get_so_grn_batch_info($grn)
{
	$sql = "SELECT ".TB_PREF."so_grn_batch.*, ".TB_PREF."suppliers.*, ".TB_PREF."locations.*, del.supp_name as del_name, del.address as del_address FROM ".TB_PREF."so_grn_batch, ".TB_PREF."suppliers, ".TB_PREF."suppliers del,
			".TB_PREF."locations WHERE ".TB_PREF."so_grn_batch.id=".db_escape($grn) . " AND ".TB_PREF."suppliers.supplier_id = ".TB_PREF."so_grn_batch.supplier_id AND ".TB_PREF."locations.loc_code = ".TB_PREF."so_grn_batch.loc_code AND del.supplier_id = ".TB_PREF."so_grn_batch.delivered_by";
// 	error_log(sprintf(_("YIS::so_grn_db.inc::get_grn_batch_info()::SQL:: %s "), $sql));
	$result = db_query($sql, "Could not retreive SO GRN batch info");
	return db_fetch($result);
}



function set_so_grn_item_credited(&$entered_grn, $supplier, $transno, $date)
{
	$mcost = update_average_material_cost($supplier, $entered_grn->item_code,
		$entered_grn->chg_price, $entered_grn->this_quantity_inv, $date);

 	$sql = "SELECT ".TB_PREF."so_grn_batch.*, ".TB_PREF."so_grn_items.*
    	FROM ".TB_PREF."so_grn_batch, ".TB_PREF."so_grn_items
    	WHERE ".TB_PREF."so_grn_items.so_grn_batch_id=".TB_PREF."so_grn_batch.id
		AND ".TB_PREF."so_grn_items.id=".db_escape($entered_grn->id)."
    	AND ".TB_PREF."so_grn_items.item_code=".db_escape($entered_grn->item_code);
	$result = db_query($sql, "Could not retreive SO GRNS");
	$myrow = db_fetch($result);

	$sql = "UPDATE ".TB_PREF."service_order_details
        SET quantity_received = quantity_received + "
        	.db_escape($entered_grn->this_quantity_inv).",
        quantity_ordered = quantity_ordered + "
        .db_escape($entered_grn->this_quantity_inv).",
        quantity_invoiced = quantity_invoiced + ".db_escape($entered_grn->this_quantity_inv).",
        WHERE so_detail_item = ".$myrow["so_detail_item"];
	db_query($sql, "a service order details record could not be updated. This receipt of goods has not been processed ");

	//$sql = "UPDATE ".TB_PREF."grn_items SET qty_recd=0, quantity_inv=0 WHERE id=$entered_grn->id";
	$sql = "UPDATE ".TB_PREF."so_grn_items SET qty_recd=qty_recd+".db_escape($entered_grn->this_quantity_inv)
	.",quantity_inv=quantity_inv+".db_escape($entered_grn->this_quantity_inv)
	." WHERE id=".db_escape($entered_grn->id);
	db_query($sql);

    add_stock_move(ST_SUPPCREDIT, $entered_grn->item_code, $transno, $myrow['loc_code'], $date, "",
       	$entered_grn->this_quantity_inv, $mcost, $supplier, 1, $entered_grn->chg_price);
}

function get_so_grn_items($grn_batch_id=0, $supplier_id="", $outstanding_only=false,
	$is_invoiced_only=false, $invoice_no=0, $begin="", $end="", $service_order=0)
{
    $sql = "SELECT ".TB_PREF."so_grn_batch.*, ".TB_PREF."so_grn_items.*, ".TB_PREF."so_grn_items.comments as line_comments, "
    	.TB_PREF."service_order_details.unit_service_price,"
    	.TB_PREF."service_order_details.quantity_ordered,"
    	        .TB_PREF."service_order_details.comments,"
		." units, packages, sc.description as category_description
    	FROM ".TB_PREF."so_grn_batch, ".TB_PREF."so_grn_items, "
    	.TB_PREF."service_order_details, ".TB_PREF."stock_master, ".TB_PREF."stock_category sc";
    $sql .= " WHERE ".TB_PREF."so_grn_items.so_grn_batch_id=".TB_PREF."so_grn_batch.id
		AND ".TB_PREF."so_grn_items.so_detail_item=".TB_PREF."service_order_details.so_detail_item";
	$sql .= " AND ".TB_PREF."stock_master.stock_id=".TB_PREF."so_grn_items.item_code AND sc.category_id =".TB_PREF."stock_master.category_id ";

	if ($begin != "")
		$sql .= " AND ".TB_PREF."so_grn_batch.delivery_date>='".date2sql($begin)."'";
	if ($end != "")
		$sql .= " AND ".TB_PREF."so_grn_batch.delivery_date<='".date2sql($end)."'";
	if ($grn_batch_id != 0)
		$sql .= " AND ".TB_PREF."so_grn_batch.id=".db_escape($grn_batch_id)
			." AND ".TB_PREF."so_grn_items.so_grn_batch_id=".db_escape($grn_batch_id);

	if ($is_invoiced_only)
		$sql .= " AND ".TB_PREF."so_grn_items.quantity_inv > 0";

	if ($outstanding_only)
    	$sql .= " AND ".TB_PREF."so_grn_items.qty_recd - ".TB_PREF."so_grn_items.quantity_inv > 0";

	if ($supplier_id != "")
		$sql .= " AND ".TB_PREF."so_grn_batch.supplier_id =".db_escape($supplier_id);
	
    if ($service_order > 0)
        $sql .= " AND ".TB_PREF."so_grn_batch.service_order_no =".db_escape($service_order);

	$sql .= " ORDER BY ".TB_PREF."so_grn_batch.delivery_date, ".TB_PREF."so_grn_batch.id, ".TB_PREF."so_grn_items.id";
	
// 	error_log(sprintf(_("!!!!!!@@@@@@########YIS::grn_db.inc::get_grn_items()::SQL:: %s "), $sql));

	return db_query($sql, "Could not retreive SO GRNS");
}
//11072018::Ticket#711: Show invoice number in service order inquiry, if already invoiced
function get_so_invoice_info($service_order)
{
    $sql = "SELECT sogi.*, sup.supplier_id, sup.supp_name, sc.description as category," .
            TB_PREF . "so_grn_batch.service_order_no, so.dimension_id, so.sales_order," 
                    . TB_PREF ."so_grn_batch.delivery_date ,"
                    . TB_PREF ."so_grn_batch.reference as grnref ,"
                    . TB_PREF ."service_order_details.unit_service_price
                                    
                FROM " .
                TB_PREF . "so_grn_batch, " . TB_PREF . "so_grn_items sogi, " . TB_PREF .
                "service_order_details, " . TB_PREF . "stock_master, " . TB_PREF .
                "suppliers sup, " . TB_PREF . "stock_category sc, " . TB_PREF .
                "service_orders so";
                
                $sql .= " WHERE sogi.so_grn_batch_id=" . TB_PREF .
                "so_grn_batch.id AND sogi.so_detail_item =" . TB_PREF .
                "service_order_details.so_detail_item";
                $sql .= " AND " . TB_PREF .
                "stock_master.stock_id=sogi.item_code AND so.order_no =" . TB_PREF .
                "service_order_details.order_no AND sc.category_id =" . TB_PREF .
                "stock_master.category_id AND " . TB_PREF . "so_grn_batch.supplier_id=sup.supplier_id
        AND ". TB_PREF . "so_grn_batch.service_order_no = " . db_escape($service_order);
                
//     error_log(sprintf(_("!!!!!!YIS::so_grn_db.inc::get_so_invoice_info()::SQL:: %s "), $sql));
    return db_query($sql, "Could not retreive SO Invoice info");
}
//----------------------------------------------------------------------------------------
//29052017::Ticket#284-Create purchase invoice against service order receive
//09092017::Ticket#401: Filter by Project in Service Invoices screen
//10092017::Ticket#403: New Service Invoice - Filter by Sales Order Reference & Show Sales Order Reference Column
//07022018::Ticket#579: Show Service Order Reference in Search Service Orders for Service Invoice
function get_sql_for_so_grn_items()
{
    $sql = "SELECT sogi.*, sup.supplier_id, sup.supp_name, sc.description as category," .
            TB_PREF . "so_grn_batch.service_order_no, so.dimension_id, so.sales_order," . TB_PREF ."so_grn_batch.delivery_date ,". TB_PREF ."so_grn_batch.reference as grnref ,"
                 . TB_PREF ."service_order_details.unit_service_price,"
                 . TB_PREF ."sales_orders.reference as sales_ref, so.reference as soref
                        
                FROM " .
         TB_PREF . "so_grn_batch, " . TB_PREF . "so_grn_items sogi, " . TB_PREF .
         "service_order_details, " . TB_PREF . "stock_master, " . TB_PREF .
         "suppliers sup, " . TB_PREF . "stock_category sc, " . TB_PREF .
         "service_orders so";
    
         if (strlen($_POST['sales_ref']) > 0)
         {
             $sql .= "," . TB_PREF . "sales_orders";
         }
         
    
    if (isset($_POST['dimension']) && strlen($_POST['dimension']) > 0) {
        $sql .= "," . TB_PREF . "dimensions as dim ";
    }
    
    if (strlen($_POST['sales_ref']) == 0)
    {
        $sql .= " LEFT JOIN " . TB_PREF . "sales_orders ON so.sales_order = " . TB_PREF . "sales_orders.order_no";
    }
    
    $sql .= " WHERE sogi.so_grn_batch_id=" . TB_PREF .
         "so_grn_batch.id AND sogi.so_detail_item =" . TB_PREF .
         "service_order_details.so_detail_item";
    $sql .= " AND " . TB_PREF .
         "stock_master.stock_id=sogi.item_code AND so.order_no =" . TB_PREF .
         "service_order_details.order_no AND sc.category_id =" . TB_PREF .
         "stock_master.category_id ";
    $sql .= " AND " . TB_PREF . "so_grn_batch.supplier_id=sup.supplier_id";
    
    if (isset($_POST['supplier_id']) && $_POST['supplier_id'] != ALL_TEXT)
    $sql .= " AND " . TB_PREF . "so_grn_batch.supplier_id =" . @$_POST['supplier_id'];
    
    if (isset($_POST['dimension']) && strlen($_POST['dimension']) > 0) {
        $sql .= " AND dim.id = so.dimension_id AND dim.name LIKE " .
             db_escape('%' . $_POST['dimension'] . '%');
    } else 
    if ($_POST['project'] != ALL_TEXT) {
        $sql .= " AND so.dimension_id = " . $_POST['project'];
    }
    
    if (isset($_POST['sales_ref']) && strlen($_POST['sales_ref']) > 0)
    {
        $sql .= " AND " . TB_PREF . "sales_orders.order_no = so.sales_order";
        $sql .= " AND ". TB_PREF . "sales_orders.reference LIKE '%" . $_POST['sales_ref'] . "%'";
    }
    
    if (isset($_POST['so_id']) && strlen($_POST['so_id']) > 0)
    {
        $sql .= " AND " . TB_PREF . "so_grn_batch.service_order_no = " . $_POST['so_id'];
    }
    if (isset($_POST['so_ref']) && strlen($_POST['so_ref']) > 0)
    {
        $sql .= " AND so.reference LIKE '%" . $_POST['so_ref'] . "%'";
    }
    
//     error_log(sprintf(_("!!!!!!YIS::so_grn_db.inc::get_sql_for_so_grn_items()::SQL:: %s "), $sql));
    
    return $sql;
}

//01062017::Ticket#284-Create purchase invoice against service order receive
function get_so_grn_item_ids ()
{
    $sql = "SELECT id FROM " . TB_PREF . "so_grn_items WHERE qty_recd > quantity_inv";
    return db_query($sql, "Could not query so grn items for ids");
}

//29052017::Ticket#284-Create purchase invoice against service order receive
function get_so_grn_items_for_invoice($grn_item_id=0, $grn_batch_id=0, $supplier_id="", $outstanding_only=false,
        $is_invoiced_only=false, $invoice_no=0, $begin="", $end="")
{
    //Get the default service item set in System and General GL setup
    $service_item_code = get_company_pref('default_service_item');
    $stock_item = get_item($service_item_code);
    $service_item_description = $stock_item["description"];
    $service_item_unit = $stock_item["units"];
    $category_description = $stock_item["units"];
    
    
    $sql = "SELECT " . TB_PREF . "so_grn_batch.*, sogi.id as sogrnid, sogi.so_grn_batch_id, sogi.so_detail_item, sogi.qty_recd, 
        sogi.quantity_inv, '$service_item_code' as item_code, '$service_item_description' as description, concat(sogi.id,'-',sogi.item_code,'-',sogi.description) as line_comments, " . TB_PREF .
    "service_order_details.unit_service_price," . TB_PREF .
    "service_order_details.quantity_ordered," . TB_PREF .
    "service_order_details.comments, '$service_item_unit' as units, '$service_item_unit' as packages, '$category_description' as category_description, so.dimension_id
    FROM " . TB_PREF .
    "so_grn_batch, " . TB_PREF . "so_grn_items sogi, " . TB_PREF .
    "service_order_details, " . TB_PREF . "stock_master, " . TB_PREF .
    "stock_category sc, " . TB_PREF ."service_orders so";
    

$sql .= " WHERE sogi.so_grn_batch_id=" . TB_PREF ."so_grn_batch.id AND sogi.so_detail_item=" . TB_PREF ."service_order_details.so_detail_item";
$sql .= " AND " . TB_PREF . "stock_master.stock_id=sogi.item_code AND so.order_no =" . TB_PREF ."service_order_details.order_no AND sc.category_id =" . TB_PREF ."stock_master.category_id ";

if ($grn_item_id != 0) {
    $sql .= " AND sogi.id = " . $grn_item_id;
}

if ($begin != "")
$sql .= " AND " . TB_PREF . "so_grn_batch.delivery_date>='" . date2sql($begin) .
         "'";
if ($end != "")
$sql .= " AND " . TB_PREF . "so_grn_batch.delivery_date<='" . date2sql($end) .
         "'";
if ($grn_batch_id != 0)
$sql .= " AND " . TB_PREF . "so_grn_batch.id=" . db_escape($grn_batch_id) .
         " AND sogi.so_grn_batch_id=" .
         db_escape($grn_batch_id);

if ($is_invoiced_only)
$sql .= " AND sogi.quantity_inv > 0";

if ($outstanding_only)
$sql .= " AND sogi.qty_recd - sogi.quantity_inv > 0";

if ($supplier_id != "")
$sql .= " AND " . TB_PREF . "so_grn_batch.supplier_id =" .
         db_escape($supplier_id);

$sql .= " ORDER BY " . TB_PREF . "so_grn_batch.delivery_date, " . TB_PREF .
     "so_grn_batch.id, sogi.id";

// error_log(sprintf(_("YIS::so_grn_db.inc::get_so_grn_items_for_invoice()::SQL:: %s "), $sql));

return db_query($sql, "Could not retreive SO GRNS");
}

//29052017::Ticket#284-Create purchase invoice against service order receive
//05102017::Ticket#433: Show service tax details in Service Order
//03012018::Ticket#537: Service Invoice from Service Order Delivery not showing the correct quantity
function get_so_grn_item_for_invoice($grn_item_id=0, $grn_batch_id=0, $supplier_id="", $outstanding_only=false,
        $is_invoiced_only=false, $invoice_no=0, $begin="", $end="")
{
    //Get the default service item set in System and General GL setup
    $service_item_code = get_company_pref('default_service_item');
    $stock_item = get_item($service_item_code);
    $service_item_description = $stock_item["description"];
    $service_item_unit = $stock_item["units"];
    $category_description = $stock_item["units"];
    
    
    $sql = "SELECT " . TB_PREF . "so_grn_batch.*, sogi.id as sogrnid, sogi.so_grn_batch_id, sogi.so_detail_item, sogi.qty_recd,
    sogi.quantity_inv, sogi.unit_weight_received, sogi.unit_weight_invoiced, sogi.service_item_code as item_code, sogi.item_code as item_ordered, sogi.service_item_description as description, 
        concat(sogi.id,'-',sogi.item_code,'-',sogi.description) as line_comments, " . TB_PREF .
    "service_order_details.unit_service_price," . TB_PREF ."service_order_details.quantity_ordered," . TB_PREF ."service_order_details.unit_weight_ordered," . TB_PREF .
    "service_order_details.comments, sm.units as units, sm.packages as packages, sc.description as category_description, so.dimension_id
    FROM " . TB_PREF .
    "so_grn_batch, " . TB_PREF . "so_grn_items sogi, " . TB_PREF .
    "service_order_details, " . TB_PREF . "stock_master sm, " . TB_PREF .
    "stock_category sc, " . TB_PREF ."service_orders so";
    
    $sql .= " WHERE sogi.so_grn_batch_id=" . TB_PREF ."so_grn_batch.id AND sogi.so_detail_item=" . TB_PREF ."service_order_details.so_detail_item";
    $sql .= " AND sm.stock_id=sogi.service_item_code AND so.order_no =" . TB_PREF ."service_order_details.order_no AND sc.category_id = sm.category_id ";
    
//     $sql .= " WHERE sogi.so_grn_batch_id=" . TB_PREF ."so_grn_batch.id AND sogi.so_detail_item=" . TB_PREF ."service_order_details.so_detail_item";
//     $sql .= " AND " . TB_PREF . "stock_master.stock_id=sogi.item_code AND so.order_no =" . TB_PREF ."service_order_details.order_no AND sc.category_id =" . TB_PREF ."stock_master.category_id ";
    
    if ($grn_item_id != 0) {
        $sql .= " AND sogi.id = " . $grn_item_id;
    }

// error_log(
//     sprintf(_("YIS::so_grn_db.inc::get_so_grn_item_for_invoice()::SQL:: %s "), 
//             $sql));

$result = db_query($sql, "Could not retreive SO GRNS");

return db_fetch($result);
}


//29052017::Ticket#284-Create purchase invoice against service order receive
//08012018::Ticket#540-Service order invoice void not resetting the delivery to be invoicable again
function update_so_grn_items_invoice_qty($so_grn_items_id, $inv_qty, $inv_weight, $invoice_id='') {
    if ($invoice_id != '')
        $invoice_id .= ",";
    $sql = "UPDATE " . TB_PREF . "so_grn_items SET quantity_inv = quantity_inv + " .
            db_escape($inv_qty) . ", unit_weight_invoiced = unit_weight_invoiced + " .
            db_escape($inv_weight) . ",invoice_id =  CONCAT(invoice_id, " .
            db_escape($invoice_id) . ") WHERE id = " . db_escape($so_grn_items_id);
//     error_log(sprintf(_("@@@@@@@YIS::so_grn_db.inc::update_so_grn_items_invoice_qty()::SQL:: %s "), $sql));
    db_query($sql, "Could not update so grn item");
}
//09012018::Ticket#540-Service order invoice void not resetting the delivery to be invooicable again
function void_so_grn_items_invoice_qty($inv_qty, $unit_weight, $invoice_id, $line_comments) {
    $invoice_delimiter = ",";
    //Extract the so_grn_items.id from the line comments
    //If line comments = 13-5065-HANDSPUN JUTE, 13 will be the so_grn_items.id
    $arr = explode("-", $line_comments, 2);
    $so_grn_items_id = $arr[0];
    
    //First get the invoice_id text from the row associated with the passed so_grn_items_id
    $sql = "SELECT * FROM " . TB_PREF . "so_grn_items WHERE id = " . db_escape($so_grn_items_id);
//     error_log(sprintf(_("YIS::so_grn_db.inc::void_so_grn_items_invoice_qty()::SQL SELECT:: %s "), $sql));
    $result = db_query($sql, "Could not get so grn item");
    if (db_num_rows($result) > 0)
    {
        $invoice_id_string_new = '';
        $row = db_fetch($result);
        $invoice_id_string = $row['invoice_id'];
        $invoice_id_array = explode(",", $invoice_id_string);
        foreach ($invoice_id_array as $s)
        {
            if ($invoice_id != $s && $s != '')
                $invoice_id_string_new .= $s . ",";
        }
    }
    $sql = "UPDATE " . TB_PREF . "so_grn_items SET quantity_inv = quantity_inv - " .
            db_escape($inv_qty) . ", unit_weight_invoiced = unit_weight_invoiced - " .
            db_escape($unit_weight) . ", invoice_id =  " .
            db_escape($invoice_id_string_new) . " WHERE id = " . db_escape($so_grn_items_id);
//             error_log(sprintf(_("YIS::so_grn_db.inc::void_so_grn_items_invoice_qty()::SQL:: %s "), $sql));
            db_query($sql, "Could not update so grn item");
}

//----------------------------------------------------------------------------------------
//09012018::Ticket#540: Service order invoice void not resetting the delivery to be invooicable again
//Check if the inovice belongs to any service order receipts
function is_service_invoice($invoice_no)
{
    //Find all records where invoice_id contains the passed invoice_no
    $sql = "SELECT * FROM " . TB_PREF . "so_grn_items WHERE invoice_id LIKE '%" . $invoice_no . "%'";
//     error_log(sprintf(_("YIS::so_grn_db.inc::is_service_invoice()::SQL:: %s "), $sql));
    $result = db_query($sql, "Could not query so grn items for ids");
    if (db_num_rows($result) > 0)
    {
        while ($row = db_fetch($result))
        {
            $invoices = $row['invoice_id'];
            $invoice_numbers = explode(",", $invoices);
            foreach ($invoice_numbers as $invoice_number)
            {
                if ($invoice_number == $invoice_no)
                    return true;
            }
        }
    } else {
        return false;
    }
    return false;
}
//----------------------------------------------------------------------------------------

// get the details for a given grn item
// function get_so_grn_item_detail($grn_item_no)
// {
// 	$sql = "SELECT ".TB_PREF."so_grn_items.*, ".TB_PREF."service_order_details.unit_service_price,
//     	".TB_PREF."so_grn_items.qty_recd - ".TB_PREF."so_grn_items.quantity_inv AS QtyOstdg
// 		FROM ".TB_PREF."so_grn_items, ".TB_PREF."service_order_details, ".TB_PREF."stock_master
// 		WHERE ".TB_PREF."so_grn_items.so_detail_item=".TB_PREF."service_order_details.so_detail_item
//  			AND ".TB_PREF."stock_master.stock_id=".TB_PREF."so_grn_items.item_code
// 			AND ".TB_PREF."so_grn_items.id=".db_escape($grn_item_no);

// 	error_log(sprintf(_("YIS::so_grn_db.inc::get_so_grn_item_detail()::SQL:: %s "), $sql));
// 	$result = db_query($sql, "could not retreive so grn item details");
// 	return db_fetch($result);
// }

function get_so_grn_item_detail($grn_item_no)
{
    $sql = "SELECT ".TB_PREF."so_grn_items.*,  ".TB_PREF."service_order_details.unit_service_price,
    	".TB_PREF."so_grn_items.qty_recd - ".TB_PREF."so_grn_items.quantity_inv AS QtyOstdg,
    	        ".TB_PREF."so_grn_batch.loc_code AS location, ".TB_PREF."so_grn_batch.delivery_date AS date_, ".TB_PREF."service_orders.supplier_id AS supplier
		FROM ".TB_PREF."so_grn_items, ".TB_PREF."service_order_details, ".TB_PREF."stock_master, ".TB_PREF."so_grn_batch, ".TB_PREF."service_orders
		WHERE ".TB_PREF."so_grn_items.so_detail_item=".TB_PREF."service_order_details.so_detail_item
 			AND ".TB_PREF."stock_master.stock_id=".TB_PREF."so_grn_items.item_code AND ".TB_PREF."so_grn_batch.id=".TB_PREF."so_grn_items.so_grn_batch_id AND ".TB_PREF."service_orders.order_no=".TB_PREF."service_order_details.order_no
			AND ".TB_PREF."so_grn_items.id=".db_escape($grn_item_no);
    
//     error_log(sprintf(_("YIS::so_grn_db.inc::get_so_grn_item_detail()::SQL:: %s "), $sql));
    $result = db_query($sql, "could not retreive so grn item details");
    return db_fetch($result);
}


//29012018::Ticket#553: Ability to modify service order receipts
function get_so_grn_item($so_detail_item, $so_grn_batch_id)
{
    $sql = "SELECT ".TB_PREF."so_grn_items.*,  ".TB_PREF."service_order_details.unit_service_price,
    	".TB_PREF."so_grn_items.qty_recd - ".TB_PREF."so_grn_items.quantity_inv AS QtyOstdg,
    	        ".TB_PREF."so_grn_batch.loc_code AS location, ".TB_PREF."so_grn_batch.delivery_date AS date_, ".TB_PREF."service_orders.supplier_id AS supplier
		FROM ".TB_PREF."so_grn_items, ".TB_PREF."service_order_details, ".TB_PREF."stock_master, ".TB_PREF."so_grn_batch, ".TB_PREF."service_orders
		WHERE ".TB_PREF."so_grn_items.so_detail_item=".TB_PREF."service_order_details.so_detail_item
 			AND ".TB_PREF."stock_master.stock_id=".TB_PREF."so_grn_items.item_code AND ".TB_PREF."so_grn_batch.id=".TB_PREF."so_grn_items.so_grn_batch_id AND ".TB_PREF."service_orders.order_no=".TB_PREF."service_order_details.order_no
			AND ".TB_PREF."so_grn_items.so_grn_batch_id=".db_escape($so_grn_batch_id) . " AND ".TB_PREF."so_grn_items.so_detail_item=".db_escape($so_detail_item);
    
//     error_log(sprintf(_("YIS::so_grn_db.inc::get_so_grn_item()::SQL:: %s "), $sql));
    $result = db_query($sql, "could not retreive so grn item details");
    return db_fetch($result);
}

//----------------------------------------------------------------------------------------
//29072017::Ticket#361:: Capture item weight in Service Order Transactions
//05102017::Ticket#433: Show service tax details in Service Order
function read_so_grn_items_to_order($grn_batch, &$order)
{
	$result = get_so_grn_items($grn_batch);

  	if (db_num_rows($result) > 0)
  	{

	 	while ($myrow = db_fetch($result))
	 	{
	 		if ($myrow['qty_recd'] == 0 && $myrow['quantity_inv'] == 0)
				continue; // 2011-01-18 Joe Hunt. We will not have empty credited rows.
		 	if (is_null($myrow["units"]))
		 	{
				$units = "";
		 	}
		 	else
		 	{
				$units = $myrow["units"];
		 	}

			$order->add_to_order($order->lines_on_order, $myrow["item_code"],
				$myrow["qty_recd"],$myrow["description"], $myrow["line_comments"], $myrow["unit_service_price"],$units,
				sql2date($myrow["delivery_date"]), $myrow["quantity_inv"],
			        $myrow["qty_recd"], $myrow["unit_weight_received"], $myrow["unit_weight_received"], $myrow["unit_weight_invoiced"], 
			        $myrow["service_item_code"],$myrow["service_item_description"]);

			$order->line_items[$order->lines_on_order-1]->po_detail_rec = $myrow["po_detail_item"];
		} /* line po from purchase order details */
  	} //end of checks on returned data set
}

//----------------------------------------------------------------------------------------

// read a grn into an order class
//30012018::Ticket#553: Ability to modify service order receipts
//19042020::Feature #242 - Phase 3 - [B15]Return status should be marked separately in Jute Rugs landing other than in comment box.
function read_so_grn($grn_batch, &$order)
{
	$sql= "SELECT ".TB_PREF."so_grn_batch.*, ".TB_PREF."service_orders.ord_date	FROM ".TB_PREF."so_grn_batch, ".TB_PREF."service_orders WHERE id=".db_escape($grn_batch)
	. " AND ".TB_PREF."so_grn_batch.service_order_no = ".TB_PREF."service_orders.order_no";
// 	error_log(sprintf(_("YIS::so_grn_db.inc::read_so_grn()::SQL:: %s "), $sql));
	$result = db_query($sql, "The grn sent is not valid");

	$row = db_fetch($result);
	$po_number = $row["service_order_no"];

	$result = read_so_header($po_number, $order);

	if ($result)
	{

		$order->trans_type = ST_SUPPRECEIVE;
		$order->orig_order_date = sql2date($row["ord_date"]);
		$order->Location = $row["loc_code"];
		$order->reference = $row["reference"];
		//$order->less_charges = $row["less_charges"];
		
		$order->service_charge = $row["service_charge"];
		$order->passing_charge = $row["passing_charge"];
		
		$order->delivered_by = $row["delivered_by"];
		$order->delivery_notes = $row["delivery_notes"];
		$order->delivery_date = sql2date($row["delivery_date"]);
		
		$order->type = $row["type"];

		read_so_grn_items_to_order($grn_batch, $order);
	}
}

//----------------------------------------------------------------------------------------------------------
// get the GRNs (batch info not details) for a given po number
function get_so_grns($so_number)
{
    $sql = "SELECT * FROM ".TB_PREF."so_grn_batch WHERE service_order_no=".db_escape($so_number);
//     error_log(sprintf(_("YIS::so_grn_db.inc::get_so_grns()::SQL:: %s "), $sql));
    return db_query($sql, "The grns for the po $so_number could not be retreived");
}
//10012018::Ticket#505: Modify Quick view of Service Order
function get_so_grn_details($so_number)
{
    $sql = "SELECT sgb.*, sgi.item_code, sgi.description, sm.units, sgi.service_item_code, sgi.service_item_description, sgi.qty_recd, sgi.unit_weight_received 
FROM ".TB_PREF."so_grn_batch sgb, ".TB_PREF."so_grn_items sgi, ".TB_PREF."stock_master sm 
WHERE sgb.service_order_no=".db_escape($so_number) .
    " AND sgi.so_grn_batch_id = sgb.id AND sm.stock_id = sgi.item_code";
//     error_log(sprintf(_("YIS::so_grn_db.inc::get_so_grn_details()::SQL:: %s "), $sql));
    return db_query($sql, "The grns for the po $so_number could not be retreived");
}

//24042020::Feature #249 - Phase 3 - Service Order settlement report enhancements
function get_so_grn_details_rpt($service_orders)
{
    $sql = "SELECT sorder.order_no,sorder.reference,sorder.sales_order,sorder.dimension_id,
            receipt.id as receipt_no, receipt.advance,
            receipt.reference as receipt_ref, receipt.delivery_date, location.location_name, supplier.supp_name, supplier.supplier_id, supplier.gst_no,
            receipt.delivery_notes
        FROM " . TB_PREF . "so_grn_batch as receipt";
    $sql .= " LEFT JOIN " . TB_PREF . "service_orders sorder ON sorder.order_no = receipt.service_order_no";
    $sql .= " LEFT JOIN " . TB_PREF . "suppliers as supplier ON sorder.supplier_id = supplier.supplier_id";
    $sql .= " LEFT JOIN " . TB_PREF . "locations as location ON location.loc_code = receipt.loc_code";
    $sql .= " WHERE 1=1";

    $sql .= " AND receipt.service_order_no IN (" . $service_orders . ") ";
    $sql .= " ORDER BY supplier.supplier_id, sorder.order_no ASC";

    error_log(sprintf(_("YIS::so_grn_db.inc::get_so_grn_details_rpt()::SQL#***:: %s "), $sql));
    return db_query($sql, "Could not get payment details");
}
    

//----------------------------------------------------------------------------------------------------------

function exists_so_grn($grn_batch)
{
	$sql = "SELECT id FROM ".TB_PREF."so_grn_batch WHERE id=".db_escape($grn_batch);
	$result = db_query($sql, "Cannot retreive a grn");

    return (db_num_rows($result) > 0);
}

//----------------------------------------------------------------------------------------------------------
//Check if an advance has already been paid for this receipt
//02012019::Ticket#988:Voiding a service order receipt not voiding the receipt and not checking for advance paid on receipt
function exists_so_grn_on_invoices($grn_batch)
{
    $sql = "SELECT advance FROM ".TB_PREF."so_grn_batch as receipt WHERE receipt.id=".db_escape($grn_batch);
	$result = db_query($sql, "Cannot query GRNs");
	$row = db_fetch($result);
	if ($row['advance'] > 0) return true; else return false;
}

//----------------------------------------------------------------------------------------------------------
//27042018::Ticket#678: Voiding Service Order Receipt not actually voiding the transaction
//12082019::Bug#97: Voiding SO GRN not working fully
function void_so_grn($grn_batch)
{
	// if this grn is references on any invoices/credit notes, then it
	// can't be voided
    if (exists_so_grn_on_invoices($grn_batch))
		return false;

	begin_transaction();
	hook_db_prevoid(ST_SORECEIVE, $grn_batch);

	void_bank_trans(ST_SORECEIVE, $grn_batch, true);
	void_gl_trans(ST_SORECEIVE, $grn_batch, true);

	// clear the quantities of the grn items in the POs and invoices
	$result = get_so_grn_items($grn_batch);

    if (db_num_rows($result) > 0)
    {

    	while ($myrow = db_fetch($result))
        {

        	$sql = "UPDATE ".TB_PREF."service_order_details
                SET quantity_received = quantity_received - " . $myrow["qty_recd"] . "
                ,unit_weight_received = unit_weight_received - " . $myrow["unit_weight_received"] . "
                WHERE so_detail_item = " . $myrow["so_detail_item"];
//             error_log("@@@@@@@Voiding SO Details::SQL:: " . $sql);
        	db_query($sql, "a service order details record could not be voided.");
        }
    }

	// clear the quantities in the grn items
	$sql = "UPDATE ".TB_PREF."so_grn_items SET qty_recd=0, quantity_inv=0, unit_weight_received=0, unit_weight_invoiced=0
		WHERE so_grn_batch_id=".db_escape($grn_batch);
// 	error_log("@@@@@@@Voiding SO GRN Items::SQL:: " . $sql);
	db_query($sql, "A so grn detail item could not be voided.");

    // clear the stock move items
    void_stock_move(ST_SORECEIVE, $grn_batch);

	commit_transaction();

	return true;
}

//----------------------------------------------------------------------------------------------------------
//25042017-Ticket#254-Project checklist
//Get the quantitiy receieved for an item assocaited with a project
function get_so_available_quantity($dim_id, $stock_code) {
    $sql = "SELECT quantity_received FROM ".TB_PREF."service_order_details sod, ".TB_PREF."service_orders so
           WHERE so.order_no = sod.order_no AND so.dimension_id = ".db_escape($dim_id) . " AND sod.item_code = ".db_escape($stock_code);
     
//     error_log(sprintf(_("$$$$$$$$$$$$$$$YIS::so_grn_db.inc::get_so_available_quantity()::SQL:: %s "), $sql));
    $result = db_query($sql, "could not get availabile quantity from service order");
    return db_fetch($result);

}

//22092017::Ticket#420: New - Inquiry Service Order Receipts
//28122017::Ticket#512: On paying advance against SO Receipt update the same in SO Receipt
//10012018::Ticket#551: Service Order receipts - sort by receipt number in descending order
//06092018::Ticket#840: Do not show payment link if so grn is replacement
//19042020::Feature #242 - Phase 3 - [B15]Return status should be marked separately in Jute Rugs landing other than in comment box.
//Feature #244 - Phase 3 - Service Order Enhancements receipt enhancements
function get_sql_for_so_grn ()
{
    $sql = "SELECT sorder.order_no,sorder.reference,sorder.sales_order,sorder.dimension_id,receipt.id as receipt_no, receipt.advance, 
            receipt.reference as receipt_ref, receipt.delivery_date, location.location_name, supplier.supp_name, supplier.supplier_id,
            receipt.delivery_notes, receipt.type, receipt.approved, receipt.approved_by, receipt.approved_on
        FROM " . TB_PREF ."so_grn_batch as receipt";
    $sql .= " LEFT JOIN " . TB_PREF ."service_orders sorder ON sorder.order_no = receipt.service_order_no";
    $sql .= " LEFT JOIN " . TB_PREF ."suppliers as supplier ON sorder.supplier_id = supplier.supplier_id";
    $sql .= " LEFT JOIN " . TB_PREF ."locations as location ON location.loc_code = receipt.loc_code";
    if (isset($_POST['dimension']) && strlen($_POST['dimension']) > 0)
    {
        $sql .= " LEFT JOIN " . TB_PREF ."dimensions as dim ON dim.id = sorder.dimension_id AND dim.name LIKE ".db_escape('%' . $_POST['dimension']. '%');
    }
    $sql .= " WHERE 1=1";
    if (isset($_POST['dimension']) && strlen($_POST['dimension']) > 0)
    {
        $sql .= " AND dim.name LIKE ".db_escape('%' . $_POST['dimension']. '%');
    }
    
    if (isset($_POST['order_number']) && strlen($_POST['order_number']) > 0)
    {
        $sql .= " AND sorder.reference LIKE '%" . @$_POST['order_number'] . "%' ";
    }
    
//     if (isset($_POST['order_number']) && strlen($_POST['order_number']) > 0)
//     {
//         $sql .= " AND receipt.service_order_no ='" . @$_POST['order_number'] . "' ";
//     }
    if (isset($_POST['receipt_no']) && strlen($_POST['receipt_no']) > 0)
    {
        $sql .= " AND receipt.id =" . @$_POST['receipt_no'] . " ";
    }
    
    if (isset($_POST['project']) && $_POST['project'] != ALL_TEXT)
    {
        $sql .= " AND sorder.dimension_id = ".db_escape($_POST['project']);
    }
    
    if (isset($_POST['supplier_id']) && $_POST['supplier_id'] != ALL_TEXT)
    {
        $sql .= " AND sorder.supplier_id=" . @$_POST['supplier_id'] . " ";
    }
    
    if (strlen($_POST['order_number']) == 0) {
        $data_after = date2sql($_POST['OrdersAfterDate']);
        $date_before = date2sql($_POST['OrdersToDate']);
        
        $sql .= " AND receipt.delivery_date >= '$data_after'";
        $sql .= " AND receipt.delivery_date <= '$date_before'";
    }
    
    if (isset($_POST['StockLocation']) && $_POST['StockLocation'] != ALL_TEXT) {
        $sql .= " AND receipt.loc_code = " . db_escape($_POST['StockLocation']);
    }
    
    $sql .= " ORDER BY receipt.id DESC";
    
//     error_log(sprintf(_("YIS::so_grn_db.inc::get_sql_for_so_grn()::SQL#***:: %s "), $sql));
    return $sql;
}

//28122017::Ticket#512: On paying advance against SO Receipt update the same in SO Receipt
function update_advance($id, $receipt)
{
    $sql = "UPDATE " . TB_PREF ."so_grn_batch SET advance = ".db_escape($id) . " WHERE id = " . db_escape($receipt);
//     error_log(sprintf(_("YIS::so_grn_db.inc::update_advance()::SQL#:: %s "), $sql));
    db_query($sql, "A so grn advance payment could not be updated.");
}

//29122017::Ticket#518: On voiding a service order advance payment, update the service order receipt table to cancel the payment link
function void_service_order_advance_payment($type, $type_no)
{
    $sql = "UPDATE " . TB_PREF ."so_grn_batch SET advance = 0 WHERE advance = " . db_escape($type_no);
//     error_log(sprintf(_("YIS::so_grn_db.inc::void_service_order_advance_payment()::SQL#:: %s "), $sql));
    db_query($sql, "A so grn advance payment could not be voided.");
    
}
//25012018::Ticket#562: Save Return Reason & Print Service Order Returns
function get_sql_for_so_return ()
{
    $sql = "SELECT pr.*, pri.*, pr.id as prid, pri.id as priid, so.reference as so_ref FROM " . TB_PREF ."purchase_returns as pr, ". TB_PREF ."purchase_return_items as pri
    , ". TB_PREF ."service_orders as so
            WHERE pri.returns_id = pr.id AND so.order_no = pr.order_no
                AND pr.order_type = " . ST_SERVICEORDER;
    
    $data_after = date2sql($_POST['ReturnsAfterDate']);
    $date_before = date2sql($_POST['ReturnsToDate']);
    
    $sql .= " AND pr.return_date >= '$data_after'";
    $sql .= " AND pr.return_date <= '$date_before'";
    
    if (isset($_POST['order_number']) && strlen($_POST['order_number']) > 0)
    {
        $sql .= " AND pr.order_no =" . @$_POST['order_number'] . " ";
    }
    if (isset($_POST['return_no']) && strlen($_POST['return_no']) > 0)
    {
        $sql .= " AND pr.id =" . @$_POST['return_no'] . " ";
    }
    
    if (isset($_POST['supplier_id']) && $_POST['supplier_id'] != ALL_TEXT)
    {
        $sql .= " AND pr.supplier_id=" . @$_POST['supplier_id'] . " ";
    }
    
    $sql .= " ORDER BY pr.order_no DESC";
    
//     error_log(sprintf(_("YIS::so_grn_db.inc::get_sql_for_so_return()::SQL#***:: %s "), $sql));
    return $sql;
}

//06022018::Ticket#573: Service Order settlement report
function get_so_returns ($order_no)
{
    $sql = "SELECT pr.*, pri.*, pr.id as prid, pri.id as priid, so.reference as so_ref FROM " . TB_PREF ."purchase_returns as pr, ". TB_PREF ."purchase_return_items as pri
    , ". TB_PREF ."service_orders as so
            WHERE pri.returns_id = pr.id AND so.order_no = pr.order_no
                AND pr.order_type = " . ST_SERVICEORDER;
    
    $sql .= " AND pr.order_no =" . db_escape($order_no);
//     error_log(sprintf(_("YIS::so_grn_db.inc::get_so_returns()::SQL#***:: %s "), $sql));
    return db_query($sql, "Could not query return details");
}

function get_so_grn_items_summary_for_supplier($supplier_id, $start_date='', $end_date='')
{
    $sql = "SELECT item_code, description, SUM(qty_recd) AS qty, SUM(unit_weight_received) AS qty_weight 
        FROM ".TB_PREF."so_grn_batch, ".TB_PREF."so_grn_items 
        WHERE ".TB_PREF."so_grn_items.so_grn_batch_id=".TB_PREF."so_grn_batch.id 
        AND " . TB_PREF . "so_grn_batch.supplier_id =" . db_escape($supplier_id);
    
    if (strlen($start_date) > 0) {
        $s_date = date2sql($start_date);
        $sql .= " AND delivery_date >= " . db_escape($s_date);
    }
    if (strlen($end_date) > 0) {
        $e_date = date2sql($end_date);
        $sql .= " AND delivery_date <= " . db_escape($e_date);
    }
    
    $sql .= " GROUP BY item_code";
    
//     error_log(sprintf(_("!!!!!!@@@@@@########YIS::grn_db.inc::get_grn_items()::SQL:: %s "),$sql));
    
    return db_query($sql, "Could not retreive SO GRNS summary for supplier");
}
