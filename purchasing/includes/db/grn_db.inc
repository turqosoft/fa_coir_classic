<?php
/**********************************************************************
    Copyright (C) YIS.
    YIS::Modified::19042016::Added function get_grn_batch_info($grn)::19042016::2.3	Report: Inpass after GRN
    YIS::Modified::20042016::Ability to update package count in Outstanding PO maintenance-->Receive 
    YIS::Modified::30042016::add_grn_detail_item(..)::#2001	After receving purchase order items, received item quantity not getting updated and the PO still remains in the pending linst.
    YIS::Modified::05082016::#60 - Additional charges
    01032017::Removed Landed, rejected and added linecomments
    13042017::Ticket#252 - Enter round of amount, freight cost in Purchase transactions
    14042017::Ticket#255-Tie all transactions to Projects
    21042017::Ticket#263-Show person name in inbox approval screen
    27072017::Ticket#360: Capture item weight in Purchase transactions
    29092017::Ticket#432: Move Work Flow requests from Trigger to code
    06022018::Ticket#576: Show PO Reference Number in Supplier Invoices page
    28112018::Ticket#974: Purchase order return throwing SQL error
    12102019::Feature#57: Purchase Return & Rejection Return
***********************************************************************/
//------------------- update average material cost ------------------------------------------ Joe Hunt Mar-03-2008
function update_average_material_cost($supplier, $stock_id, $price, $qty, $date, $adj_only=false)
{
	//Handle if inventory will become negative
    //8-OCT-2011 : Skip negative inventory adjustment for case of adjust_only
    if (is_inventory_item($stock_id) && !$adj_only)
        handle_negative_inventory($stock_id, $qty, $price, $date);

	// probably this function should be optimized
	// passing transaction cart as argument. This would
	// save a couple of db calls like get_supplier()

	$supp = get_supplier($supplier);
	if ($supplier != null)
		$currency = $supp['curr_code'];
	else
		$currency = null;

	if ($supp['tax_included'])
		$price = get_tax_free_price_for_item($stock_id, $price, $supp['tax_group_id'],
			$supp['tax_included']);

	if ($currency != null)
	{
		$ex_rate = get_exchange_rate_to_home_currency($currency, $date);
		$price_in_home_currency = $price / $ex_rate;
	}
	else
		$price_in_home_currency = $price;

	$price_in_home_currency_ = $price_in_home_currency;

	$sql = "SELECT mb_flag, material_cost, labour_cost, overhead_cost FROM ".TB_PREF."stock_master WHERE stock_id=".db_escape($stock_id);
	$result = db_query($sql);
	$myrow = db_fetch($result);
	$material_cost = $myrow['material_cost'];

	//Price adjustment for manufactured item
	if (!$adj_only && $myrow['mb_flag'] == 'M')
	{
		$standard_cost = get_standard_cost($stock_id);
		//reduce overhead_cost and labour_cost from price as those will remain as is
		$price_in_home_currency = $price_in_home_currency - $myrow['labour_cost'] - $myrow['overhead_cost'];
	}

	if ($adj_only)
		$exclude = ST_CUSTDELIVERY;
	else
		$exclude = 0;
	$cost_adjust = false;
	$qoh = get_qoh_on_date($stock_id);

	if ($adj_only)
	{
		if ($qoh > 0)
			$material_cost = ($qoh * $material_cost + $qty * $price_in_home_currency) /	$qoh;
	}
	else
	{
		if ($qoh < 0)
		{
			if ($qoh + $qty >= 0)
				$cost_adjust = true;
			$qoh = 0;
		}
		if ($qoh + $qty > 0)
			$material_cost
= ($qoh * $material_cost + $qty * $price_in_home_currency) /	($qoh + $qty);
	}

	if ($cost_adjust) // new 2010-02-10 //Chaitanya : Material_cost replaced with price
		adjust_deliveries($stock_id, $price_in_home_currency_, $date);
	$sql = "UPDATE ".TB_PREF."stock_master SET material_cost=".db_escape($material_cost)."
		WHERE stock_id=".db_escape($stock_id);
	db_query($sql,"The cost details for the inventory item could not be updated");
	return $material_cost;
}

//-------------------------------------------------------------------------------------------------------------
//YIS::Modified::20042016::Ability to update package count in Outstanding PO maintenance-->Receive
//YIS::Modified::05082016::#60 - Additional charges
//YIS::Modified::08082016::#62 - Landed, passed, rejected
//01032017::Removed Landed, rejected and added linecomments
//13042017::Ticket#252 - Enter round of amount, freight cost in Purchase transactions
//17072017::Ticket#336: Ability to generate custom document reference number for suppliers
//27072017::Ticket#360: Capture item weight in Purchase transactions
//29092017::Ticket#432: Move Work Flow requests from Trigger to code
function add_grn(&$po)
{
	global $Refs;

	$date_ = $po->orig_order_date;

	begin_transaction();
	hook_db_prewrite($po, ST_SUPPRECEIVE);

	//$grn = add_grn_batch($po->order_no, $po->supplier_id, $po->reference, $po->Location, $date_);
	//YIS::Added::10052014
//	$grn = add_grn_batch($po->order_no, $po->supplier_id, $po->reference, $po->Location, $date_, $po->less_charges);
	//YIS::Added::11052014
// 	$grn = add_grn_batch($po->order_no, $po->supplier_id, $po->reference, $po->Location, $date_, 
// 	        $po->service_charge, $po->passing_charge, $po->delivered_by, $po->delivery_notes);
	$grn = add_grn_batch($po->order_no, $po->supplier_id, $po->reference, $po->Location, $date_,
	        $po->service_charge, $po->passing_charge, $po->freight_cost, $po->roundoff, $po->delivered_by, $po->delivery_notes);
	
	add_comments(ST_SUPPRECEIVE, $grn, $date_, $po->Comments, $po->Misc);

    $clearing_act = get_company_pref('grn_clearing_act');
	if ($clearing_act) {	// otherwise GRN clearing account is not used
	    $total = 0;
	}
	foreach ($po->line_items as $line_no => $order_line)
	{
		if ($order_line->receive_qty != 0 && $order_line->receive_qty != "" && isset($order_line->receive_qty))
		{
			$stock_gl_code = get_stock_gl_code($order_line->stock_id);

			/*Update sales_order_details for the new quantity received and the standard cost used for postings to GL and recorded in the stock movements for FIFO/LIFO stocks valuations*/
			//------------------- update average material cost and clearing account ----- Joe Hunt Mar-03-2008
			if (is_inventory_item($order_line->stock_id))
			{
				if ($clearing_act)
					$total += add_gl_trans_supplier(ST_SUPPRECEIVE, $grn, $date_, $stock_gl_code["inventory_account"],
						$stock_gl_code['dimension_id'], $stock_gl_code['dimension2_id'],
						$order_line->receive_qty * $order_line->taxfree_charge_price($po), $po->supplier_id, '', 0, $order_line->stock_id);
				update_average_material_cost($po->supplier_id, $order_line->stock_id, $order_line->price,
					$order_line->receive_qty, $date_);
			}
			//----------------------------------------------------------------------------------------------------------------
			if ($order_line->qty_received == 0)
			{
				/*This must be the first receipt of goods against this line */
			   	/*Need to get the standard cost as it is now so we can process GL jorunals later*/
			   	$order_line->standard_cost = get_standard_cost($order_line->stock_id);
			}
			// added 2008-12-08 Joe Hunt. Update the purchase data table
			add_or_update_purchase_data($po->supplier_id, $order_line->stock_id, $order_line->price,
				$order_line->item_description);

			/*Need to insert a grn item */ // also need to check for over-receive.(within allowance)
			if ($order_line->receive_qty + $order_line->qty_received > $order_line->quantity)
				$order_line->quantity = $order_line->receive_qty + $order_line->qty_received;
			$grn_item = add_grn_detail_item($grn, $order_line->po_detail_rec,
				$order_line->stock_id, $order_line->item_description,
				$order_line->standard_cost,	$order_line->receive_qty, $order_line->price, 
			        $order_line->quantity, 0, $order_line->receive_qty, $order_line->line_comments, $order_line->unit_weight_received);
			
			$po->line_items[$line_no]->grn_item_id = $grn_item;
			/* Update location stock records - NB  a po cannot be entered for a service/kit parts done automatically */
			add_stock_move(ST_SUPPRECEIVE, $order_line->stock_id, $grn, $po->Location, $date_, "",
				$order_line->receive_qty, $order_line->standard_cost,
            		$po->supplier_id, 1, $order_line->taxfree_charge_price($po));

		} /*quantity received is != 0 */
	} /*end of order_line loop */

	//13042017::Ticket#252 - Enter round of amount, freight cost in Purchase transactions
	//Not required to post this.
// 	if ($po->freight_cost > 0) {
// 	    $freight_act = get_company_pref('freight_act');
// 	    $total += add_gl_trans_supplier(ST_SUPPRECEIVE, $grn, $date_, $freight_act, 0, 0, $po->freight_cost, null);
// 	}
// 	if ($po->roundoff != 0) {
// 	    $roundoff_act = get_company_pref('roundoff_act');
// 	    $total += add_gl_trans_supplier(ST_SUPPRECEIVE, $grn, $date_, $roundoff_act, 0, 0, $po->roundoff, null);
// 	}
	
	
	if ($clearing_act && $total != 0.0) {
		$total += add_gl_trans_supplier(ST_SUPPRECEIVE, $grn, $date_, $clearing_act,
			0, 0, -$total, null);
	}
	
	//29092017::Ticket#432: Move Work Flow requests from Trigger to code
	if ($po->reference != 'auto')
	{
	    add_wf_request(ST_SUPPRECEIVE, $grn, $po->supplier_id, $po->dimension_id);
	}
	
	$Refs->save(ST_SUPPRECEIVE, $grn, $po->reference);
	
	//17072017::Ticket#336: Ability to generate custom document reference number for suppliers
	$Refs->save_supp(ST_SUPPRECEIVE, $grn, $po->reference, $po->supplier_id);
	

	//YIS MODIFICATION
	//add_audit_trail(ST_SUPPRECEIVE, $grn, $date_);
	add_audit_trail(ST_SUPPRECEIVE, $grn, $date_, '', ST_AUDIT_NEW);

	$po->trans_no = $grn;
	hook_db_postwrite($po, ST_SUPPRECEIVE);
	commit_transaction();

	return $grn;
}

//15032017::Return rejected items to supplier
//16092017::Ticket#411: Purchase delivery return - add weight
//28112018::Ticket#974: Purchase order return throwing SQL error
//12102019::Feature#57: Purchase Return & Rejection Return
function return_grn($grn_items_id, $qc_id = 0, $qty_rejected=0, $wht_rejected=0)
{
    //begin_transaction();
    //Get the GRN Item record and purchase order price
    $grn_item_details = get_grn_item_detail($grn_items_id);
    
    $wht_rejected = $wht_rejected == '' ? 0 : $wht_rejected;
    
    //Deduct the quantity delivered in 0_purch_order_details
    $sql = "UPDATE " . TB_PREF . "purch_order_details SET quantity_received = quantity_received - " . $qty_rejected . 
    ", unit_weight_received = unit_weight_received - " . $wht_rejected. " WHERE po_detail_item = " . $grn_item_details["po_detail_item"];
    db_query($sql, "Could not update purch_order_details.");
    //Update qty_rejected in 0_grn_items
    $sql = "UPDATE " . TB_PREF . "grn_items SET qty_recd = qty_recd - " . $qty_rejected . ", qty_rejected = qty_rejected + " . $qty_rejected . 
    ", unit_weight_received = unit_weight_received - " . $wht_rejected. ", unit_weight_rejected = unit_weight_rejected + " . $wht_rejected. 
    " WHERE id = " . $grn_items_id;
    
    db_query($sql, "Could not update grn_items.");
    //Update stock move by reducing the quantity moved
    add_stock_move(ST_SUPPRECEIVE, $grn_item_details["item_code"], $grn_item_details["grn_batch_id"], $grn_item_details["location"], sql2date($grn_item_details[date_]), "",
            -1 * $qty_rejected, $grn_item_details["std_cost_unit"],
            $grn_item_details["supplier"], 1, $grn_item_details["unit_price"], 0, '', -1 * $wht_rejected);
    
    $clearing_act = get_company_pref('grn_clearing_act');
    if ($clearing_act) {	// otherwise GRN clearing account is not used
        $total = 0;
    }
    $stock_gl_code = get_stock_gl_code($grn_item_details["item_code"]);
    
    if ($clearing_act) {
        $total += add_gl_trans_supplier(ST_SUPPRECEIVE, $grn_item_details["grn_batch_id"], sql2date($grn_item_details[date_]), $clearing_act,
                0, 0, $qty_rejected * $grn_item_details["unit_price"], null);
    }
    
    if (is_inventory_item($grn_item_details["item_code"]))
    {
        if ($clearing_act && $total != 0.0)
            $total += add_gl_trans_supplier(ST_SUPPRECEIVE, $grn_item_details["grn_batch_id"], sql2date($grn_item_details[date_]), $stock_gl_code["inventory_account"],
                    $stock_gl_code['dimension_id'], $stock_gl_code['dimension2_id'],
                    -$total, $grn_item_details["supplier"], '', 0, $grn_item_details["item_code"]);
    }
    
    //12102019::Feature#57: Purchase Return & Rejection Return
    //Save into returns/replace table
    $sql = "INSERT INTO ". TB_PREF . "grn_qc_items (type, grn_qc_id, po_detail_item, grn_items_id, item_code, description, qty_rejected, unit_weight_rejected) VALUES ("
        . ST_PURCHASERETURNS . "," . $qc_id. "," . $grn_item_details["po_detail_item"] . "," . db_escape($grn_items_id) . "," . $grn_item_details["item_code"] . "," . db_escape($grn_item_details['description']) . "," . $qty_rejected .
        "," . $wht_rejected . ")";	
    error_log(" QC Details insert :: " . $sql);
    db_query($sql, "Could not add qc item details.");
    //commit_transaction();
}

//12102019::Feature#57: Purchase Return & Rejection Return - NEW
function replace_grn($src_id, $grn_items_id, $qc_id = 0, $qty_replaced=0, $wht_replaced=0)
{
    //begin_transaction();
    //Get the GRN Item record and purchase order price
    $grn_item_details = get_grn_item_detail($grn_items_id);
    
    $wht_replaced = $wht_replaced == '' ? 0 : $wht_replaced;
    
    //Add the quantity delivered in 0_purch_order_details
    $sql = "UPDATE " . TB_PREF . "purch_order_details SET quantity_received = quantity_received + " . $qty_replaced .
    ", unit_weight_received = unit_weight_received + " . $wht_replaced. " WHERE po_detail_item = " . $grn_item_details["po_detail_item"];
    error_log("grn_db.inc::replace_grn()::SQL 1 : " . $sql);
    db_query($sql, "Could not update purch_order_details.");
    
    
    //Update qty_rejected in 0_grn_items
    $sql = "UPDATE " . TB_PREF . "grn_items SET qty_recd = qty_recd + " . $qty_replaced . 
    ", unit_weight_received = unit_weight_received + " . $wht_replaced .
    " WHERE id = " . $grn_items_id;
    error_log("grn_db.inc::replace_grn()::SQL 2 : " . $sql);
    db_query($sql, "Could not update grn_items.");
    
    error_log("grn_db.inc::replace_grn()::Calling add_stock_move() : ");
    //Update stock move by increasing the quantity replaced
    add_stock_move(ST_SUPPRECEIVE, $grn_item_details["item_code"], $grn_item_details["grn_batch_id"], $grn_item_details["location"], sql2date($grn_item_details[date_]), "",
        $qty_replaced, $grn_item_details["std_cost_unit"],
        $grn_item_details["supplier"], 1, $grn_item_details["unit_price"], 0, '', $wht_replaced);
    
    error_log("grn_db.inc::replace_grn()::Calling add_stock_move() : Completed");
    $clearing_act = get_company_pref('grn_clearing_act');
    if ($clearing_act) {	// otherwise GRN clearing account is not used
        $total = 0;
    }
    $stock_gl_code = get_stock_gl_code($grn_item_details["item_code"]);
    error_log("grn_db.inc::replace_grn():: stock_gl_code : " . $stock_gl_code);
    
    if ($clearing_act) {
        $total += add_gl_trans_supplier(ST_SUPPRECEIVE, $grn_item_details["grn_batch_id"], sql2date($grn_item_details[date_]), $clearing_act,
            0, 0, $qty_replaced * $grn_item_details["unit_price"], null);
    }
    
    if (is_inventory_item($grn_item_details["item_code"]))
    {
        if ($clearing_act && $total != 0.0)
            $total += add_gl_trans_supplier(ST_SUPPRECEIVE, $grn_item_details["grn_batch_id"], sql2date($grn_item_details[date_]), $stock_gl_code["inventory_account"],
                $stock_gl_code['dimension_id'], $stock_gl_code['dimension2_id'],
                -$total, $grn_item_details["supplier"], '', 0, $grn_item_details["item_code"]);
    }
    
    //12102019::Feature#57: Purchase Return & Rejection Return
    //Save into returns/replace table
    $sql = "INSERT INTO ". TB_PREF . "grn_qc_items (type, grn_qc_id, po_detail_item, grn_items_id, item_code, description, qty_replaced, unit_weight_replaced) VALUES ("
        . ST_PURCHASEREPLACE . "," . $qc_id. "," . $grn_item_details["po_detail_item"] . "," . db_escape($grn_items_id) . "," . $grn_item_details["item_code"] . "," . db_escape($grn_item_details['description']) . "," . $qty_replaced .
        "," . $wht_replaced . ")";
    error_log(" QC Details insert :: " . $sql);
    db_query($sql, "Could not add qc item details for replace.");
    
    //Now update the source return with the replaced quantity
    $sql = "UPDATE ". TB_PREF . "grn_qc_items SET qty_replaced = " . $qty_replaced . ", unit_weight_replaced = " . $wht_replaced . 
    " WHERE id = " . db_escape($src_id);
    error_log(" QC Details Update parent :: " . $sql);
    db_query($sql, "Could not update qc item details parent for replace.");
    
    //commit_transaction();
}
//----------------------------------------------------------------------------------------
//10052014::Added less_charges
//11052014::Added delivered_by, delivery_notes
//05082016::#60 - additional charges : Removed less_charges and added service charge, passing charge
//05102016::Req#84 - Save userid and datetime for save and update
//13042017::Ticket#252 - Enter round of amount, freight cost in Purchase transactions
function add_grn_batch($po_number, $supplier_id, $reference, $location, $date_, $service_charge, $passing_charge, $freight_cost=0, $roundoff=0, $delivered_by=0, $delivery_notes='')
{
	$date = date2sql($date_);
    $sql = "INSERT INTO " . TB_PREF . "grn_batch (purch_order_no, delivery_date, supplier_id, reference, loc_code, service_charge, 
			        passing_charge, freight_cost, roundoff, delivered_by, delivery_notes, created_by, created_at)
			VALUES (" .
     db_escape($po_number) . ", " . db_escape($date) . ", " .
     db_escape($supplier_id) . ", " . db_escape($reference) . ", " .
     db_escape($location) . ", " . db_escape($service_charge) . ", " .
     db_escape($passing_charge) . ", " . db_escape($freight_cost) . ", " . db_escape($roundoff) . ", " . db_escape($delivered_by) . ", " .
     db_escape($delivery_notes) . "," . $_SESSION["wa_current_user"]->user . "," .
     "now())";
			
    error_log(sprintf(_("YIS::grn_db.inc::add_grn_batch()::SQL:: %s "), $sql));
			
	db_query($sql, "A grn batch record could not be inserted.");

	return db_insert_id();
}

//----------------------------------------------------------------------------------------
//YIS::Added::17052014::Added for saving less_charges into 0_suppliers
//YIS::05082016::Not being used for cocoir
function update_charges($supplier_id, $less_charges)
{
	$sql = "UPDATE ".TB_PREF."suppliers SET less_charges = less_charges + $less_charges" .
			" WHERE supplier_id =  ".db_escape($supplier_id);

	db_query($sql, "A supplier record could not be updated.");

	return db_insert_id();
}
//----------------------------------------------------------------------------------------
//YIS::Added::17052014::Added for reducing less_charges from 0_suppliers
//YIS::05082016::Not being used for cocoir
function less_charges($supplier_id, $less_charges)
{
	$sql = "UPDATE ".TB_PREF."suppliers SET less_charges = less_charges - $less_charges" .
			" WHERE supplier_id =  ".db_escape($supplier_id);

	db_query($sql, "A supplier record could not be updated.");

	return db_insert_id();
}
//----------------------------------------------------------------------------------------
//YIS::Added::17052014::Added for retrieving less_charges from 0_suppliers
//YIS::05082016::Not being used for cocoir
function get_charges($supplier_id)
{
	$sql = "SELECT less_charges FROM ".TB_PREF."suppliers WHERE supplier_id=".db_escape($supplier_id);
	$result = db_query($sql, "Could not retreive charges");
	$row = db_fetch_row($result);
	return $row[0];
}

//-------------------------------------------------------------------------------------------------------------
//YIS::Modified::20042016::Ability to update package count in Outstanding PO maintenance-->Receive 
//YIS::Modified::30042016::2001	After receving purchase order items, received item quantity not getting updated and the PO still remains in the pending linst.
//YIS::Modified::08082016::#62 - landed, passed, rejected
//01032017::Removed landed, rejected, added line_comments
//27072017::Ticket#360: Capture item weight in Purchase transactions
function add_grn_detail_item($grn_batch_id, $po_detail_item, $item_code, $description, $standard_unit_cost,
        $quantity_received, $price, $quantity, $package_qty_received=0, $passed=0, $line_comments='', $unit_weight_received=0)
{
	$sql = "UPDATE ".TB_PREF."purch_order_details
        SET quantity_received = quantity_received + ".db_escape($quantity_received).",
        package_qty_received = package_qty_received + ".db_escape($package_qty_received).",
        unit_weight_received = unit_weight_received + ".db_escape($unit_weight_received).",
        std_cost_unit=".db_escape($standard_unit_cost).",
        quantity_ordered=".db_escape($quantity).",
        act_price=".db_escape($price)."
        WHERE po_detail_item = ".db_escape($po_detail_item);
	error_log(sprintf(_("YIS::grn_db.inc::add_grn_detail_item()::SQL:: %s "), $sql));
	
	db_query($sql, "a purchase order details record could not be updated. This receipt of goods has not been processed ");

	$sql = "INSERT INTO ".TB_PREF."grn_items (grn_batch_id, po_detail_item, item_code, description, line_comments, qty_recd, package_qty_received, qty_passed, unit_weight_received)
		VALUES (".db_escape($grn_batch_id).", "
		.db_escape($po_detail_item).", ".db_escape($item_code).", ".db_escape($description).", ".db_escape($line_comments)
		.", ".db_escape($quantity_received) .", ".db_escape($package_qty_received) .", ".db_escape($passed) .", ".db_escape($unit_weight_received) .")";
	
    error_log(sprintf(_("YIS::grn_db.inc::add_grn_detail_item()::SQL:: %s "), $sql));

	db_query($sql, "A GRN detail item could not be inserted.");

	return db_insert_id();
}

//----------------------------------------------------------------------------------------
function get_grn_batch_from_item($item)
{
	$sql = "SELECT grn_batch_id FROM ".TB_PREF."grn_items WHERE id=".db_escape($item);
	$result = db_query($sql, "Could not retreive GRN batch id");
	$row = db_fetch_row($result);
	return $row[0];
}

function get_grn_batch($grn)
{
	$sql = "SELECT * FROM ".TB_PREF."grn_batch WHERE id=".db_escape($grn);
	$result = db_query($sql, "Could not retreive GRN batch id");
	return db_fetch($result);
}

//YIS::Added::19042016::2.3	Report: Inpass after GRN
function get_grn_batch_info($grn)
{
	$sql = "SELECT ".TB_PREF."grn_batch.*, ".TB_PREF."suppliers.*, ".TB_PREF."locations.*, del.supp_name as del_name, del.address as del_address FROM ".TB_PREF."grn_batch, ".TB_PREF."suppliers, ".TB_PREF."suppliers del,
			".TB_PREF."locations WHERE ".TB_PREF."grn_batch.id=".db_escape($grn) . " AND ".TB_PREF."suppliers.supplier_id = ".TB_PREF."grn_batch.supplier_id AND ".TB_PREF."locations.loc_code = ".TB_PREF."grn_batch.loc_code AND del.supplier_id = ".TB_PREF."grn_batch.delivered_by";
	//error_log(sprintf(_("YIS::grn_db.inc::get_grn_batch_info()::SQL:: %s "), $sql));
	$result = db_query($sql, "Could not retreive GRN batch info");
	return db_fetch($result);
}

//12102019::Feature#57: Purchase Return & Rejection Return
function get_grn_return_info($grn_return_no)
{
    $sql = "SELECT ".TB_PREF."grn_qc.*, ".TB_PREF."suppliers.*, ".TB_PREF."grn_qc.purch_order_no as po_ref,"
        .TB_PREF."locations.* 
        FROM ".TB_PREF."grn_qc, ".TB_PREF."suppliers,
			".TB_PREF."locations WHERE ".TB_PREF."grn_qc.id=".db_escape($grn_return_no) . " 
        AND ".TB_PREF."suppliers.supplier_id = ".TB_PREF."grn_qc.supplier_id 
        AND ".TB_PREF."locations.loc_code = ".TB_PREF."grn_qc.loc_code";
    error_log(sprintf(_("YIS::grn_db.inc::get_grn_return_info()::SQL:: %s "), $sql));
    $result = db_query($sql, "Could not retreive GRN return info");
    return db_fetch($result);
}


function set_grn_item_credited(&$entered_grn, $supplier, $transno, $date)
{
	$mcost = update_average_material_cost($supplier, $entered_grn->item_code,
		$entered_grn->chg_price, $entered_grn->this_quantity_inv, $date);

 	$sql = "SELECT ".TB_PREF."grn_batch.*, ".TB_PREF."grn_items.*
    	FROM ".TB_PREF."grn_batch, ".TB_PREF."grn_items
    	WHERE ".TB_PREF."grn_items.grn_batch_id=".TB_PREF."grn_batch.id
		AND ".TB_PREF."grn_items.id=".db_escape($entered_grn->id)."
    	AND ".TB_PREF."grn_items.item_code=".db_escape($entered_grn->item_code);
	$result = db_query($sql, "Could not retreive GRNS");
	$myrow = db_fetch($result);

	$sql = "UPDATE ".TB_PREF."purch_order_details
        SET quantity_received = quantity_received + "
        	.db_escape($entered_grn->this_quantity_inv).",
        quantity_ordered = quantity_ordered + "
        .db_escape($entered_grn->this_quantity_inv).",
        qty_invoiced = qty_invoiced + ".db_escape($entered_grn->this_quantity_inv).",
        std_cost_unit=".db_escape($mcost).",
        act_price=".db_escape($entered_grn->chg_price)."
        WHERE po_detail_item = ".$myrow["po_detail_item"];
	db_query($sql, "a purchase order details record could not be updated. This receipt of goods has not been processed ");

	//$sql = "UPDATE ".TB_PREF."grn_items SET qty_recd=0, quantity_inv=0 WHERE id=$entered_grn->id";
	$sql = "UPDATE ".TB_PREF."grn_items SET qty_recd=qty_recd+".db_escape($entered_grn->this_quantity_inv)
	.",quantity_inv=quantity_inv+".db_escape($entered_grn->this_quantity_inv)
	." WHERE id=".db_escape($entered_grn->id);
	db_query($sql);

    add_stock_move(ST_SUPPCREDIT, $entered_grn->item_code, $transno, $myrow['loc_code'], $date, "",
       	$entered_grn->this_quantity_inv, $mcost, $supplier, 1, $entered_grn->chg_price);
}

//15032017::Added additional fields from stock_master table for display
//14042017::Ticket#255-Tie all transactions to Projects
//15082017::Ticket#354 - Auto calculation of raw materials to meet a sales order - removed dimension_unit
//06022018::Ticket#576: Show PO Reference Number in Supplier Invoices page
function get_grn_items($grn_batch_id=0, $supplier_id="", $outstanding_only=false,
	$is_invoiced_only=false, $invoice_no=0, $begin="", $end="")
{
    $sql = "SELECT ".TB_PREF."grn_batch.*, ".TB_PREF."grn_items.*, ".TB_PREF."grn_batch.id as grnid,"
    	.TB_PREF."purch_order_details.unit_price,"
    	.TB_PREF."purch_order_details.act_price,"
    	.TB_PREF."purch_order_details.quantity_ordered,"
    	.TB_PREF."purch_order_details.package_qty,"
		.TB_PREF."purch_order_details.std_cost_unit, "
		                .TB_PREF."stock_master.dimension_units, "
		                        .TB_PREF."stock_master.item_size, "
		                        .TB_PREF."stock_master.item_color,
		        units, packages, sc.description as category_description, po.dimension_id, po.reference as po_reference 
    	FROM ".TB_PREF."grn_batch, ".TB_PREF."grn_items, "
    	.TB_PREF."purch_order_details, ".TB_PREF."stock_master, ".TB_PREF."stock_category sc, ".TB_PREF."purch_orders po";
    if ($invoice_no != 0)
    	$sql .= ", ".TB_PREF."supp_invoice_items";
    $sql .= " WHERE ".TB_PREF."grn_items.grn_batch_id=".TB_PREF."grn_batch.id
		AND ".TB_PREF."grn_items.po_detail_item=".TB_PREF."purch_order_details.po_detail_item";
	if ($invoice_no != 0)
		$sql .= " AND ".TB_PREF."supp_invoice_items.supp_trans_type=".ST_SUPPINVOICE." AND
			".TB_PREF."supp_invoice_items.supp_trans_no=$invoice_no AND
			".TB_PREF."grn_items.id=".TB_PREF."supp_invoice_items.grn_item_id";
	$sql .= " AND ".TB_PREF."stock_master.stock_id=".TB_PREF."grn_items.item_code AND sc.category_id =".TB_PREF."stock_master.category_id 
	        AND po.order_no =".TB_PREF."purch_order_details.order_no ";

	if ($begin != "")
		$sql .= " AND ".TB_PREF."grn_batch.delivery_date>='".date2sql($begin)."'";
	if ($end != "")
		$sql .= " AND ".TB_PREF."grn_batch.delivery_date<='".date2sql($end)."'";
	if ($grn_batch_id != 0)
		$sql .= " AND ".TB_PREF."grn_batch.id=".db_escape($grn_batch_id)
			." AND ".TB_PREF."grn_items.grn_batch_id=".db_escape($grn_batch_id);

	if ($is_invoiced_only)
		$sql .= " AND ".TB_PREF."grn_items.quantity_inv > 0";

	if ($outstanding_only)
    	$sql .= " AND ".TB_PREF."grn_items.qty_recd - ".TB_PREF."grn_items.quantity_inv > 0";

	if ($supplier_id != "")
		$sql .= " AND ".TB_PREF."grn_batch.supplier_id =".db_escape($supplier_id);

	$sql .= " ORDER BY ".TB_PREF."grn_batch.delivery_date, ".TB_PREF."grn_batch.id, ".TB_PREF."grn_items.id";
	
	//error_log(sprintf(_("YIS::grn_db.inc::get_grn_items()::SQL:: %s "), $sql));

	return db_query($sql, "Could not retreive GRNS");
}

//----------------------------------------------------------------------------------------

// get the details for a given grn item
//YIS::02052015::Added purch_order_details.package_qty AS pkgqty
//12102019::Feature#57: Purchase Return & Rejection Return
function get_grn_item_detail($grn_item_no)
{
	$sql = "SELECT ".TB_PREF."grn_items.*, ".TB_PREF."purch_order_details.unit_price,
    	".TB_PREF."grn_items.qty_recd - ".TB_PREF."grn_items.quantity_inv AS QtyOstdg,
    	".TB_PREF."purch_order_details.std_cost_unit, ".TB_PREF."purch_order_details.package_qty AS pkgqty, 
    	        ".TB_PREF."grn_batch.loc_code AS location, ".TB_PREF."grn_batch.delivery_date AS date_, ".TB_PREF."purch_orders.supplier_id AS supplier,
            ".TB_PREF."grn_batch.purch_order_no AS po_number, ".TB_PREF."grn_batch.supplier_id, ".TB_PREF."grn_batch.loc_code
		FROM ".TB_PREF."grn_items, ".TB_PREF."purch_order_details, ".TB_PREF."stock_master, ".TB_PREF."grn_batch, ".TB_PREF."purch_orders
		WHERE ".TB_PREF."grn_items.po_detail_item=".TB_PREF."purch_order_details.po_detail_item
 			AND ".TB_PREF."stock_master.stock_id=".TB_PREF."grn_items.item_code AND ".TB_PREF."grn_batch.id=".TB_PREF."grn_items.grn_batch_id AND ".TB_PREF."purch_orders.order_no=".TB_PREF."purch_order_details.order_no 
			AND ".TB_PREF."grn_items.id=".db_escape($grn_item_no);
	
	error_log(sprintf(_("YIS::grn_db.inc::get_grn_item_detail()::SQL:: %s "), $sql));
	$result = db_query($sql, "could not retreive grn item details");
	return db_fetch($result);
}

//12102019::Feature#57: Purchase Return & Rejection Return
function get_grn_return_item_detail($grn_return_no)
{
    $sql = "SELECT ".TB_PREF."grn_qc_items.*, ".TB_PREF."grn_qc_items.qty_rejected - ".TB_PREF."grn_qc_items.qty_replaced AS QtyOstdg
    FROM ".TB_PREF."grn_qc, ".TB_PREF."grn_qc_items, ".TB_PREF."stock_master sm
    WHERE 1=1
    AND ".TB_PREF."grn_qc_items.grn_qc_id=".TB_PREF."grn_qc.id
    AND sm.stock_id=".TB_PREF."grn_qc_items.item_code 
    AND ".TB_PREF."grn_qc.id=".db_escape($grn_return_no);
    
    error_log(sprintf(_("YIS::grn_db.inc::get_grn_return_item_detail()::SQL:: %s "), $sql));
    $result = db_query($sql, "could not retreive grn return item details");
    return $result;
}

//----------------------------------------------------------------------------------------
//YIS::Modified::20042016::Ability to update package count in Outstanding PO maintenance-->Receive
//01032017::Add line comments
//27072017::Ticket#360: Capture item weight in Purchase transactions
function read_grn_items_to_order($grn_batch, &$order)
{
	$result = get_grn_items($grn_batch);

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
				$myrow["qty_recd"],$myrow["description"], $myrow["unit_price"],$units,
				sql2date($myrow["delivery_date"]), $myrow["quantity_inv"],
				$myrow["qty_recd"], $myrow["package_qty_received"], $myrow["package_qty_invoiced"], $myrow["package_qty_received"]
			        , $myrow["qty_passed"], 0, $myrow["line_comments"], $myrow["unit_weight"], $myrow["unit_weight_received"], $myrow["unit_weight_invoiced"]);

			$order->line_items[$order->lines_on_order-1]->po_detail_rec = $myrow["po_detail_item"];
		} /* line po from purchase order details */
  	} //end of checks on returned data set
}

//----------------------------------------------------------------------------------------

// read a grn into an order class
//YIS::Modified::05082016::#60 - Additional charges
//01032017::Moved servicecharge,passingcharge,deliveredby,deliverynotes up
//13042017::Ticket#252 - Enter round of amount, freight cost in Purchase transactions
function read_grn($grn_batch, &$order)
{
	$sql= "SELECT *	FROM ".TB_PREF."grn_batch WHERE id=".db_escape($grn_batch);

	$result = db_query($sql, "The grn sent is not valid");

	$row = db_fetch($result);
	$po_number = $row["purch_order_no"];
	//$order->less_charges = $row["less_charges"];
	$order->service_charge = $row["service_charge"];
	$order->passing_charge = $row["passing_charge"];
	$order->freight_cost = $row["freight_cost"];
	$order->roundoff = $row["roundoff"];
	
	$order->delivered_by = $row["delivered_by"];
	$order->delivery_notes = $row["delivery_notes"];
	

	$result = read_po_header($po_number, $order);

	if ($result)
	{

		$order->trans_type = ST_SUPPRECEIVE;
		$order->orig_order_date = sql2date($row["delivery_date"]);
		$order->Location = $row["loc_code"];
		$order->reference = $row["reference"];
		read_grn_items_to_order($grn_batch, $order);
	}
}

//----------------------------------------------------------------------------------------------------------

// get the GRNs (batch info not details) for a given po number

function get_po_grns($po_number)
{
    $sql = "SELECT * FROM ".TB_PREF."grn_batch WHERE purch_order_no=".db_escape($po_number);

	return db_query($sql, "The grns for the po $po_number could not be retreived");
}

//----------------------------------------------------------------------------------------------------------

function exists_grn($grn_batch)
{
	$sql = "SELECT id FROM ".TB_PREF."grn_batch WHERE id=".db_escape($grn_batch);
	$result = db_query($sql, "Cannot retreive a grn");

    return (db_num_rows($result) > 0);
}

//----------------------------------------------------------------------------------------------------------

function exists_grn_on_invoices($grn_batch)
{
	$sql = "SELECT ".TB_PREF."supp_invoice_items.id FROM ".TB_PREF."supp_invoice_items,".TB_PREF."grn_items
		WHERE ".TB_PREF."supp_invoice_items.grn_item_id=".TB_PREF."grn_items.id
		AND quantity != 0
		AND grn_batch_id=".db_escape($grn_batch);
	$result = db_query($sql, "Cannot query GRNs");

    return (db_num_rows($result) > 0);
}

//----------------------------------------------------------------------------------------------------------

function void_grn($grn_batch)
{
	// if this grn is references on any invoices/credit notes, then it
	// can't be voided
	if (exists_grn_on_invoices($grn_batch))
		return false;

	begin_transaction();
	hook_db_prevoid(ST_SUPPRECEIVE, $grn_batch);

	void_bank_trans(ST_SUPPRECEIVE, $grn_batch, true);
	void_gl_trans(ST_SUPPRECEIVE, $grn_batch, true);

	// clear the quantities of the grn items in the POs and invoices
	$result = get_grn_items($grn_batch);

    if (db_num_rows($result) > 0)
    {

    	while ($myrow = db_fetch($result))
        {

        	$sql = "UPDATE ".TB_PREF."purch_order_details
                SET quantity_received = quantity_received - " . $myrow["qty_recd"] . "
                WHERE po_detail_item = " . $myrow["po_detail_item"];

        	db_query($sql, "a purchase order details record could not be voided.");
        }
    }

	// clear the quantities in the grn items
	$sql = "UPDATE ".TB_PREF."grn_items SET qty_recd=0, quantity_inv=0
		WHERE grn_batch_id=".db_escape($grn_batch);

	db_query($sql, "A grn detail item could not be voided.");

    // clear the stock move items
    void_stock_move(ST_SUPPRECEIVE, $grn_batch);

	commit_transaction();

	return true;
}

//21042017::Ticket#263-Show person name in inbox approval screen
function get_supplier_details_from_grn($type_no)
{
    $sql = "SELECT ".TB_PREF."suppliers.supp_name
		FROM ".TB_PREF."suppliers,".TB_PREF."grn_batch
		WHERE ".TB_PREF."grn_batch.id=".db_escape($type_no)."
		AND ".TB_PREF."suppliers.supplier_id = ".TB_PREF."grn_batch.supplier_id";
    error_log(sprintf(_("YIS::sales_order_db.inc::get_supplier_details_from_grn()::SQL:: %s "), $sql));
    $result = db_query($sql, "could not get supplier details from GRN");
    return db_fetch($result);
}

//15102019::Feature#57: Purchase Return & Rejection Return
function get_supplier_details_from_retunnreplace($type_no)
{
    $sql = "SELECT ".TB_PREF."suppliers.supp_name
		FROM ".TB_PREF."suppliers,".TB_PREF."grn_qc
		WHERE ".TB_PREF."grn_qc.id=".db_escape($type_no)."
		AND ".TB_PREF."suppliers.supplier_id = ".TB_PREF."grn_qc.supplier_id";
    error_log(sprintf(_("YIS::grn_db.inc::get_supplier_details_from_retunnreplace()::SQL:: %s "), $sql));
    $result = db_query($sql, "could not get supplier details from GRN Return & Replace");
    return db_fetch($result);
}

//----------------------------------------------------------------------------------------------------------

?>