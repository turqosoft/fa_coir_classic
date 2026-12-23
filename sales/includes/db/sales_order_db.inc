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
//YIS::Modified::12092014::Added Marks
//YIS::Modified::08062016::Handle Service charge
//YIS::Modified::03102016::Req#80 - Multiuser support :: add_sales_order(..)
//YIS::Modified::05102016::Req#84 - Save userid and datetime for save and update
//03032017::Write notify_address
//06032017::Added dimension
//21042017::Ticket#263-Show person name in inbox approval screen - New method - get_customer_details_from_order($type, $type_no)
//YIS::08052017::Ticket#271-Ability to generate recurring Sales Orders from sales quotation
//12062017::Ticket#299-Ability to do wilcard search with Project Name on all inquiry screens
//13062017::Ticket#301-Handle assortment packages in Sales Orders
//18062017::Ticket#306-'auto' transactions getting overridden by actual reference numbers
//19062017::Ticket#309-Template to sales order
//17072017::Ticket#336: Ability to generate custom document reference number for suppliers
//18112017::Ticket#473: Updating a sales order resets the reference serial no to old number
//29112017::Ticket#475: Audittrail Inquiry
//17042020::Feature #239 - PHASE 3 - [B13]Status of Shipped orders in Sale Order Inquiry.

//----------------------------------------------------------------------------------------
//YIS::Modified::05102016::Req#84 - Save userid and datetime for save and update
//06032017::Added dimension
//26032017::Ticket#207:Ability to select package in sales transactions.
//13062017::Ticket#301-Handle assortment packages in Sales Orders
//18062017::Ticket#306-'auto' transactions getting overridden by actual reference numbers
//17072017::Ticket#336: Ability to generate custom document reference number for suppliers
//29092017::Ticket#432: Move Work Flow requests from Trigger to code
function add_sales_order(&$order)
{
	global $loc_notification, $path_to_root, $Refs;

	begin_transaction();
	hook_db_prewrite($order, $order->trans_type);
	
	//YIS::Modified::03102016::Req#1a - Multiuser support
	/*
	 * Current reference may already be incremented because of insert from another user. So use the new reference
	 */
// 	if ($order->reference != 'auto') {
//     	$current_ref = get_next_reference($order->trans_type);
//     	//error_log(sprintf(_("YIS::sales_order_db.inc::add_sales_order()::Current Reference***:: %s "), $current_ref));
//     	if ($order->reference != $current_ref)
//     	{
//     	    $order->reference = $current_ref;
//     	}
// 	}
	
	$order_no = get_next_trans_no($order->trans_type);
	$del_date = date2sql($order->due_date);
	$order_type = 0; // this is default on new order
	$total = $order->get_trans_total();
	$sql = "INSERT INTO ".TB_PREF."sales_orders (order_no, type, debtor_no, trans_type, branch_code, customer_ref, reference, comments, ord_date,
		order_type, ship_via, deliver_to, delivery_address, notify_address, contact_phone,
		freight_cost, from_stk_loc, delivery_date, payment_terms, total, service_charge, dimension_id, dimension2_id, created_by, created_at)
		VALUES (" .db_escape($order_no) . "," .db_escape($order_type) . "," . db_escape($order->customer_id) .
		 ", " .db_escape($order->trans_type) . "," .db_escape($order->Branch) . ", ".
			db_escape($order->cust_ref) .",".
			db_escape($order->reference) .",".
			db_escape($order->Comments) .",'" .
			date2sql($order->document_date) . "', " .
			db_escape($order->sales_type) . ", " .
			db_escape($order->ship_via)."," .
			db_escape($order->deliver_to) . "," .
			db_escape($order->delivery_address) . ", " .
			db_escape($order->notify_address) . ", " .
			db_escape($order->phone) . ", " .
			db_escape($order->freight_cost) .", " .
			db_escape($order->Location) .", " .
			db_escape($del_date) . "," .
			db_escape($order->payment) . "," .
			db_escape($total) . "," .
			db_escape($order->service_charge) . "," .
			db_escape($order->dimension_id) . "," .
			db_escape($order->dimension2_id) . "," .
			$_SESSION["wa_current_user"]->user . "," .
			"now())";

	db_query($sql, "order Cannot be Added");

	$order->trans_no = array($order_no=>0);
	
	/*
	 * Save the transportation details 'Misc' field to 0_comments
	 */
	//add_comments(ST_SALESQUOTE, $order_no, $order->document_date, $order->Comments, $order->Misc);
	add_comments($order->trans_type, $order_no, $order->document_date, $order->Comments, $order->Misc);
	
	
	if ($loc_notification == 1)
	{
		include_once($path_to_root . "/inventory/includes/inventory_db.inc");
		$st_ids = array();
		$st_names = array();
		$st_num = array();
		$st_reorder = array();
	}
	foreach ($order->line_items as $line)
	{
		if ($loc_notification == 1 && is_inventory_item($line->stock_id))
		{
			$sql = "SELECT ".TB_PREF."loc_stock.*, ".TB_PREF."locations.location_name, ".TB_PREF."locations.email
				FROM ".TB_PREF."loc_stock, ".TB_PREF."locations
				WHERE ".TB_PREF."loc_stock.loc_code=".TB_PREF."locations.loc_code
				AND ".TB_PREF."loc_stock.stock_id = '" . $line->stock_id . "'
				AND ".TB_PREF."loc_stock.loc_code = '" . $order->Location . "'";
			$res = db_query($sql,"a location could not be retreived");
			$loc = db_fetch($res);
			if ($loc['email'] != "")
			{
				$qoh = get_qoh_on_date($line->stock_id, $order->Location);
				$qoh -= get_demand_qty($line->stock_id, $order->Location);
				$qoh -= get_demand_asm_qty($line->stock_id, $order->Location);
				$qoh -= $line->quantity;
				if ($qoh < $loc['reorder_level'])
				{
					$st_ids[] = $line->stock_id;
					$st_names[] = $line->item_description;
					$st_num[] = $qoh - $loc['reorder_level'];
					$st_reorder[] = $loc['reorder_level'];
				}
			}
		}

		//YIS::Modified::01082013 added package_quantity
		//YIS::Modified::12092014::Added Marks
		//26032017::Ticket#207:Ability to select package in sales transactions.
		//13062017::Ticket#301-Handle assortment packages in Sales Orders
		$sql = "INSERT INTO ".TB_PREF."sales_order_details (order_no, trans_type, stk_code, description, unit_price, quantity, 
		        package_quantity, discount_percent, marks, packages, slno) VALUES (";
		$sql .= $order_no . ",".$order->trans_type .
				",".db_escape($line->stock_id).", "
				.db_escape($line->item_description).", $line->price,
				$line->quantity, $line->package_quantity,
				$line->discount_percent, ".db_escape($line->marks) . ",".db_escape($line->packages) . ",".db_escape($line->slno) .")";
		
		db_query($sql, "order Details Cannot be Added");

	// Now mark quotation line as processed
		if ($order->trans_type == ST_SALESORDER && $line->src_id)
		    update_parent_line(ST_SALESORDER, $line->src_id, ($line->package_quantity > 0 ? $line->package_quantity * $line->qty_dispatched : $line->qty_dispatched)); // clear all the quote despite all or the part was ordered
	} /* inserted line items into sales order details */
	
	//add_audit_trail($order->trans_type, $order_no, $order->document_date);
	
	$audit_trail_descr = $order->trans_type == ST_SALESQUOTE ? "New Sales Quotation" : "New Sales Order";
	add_audit_trail($order->trans_type, $order_no, $order->document_date, $audit_trail_descr, ST_AUDIT_NEW);
	
	
	$Refs->save($order->trans_type, $order_no, $order->reference);
	
	//19072017::Ticket#336: Ability to generate custom document reference number for suppliers - save customer specific sequence number if available.
	$Refs->save_cust($order->trans_type, $order_no, $order->reference, $order->customer_id);
	
	//29092017::Ticket#432: Move Work Flow requests from Trigger to code
	if ($order->reference != 'auto')
	{
	    add_wf_request($order->trans_type, $order_no, $order->customer_id, $order->dimension_id);
	}
	
	hook_db_postwrite($order, $order->trans_type);
	commit_transaction();

	if ($loc_notification == 1 && count($st_ids) > 0)
	{
		require_once($path_to_root . "/reporting/includes/class.mail.inc");
		$company = get_company_prefs();
		$mail = new email($company['coy_name'], $company['email']);
		$from = $company['coy_name'] . " <" . $company['email'] . ">";
		$to = $loc['location_name'] . " <" . $loc['email'] . ">";
		$subject = _("Stocks below Re-Order Level at " . $loc['location_name']);
		$msg = "\n";
		for ($i = 0; $i < count($st_ids); $i++)
			$msg .= $st_ids[$i] . " " . $st_names[$i] . ", " . _("Re-Order Level") . ": " . $st_reorder[$i] . ", " . _("Below") . ": " . $st_num[$i] . "\n";
		$msg .= "\n" . _("Please reorder") . "\n\n";
		$msg .= $company['coy_name'];
		$mail->to($to);
		$mail->subject($subject);
		$mail->text($msg);
		$ret = $mail->send();
	}
	return $order_no;
}

//----------------------------------------------------------------------------------------
//29092017::Ticket#432: Move Work Flow requests from Trigger to code
function delete_sales_order($order_no, $trans_type)
{
	begin_transaction();
	hook_db_prevoid($trans_type, $order_no);

	$sql = "DELETE FROM ".TB_PREF."sales_orders WHERE order_no=" . db_escape($order_no)
		. " AND trans_type=".db_escape($trans_type);

	db_query($sql, "order Header Delete");

	$sql = "DELETE FROM ".TB_PREF."sales_order_details WHERE order_no ="
		.db_escape($order_no) . " AND trans_type=".db_escape($trans_type);
	db_query($sql, "order Detail Delete");

	delete_reference($trans_type, $order_no);

	//YIS MODIFICATION
	//add_audit_trail($trans_type, $order_no, Today(), _("Deleted."));
	
	//YIS MODIFICATION
	$audit_trail_descr = $trans_type== ST_SALESQUOTE ? "Sales Quotation Deleted" : "Sales Order Deleted";
	add_audit_trail($trans_type, $order_no, Today(), $audit_trail_descr, ST_AUDIT_DELETE);
	
	//Delete any workflow requests associated with this
	delete_wf_request($trans_type, $order_no);
	
	commit_transaction();
}

//----------------------------------------------------------------------------------------
// Mark changes in sales_order_details
//
//YIS::Modified::05102016::Req#84 - Save userid and datetime for save and update
function update_sales_order_version($order)
{
  foreach ($order as $so_num => $so_ver) {
//   $sql= 'UPDATE '.TB_PREF.'sales_orders SET version=version+1 WHERE order_no='. db_escape($so_num).
// 	' AND version='.$so_ver . " AND trans_type=30";
  $sql= "UPDATE ".TB_PREF."sales_orders SET version=version+1, updated_by=" . $_SESSION["wa_current_user"]->user .  ", updated_at=now() WHERE order_no=". db_escape($so_num).
	" AND version=".$so_ver . " AND trans_type=30";
      db_query($sql, 'Concurrent editing conflict while sales order update');
  }
}

//----------------------------------------------------------------------------------------
//YIS::MOdified::08062016::Handle service charge
//YIS::Modified::05102016::Req#84 - Save userid and datetime for save and update
//03032017::Added notify_address
//06032017::Added dimension
//26032017::Ticket#207:Ability to select package in sales transactions
//13062017::Ticket#301-Handle assortment packages in Sales Orders
//29092017::Ticket#432: Move Work Flow requests from Trigger to code
//18112017::Ticket#473: Updating a sales order resets the reference serial no to old number
function update_sales_order($order)
{
	global $loc_notification, $path_to_root, $Refs;

	$del_date = date2sql($order->due_date);
	$ord_date = date2sql($order->document_date);
	$order_no =  key($order->trans_no);
	$version= current($order->trans_no);
	$total = $order->get_trans_total();
	
	begin_transaction();

	$sql = "UPDATE ".TB_PREF."sales_orders SET type =".db_escape($order->so_type)." ,
		debtor_no = " . db_escape($order->customer_id) . ",
		branch_code = " . db_escape($order->Branch) . ",
		customer_ref = ". db_escape($order->cust_ref) .",
		reference = ". db_escape($order->reference) .",
		comments = ". db_escape($order->Comments) .",
		ord_date = " . db_escape($ord_date) . ",
		order_type = " .db_escape($order->sales_type) . ",
		ship_via = " . db_escape($order->ship_via) .",
		deliver_to = " . db_escape($order->deliver_to) . ",
		delivery_address = " . db_escape($order->delivery_address) . ",
		        notify_address = " . db_escape($order->notify_address) . ",
		contact_phone = " .db_escape($order->phone) . ",
		freight_cost = " .db_escape($order->freight_cost) .",
		service_charge = " .db_escape($order->service_charge) .",
		        
        dimension_id = " .db_escape($order->dimension_id) .",
        dimension2_id = " .db_escape($order->dimension2_id) .",
		                        
		from_stk_loc = " .db_escape($order->Location) .",
		delivery_date = " .db_escape($del_date). ",
		version = ".($version+1).",
		payment_terms = " .db_escape($order->payment). ",
		total = ". db_escape($total) .",
		updated_by = " .$_SESSION["wa_current_user"]->user. ",
		updated_at = now()
		        WHERE order_no=" . db_escape($order_no) ."
	 AND trans_type=".$order->trans_type." AND version=".$version;
	
	error_log(sprintf(_("YIS::sales_order_db.inc::update_sales_order()::SQL:: %s "), $sql));
	db_query($sql, "order Cannot be Updated, this can be concurrent edition conflict");

	update_comments($order->trans_type, $order_no, $order->document_date, $order->Comments, $order->Misc);
	//update_comments($type, $id, $date_, $memo_, $misc_=null)
	
	$sql = "DELETE FROM ".TB_PREF."sales_order_details WHERE order_no =" . db_escape($order_no) . " AND trans_type=".$order->trans_type;
	
	
	db_query($sql, "Old order Cannot be Deleted");

	if ($loc_notification == 1)
	{
		include_once($path_to_root . "/inventory/includes/inventory_db.inc");
		$st_ids = array();
		$st_names = array();
		$st_num = array();
		$st_reorder = array();
	}
	foreach ($order->line_items as $line)
	{
		if ($loc_notification == 1 && is_inventory_item($line->stock_id))
		{
			$sql = "SELECT ".TB_PREF."loc_stock.*, "
				  .TB_PREF."locations.location_name, "
				  .TB_PREF."locations.email
				FROM ".TB_PREF."loc_stock, "
				  .TB_PREF."locations
				WHERE ".TB_PREF."loc_stock.loc_code=".TB_PREF."locations.loc_code
				 AND ".TB_PREF."loc_stock.stock_id = ".db_escape($line->stock_id)."
				 AND ".TB_PREF."loc_stock.loc_code = ".db_escape($order->Location);
			$res = db_query($sql,"a location could not be retreived");
			$loc = db_fetch($res);
			if ($loc['email'] != "")
			{
				$qoh = get_qoh_on_date($line->stock_id, $order->Location);
				$qoh -= get_demand_qty($line->stock_id, $order->Location);
				$qoh -= get_demand_asm_qty($line->stock_id, $order->Location);
				$qoh -= $line->quantity;
				if ($qoh < $loc['reorder_level'])
				{
					$st_ids[] = $line->stock_id;
					$st_names[] = $line->item_description;
					$st_num[] = $qoh - $loc['reorder_level'];
					$st_reorder[] = $loc['reorder_level'];
				}
			}
		}
		//YIS::Modify::01082013 added package_quantity
		//YIS::Modify::13092014::Added Marks
		//YIS::Modify::27062015::Added package_sent
		//26032017::Ticket#207:Ability to select package in sales transactions
		//13062017::Ticket#301-Handle assortment packages in Sales Orders
		$sql = "INSERT INTO ".TB_PREF."sales_order_details
		 (id, order_no, trans_type, stk_code,  description, unit_price, quantity, package_quantity,
		  discount_percent, marks, qty_sent, package_sent, packages, slno)
		 VALUES (";
		$sql .= db_escape($line->id ? $line->id : 0) . ","
		  .$order_no . ",".$order->trans_type.","
		  .db_escape($line->stock_id) . ","
		  .db_escape($line->item_description) . ", "
		  .db_escape($line->price) . ", "
		  .db_escape($line->quantity) . ", "

		  .db_escape($line->package_quantity) . ", "
		  .db_escape($line->discount_percent) . ", "
		  .db_escape($line->marks) . ", "
		  .db_escape($line->qty_done) . ", "
		  .db_escape($line->package_quantity_done). ", "
		  .db_escape($line->packages) . " ,"
		  .db_escape($line->slno) ." )";
		  error_log(sprintf(_("YIS::sales_order_db.inc::update_sales_order()-for details::SQL:: %s "), $sql));
		db_query($sql, "Old order Cannot be Inserted");

	} /* inserted line items into sales order details */

	//YIS Modification
	//add_audit_trail($order->trans_type, $order_no, $order->document_date, _("Updated."));
	add_audit_trail($order->trans_type, $order_no, $order->document_date, _("Updated."), ST_AUDIT_MODIFY);
	//$Refs->save($order->trans_type, $order_no, $order->reference);
	
	//29092017::Ticket#432: Move Work Flow requests from Trigger to code
	if ($order->reference != 'auto')
	{
	    update_wf_request($order->trans_type, $order_no, ST_WF_OPEN, $order->customer_id, $order->dimension_id);
	}
	
	commit_transaction();
	if ($loc_notification == 1 && count($st_ids) > 0)
	{
		require_once($path_to_root . "/reporting/includes/class.mail.inc");
		$company = get_company_prefs();
		$mail = new email($company['coy_name'], $company['email']);
		$from = $company['coy_name'] . " <" . $company['email'] . ">";
		$to = $loc['location_name'] . " <" . $loc['email'] . ">";
		$subject = _("Stocks below Re-Order Level at " . $loc['location_name']);
		$msg = "\n";
		for ($i = 0; $i < count($st_ids); $i++)
			$msg .= $st_ids[$i] . " " . $st_names[$i] . ", "
			  . _("Re-Order Level") . ": " . $st_reorder[$i] . ", "
			  . _("Below") . ": " . $st_num[$i] . "\n";
		$msg .= "\n" . _("Please reorder") . "\n\n";
		$msg .= $company['coy_name'];
		$mail->to($to);
		$mail->subject($subject);
		$mail->text($msg);
		$ret = $mail->send();
	}
}

//----------------------------------------------------------------------------------------

function get_sales_order_header($order_no, $trans_type)
{
	$sql = "SELECT sorder.*, "
	  ."cust.name, "
	  ."cust.curr_code, "
	  ."cust.address, "
	  ."loc.location_name, "
	  ."cust.discount, "
	  ."stype.sales_type, "
	  ."stype.id AS sales_type_id, "
	  ."stype.tax_included, "
	  ."stype.factor, "
 	  ."ship.shipper_name, "
	  ."tax_group.name AS tax_group_name , "
	  ."tax_group.id AS tax_group_id, "
	  ."cust.tax_id, "
	  ."areas.description AS area "
	."FROM ".TB_PREF."sales_orders sorder LEFT JOIN ".TB_PREF."shippers ship ON  ship.shipper_id = sorder.ship_via,"
	  .TB_PREF."debtors_master cust,"
	  .TB_PREF."sales_types stype, "
	  .TB_PREF."tax_groups tax_group, "
	  .TB_PREF."cust_branch branch,"
	  .TB_PREF."locations loc,"
	  .TB_PREF."areas areas
	WHERE sorder.order_type=stype.id
		AND branch.branch_code = sorder.branch_code
		AND branch.tax_group_id = tax_group.id
		AND areas.area_code = branch.area
		AND sorder.debtor_no = cust.debtor_no
		AND loc.loc_code = sorder.from_stk_loc
		AND sorder.trans_type = " . db_escape($trans_type) ."
		AND sorder.order_no = " . db_escape($order_no );
	
	  //error_log(sprintf(_("YIS::sales_order_db.inc::get_sales_order_header()::SQL:: %s "), $sql));

	$result = db_query($sql, "order Retreival");

	$num = db_num_rows($result);
	if ($num > 1)
	{
		display_warning("You have duplicate document in database: (type:$trans_type, number:$order_no).");
	}
	else if ($num == 1)
	{
		return db_fetch($result);
	}
	else
		display_warning("You have missing or invalid sales document in database (type:$trans_type, number:$order_no).");

}

//21042017::Ticket#263-Show person name in inbox approval screen
function get_customer_details_from_order($type, $type_no)
{
    $sql = "SELECT ".TB_PREF."debtors_master.name, ".TB_PREF."debtors_master.curr_code, ".TB_PREF."cust_branch.br_name
		FROM ".TB_PREF."debtors_master,".TB_PREF."cust_branch,".TB_PREF."sales_orders
		WHERE ".TB_PREF."sales_orders.trans_type=".db_escape($type)." AND ".TB_PREF."sales_orders.order_no=".db_escape($type_no)."
		AND ".TB_PREF."debtors_master.debtor_no = ".TB_PREF."sales_orders.debtor_no
		AND	".TB_PREF."cust_branch.branch_code = ".TB_PREF."sales_orders.branch_code";
    error_log(sprintf(_("YIS::sales_order_db.inc::get_customer_details_from_order()::SQL:: %s "), $sql));
    $result = db_query($sql, "could not get customer details from order");
    return db_fetch($result);
}

//----------------------------------------------------------------------------------------
//YIS::Modified::08172013::added package_quantity
//YIS::Modified::18092013::Modified the query to return category description as well.
//YIS::Modified::13092014::Added Marks
//YIS::Modified::12062015::Fetch package quantity already delivered "package_sent".
//26032017::Ticket#207:Ability to select package in sales transactions.
//13062017::Ticket#301-Handle assortment packages in Sales Orders
//17072017::Removed units_dimension & changed package_weight to unit_weight
//30092017::Ticket#428:Split sales delivery into 2 steps - Stuffing + Delivery
function get_sales_order_details($order_no, $trans_type) {
	$sql = "SELECT id, stk_code, unit_price, "
		.TB_PREF."sales_order_details.description,"
		.TB_PREF."stock_category.description AS category_description,"
		.TB_PREF."sales_order_details.quantity,"
		.TB_PREF."sales_order_details.marks,"	
		.TB_PREF."sales_order_details.package_quantity,"
		.TB_PREF."sales_order_details.slno,"
		.TB_PREF."sales_order_details.package_sent,"
		.TB_PREF."sales_order_details.qty_stuffed,"
		.TB_PREF."sales_order_details.package_stuffed,
		  discount_percent,
		  qty_sent as qty_done, "
		.TB_PREF."stock_master.units,"
		.TB_PREF."sales_order_details.packages,"
		.TB_PREF."stock_master.mb_flag,"
		.TB_PREF."stock_master.dimension_units,"
		.TB_PREF."stock_master.unit_weight,"
		.TB_PREF."stock_master.item_size,"
	    .TB_PREF."stock_master.item_color,"
	            .TB_PREF."stock_master.item_base,"
		.TB_PREF."stock_master.material_cost + "
			.TB_PREF."stock_master.labour_cost + "
			.TB_PREF."stock_master.overhead_cost AS standard_cost
	FROM ".TB_PREF."sales_order_details, ".TB_PREF."stock_master, ".TB_PREF."stock_category
	WHERE ".TB_PREF."sales_order_details.stk_code = ".TB_PREF."stock_master.stock_id AND ".TB_PREF."stock_category.category_id = ".TB_PREF."stock_master.category_id
	AND order_no =" . db_escape($order_no)
		." AND trans_type = " . db_escape($trans_type) . " ORDER BY slno";
		error_log(sprintf(_("YIS::sales_order_db.inc::get_sales_order_details()::SQL:: %s "), $sql));
	return db_query($sql, "Retreive order Line Items");
}

//16032017::Added
//26032017::Ticket#207:Ability to select package in sales transactions
//17072017::Changed package_weight to unit_weight
function get_sql_for_sales_order_details($order_no, $trans_type) 
{
    $sql = "SELECT id, stk_code, unit_price, " . TB_PREF .
             "sales_order_details.description," . TB_PREF .
             "stock_category.description AS category_description," . TB_PREF .
             "sales_order_details.quantity," . TB_PREF .
             "sales_order_details.marks," .
TB_PREF . "sales_order_details.package_quantity," . TB_PREF . "sales_order_details.package_sent,
		  discount_percent,
		  qty_sent as qty_done, " . TB_PREF . "stock_master.units," . TB_PREF .
             "sales_order_details.packages," . TB_PREF . "stock_master.mb_flag," . TB_PREF .
             "stock_master.dimension_units," . TB_PREF .
             "stock_master.unit_weight," . TB_PREF . "stock_master.item_size," .
             TB_PREF . "stock_master.item_color," . TB_PREF .
             "stock_master.material_cost + " . TB_PREF .
             "stock_master.labour_cost + " . TB_PREF .
             "stock_master.overhead_cost AS standard_cost
	FROM " .
             TB_PREF . "sales_order_details, " . TB_PREF . "stock_master, " .
             TB_PREF .
             "stock_category
	WHERE " .
             TB_PREF . "sales_order_details.stk_code = " . TB_PREF .
             "stock_master.stock_id AND " . TB_PREF .
             "stock_category.category_id = " . TB_PREF . "stock_master.category_id
	AND order_no =" . db_escape($order_no) .
             " AND trans_type = " . db_escape($trans_type) .
             " ORDER BY category_description, id";

    return $sql;
    
}

//----------------------------------------------------------------------------------------
//YIS::Modified::12062015::Added package quantity sent
//YIS::Modified::08062016::Handle service charge
//03032017::Added notify_address
//06032017::Added dimension
//26032017::Ticket#207:Ability to select package in sales transactions.
//13062017::Ticket#301-Handle assortment packages in Sales Orders
function read_sales_order($order_no, &$order, $trans_type)
{


    $myrow = get_sales_order_header($order_no, $trans_type);
    
    $order->trans_type = $myrow['trans_type'];
    $order->so_type =  $myrow["type"];
    $order->trans_no = array($order_no=> $myrow["version"]);
    
    $order->set_customer($myrow["debtor_no"], $myrow["name"],
            $myrow["curr_code"], $myrow["discount"], $myrow["payment_terms"]);
    
    $order->set_branch($myrow["branch_code"], $myrow["tax_group_id"],
            $myrow["tax_group_name"], $myrow["contact_phone"]);
    
    $order->set_sales_type($myrow["sales_type_id"], $myrow["sales_type"],
            $myrow["tax_included"], $myrow["factor"]); // no default price calculations on edit
    
            $order->set_location($myrow["from_stk_loc"], $myrow["location_name"]);
    
            $order->set_delivery($myrow["ship_via"], $myrow["deliver_to"],
                    $myrow["delivery_address"], $myrow["freight_cost"], $myrow["notify_address"]);
    
            $order->cust_ref = $myrow["customer_ref"];
            $order->sales_type =$myrow["order_type"];
            $order->reference = $myrow["reference"];
            $order->Comments = $myrow["comments"];
            $order->due_date = sql2date($myrow["delivery_date"]);
            $order->document_date = sql2date($myrow["ord_date"]);
            
            $order->service_charge = $myrow["service_charge"];
            
            $order->dimension_id = $myrow["dimension_id"];
            $order->dimension2_id = $myrow["dimension2_id"];
            
            $order->order_no = $order_no;
    
            /*
             * YIS:: Get miscellaneous filed values from 0_comments
             */
            $result = get_comments($trans_type, $order_no);
            $num = db_num_rows($result);
            if ($num > 0) {
                $myrow = db_fetch($result);
                $order->Comments = $myrow["memo_"];
                $order->Misc = $myrow["misc_"];
            }
    
    
            $result = get_sales_order_details($order_no, $order->trans_type);
            if (db_num_rows($result) > 0)
            {
                $line_no=0;
                while ($myrow = db_fetch($result))
                {
                    $order->add_to_cart($line_no,$myrow["stk_code"],$myrow["quantity"], $myrow["package_quantity"],
                            $myrow["unit_price"], $myrow["discount_percent"],
                            $myrow["qty_done"], $myrow["package_sent"], $myrow["standard_cost"], $myrow["description"], 
                            $myrow["marks"], $myrow["id"], 0, 0 , $myrow["packages"], $myrow["slno"], $myrow["qty_stuffed"], $myrow["package_stuffed"]);
                    $line_no++;
                }
            }
    
            return true;
}

//----------------------------------------------------------------------------------------

function sales_order_has_deliveries($order_no)
{
	$sql = "SELECT SUM(qty_sent) FROM ".TB_PREF.
	"sales_order_details WHERE order_no=".db_escape($order_no)
	." AND trans_type=".ST_SALESORDER;

	$result = db_query($sql, "could not query for sales order usage");

	$row = db_fetch_row($result);

	if ($row[0] > 0)
		return true;  // 2010-04-21 added check for eventually voided deliveries, Joe Hunt
	$sql = "SELECT order_ FROM ".TB_PREF."debtor_trans WHERE type=".ST_CUSTDELIVERY." AND order_=".db_escape($order_no);
	$result = db_query($sql,"The related delivery notes could not be retreived");
	return (db_num_rows($result) > 0);
}

//----------------------------------------------------------------------------------------

function close_sales_order($order_no)
{
	// set the quantity of each item to the already sent quantity. this will mark item as closed.
	$sql = "UPDATE ".TB_PREF."sales_order_details
		SET quantity = qty_sent WHERE order_no = ".db_escape($order_no)
		." AND trans_type=".ST_SALESORDER;

	db_query($sql, "The sales order detail record could not be updated");
}

//---------------------------------------------------------------------------------------------------------------

function get_invoice_duedate($terms, $invdate)
{
	if (!is_date($invdate))
	{
		return new_doc_date();
	}

	$myrow = get_payment_terms($terms);

	if (!$myrow)
		return $invdate;

	if ($myrow['day_in_following_month'] > 0)
		$duedate = add_days(end_month($invdate), $myrow['day_in_following_month']);
	else
		$duedate = add_days($invdate, $myrow['days_before_due']);
	return $duedate;
}

function get_customer_to_order($customer_id) {

	// Now check to ensure this account is not on hold */
	$sql = "SELECT cust.name,
		  cust.address, "
		  .TB_PREF."credit_status.dissallow_invoices,
		  cust.sales_type AS salestype,
		  cust.dimension_id,
		  cust.dimension2_id,
		  stype.sales_type,
		  stype.tax_included,
		  stype.factor,
		  cust.curr_code,
		  cust.discount,
		  cust.payment_terms,
		  cust.pymt_discount,
		  cust.credit_limit - Sum(IFNULL(IF(trans.type=11 OR trans.type=12 OR trans.type=2,
			-1, 1) * (ov_amount + ov_gst + ov_freight + ov_freight_tax + ov_discount),0)) as cur_credit
		FROM ".TB_PREF."debtors_master cust
		  LEFT JOIN ".TB_PREF."debtor_trans trans ON trans.type!=".ST_CUSTDELIVERY." AND trans.debtor_no = cust.debtor_no,"
		  .TB_PREF."credit_status, "
		  .TB_PREF."sales_types stype
		WHERE cust.sales_type=stype.id
			AND cust.credit_status=".TB_PREF."credit_status.id
			AND cust.debtor_no = ".db_escape($customer_id)
		." GROUP by cust.debtor_no";

	$result =db_query($sql,"Customer Record Retreive");
	return 	db_fetch($result);
}

function get_branch_to_order($customer_id, $branch_id) {

    	// the branch was also selected from the customer selection so default the delivery details from the customer branches table cust_branch. The order process will ask for branch details later anyway
	 	$sql = "SELECT ".TB_PREF."cust_branch.br_name, "
			.TB_PREF."cust_branch.br_address, "
			.TB_PREF."cust_branch.br_post_address, "
			." default_location, location_name, default_ship_via, "
			.TB_PREF."tax_groups.name AS tax_group_name, "
			.TB_PREF."tax_groups.id AS tax_group_id
			FROM ".TB_PREF."cust_branch, "
			  .TB_PREF."tax_groups, "
			  .TB_PREF."locations
			WHERE ".TB_PREF."cust_branch.tax_group_id = ".TB_PREF."tax_groups.id
				AND ".TB_PREF."locations.loc_code=default_location
				AND ".TB_PREF."cust_branch.branch_code=".db_escape($branch_id)."
				AND ".TB_PREF."cust_branch.debtor_no = ".db_escape($customer_id);

  	    return db_query($sql,"Customer Branch Record Retreive");
}

//22032017::Added::Ticket#
//26032017::Use package qty to calculate total qty
function get_sales_orders_view_by_project($project_id, $trans_type, $from='', $to='') {
    $sql = "SELECT
			sorder.order_no,
            sorder.ord_date,
			sorder.reference,
			debtor.name,
			branch.br_name,
			sorder.delivery_date,
			sorder.deliver_to,
			sorder.dimension_id,
            CASE line.package_quantity
            WHEN 0 THEN Sum(line.unit_price*line.quantity*(1-line.discount_percent))+freight_cost+service_charge
            ELSE Sum(line.unit_price*line.quantity*line.package_quantity*(1-line.discount_percent))+freight_cost+service_charge
            END AS OrderValue,
			sorder.type,
			debtor.curr_code,
			Sum(line.qty_sent) AS TotDelivered,
			Sum(line.quantity) AS TotQuantity, Sum(line.package_quantity) as TotPackageQuantity
		FROM " . TB_PREF .
             "sales_orders as sorder, " . TB_PREF .
             "sales_order_details as line, " . TB_PREF .
             "debtors_master as debtor, " . TB_PREF . "cust_branch as branch
			WHERE sorder.order_no = line.order_no
			AND sorder.trans_type = line.trans_type
			AND sorder.trans_type = " . db_escape($trans_type) . "
			        AND sorder.dimension_id = " . db_escape($project_id) . "
			AND sorder.debtor_no = debtor.debtor_no
			AND sorder.branch_code = branch.branch_code
			AND debtor.debtor_no = branch.debtor_no";
    
    $sql .= " GROUP BY sorder.order_no,
					sorder.debtor_no,
					sorder.branch_code,
					sorder.customer_ref,
					sorder.ord_date,
					sorder.deliver_to";
    error_log(sprintf(_("YIS::sales_order_db.inc::get_sales_orders_view_by_project()::SQL:: %s "), $sql));
    return db_query($sql, "Could not query sales order");
}

//17072017::Changed package_weight to unit_weight
//03012018::Ticket#534: Project detailed view showing wrong sales order line items
function get_sales_order_status_view_by_project($project_id, $trans_type, $from='', $to='') {
    $sql = "SELECT id, stk_code, unit_price, " . TB_PREF . "sales_order_details.description," 
            . TB_PREF . "stock_category.description AS category_description," . TB_PREF . "sales_orders.order_no, "
            . TB_PREF . "sales_order_details.quantity," . TB_PREF . "sales_order_details.marks," . 
            TB_PREF . "sales_order_details.package_quantity," . TB_PREF . "sales_order_details.package_sent,
		  discount_percent,
		  qty_sent as qty_done, " . TB_PREF . "stock_master.units," . TB_PREF . "sales_order_details.packages," . TB_PREF . "stock_master.mb_flag," . TB_PREF .
             "stock_master.dimension_units," . TB_PREF .
             "stock_master.unit_weight," . TB_PREF . "stock_master.item_size," .
             TB_PREF . "stock_master.item_color," . TB_PREF .
             "stock_master.item_base," . TB_PREF .
             "stock_master.material_cost + " . TB_PREF .
             "stock_master.labour_cost + " . TB_PREF .
             "stock_master.overhead_cost AS standard_cost
	FROM " .
             TB_PREF . "sales_order_details, " . TB_PREF . "stock_master, " . TB_PREF . "stock_category, " . TB_PREF . "sales_orders
	WHERE " .
             TB_PREF . "sales_order_details.stk_code = " . TB_PREF . "stock_master.stock_id 
                     AND " . TB_PREF . "stock_category.category_id = " . TB_PREF . "stock_master.category_id
                     AND " . TB_PREF . "sales_order_details.order_no = " . TB_PREF . "sales_orders.order_no
             AND " . TB_PREF . "sales_orders.dimension_id =" . db_escape($project_id) . " AND " . TB_PREF . "sales_order_details.trans_type =" . db_escape($trans_type);
             
    error_log(sprintf(_("YIS::sales_order_db.inc::get_sales_order_status_view_by_project()::SQL:: %s "), $sql));
    return db_query($sql, "Could not query sales order");
}

//26102017::Ticket#453: New Sales Order status Inquiry
function get_sales_order_item_status($trans_no)
{
    $sql = "SELECT stk_code, description, CASE package_quantity WHEN 0 THEN quantity ELSE package_quantity * quantity END as order_quantity,
            CASE package_sent WHEN 0 THEN qty_sent ELSE package_sent * qty_sent END as shipped_quantity
            FROM " . TB_PREF . "sales_order_details WHERE order_no = " . db_escape($trans_no);
    error_log(sprintf(_("YIS::sales_order_db.inc::get_sales_order_item_status()::SQL:: %s "), $sql));
    return db_query($sql, "Could not query sales order");
}

//YIS::Modified::01082013::
//YIS::Modified::10012015::Show only unordered quotation
//YIS::Modified::08062016::Handle service charge
//06032017::Show dimensions
//26032017::Use package qty to calculate total qty
//12062017::Ticket#299-Ability to do wilcard search with Project Name on all inquiry screens
//19062017::Ticket#309-Template to sales order
//03012018::Ticket#536: Sales order list view not showing up partially delivered Sales Orders
function get_sql_for_sales_orders_view($selected_customer, $trans_type, $trans_no, $filter,
	$stock_item=null, $from='', $to='', $ref='', $location='', $customer_id=ALL_TEXT, $dimension='')
{
	$sql = "SELECT
			sorder.order_no,
			sorder.reference,
			debtor.name,
			branch.br_name,"
	        .($filter=='InvoiceTemplates'|| $filter=='DeliveryTemplates' || $filter=='OrderTemplates' ? "sorder.comments, " : "sorder.customer_ref, ")
			."sorder.ord_date,
			sorder.delivery_date,
			sorder.deliver_to,
			         sorder.dimension_id,
            CASE line.package_quantity
            WHEN 0 THEN Sum(line.unit_price*line.quantity*(1-line.discount_percent))+freight_cost+service_charge
            ELSE Sum(line.unit_price*line.quantity*line.package_quantity*(1-line.discount_percent))+freight_cost+service_charge
            END AS OrderValue,
			sorder.type,
			debtor.curr_code,
			Sum(line.qty_sent) AS TotDelivered,
			Sum(line.quantity) AS TotQuantity, Sum(line.package_quantity) as TotPackageQuantity
		FROM ".TB_PREF."sales_orders as sorder, "
			.TB_PREF."sales_order_details as line, "
			.TB_PREF."debtors_master as debtor, "
			.TB_PREF."cust_branch as branch ";
	
			//12062017::Ticket#299-Ability to do wilcard search with Project Name on all inquiry screens
			if (isset($dimension) && strlen($dimension) > 0) {
			    $sql .= "," .TB_PREF."dimensions as dim ";
			}
			
			
			$sql .= " WHERE sorder.order_no = line.order_no
			AND sorder.trans_type = line.trans_type
			AND sorder.trans_type = ".db_escape($trans_type)."
			AND sorder.debtor_no = debtor.debtor_no
			AND sorder.branch_code = branch.branch_code
			AND debtor.debtor_no = branch.debtor_no";

	if (isset($trans_no) && $trans_no != "")
	{
		// search orders with number like
		$number_like = "%".$trans_no;
		$sql .= " AND sorder.order_no LIKE ".db_escape($number_like);
//				." GROUP BY sorder.order_no";
	}
	elseif ($ref != "")
	{
		// search orders with reference like
		$number_like = "%".$ref."%";
		$sql .= " AND sorder.reference LIKE ".db_escape($number_like);
//				." GROUP BY sorder.order_no";
	}
	else	// ... or select inquiry constraints
	{
	    if ($filter!='DeliveryTemplates' && $filter!='InvoiceTemplates' && $filter!='OrderTemplates' && $filter!='OutstandingOnly')
		{
			$date_after = date2sql($from);
			$date_before = date2sql($to);

			$sql .=  " AND sorder.ord_date >= '$date_after'"
					." AND sorder.ord_date <= '$date_before'";
		}
	}
	
	//YIS::Add::10012015::Show only unordered quotation
	//YIS::08052017::Ticket#271-Ability to generate recurring Sales Orders
		if ($trans_type == ST_SALESQUOTE && !check_value('show_all'))
			$sql .= " AND line.qty_sent=0";
		
// 		if ($trans_type == ST_SALESQUOTE && !check_value('show_all'))
// 		    $sql .= " AND sorder.delivery_date >= '".date2sql(Today())."'";
			//$sql .= " AND sorder.delivery_date >= '".date2sql(Today())."' AND line.qty_sent=0"; // show only outstanding, not realized quotes

		if ($selected_customer != -1)
			$sql .= " AND sorder.debtor_no=".db_escape($selected_customer);

		if (isset($stock_item))
			$sql .= " AND line.stk_code=".db_escape($stock_item);

		if ($location)
			$sql .= " AND sorder.from_stk_loc = ".db_escape($location);

// 		if ($filter=='OutstandingOnly')
// 			$sql .= " AND line.qty_sent < line.quantity";
//         elseif ($filter=='InvoiceTemplates' || $filter=='DeliveryTemplates' || $filter=='OrderTemplates' )
// 			$sql .= " AND sorder.type=1";

        if ($filter=='InvoiceTemplates' || $filter=='DeliveryTemplates' || $filter=='OrderTemplates' )
        			$sql .= " AND sorder.type=1";
        
        // 		if ($filter=='OutstandingOnly')
            // 			$sql .= " AND line.qty_sent < line.quantity";
            
        //YIS::Temporarily commented on 6/8/2018 per Baburaj's request
//         if ($filter=='OutstandingOnly')
//             $sql .= " AND IF (line.package_quantity > 0, line.package_sent * line.qty_sent < line.package_quantity * line.quantity,
//                                                 line.qty_sent < line.quantity)";
            
            

		if ($customer_id != ALL_TEXT)
			$sql .= " AND sorder.debtor_no = ".db_escape($customer_id);
		
			//12062017::Ticket#299-Ability to do wilcard search with Project Name on all inquiry screens
			if (isset($dimension) && strlen($dimension) > 0) {
			    $sql .= " AND dim.id = sorder.dimension_id AND dim.name LIKE ".db_escape('%' . $dimension . '%');
			}

		$sql .= " GROUP BY sorder.order_no,
					sorder.debtor_no,
					sorder.branch_code,
					sorder.customer_ref,
					sorder.ord_date,
					sorder.deliver_to";
		
		$sql .= " ORDER BY sorder.order_no DESC";
		
		error_log(sprintf(_("YIS::sales_order_db.inc::get_sql_for_sales_orders_view()::SQL:: %s "), $sql));
	return $sql;
}
//17042020::Feature #239 - PHASE 3 - [B13]Status of Shipped orders in Sale Order Inquiry.
function get_sales_orders_item_count($sales_order, $trans_type)
{
    $sql = "SELECT SUM(CASE 
             WHEN line.package_quantity=0 THEN line.quantity
             ELSE line.quantity * line.package_quantity
           END) AS ordercount,  SUM(CASE 
             WHEN line.package_quantity=0 THEN line.qty_sent
             ELSE line.qty_sent * line.package_sent
           END) AS deliverycount FROM ".TB_PREF."sales_order_details line
        WHERE order_no = ".db_escape($sales_order) . " AND trans_type = " .db_escape($trans_type);
    
    $result = db_query($sql, "could not query sales order detail count");
    $row = db_fetch($result);
    return $row;
}
?>