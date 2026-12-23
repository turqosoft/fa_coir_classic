<?php
/**********************************************************************
    Copyright (C) FrontAccounting, LLC.
	Released under the terms of the GNU General Public License, GPL,
	as published by the Free Software Foundation, either version 3
	of the License, or (at your option) any later version.
    This program is distributed in the hope that it will be useful,
    but WITHOUT ANY WARRANTY; without even the implied warranty ofwrite_sales_deliver
    MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
    See the License here <http://www.gnu.org/licenses/gpl-3.0.html>.
***********************************************************************/
/**********************************************************************
 YIS::Modified::05072016::Changed package_quantity_sent to stuffing_plan_details.package_sent - read_stuffing_plan(..)
 YIS::Modified::08062016::Handle service charge
 YIS::Modified::08072016::1.1.6	Do not create a new stuffing plan if one has already been created for an order - get_stuffing_plan_for_order($order_no),is_stuffing_plan_available($order_no)
 YIS::Modified::05102016::Req#84 - Save userid and datetime for save and update
 26032017::Ticket#207:Ability to select package in sales transactions
 18062017::Ticket#306-'auto' transactions getting overridden by actual reference numbers
 17072017::Ticket#336: Ability to generate custom document reference number for suppliers
 29092017::Ticket#432: Move Work Flow requests from Trigger to code
 19102017::Ticket#374: Ability to track Shipments
 08022018::Ticket#583: Stuffing against Sales order not updaing Quantity value if Package value greater than 0
 15062018::Ticket#773: Outward stock move not considering package quantity
 22062018::Ticket#781: Voiding Delivery not resetting the delivered package quantity in sales order
 02072018::Ticket#791: Fix issues with Stuffing against sales order and delivery against stuffing
 ***********************************************************************/


//-----------------------------------------------------------------------------
// insert/update sales delivery
//
//18062017::Ticket#306-'auto' transactions getting overridden by actual reference numbers
//17072017::Ticket#336: Ability to generate custom document reference number for suppliers
//19072017::Ticket#336: Ability to generate custom document reference number for suppliers
//29092017::Ticket#432: Move Work Flow requests from Trigger to code
//19102017::Ticket#374: Ability to track Shipments
//15062018::Ticket#773: Outward stock move not considering package quantity
//02072018::Ticket#791: Fix issues with Stuffing against sales order and delivery against stuffing
function write_sales_delivery(&$delivery,$bo_policy)
{
	global $Refs;
	$trans_no = $delivery->trans_no;
	if (is_array($trans_no)) $trans_no = key($trans_no);

	begin_transaction();
	$delivery->bo_policy = $bo_policy;
	hook_db_prewrite($delivery, ST_CUSTDELIVERY);

	$customer = get_customer($delivery->customer_id);
	$delivery_items_total = $delivery->get_items_total_dispatch();
	$freight_tax = $delivery->get_shipping_tax();

// mark sales order for concurrency conflicts check
	update_sales_order_version($delivery->src_docs);

	$tax_total = 0;
	$taxes = $delivery->get_taxes(); // all taxes with freight_tax

	foreach ($taxes as $taxitem) {
		$taxitem['Value'] =  round2($taxitem['Value'], user_price_dec());
		$tax_total +=  $taxitem['Value'];
	}
	
	//If this is a new transaction
// 	if ($trans_no == 0 && $delivery->reference != 'auto')
// 	{
//     	//YIS::Modified::03102016::Req#1a - Multiuser support
//     	/*
//     	 * Current reference may already be incremented because of insert from another user. So use the new reference
//     	 */
//     	$current_ref = get_next_reference(ST_CUSTDELIVERY);
//     	//error_log(sprintf(_("YIS::sales_order_db.inc::add_sales_order()::Current Reference***:: %s "), $current_ref));
//     	if ($delivery->reference != $current_ref)
//     	{
//     	    $delivery->reference = $current_ref;
//     	}
// 	}
	
	/* Insert/update the debtor_trans */
	$delivery_no = write_customer_trans(ST_CUSTDELIVERY, $trans_no, $delivery->customer_id,
		$delivery->Branch, $delivery->document_date, $delivery->reference,
		$delivery_items_total, 0,
		$delivery->tax_included ? 0 : $tax_total-$freight_tax,
		$delivery->freight_cost,
		$delivery->tax_included ? 0 : $freight_tax,
		$delivery->sales_type, $delivery->order_no,
		$delivery->ship_via, $delivery->due_date, 0, 0, $delivery->dimension_id,
	        $delivery->dimension2_id, $delivery->payment, $delivery->service_charge, $delivery->delivery_ref);

	if ($trans_no == 0) {
		$delivery->trans_no = array($delivery_no=>0);
	} else {
		void_gl_trans(ST_CUSTDELIVERY, $delivery_no, true);
		void_stock_move(ST_CUSTDELIVERY, $delivery_no);
		void_trans_tax_details(ST_CUSTDELIVERY, $delivery_no);
		delete_comments(ST_CUSTDELIVERY, $delivery_no);
	}

	foreach ($delivery->line_items as $line_no => $delivery_line) {
		$line_price = $delivery_line->line_price();
		$line_taxfree_price = get_tax_free_price_for_item($delivery_line->stock_id,
			$delivery_line->price, 0, $delivery->tax_included,
			$delivery->tax_group_array);

		$line_tax = get_full_price_for_item($delivery_line->stock_id, $delivery_line->price,
			0, $delivery->tax_included, $delivery->tax_group_array) - $line_taxfree_price;

		//if ($trans_no != 0) // Inserted 2008-09-25 Joe Hunt. This condition is removed after experience by Chaitanya
			$delivery_line->standard_cost = get_standard_cost($delivery_line->stock_id);
			
	//YIS::10062015::Save the actual package delivered for this delivery
			if ($delivery_line->package_quantity > 0) {
			    if ($delivery_line->package_quantity_dispatched > 0) {
    		      write_customer_trans_detail_item(ST_CUSTDELIVERY, $delivery_no, $delivery_line->stock_id,
        			$delivery_line->item_description, $delivery_line->qty_dispatched, $delivery_line->package_quantity_dispatched,
        			$delivery_line->line_price(), $line_tax,
        			$delivery_line->discount_percent, $delivery_line->standard_cost, $delivery_line->marks, $delivery_line->src_id,
        			$trans_no ? $delivery_line->id : 0, $delivery_line->packages);
			    }
			} else {
			    if ($delivery_line->qty_dispatched > 0) {
    			    write_customer_trans_detail_item(ST_CUSTDELIVERY, $delivery_no, $delivery_line->stock_id,
    			            $delivery_line->item_description, $delivery_line->qty_dispatched, 0,
    			            $delivery_line->line_price(), $line_tax,
    			            $delivery_line->discount_percent, $delivery_line->standard_cost, $delivery_line->marks, $delivery_line->src_id,
    			            $trans_no ? $delivery_line->id : 0, $delivery_line->packages);
			    }
			}
	// Now update sales_order_details for the quantity delivered
// 		if ($delivery_line->qty_old != $delivery_line->qty_dispatched)
// 			update_parent_line(ST_CUSTDELIVERY, $delivery_line->src_id, $delivery_line->qty_dispatched-$delivery_line->qty_old);
		
		//YIS::10062015::Modified to call the new function where package qty also can be updated, commented the above call
		
        $qty_dispatched = 0;
	   //15062018::Ticket#773: Outward stock move not considering package quantity
	    if ($delivery_line->package_quantity > 0)
	    {
	       $qty_dispatched = $delivery_line->package_quantity_dispatched * $delivery_line->qty_dispatched;
	    } else {
	       $qty_dispatched = $delivery_line->qty_dispatched;
	    }
	    
	    if ($delivery_line->qty_old != $delivery_line->qty_dispatched && $qty_dispatched != 0)
	    {
	        update_parent_line_pkg(ST_CUSTDELIVERY, $delivery_line->src_id, $delivery_line->qty_dispatched-$delivery_line->qty_old,
	                $delivery_line->package_quantity_dispatched);
	    }

// 		if ($delivery_line->qty_dispatched != 0) {
// 			add_stock_move_customer(ST_CUSTDELIVERY, $delivery_line->stock_id, $delivery_no,
// 				$delivery->Location, $delivery->document_date, $delivery->reference,
// 				-$delivery_line->qty_dispatched, $delivery_line->standard_cost,1,
// 				$line_price, $delivery_line->discount_percent);
	    if ($qty_dispatched != 0) {
	    //if ($delivery_line->qty_dispatched != 0) {
	        add_stock_move_customer(ST_CUSTDELIVERY, $delivery_line->stock_id, $delivery_no,
	                $delivery->Location, $delivery->document_date, $delivery->reference,
	                -$qty_dispatched, $delivery_line->standard_cost,1,
	                $line_price, $delivery_line->discount_percent);
	        
	        error_log("sales_delivery_db.inc::write_sales_delivery()::standard_cost:: " . $delivery_line->standard_cost);
	        
			$stock_gl_code = get_stock_gl_code($delivery_line->stock_id);

			/* insert gl_trans to credit stock and debit cost of sales at standard cost*/
			if (is_inventory_item($delivery_line->stock_id) && $delivery_line->standard_cost != 0) {

				/*first the cost of sales entry*/
				// 2008-08-01. If there is a Customer Dimension, then override with this,
				// else take the Item Dimension (if any)
				$dim = ($delivery->dimension_id != $customer['dimension_id'] ? $delivery->dimension_id :
					($customer['dimension_id'] != 0 ? $customer["dimension_id"] : $stock_gl_code["dimension_id"]));
				$dim2 = ($delivery->dimension2_id != $customer['dimension2_id'] ? $delivery->dimension2_id :
					($customer['dimension2_id'] != 0 ? $customer["dimension2_id"] : $stock_gl_code["dimension2_id"]));

				add_gl_trans_std_cost(ST_CUSTDELIVERY, $delivery_no,
					$delivery->document_date, $stock_gl_code["cogs_account"], $dim, $dim2, "",
				        $delivery_line->standard_cost * $qty_dispatched,
					PT_CUSTOMER, $delivery->customer_id,
					"The cost of sales GL posting could not be inserted");

				/*now the stock entry*/

				add_gl_trans_std_cost(ST_CUSTDELIVERY, $delivery_no, $delivery->document_date,
					$stock_gl_code["inventory_account"], 0, 0, "",
				        (-$delivery_line->standard_cost * $qty_dispatched),
					PT_CUSTOMER, $delivery->customer_id,
					"The stock side of the cost of sales GL posting could not be inserted");

			} /* end of if GL and stock integrated and standard cost !=0 */

		} /*quantity dispatched is more than 0 */
	} /*end of order_line loop */
	
	//29092017::Ticket#432: Move Work Flow requests from Trigger to code
	if ($delivery->reference != 'auto')
	{
	    add_wf_request(ST_CUSTDELIVERY, $delivery_no, $delivery->customer_id, $delivery->dimension_id);
	}
	

	if ($bo_policy == 0) {
		// if cancelling any remaining quantities
		close_sales_order($delivery->order_no);
	}

	// taxes - this is for printing purposes
	foreach ($taxes as $taxitem) {
		if ($taxitem['Net'] != 0) {
				$ex_rate = get_exchange_rate_from_home_currency(get_customer_currency($delivery->customer_id), $delivery->document_date);
    		    add_trans_tax_details(ST_CUSTDELIVERY, $delivery_no, $taxitem['tax_type_id'],
				$taxitem['rate'], $delivery->tax_included, $taxitem['Value'],
				$taxitem['Net'], $ex_rate, $delivery->document_date, $delivery->reference );
		}
	}

	//Comment::Rosh::Modified::12032014::Save the Miscellaneous details::Misc was added part of sales invoice changes
	//add_comments(ST_CUSTDELIVERY, $delivery_no, $delivery->document_date, $delivery->Comments);
	add_comments(ST_CUSTDELIVERY, $delivery_no, $delivery->document_date, $delivery->Comments, $delivery->Misc);

	if ($trans_no == 0) {
			$Refs->save(ST_CUSTDELIVERY, $delivery_no, $delivery->reference);
			//19072017::Ticket#336: Ability to generate custom document reference number for suppliers
			$Refs->save_cust(ST_CUSTDELIVERY, $delivery_no, $delivery->reference, $delivery->customer_id);
			
	}

	hook_db_postwrite($delivery, ST_CUSTDELIVERY);
	commit_transaction();

	return $delivery_no;
}

//--------------------------------------------------------------------------------------------------
function adjust_shipping_charge(&$delivery, $trans_no)
{
  	$sql = "SELECT sum(ov_freight) as freight FROM ".TB_PREF."debtor_trans WHERE order_ = $trans_no AND type = " . ST_CUSTDELIVERY . " AND debtor_no = " . $delivery->customer_id;
  	$result = db_query($sql, "Can not find delivery notes");
  	$row = db_fetch_row($result);
  	if (!$row[0]) $freight = 0;
  	else $freight = $row[0];
  	if ($freight < $delivery->freight_cost) $delivery->freight_cost = $delivery->freight_cost - $freight;
  	else $delivery->freight_cost = 0;
}

//--------------------------------------------------------------------------------------------------
//22062018::Ticket#781: Voiding Delivery not resetting the delivered package quantity in sales order
function void_sales_delivery($type, $type_no, $transactions=true)
{
	if ($transactions)
		begin_transaction();

	hook_db_prevoid($type, $type_no);

	void_gl_trans($type, $type_no, true);

	// reverse all the changes in the sales order
	$items_result = get_customer_trans_details($type, $type_no);

	$order = get_customer_trans_order($type, $type_no);

	if ($order) {
		$auto = (get_reference(ST_SALESORDER, $order) == "auto");
		while ($row = db_fetch($items_result)) {
			//update_parent_line(ST_CUSTDELIVERY, $row['src_id'], -$row['quantity'], $auto);
			update_parent_line(ST_CUSTDELIVERY, $row['src_id'], -$row['quantity'], $auto, -$row['package_quantity']);
		}
	}

	// clear details after they've been reversed in the sales order
	void_customer_trans_details($type, $type_no);

	void_trans_tax_details($type, $type_no);

	void_cust_allocations($type, $type_no);

	// do this last because other voidings can depend on it
	// DO NOT MOVE THIS ABOVE VOIDING or we can end up with trans with alloc < 0
	void_customer_trans($type, $type_no);

	if ($transactions)
		commit_transaction();
}

//30092017::Ticket#428:Split sales delivery into 2 steps - Stuffing + Delivery
function write_stuffing(&$stuffing)
{
    global $Refs;
    $trans_no = $stuffing->trans_no;
    if (is_array($trans_no)) $trans_no = key($trans_no);
    begin_transaction();
    
    $customer = get_customer($stuffing->customer_id);
    
    //Insert/update stuffing
    $stuffing_no = stuffing($stuffing->order_no, $stuffing->reference, $stuffing->Comments, $stuffing->document_date, $stuffing->Location, $trans_no);
    
    //Insert/update stuffing details
    foreach ($stuffing->line_items as $line_no => $stuffing_line)
    {
        if ($stuffing_line->package_quantity > 0) {
            if ($stuffing_line->package_quantity_dispatched > 0) {
                stuffing_detail_item($stuffing_no, $stuffing_line->id, $stuffing_line->stock_id, $stuffing_line->item_description,
                        $stuffing_line->package_quantity, $stuffing_line->package_quantity_dispatched, $stuffing_line->packages,
                        $stuffing_line->quantity, $stuffing_line->quantity, $stuffing_line->units,
                        $stuffing_line->marks, $trans_no);
            }
        } else {
            if ($stuffing_line->qty_dispatched > 0) {
                stuffing_detail_item($stuffing_no, $stuffing_line->id, $stuffing_line->stock_id, $stuffing_line->item_description,
                        0, 0, $stuffing_line->packages,
                        $stuffing_line->quantity, $stuffing_line->qty_dispatched, $stuffing_line->units,
                        $stuffing_line->marks, $trans_no);
            }
        }
    }
    add_wf_request(ST_STUFFING, $stuffing_no, $stuffing->customer_id, $stuffing->dimension_id);
    
    if ($trans_no == 0) {
        $Refs->save(ST_STUFFING, $stuffing_no, $stuffing->reference);
        //$Refs->save_cust(ST_STUFFING, $stuffing_no, $stuffing->reference, $stuffing->customer_id);
    }
    
    commit_transaction();
    return $stuffing_no;
}
//30092017::Ticket#428:Split sales delivery into 2 steps - Stuffing + Delivery
function stuffing($order_no, $reference, $comments, $stuffing_date, $loc_code, $trans_no=0)
{
    $new = $trans_no == 0;
    
    if ($stuffing_date == "")
    {
        $SQLStuffingDate = "0000-00-00";
    } else
    {
        $SQLStuffingDate = date2sql($stuffing_date);
    }
    
    if ($new)
    {
        $sql = "INSERT INTO ".TB_PREF."stuffing (tran_date, reference, order_, loc_code, memo_, created_by, created_at) 
            VALUES ('$SQLStuffingDate', ".db_escape($reference).",".db_escape($order_no).", ".db_escape($loc_code).", "
                    .db_escape($comments).", " .$_SESSION["wa_current_user"]->user . ",now())";
    } else {
        $sql = "UPDATE ".TB_PREF."stuffing SET
        tran_date='$SQLStuffingDate',
        reference=".db_escape($reference).", memo_=".db_escape($comments).", order_=".db_escape($order_no).", loc_code =".db_escape($loc_code).", 
		updated_by = " .$_SESSION["wa_current_user"]->user. ",
		updated_at = now()
		WHERE stuffing_id =".db_escape($trans_no);
    }
    
    error_log(sprintf(_("YIS::sales_delivery_db.inc::stuffing()::SQL:: %s "), $sql));
    db_query($sql, "The Stuffing record could not be inserted/updated");
            
    if ($new)
    {
        $stuffing_id = db_insert_id();
        return $stuffing_id;
    }
}

//30092017::Ticket#428:Split sales delivery into 2 steps - Stuffing + Delivery
//08022018::Ticket#583: Stuffing against Sales order not updaing Quantity value if Package value greater than 0
function stuffing_detail_item($stuffing_no, $order_line_id, $stock_id, $item_description, 
        $pack_quantity, $pack_quantity_dispatched, $pack_unit, 
        $quantity, $quantity_dispatched, $units,
        $marks, $trans_no=0)
{
    $new = $trans_no==0;
    if (!$new)
    {
        $sql = "UPDATE ".TB_PREF."stuffing_details SET
            stuffing_id=".db_escape($trans_no).",
			stock_id=".db_escape($stock_id).",
            description=".db_escape($item_description).",
			package_quantity=$pack_quantity,
			package_quantity_stuffed=$pack_quantity_dispatched,
			packages=".db_escape($pack_unit).",
			quantity=$quantity,
			quantity_stuffed=$quantity_dispatched,
			units=".db_escape($units).",
            marks=".db_escape($marks)." WHERE
			id=".db_escape($stuffing_no);
    } else {
        $sql = "INSERT INTO ".TB_PREF."stuffing_details (
            stuffing_id, stock_id, description, quantity, package_quantity, quantity_stuffed, package_quantity_stuffed, units, packages, marks)
			VALUES (".db_escape($stuffing_no).", ".db_escape($stock_id).", ".db_escape($item_description).", ".db_escape($quantity).",".db_escape($pack_quantity).", ".db_escape($quantity_dispatched).", ".db_escape($pack_quantity_dispatched).", ".db_escape($units).", ".db_escape($pack_unit).", ".db_escape($marks).")";
    }
    error_log(sprintf(_("YIS::sales_delivery_db.inc::stuffing_detail_item()::SQL:: %s "), $sql));
    db_query($sql, "The stuffing details could not be added/updated");
    
//     $sql = "UPDATE ".TB_PREF."sales_order_details SET
//             qty_stuffed=qty_stuffed+".db_escape($quantity_dispatched).",
// 			package_stuffed=package_stuffed+".db_escape($pack_quantity_dispatched)." WHERE
// 			id=".db_escape($order_line_id);
//Do not update Quantity stuffed, incrementing it multiple times will increment the overall quantity into double.
//Increment Quantity only if ordered package quantity == 0

    if ($pack_quantity == 0 && $pack_quantity_dispatched == 0)
    {
        $sql = "UPDATE ".TB_PREF."sales_order_details SET
    			qty_stuffed = qty_stuffed +".db_escape($quantity_dispatched)." WHERE
    			id=".db_escape($order_line_id);
    } else {
        $sql = "UPDATE ".TB_PREF."sales_order_details SET
			package_stuffed=package_stuffed+".db_escape($pack_quantity_dispatched).", qty_stuffed = ".db_escape($quantity_dispatched)." WHERE
			id=".db_escape($order_line_id);
    }
    error_log(sprintf(_("YIS::sales_delivery_db.inc::stuffing_detail_item()::SQL:: %s "), $sql));
    db_query($sql, "The stuffing details could not be added/updated in sales order line.");
}
    
function get_stuffing($trans_no=0, $order_no=0)
{
    $sql = "Select * FROM ".TB_PREF."stuffing WHERE 1=1";
    
    if ($trans_no > 0)
    {
        $sql .= " AND stuffing_id =".db_escape($trans_no);
    }
    if ($order_no> 0)
    {
        $sql .= " AND order_ =".db_escape($order_no);
    }
    
    error_log(sprintf(_("YIS::sales_delivery_db.inc::get_stuffing()::SQL:: %s "), $sql));
    $result = db_query($sql, "Cannot retreive a stuffing");
    return db_fetch($result);
    //return db_fetch_row($result);
}

function get_stuffing_details($trans_no=0, $order_no=0)
{
    $sql = "SELECT ".TB_PREF."stuffing_details.*
        FROM ".TB_PREF."stuffing_details
		WHERE 1=1";
    
    if ($trans_no > 0)
    {
        $sql .= " AND stuffing_id =".db_escape($trans_no);
    }
    if ($order_no> 0)
    {
        $sql .= " AND order_ =".db_escape($order_no);
    }
    
    return db_query($sql, "The stuffing details could not be queried");
}

//02102017::Ticket#428:Split sales delivery into 2 steps - Stuffing + Delivery
function get_sql_for_stuffing()
{
    $sql = "SELECT ".TB_PREF."stuffing.*, ".TB_PREF."stuffing_details.*, sorder.reference as orderref
        FROM ".TB_PREF."stuffing, ".TB_PREF."stuffing_details, ".TB_PREF."sales_orders sorder
		WHERE ".TB_PREF."stuffing_details.stuffing_id = ".TB_PREF."stuffing.stuffing_id AND sorder.order_no = ".TB_PREF."stuffing.order_";

    $data_after = date2sql($_POST['StuffingAfterDate']);
    $date_before = date2sql($_POST['StuffingToDate']);
    
    $sql .= " AND ".TB_PREF."stuffing.tran_date >= '$data_after'";
    $sql .= " AND ".TB_PREF."stuffing.tran_date <= '$date_before'";
    
    if (isset($_POST['StockLocation']) && $_POST['StockLocation'] != ALL_TEXT)
    {
        $sql .= " AND loc_code = ".db_escape($_POST['StockLocation']);
    }
    if (isset($_POST['OrderNumber']) && strlen($_POST['OrderNumber']) > 0)
    {
        $sql .= " AND order_ = ".db_escape($_POST['OrderNumber']);
    }
    if (isset($_POST['OrderReference']) && strlen($_POST['OrderReference']) > 0)
    {
        $sql .= " AND sorder.reference  LIKE ".db_escape("%" . $_POST['OrderReference'] . "%");
    }
    
    if (isset($_POST['SelectStockFromList']) && $_POST['SelectStockFromList'] != ALL_TEXT)
    {
        $sql .= " AND stock_id=".db_escape($_POST['SelectStockFromList']);
    }
    
//     if (isset($_POST['StuffingId']))
//     {
//         $sql .= " AND stuffing_id = ".db_escape($_POST['StuffingId']);
//     }
    
    error_log(sprintf(_("!!!!!!!!!!!!YIS::sales_delivery_db.inc::get_sql_for_stuffing()::SQL::: %s"), $sql));
    return $sql;
    
}

/*
 * Stuffing plan enhancements
 * YIS::Added::29092016
 */
//YIS::Modified::05072016::Added stuffing quantity - package_quantity_dispatched
//-----------------------------------------------------------------------------
// insert/update stuffing plan
//
function write_stuffing_plan(&$splan)
{
    global $Refs;
    $trans_no = $splan->trans_no;
    if (is_array($trans_no)) $trans_no = key($trans_no);
    begin_transaction();

    $customer = get_customer($splan->customer_id);

    /* Insert/update the stuffing plan */
    $stuffing_plan_no = stuffing_plan($splan->order_no, $splan->reference, $splan->Comments,
            $splan->document_date,
            $splan->container_height,
            $splan->container_width,
            $splan->container_depth,
            $splan->space_availability, $splan->packing_correction,
            $splan->stuffing_date, $splan->stuffing_correction, $trans_no);

    foreach ($splan->line_items as $line_no => $stuffing_line) {
        stuffing_plan_detail_item($stuffing_plan_no, $stuffing_line->stock_id, $stuffing_line->package_quantity,
                $stuffing_line->package_quantity_dispatched, $stuffing_line->units, $stuffing_line->package_height, $stuffing_line->package_width, $stuffing_line->package_length, $stuffing_line->id, $trans_no);

    } /*end of order_line loop */
    
    if ($splan->reference != 'auto')
    {
        add_wf_request(ST_STUFFING, $stuffing_plan_no, $splan->customer_id, $splan->dimension_id);
    }
    
    commit_transaction();

    return $stuffing_plan_no;

}

// function stuffing_plan($trans_type, $trans_no, $debtor_no, $BranchNo,
// 		$date_, $reference, $Total, $discount=0, $Tax=0, $Freight=0, $FreightTax=0,
// 		$sales_type=0, $order_no=0, $ship_via=0, $due_date="",
// 		$AllocAmt=0, $rate=0)
//YIS::Modified::05102016::Req#84 - Save userid and datetime for save and update
function stuffing_plan($order_no, $reference, $comments,
        $date_, $container_height, $container_width, $container_depth, $space_availability, $packing_correction, $stuffing_date, $stuffing_correction, $plan_no=0)
{
    $new = $plan_no==0;

    $SQLDate = date2sql($date_);
    if ($stuffing_date == "")
        $SQLStuffingDate = "0000-00-00";
        else
            $SQLStuffingDate = date2sql($stuffing_date);

            if ($new)
            {
                $sql = "INSERT INTO ".TB_PREF."stuffing_plan (
		order_no, reference, comments,
		planned_date, delivery_date, container_height, container_width, container_depth, container_capacity, packing_correction, stuffing_correction, created_by, created_at
		) VALUES (".db_escape($order_no).", ".db_escape($reference).",".db_escape($comments).",
		'$SQLDate', '$SQLStuffingDate', ".db_escape($container_height).",
		".db_escape($container_width).", ".db_escape($container_depth).", ".db_escape($space_availability).",
		".db_escape($packing_correction).",
		".db_escape($stuffing_correction). "," .$_SESSION["wa_current_user"]->user . ",now())";
            } else {	// may be optional argument should stay unchanged ?
                $sql = "UPDATE ".TB_PREF."stuffing_plan SET
                planned_date='$SQLDate', delivery_date='$SQLStuffingDate',
                reference=".db_escape($reference).", comments=".db_escape($comments).", container_height=".db_escape($container_height).", container_width=".db_escape($container_width).",
		container_depth=".db_escape($container_depth).",
		container_capacity=".db_escape($space_availability).",
		packing_correction=".db_escape($stuffing_correction).",
		updated_by = " .$_SESSION["wa_current_user"]->user. ",
		updated_at = now()
		WHERE plan_no=".db_escape($plan_no);
            }

            db_query($sql, "The Stuffing plan record could not be inserted/updated");

            if ($new)
                $plan_no = db_insert_id();
                return $plan_no;
}

//YIS::Modified::05072016::Added stuffing quantity
function stuffing_plan_detail_item($plan_no, $stock_id, $pack_quantity,
        $pack_quantity_dispatched, $pack_unit, $pack_height, $pack_width, $pack_length, $line_id=0, $trans_no=0)
{

    $new = $trans_no==0;
    //if ($line_id!=0)
    if (!$new)
        $sql = "UPDATE ".TB_PREF."stuffing_plan_details SET
			stk_code=".db_escape($stock_id).",
			package_qty=$pack_quantity,
			package_sent=package_sent+$pack_quantity_dispatched,
			package_unit=".db_escape($pack_unit).",
			package_height=$pack_height,
			package_width=$pack_width,
			package_length=$pack_length"

			." WHERE
			id=".db_escape($line_id);
			else
			    $sql = "INSERT INTO ".TB_PREF."stuffing_plan_details (plan_no, order_line_id,
				stk_code, package_qty, package_unit, package_height, package_width, package_length)
			VALUES (".db_escape($plan_no).", ".db_escape($line_id).", ".db_escape($stock_id).", $pack_quantity, ".db_escape($pack_unit).", $pack_height, $pack_width, $pack_length )";

			    error_log(sprintf(_("YIS::sales_delivery_db.inc::stuffing_plan_detail_item()::SQL:: %s "), $sql));
			    
			    db_query($sql, "The stuffing plan detail could not be written");
}


function get_sql_for_stuffing_plan_view($selected_customer, $from='', $to='', $ref='', $orderno=0, $customer_id=ALL_TEXT)
{
    $fromdate = db_escape(date2sql($from));
    $todate = db_escape(date2sql($to));

    $sql = "SELECT stf.plan_no,stf.reference, stf.planned_date, stf.order_no,sorder.ord_date, stf.delivery_date, debtor.name,branch.br_name
		
		FROM ".TB_PREF."stuffing_plan as stf, "
		        .TB_PREF."sales_orders as sorder, "
		                .TB_PREF."debtors_master as debtor, "
		                        .TB_PREF."cust_branch as branch
			WHERE sorder.order_no = stf.order_no
			AND sorder.debtor_no = debtor.debtor_no
			AND sorder.branch_code = branch.branch_code
			AND debtor.debtor_no = branch.debtor_no";

		                        if ($ref != "")
		                        {
		                            // search orders with reference like
		                            $number_like = "%".$ref."%";
		                            $sql .= " AND stf.reference LIKE ".db_escape($number_like);
		                        }
		                        if ($orderno != 0)
		                        {
		                            $sql .= " AND stf.order_no = ".db_escape($orderno);
		                        }

		                        if ($selected_customer != -1)
		                            $sql .= " AND sorder.debtor_no=".db_escape($selected_customer);

		                            $sql .= " AND stf.planned_date >= " . $fromdate . " AND stf.planned_date <= " . $todate;

		                            $sql .= " AND stf.plan_executed = 0";

		                            // 	$sql .= " GROUP BY sorder.order_no,
		                            // 					sorder.debtor_no,
		                            // 					sorder.branch_code";
		                            return $sql;
}

function get_stuffing_plan($trans_id)
{
    //	$sql = "SELECT stf.plan_no,stf.reference, stf.planned_date, stf.order_no,sorder.ord_date, sorder.debtor_no, sorder.branch_code, stf.delivery_date, debtor.name,branch.br_name,
    // 	$sql = "SELECT stf.*,sorder.ord_date, sorder.debtor_no, sorder.branch_code, stf.delivery_date, debtor.name,branch.br_name,
    // 			debtor.address
    $sql = "SELECT stf.*,sorder.ord_date, sorder.debtor_no, sorder.branch_code, stf.delivery_date, debtor.name,branch.br_name, debtor.address, debtor.curr_code, debtor.payment_terms, debtor.sales_type, debtor.discount

		FROM ".TB_PREF."stuffing_plan as stf, "
		        .TB_PREF."sales_orders as sorder, "
		                .TB_PREF."debtors_master as debtor, "
		                        .TB_PREF."cust_branch as branch
			WHERE sorder.order_no = stf.order_no
			AND sorder.debtor_no = debtor.debtor_no
			AND sorder.branch_code = branch.branch_code
			AND debtor.debtor_no = branch.debtor_no";

		                        $sql .= " AND stf.plan_no =".db_escape($trans_id);

		                        $result = db_query($sql, "Cannot retreive a stuffing plan");

		                        if (db_num_rows($result) == 0) {
		                            // can't return nothing
		                            display_db_error("no stuffing plan found for given params", $sql, true);
		                            exit;
		                        }

		                        if (db_num_rows($result) > 1) {
		                            // can't return multiple
		                            display_db_error("duplicate stuffing plans found for given params", $sql, true);
		                            exit;
		                        }

		                        $row = db_fetch($result);
		                        return $row;

}

//YIS::Added::05072016::Check if a passed stuffing plan number is valid
function is_valid_stuffing_plan($trans_id)
{
    $sql = "Select * FROM ".TB_PREF."stuffing_plan WHERE";
    $sql .= " plan_no =".db_escape($trans_id);

    //error_log(sprintf(_("YIS::sales_delivery_db.inc::is_valid_stuffing_plan()::SQL:: %s "), $sql));

    $result = db_query($sql, "Cannot retreive a stuffing plan");
    if (db_num_rows($result) == 0) {
        //error_log(sprintf(_("YIS::sales_delivery_db.inc::is_valid_stuffing_plan()::Result:: %s "), "FALSE"));
        return false;
    } else {
        //error_log(sprintf(_("YIS::sales_delivery_db.inc::is_valid_stuffing_plan()::Result:: %s "), "TRUE"));
        return true;
    }
}

//YIS::Added::08072016::Get the stuffing plan associated with an order
function get_stuffing_plan_for_order($order_no)
{
    $sql = "Select * FROM ".TB_PREF."stuffing_plan WHERE";
    $sql .= " order_no =".db_escape($order_no);

    error_log(sprintf(_("YIS::sales_delivery_db.inc::is_valid_stuffing_plan()::SQL:: %s "), $sql));
    return db_query($sql, "Cannot retreive a stuffing plan");
}

//YIS::Added::08072016::1.1.6	Do not create a new stuffing plan if one has already been created for an order
function is_stuffing_plan_available($order_no)
{
    $sql = "Select * FROM ".TB_PREF."stuffing_plan WHERE";
    $sql .= " order_no =".db_escape($order_no);
    error_log(sprintf(_("YIS::sales_delivery_db.inc::is_stuffing_plan_available()::SQL:: %s "), $sql));
    $result = db_query($sql, "Cannot retreive a stuffing plan");

    if (db_num_rows($result) == 0) {
        error_log(sprintf(_("YIS::sales_delivery_db.inc::is_valid_stuffing_plan()::Result:: %s "), "FALSE"));
        return false;
    } else {
        error_log(sprintf(_("YIS::sales_delivery_db.inc::is_valid_stuffing_plan()::Result:: %s "), "TRUE"));
        return true;
    }

}

function get_stuffing_plan_details($trans_id)
{
    if (!is_array($trans_id))
        $trans_id = array( 0=>$trans_id );

        $sql = "SELECT ".TB_PREF."stuffing_plan_details.*,sod.quantity as ordered_quantity,sod.qty_sent as quantity_sent, sod.package_sent as package_quantity_sent,
		".TB_PREF."stock_master.description As StockDescription,
		".TB_PREF."stock_master.units, ".TB_PREF."stock_master.packages, ".TB_PREF."stock_master.mb_flag, ".TB_PREF."stock_category.description AS category_description, ".TB_PREF."stock_category.hscode
		FROM ".TB_PREF."stuffing_plan_details, ".TB_PREF."stock_master, ".TB_PREF."stock_category, ".TB_PREF."sales_order_details sod
		WHERE (";

        $tr=array();
        foreach ($trans_id as $trans_no)
            $tr[] = 'plan_no='.db_escape($trans_no);

            $sql .= implode(' OR ', $tr);


            $sql.=	") AND ".TB_PREF."stock_master.stock_id=".TB_PREF."stuffing_plan_details.stk_code AND ".TB_PREF."stock_category.category_id=".TB_PREF."stock_master.category_id AND sod.id=".TB_PREF."stuffing_plan_details.order_line_id
		ORDER BY id";
            return db_query($sql, "The stuffing plan details could not be queried");
}

//YIS::Modified::05072016::Changed package_quantity_sent to stuffing_plan_details.package_sent
function read_stuffing_plan($plan_no, &$stuffing_plan)
{
    $myrow = get_stuffing_plan($plan_no);

    //$stuffing_plan->trans_type = $myrow['trans_type'];
    $stuffing_plan->trans_type = ST_STUFFING;

    $version = 0;
    //$stuffing_plan->trans_no = array($plan_no=> $myrow["version"]);
    $stuffing_plan->trans_no = array($plan_no=> $version);

    //$stuffing_plan->trans_no = $myrow["plan_no"];

    $stuffing_plan->order_no = $myrow["order_no"];


    $stuffing_plan->set_customer($myrow["debtor_no"], $myrow["name"],
            $myrow["curr_code"], $myrow["discount"], $myrow["payment_terms"]);

    $stuffing_plan->set_branch($myrow["branch_code"], 0, '', '');

    $stuffing_plan->set_sales_type($myrow["sales_type"], get_sales_type_name($myrow["sales_type"]));

    //$stuffing_plan->set_location($myrow["from_stk_loc"], $myrow["location_name"]);

    //$stuffing_plan->set_delivery($myrow["ship_via"], $myrow["deliver_to"],  $myrow["delivery_address"], $myrow["freight_cost"]);

    //$stuffing_plan->cust_ref = $myrow["customer_ref"];
    //$stuffing_plan->sales_type =$myrow["order_type"];
    $stuffing_plan->reference = $myrow["reference"];
    $stuffing_plan->Comments = $myrow["comments"];
    // 	$stuffing_plan->due_date = sql2date($myrow["delivery_date"]);
    // 	$stuffing_plan->document_date = sql2date($myrow["ord_date"]);
    $stuffing_plan->stuffing_date = sql2date($myrow["delivery_date"]);
    $stuffing_plan->document_date = sql2date($myrow["planned_date"]);

    $stuffing_plan->container_height = $myrow["container_height"];
    $stuffing_plan->container_width = $myrow["container_width"];
    $stuffing_plan->container_depth = $myrow["container_depth"];

    $stuffing_plan->space_availability = $myrow["container_capacity"];
    $stuffing_plan->packing_correction = $myrow["packing_correction"];
    $stuffing_plan->stuffing_correction = $myrow["stuffing_correction"];

    $result = get_comments(ST_STUFFING, $plan_no);
    $num = db_num_rows($result);
    if ($num > 0) {
        $myrow = db_fetch($result);
        $stuffing_plan->Comments = $myrow["memo_"];
        $stuffing_plan->Misc = $myrow["misc_"];
    }


    $result = get_stuffing_plan_details($plan_no);
    if (db_num_rows($result) > 0)
    {
        $line_no=0;
        while ($myrow = db_fetch($result))
        {
            $stuffing_plan->add_to_stuffing_cart($line_no,$myrow["stk_code"],$myrow["ordered_quantity"], $myrow["package_qty"],
                    0, 0,
                    $myrow["quantity_sent"], $myrow["package_sent"], 0, $myrow["StockDescription"], '', $myrow["id"], 0, 0, $myrow["package_height"],$myrow["package_width"],$myrow["package_length"]);
            $line_no++;
        }
    }

    return true;
}
?>