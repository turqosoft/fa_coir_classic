<?php
/**********************************************************************
    Flamingo
    04082016::#60 - Charges to be deducted from PO
    06032017::Show project information
    20032017::Enabled Misc for terms and conditions
    10042017::Ticket#251-Ability to change Supplier while editing Purchase Order
    13042017::Ticket#252 - Enter round of amount, freight cost in Purchase transactions
    01072017::Ticket#325: Purchase Order - Required by should be moved to header
    17072017::Ticket#336: Ability to generate custom document reference number for suppliers
    27072017::Ticket#360: Capture item weight in Purchase transactions
    03082017::Ticket#364: Clone a PO - Unable to modify quantity and Ref. not changing to standard convention
    09092017::Ticket#402: Unable to modify quantity and price in New Service Invoice
    18092017::Ticket#398: Show tax rate against each row item for Sales and Purchase transactions.
    05102017::Ticket#438: Clone a Purchase Order - Throwing error "You are attempting to make the quantity ordered a quantity less than has already been
    17052018::Ticket#715: Passing charges not saved correctly in PO
    16092019::Feature#101::v3 Enhancement - Packing & Stuffing
***********************************************************************/

include_once($path_to_root . "/purchasing/includes/purchasing_db.inc");

//--------------------------------------------------------------------------------------------------
/*
 * 06032017::Show project details
 * 20032017::Enabled Misc for terms and conditions
 * 13042017::Ticket#252 - Enter round of amount, freight cost in Purchase transactions
 * 01072017::Ticket#325: Purchase Order - Required by should be moved to header
 */
function copy_from_cart()
{
	$cart = &$_SESSION['PO'];

	$_POST['supplier_id'] = $cart->supplier_id;
	$_POST['OrderDate'] = $cart->orig_order_date;
	
	$_POST['req_del_date'] = $cart->req_del_date;
	
	if ($cart->trans_type==ST_SUPPINVOICE)
		$_POST['due_date'] = $cart->due_date;
    $_POST['supp_ref'] = $cart->supp_ref;
    $_POST['ref'] = $cart->reference;
	$_POST['Comments'] = $cart->Comments;
    $_POST['StkLocation'] = $cart->Location;
    $_POST['delivery_address'] = $cart->delivery_address;
    
    $_POST['dimension_id'] = $cart->dimension_id;
    
    $_POST['Misc'] = $cart->Misc;
    
    $_POST['service_chrage'] = $cart->service_charge;
    $_POST['landing_passing'] = $cart->passing_charge;
    
    $_POST['freight_cost'] = $cart->freight_cost;
    $_POST['roundoff'] = $cart->roundoff;
}

/*
 * 06032017::Show project details
 * 20032017::Enabled Misc for terms and conditions
 * 13042017::Ticket#252 - Enter round of amount, freight cost in Purchase transactions
 * 01072017::Ticket#325: Purchase Order - Required by should be moved to header
 * 17052018::Ticket#715: Passing charges not saved correctly in PO
 */
function copy_to_cart()
{
	$cart = &$_SESSION['PO'];

	$cart->supplier_id = $_POST['supplier_id'];
	$cart->orig_order_date = $_POST['OrderDate'];
	
	$cart->req_del_date = $_POST['req_del_date'];
	
    $cart->due_date = $_POST['due_date'];
    //$cart->req_del_date= $_POST['due_date'];
		
	$cart->reference = $_POST['ref'];
	$cart->supp_ref = $_POST['supp_ref'];
	$cart->Comments = $_POST['Comments'];
	$cart->Location = $_POST['StkLocation'];
	$cart->delivery_address = $_POST['delivery_address'];
	
	$cart->dimension_id = $_POST['dimension_id'];

    $cart->Misc = $_POST['Misc'];
    
    $cart->service_charge = input_num('service_chrage');
    $cart->passing_charge = input_num('landing_passing');
    
    $cart->freight_cost = input_num('freight_cost');
    $cart->roundoff = input_num('roundoff');
}
// ------------------------------------------------------------------------------

function get_supplier_details_to_order(&$order, $supplier_id)
{
	$sql = "SELECT curr_code, supp_name, tax_group_id, supp.tax_included,
			supp.credit_limit - Sum(IFNULL(ov_amount + ov_gst + ov_discount,0)) as cur_credit,
				terms.terms, terms.days_before_due, terms.day_in_following_month
		FROM ".TB_PREF."suppliers supp
			 LEFT JOIN ".TB_PREF."supp_trans trans ON supp.supplier_id = trans.supplier_id
			 LEFT JOIN ".TB_PREF."payment_terms terms ON supp.payment_terms=terms.terms_indicator
		WHERE supp.supplier_id = ".db_escape($supplier_id)."
		GROUP BY
			  supp.supp_name";

	$result = db_query($sql, "The supplier details could not be retreived");

	$myrow = db_fetch($result);
	$order->credit = $myrow["cur_credit"];
	$order->terms = array(
		'description' => $myrow['terms'],
		'days_before_due' => $myrow['days_before_due'],
		'day_in_following_month' => $myrow['day_in_following_month'] );

	$_POST['supplier_id'] = $supplier_id;
	$_POST['supplier_name'] = $myrow["supp_name"];
	$_POST['curr_code'] = $myrow["curr_code"];

	$order->set_supplier($supplier_id, $myrow["supp_name"], $myrow["curr_code"],
		$myrow["tax_group_id"], $myrow["tax_included"]);
}

//---------------------------------------------------------------------------------------------------
/*
 * 04082016::Ticket#60 - Charges to be deducted
 * 13042017::Ticket#252 - Enter round of amount, freight cost in Purchase transactions
 * 20052017::Ticket#279-Ability to clone a Purchase Order
 * 01062017::Ticket#284-Create purchase invoice against service order receive
 * 01072017::Ticket#325: Purchase Order - Required by should be moved to header
 * 18082017::Ticket#352 - Ability to create Purchase Order from Sales Order
 * 05102017::Ticket#438: Clone a Purchase Order - Throwing error "You are attempting to make the quantity ordered a quantity less than has already been
 * 16092019::Feature#101::v3 Enhancement - Packing & Stuffing
 */
function create_new_po($trans_type, $trans_no, $clone=0, $fromso=0, $froms=0, $fromstuff=0)
{
	global $Refs;

	if (isset($_SESSION['PO']))
		unset ($_SESSION['PO']->line_items, $_SESSION['PO']);
	
    if ($froms > 0 && isset($_SESSION['BATCH_PO'])) {
        
        $cart = &$_SESSION['BATCH_PO'];
        unset ($_SESSION['BATCH_PO']);
        //unset ($_SESSION['BATCH_PO']->line_items, $_SESSION['BATCH_PO']);
        $cart->sales_order = $froms;
    } else 
        $cart = new purch_order;
    
	$_POST['OrderDate'] = new_doc_date();
	if (!is_date_in_fiscalyear($_POST['OrderDate']))
		$_POST['OrderDate'] = end_fiscalyear();
	$cart->due_date = $cart->orig_order_date = $_POST['OrderDate'];
	$cart->req_del_date = $_POST['OrderDate'];//Ticket#325

	$cart->service_charge = 0;
	$cart->passing_charge = 0;
	
	$cart->freight_cost = 0;
	$cart->roundoff = 0;
	
	$cart->trans_type = $trans_type;
	$cart->order_no = $trans_no;
	
	/*read in all the selected order into the Items cart  */
	if ($froms) {//18082017::Ticket#352 - Ability to create Purchase Order from Sales Order
	    $cart->reference = $Refs->get_next(ST_PURCHORDER);
	    $cart->order_no = 0;
	    $cart->orig_order_date = new_doc_date();
	    $cart->req_del_date= add_days(new_doc_date(), 10);
	    $_SESSION['PROCESSING_S']=="YES";
	    
	} else if ($trans_no && $fromso) {//01062017::Ticket#284-Create purchase invoice against service order receive
	    read_so_into_invoice($trans_no, $cart);
	    $cart->reference = $Refs->get_next($trans_type);
	    $cart->order_no = 0;
	    $_SESSION['PROCESSING_SO']="YES";
	} else if ($trans_no && $fromstuff) {//16092019::Feature#101::v3 Enhancement - Packing & Stuffing
// 	    read_stuff_into_invoice($trans_no, $cart);
// 	    $cart->reference = $Refs->get_next($trans_type);
// 	    $cart->order_no = 0;
	    $supplier = get_supplier($cart->supplier_id);
	    
	    $cart->set_supplier($cart->supplier_id, $cart->supplier_name, $cart->curr_code, $supplier['tax_group_id'], $supplier['tax_included']);
	    
	    read_stuff_into_invoice($trans_no, $cart);
	    $cart->reference = $Refs->get_next($trans_type);
	    $cart->order_no = 0;
	    
	    $_SESSION['PROCESSING_ST']="YES";
	}
	else if ($trans_no && $clone) {
	    //03082017::Ticket#364: Clone a PO - Unable to modify quantity and Ref. not changing to standard convention
	    //If the received quantity is greater than 0, that value is also passed into the new order which is not changable.
	    read_po($trans_no, $cart);
	    
	    $cart->dimension_id = 0;
	    $cart->service_charge = 0;
	    $cart->passing_charge = 0;
	    $cart->freight_cost = 0;
	    $cart->roundoff = 0;
	    
	    //Reset the received quantity to 0
	    foreach ($cart->line_items as $line_no=>$item) {
	        $line = &$cart->line_items[$line_no];
	        $line->qty_received = 0;
	        $line->qty_inv = 0;
	    }
	    
	    $cart->due_date = $cart->orig_order_date = new_doc_date();
	    $cart->req_del_date= add_days(new_doc_date(), 10);
	    
	    //$cart->reference = $Refs->get_next($trans_type);
	    $next_ref = $Refs->get_supp_next($cart->trans_type, $cart->supplier_id);
	    $cart->reference = $next_ref;
	    $cart->order_no = 0;
	}else if ($trans_no) {
	    
		read_po($trans_no, $cart);
		$cart->order_no = $trans_no;
	} else {
		$cart->reference = $Refs->get_next($trans_type);
	}
	
	
	$_SESSION['PO'] = &$cart;
	
}

//---------------------------------------------------------------------------------------------------
//06032017::Associate projects
//10042017::Ticket#251-Ability to change Supplier while editing Purchase Order
//01072017::Ticket#325: Purchase Order - Required by should be moved to header
//17072017::Ticket#336: Ability to generate custom document reference number for suppliers
function display_po_header(&$order)
{
	global $Ajax, $Refs;

	//$editable = ($order->order_no == 0);
	//$editable = $order->any_already_received();
	$editable = ($order->any_already_received() == 0);
	start_outer_table(TABLESTYLE2, "width=80%");

	table_section(1);
	//     if ($editable)
//     {
//         if (!isset($_POST['supplier_id']) && (get_global_supplier() != ALL_TEXT))
//         	$_POST['supplier_id'] = get_global_supplier();

//     	supplier_list_row(_("Supplier:"), 'supplier_id', null, false, true, false, true);
// 	}
// 	else
// 	{
// 		hidden('supplier_id', $order->supplier_id);
// 		label_row(_("Supplier:"), $order->supplier_name);
//     }
    
    if (isset($order) && !$editable) {
        hidden('supplier_id', $order->supplier_id);
        label_row(_("Supplier:"), $order->supplier_name);
    } else {
        if (!isset($_POST['supplier_id']) && (get_global_supplier() != ALL_TEXT))
            $_POST['supplier_id'] = get_global_supplier();
        
            supplier_list_row(_("Supplier:"), 'supplier_id', null, false, true, false, true);
    }

	if ($order->supplier_id != get_post('supplier_id',-1)) {
		$old_supp = $order->supplier_id;
		get_supplier_details_to_order($order, $_POST['supplier_id']);
	    get_duedate_from_terms($order);
		$_POST['due_date'] = $order->due_date;

		// supplier default price update
		foreach ($order->line_items as $line_no=>$item) {
			$line = &$order->line_items[$line_no];
			$line->price =  get_purchase_price ($order->supplier_id, $line->stock_id);
			$line->quantity =
				$line->quantity/get_purchase_conversion_factor ($old_supp, $line->stock_id)
					*get_purchase_conversion_factor ($order->supplier_id, $line->stock_id);
		}
	    $Ajax->activate('items_table');
	    $Ajax->activate('due_date');
	    $Ajax->activate('ref');
	}
	set_global_supplier($_POST['supplier_id']);
	
	//17072017::Ticket#336: Ability to generate custom document reference number for suppliers
	if (!$order->order_has_items())
	{
	   $next_ref = $Refs->get_supp_next($order->trans_type, $_POST['supplier_id']);
	   $_POST['ref'] = $next_ref;
	   $Ajax->activate('ref');
	}
	if ($_SESSION['PROCESSING_SO']=="YES" && $order->trans_type == ST_SUPPINVOICE)
	{
	    $order->reference = $Refs->get_supp_next($order->trans_type, $_POST['supplier_id']);
	    $_POST['ref'] = $order->reference;
	    $Ajax->activate('ref');
	}
// 	16092019::Feature#101::v3 Enhancement - Packing & Stuffing
	if ($_SESSION['PROCESSING_ST']=="YES" && $order->trans_type == ST_SUPPINVOICE)
	{
	    $order->reference = $Refs->get_supp_next($order->trans_type, $_POST['supplier_id']);
	    $_POST['ref'] = $order->reference;
	    $Ajax->activate('ref');
	}
	if ($_SESSION['PROCESSING_S']=="YES" && $order->order_has_items())
	{
	    $next_ref= $Refs->get_supp_next($order->trans_type, $_POST['supplier_id']);
	    $_POST['ref'] = $next_ref;
	    $Ajax->activate('ref');
	    $_SESSION['PROCESSING_S']=="NO";
	}
	

	if (!is_company_currency($order->curr_code))
	{
		label_row(_("Supplier Currency:"), $order->curr_code);
		exchange_rate_display($order->curr_code, get_company_currency(),
			$_POST['OrderDate']);
	}

	supplier_credit_row($order->supplier_id, $order->credit);


    if ($editable)
    {
    	ref_row(_("Reference:"), 'ref');
    }
    else
    {
    	hidden('ref', $order->reference);
    	label_row(_("Reference:"), $order->reference);
    }

	table_section(2);

	// check this out?????????
	//if (!isset($_POST['OrderDate']) || $_POST['OrderDate'] == "")
	//	$_POST['OrderDate'] = $order->orig_order_date;
	//if (!isset($_POST['OrderDate']) || $_POST['OrderDate'] == "")
	//{
	//	$_POST['OrderDate'] = Today();
	//	if (!is_date_in_fiscalyear($_POST['OrderDate']))
	//		$_POST['OrderDate'] = end_fiscalyear();
	//}
	date_row($order->trans_type==ST_PURCHORDER ? _("Order Date:") :
		($order->trans_type==ST_SUPPRECEIVE ? _("Delivery Date:") : _("Invoice Date:")),
		'OrderDate', '', true, 0, 0, 0, null, true);

	if (isset($_POST['_OrderDate_changed'])) {
		$order->orig_order_date = $_POST['OrderDate'];
	    get_duedate_from_terms($order);
	    $_POST['due_date'] = $order->due_date;
		$Ajax->activate('_ex_rate');
		$Ajax->activate('due_date');
	}
	if ($order->trans_type==ST_SUPPINVOICE)
		date_row(_("Due Date:"), 'due_date', '', false, 0, 0, 0, null, true);
	
    if ($order->trans_type==ST_PURCHORDER)
		date_row(_("Required By:"), 'req_del_date', '', true, 0, 0, 0, null, true);

  	text_row(_("Supplier's Reference:"), 'supp_ref', null, 16, 15);
	locations_list_row(_("Receive Into:"), 'StkLocation', null, false, true);

	table_section(3);

    if (!isset($_POST['StkLocation']) || $_POST['StkLocation'] == "" ||
    	isset($_POST['_StkLocation_update']) || !isset($_POST['delivery_address']) ||
    	$_POST['delivery_address'] == "")
    {
    	/*If this is the first time the form loaded set up defaults */

        //$_POST['StkLocation'] = $_SESSION['UserStockLocation'];
        $sql = "SELECT delivery_address, phone FROM ".TB_PREF."locations WHERE loc_code=".db_escape($_POST['StkLocation']);
        $result = db_query($sql,"could not get location info");

        if (db_num_rows($result) == 1)
        {
    	  	$loc_row = db_fetch($result);
    	  	$_POST['delivery_address'] = $loc_row["delivery_address"];
			$Ajax->activate('delivery_address');
    	  	$_SESSION['PO']->Location = $_POST['StkLocation'];
    	  	$_SESSION['PO']->delivery_address = $_POST['delivery_address'];

        }
        else
        { /*The default location of the user is crook */
    	  	display_error(_("The default stock location set up for this user is not a currently defined stock location. Your system administrator needs to amend your user record."));
        }
    }

	textarea_row(_("Deliver to:"), 'delivery_address', $_POST['delivery_address'], 35, 4);
	
	$dim = get_company_pref('use_dimension');
	if ($dim > 0)
	{
	    table_section(4);
	    dimensions_list_row(_("Project").":", 'dimension_id',
	            null, true, ' ', false, 1, false);
	}

	end_outer_table(); // outer table
}

//---------------------------------------------------------------------------------------------------
/*
 * 07082016::Ticket#62 - Provision to add/update Landed, Passed, Rejected quantity in Direct Invoice
 * 06032017::Remove package quantity
 * 13042017::Ticket#252 - Enter round of amount, freight cost in Purchase transactions
 * 01072017::Ticket#325: Purchase Order - Required by should be moved to header
 * 18092017::Ticket#398: Show tax rate against each row item for Sales and Purchase transactions.
 */
function display_po_items(&$order, $editable=true)
{
    display_heading(_("Order Items"));

    div_start('items_table');
    start_table(TABLESTYLE, "width=90%");

//    	$th = array(_("Item Code"), _("Item Description"), _("Category"), _("Comments"), _("Quantity"), _("Qty Received"), _("Units"), _("Passed Qty."),
//    			_("Required Delivery Date"), $order->tax_included ? _("Price after Tax") : _("Price before Tax"), _("Line Total"), "");
//     $th = array(_("Item Code"), _("Item Description"), _("Category"), _("Comments"), _("Quantity"), _("Qty Received"), _("Units"), _("Passed Qty."),
//             $order->tax_included ? _("Price after Tax") : _("Price before Tax"), _("Line Total"), "");
    $th = array(_("Item Code"), _("Item Description"), _("Category"), _("Comments"), _("Quantity"), _("Weight(Kg.)"), _("Qty Received"), _("Units"), _("Weight Received"),_("Passed Qty."),
            $order->tax_included ? _("Price after Tax") : _("Price before Tax"), _("Tax Rate %"), _("Line Total"), "");
    
   	if ($order->trans_type == ST_PURCHORDER)
   	{
   		array_remove($th, 9);
   	}
   	
// 	if ($order->trans_type != ST_PURCHORDER)
// 	{
// 		array_remove($th, 8);
// 	}
    
	if (count($order->line_items)) $th[] = '';
   	table_header($th);

	$id = find_submit('Edit');
	$total = 0;
	$k = 0;
   	foreach ($order->line_items as $line_no => $po_line)
   	{
    	$line_total =	round($po_line->quantity * $po_line->price,  user_price_dec());
    	
    	if (!$editable || ($id != $line_no))
		{
    		alt_table_row_color($k);
        	label_cell($po_line->stock_id);
    		label_cell($po_line->item_description);


			$item_result_category = get_item($po_line->stock_id);//Comment::YIS::Add::19112013

    		//label_cell($po_line->category_description);//Comment::YIS::Added::19112013::Not working
    		label_cell($item_result_category['category_description']);//Comment::YIS::Added::19112013
    		
    		label_cell($po_line->line_comments);

//     		qty_cell($po_line->pkg_quantity, false, get_qty_dec($po_line->stock_id));
//     		label_cell($po_line->packages);
    		
            qty_cell($po_line->quantity, false, get_qty_dec($po_line->stock_id));
            
            qty_cell($po_line->unit_weight, false, get_qty_dec($po_line->stock_id));
            
            qty_cell($po_line->qty_received, false, get_qty_dec($po_line->stock_id));
            
    		label_cell($po_line->units);
    		
    		qty_cell($po_line->unit_weight_received, false, get_qty_dec($po_line->stock_id));
    		
    		//Comment::YIS::Added::29032014
//    		qty_cell($po_line->quantity, false, get_qty_dec($po_line->stock_id));
//    		label_cell($po_line->pkg_units);
    		
    		//YIS::Added::07082016::#62
    		if ($order->trans_type != ST_PURCHORDER)
    		{
	    		//qty_cell($po_line->qty_landed, false, get_qty_dec($po_line->stock_id));
	    		qty_cell($po_line->qty_passed, false, get_qty_dec($po_line->stock_id));
	    		//qty_cell($po_line->qty_rejected, false, get_qty_dec($po_line->stock_id));
    		}
    		
    		
// 			if ($order->trans_type == ST_PURCHORDER)
//         	    label_cell($po_line->req_del_date);
    		amount_decimal_cell($po_line->price);
    		
    		qty_cell($po_line->tax_rate, false, get_qty_dec($po_line->stock_id));
    		
            amount_cell($line_total);

			if ($editable)
			{
					edit_button_cell("Edit$line_no", _("Edit"),
					  _('Edit document line'));
					delete_button_cell("Delete$line_no", _("Delete"),
						_('Remove line from document'));
			}
		end_row();
		}
		else
		{
			po_item_controls($order, $k, $line_no);
		}
		$total += $line_total;
    }

	if ($id==-1 && $editable)
		po_item_controls($order, $k);

	$colspan = count($th)-2;
	if (count($order->line_items))
		$colspan--;

	$display_sub_total = price_format($total);

	label_row(_("Sub-total"), $display_sub_total, "colspan=$colspan align=right","align=right", 2);

	$taxes = $order->get_taxes(input_num('freight_cost'));

	$tax_total = display_edit_tax_items($taxes, $colspan, $order->tax_included, 2);
	
	start_row();
	label_cell(_("Transportation Charges"), "colspan=$colspan align=right");
	small_amount_cells(null, 'freight_cost', price_format(get_post('freight_cost',0)));
	label_cell('', 'colspan=2');
	end_row();
	
	
	//YIS::Added:04082016::#60 - Additional fields for Service charge, Landing or Passing charge
	start_row();
	label_cell(_("Less Service Charge"), "colspan=$colspan align=right");
	small_amount_cells(null, 'service_chrage', price_format(get_post('service_chrage',0)));
	label_cell('', 'colspan=2');
	end_row();
	
	start_row();
	label_cell(_("Less Landing/Passing"), "colspan=$colspan align=right");
	small_amount_cells(null, 'landing_passing', price_format(get_post('landing_passing',0)));
	label_cell('', 'colspan=2');
	end_row();
	
	start_row();
	label_cell(_("Round Off"), "colspan=$colspan align=right");
	small_amount_cells(null, 'roundoff', price_format(get_post('roundoff',0)));
	label_cell('', 'colspan=2');
	end_row();
	
	//$display_total = price_format(($total + input_num('freight_cost') + $tax_total));
	//$display_total = price_format(($total + input_num('freight_cost') + $tax_total - input_num('service_chrage') - input_num('landing_passing')));
	$display_total = price_format(($total + input_num('freight_cost') + $tax_total 
	        - input_num('service_chrage') - input_num('landing_passing') + input_num('roundoff')));
	

	start_row();
	label_cells(_("Amount Total"), $display_total, "colspan=$colspan align='right'","align='right'");
//YIS::Modified::04082016::Show update button always
// 	$order->order_no ? submit_cells('update', _("Update"), "colspan=2 align='center'", _("Refresh"), true)
// 		: label_cell('', "colspan=2");
	submit_cells('update', _("Update"), "colspan=2 align='center'", _("Refresh"), true);
	end_row();

	end_table(1);
	div_end();
}

//---------------------------------------------------------------------------------------------------
//YIS::Modified::01032017::Commented misc charges
//06032017::Show project information
//20032017::Enabled Misc for T&C
function display_po_summary(&$po, $is_self=false, $editable=false)
{
    start_table(TABLESTYLE, "width=90%");

    start_row();
    label_cells(_("Reference"), $po->reference, "class='tableheader2'");

    label_cells(_("Supplier"), $po->supplier_name, "class='tableheader2'");

    if (!is_company_currency($po->curr_code))
    	label_cells(_("Order Currency"), $po->curr_code, "class='tableheader2'");

    if (!$is_self)
    {
    	label_cells(_("Purchase Order"), get_trans_view_str(ST_PURCHORDER, $po->order_no),
    		"class='tableheader2'");
    }
	end_row();
	start_row();
    label_cells(_("Date"), $po->orig_order_date, "class='tableheader2'");

    if ($editable)
    {
        if (!isset($_POST['Location']))
        	$_POST['Location'] = $po->Location;
        label_cell(_("Deliver Into Location"), "class='tableheader2'");
        locations_list_cells(null, 'Location', $_POST['Location']);
    }
    else
    {
    	label_cells(_("Deliver Into Location"), get_location_name($po->Location),
    		"class='tableheader2'");
    }

    if ($po->supp_ref != "")
    	label_cells(_("Supplier's Reference"), $po->supp_ref, "class='tableheader2'");
    end_row();

    if (!$editable)
    	label_row(_("Delivery Address"), $po->delivery_address, "class='tableheader2'",
    		"colspan=9");

    if ($po->Comments != "")
    	label_row(_("Order Comments"), $po->Comments, "class='tableheader2'",
    		"colspan=9");

    if ($po->dimension_id != 0)
    {
        $dimension_string = get_dimension_string($po->dimension_id);
        if (!$dimension_string)
            $dimension_string = "NIL";
        label_row(_("Project"), $dimension_string, "class='tableheader2'", "colspan=9");
    }
    	     
    if ($po->Misc != "") {
    	label_row(_("T & C"), $po->Misc, "class='tableheader2'", "colspan=9");
    }
    end_table(1);
}

//--------------------------------------------------------------------------------
//YIS::Modified::07082016::#62 Additional fields landed, passed and rejected
//YIS::Modified::10082016::#67 Associate dimension with items, call get_short_info() to get dimenstion details
//YIS::Modified::01032017::Added line_comments and removed landed, rejected
//06032017::Remove package qty and unit
//01072017::Ticket#325: Purchase Order - Required by should be moved to header
//27072017::Ticket#360: Capture item weight in Purchase transactions
//18092017::Ticket#398: Show tax rate against each row item for Sales and Purchase transactions.
function po_item_controls(&$order, &$rowcounter, $line_no=-1)
{
   global $Ajax, $SysPrefs;

	alt_table_row_color($rowcounter);

	$dec2 = 0;
	$id = find_submit('Edit');

	if (($id != -1) && $line_no == $id)//Edit line item
	{
//		hidden('line_no', $id);
		//YIS::#67
// 		$qtydimension = 0;
// 		$result = get_short_info($_POST['stock_id']); //YIS::13042014::Modified the query to get packages in po_db.inc
		
// 		if (db_num_rows($result) != 0)
// 		{
// 			$myrow = db_fetch($result);
// 			if ($myrow["units_dimension"] > 0)
// 			{
// 				$qtydimension = $myrow["units_dimension"];
// 			}
// 		}

		$_POST['stock_id'] = $order->line_items[$id]->stock_id;
		$dec = get_qty_dec($_POST['stock_id']);
		
		$_POST['qty'] = qty_format($order->line_items[$id]->quantity, $_POST['stock_id'], $dec);
		//27072017::Ticket#360: Capture item weight in Purchase transactions
		$_POST['unit_weight'] = qty_format($order->line_items[$id]->unit_weight, $_POST['stock_id'], $dec);
		
		//$_POST['qty'] = qty_format($order->line_items[$id]->pkg_quantity * $qtydimension, $_POST['stock_id'], $dec);
		
		//$_POST['price'] = price_format($order->line_items[$id]->price);
		$_POST['price'] = price_decimal_format($order->line_items[$id]->price, $dec2);
// 		if ($order->trans_type == ST_PURCHORDER)
// 			$_POST['req_del_date'] = $order->line_items[$id]->req_del_date;
		
        $_POST['tax'] = qty_format($order->line_items[$id]->tax_rate, $_POST['stock_id'], $dec);
			
		$_POST['line_comments'] = $order->line_items[$id]->line_comments;

		$_POST['units'] = $order->line_items[$id]->units;
		
// 		$_POST['pkgqty'] = qty_format($order->line_items[$id]->pkg_quantity, $_POST['stock_id'], $dec);
// 		$_POST['pkgunits'] = $order->line_items[$id]->packages;
		
		$_POST['passed'] = qty_format($order->line_items[$id]->qty_passed, $_POST['stock_id'], $dec);

		$_POST['item_description'] = $order->line_items[$id]->item_description;

		$item_result_category = get_item($order->line_items[$id]->stock_id);
		$_POST['category_description'] = $item_result_category['category_description'];
		$category_description = $item_result_category['category_description'];

		hidden('stock_id', $_POST['stock_id']);

		hidden('category_id', $_POST['category_id']);

		label_cell($_POST['stock_id']);

		if ($order->line_items[$id]->descr_editable)
			text_cells(null,'item_description', null, 45, 150);
		else {
			hidden('item_description', $_POST['item_description']);
//			label_cell($_POST['item_description']);
			label_cell($order->line_items[$id]->item_description);
		}

	    $Ajax->activate('items_table');
		$qty_rcvd = $order->line_items[$id]->qty_received;
		$unit_weight_received = $order->line_items[$id]->unit_weight_received;
	}
	else
	{
//		hidden('line_no', ($_SESSION['PO']->lines_on_order + 1));
		//Chaitanya : Manufcatured item can be purchased
		//stock_items_list_cells(null, 'stock_id', null, false, true, false, true);
		stock_purchasable_items_list_cells(null, 'stock_id', null, false, true, true);//YIS::Use editable list
		if (list_updated('stock_id')) {
			    $Ajax->activate('price');
			    $Ajax->activate('units');
			    $Ajax->activate('qty');
			    $Ajax->activate('tax');
			    //$Ajax->activate('req_del_date');
			    
			   // $Ajax->activate('pkgunits');
			   $Ajax->activate('unit_weight');
			    
			    $Ajax->activate('passed');
			    
			    $Ajax->activate('line_total');
			    $Ajax->activate('category_description');
			    $Ajax->activate('line_comments');
			    
		}

		$item_result = get_item($_POST['stock_id']);
		$category_description = $item_result['category_description'];

    	$item_info = get_item_edit_info($_POST['stock_id']);
		$_POST['units'] = $item_info["units"];
		
// 		$_POST['pkgqty'] =	number_format2(get_purchase_conversion_factor ($order->supplier_id, $_POST['stock_id']), $dec);//Correct this
// 		$_POST['pkgunits'] = $item_info["packages"];
		

   		$dec = $item_info["decimals"];
   		$_POST['qty'] =	number_format2(get_purchase_conversion_factor ($order->supplier_id, $_POST['stock_id']), $dec);
   		
   		$_POST['tax'] = $order->get_item_tax_rate($_POST['stock_id']);
   		
		//$_POST['price'] = price_format(get_purchase_price ($order->supplier_id, $_POST['stock_id']));
		$_POST['price'] = price_decimal_format(get_purchase_price ($order->supplier_id, $_POST['stock_id']), $dec2);
// 		if ($order->trans_type == ST_PURCHORDER)
// 			$_POST['req_del_date'] = add_days(Today(), $SysPrefs->default_delivery_required_by());
		$qty_rcvd = 0;
		$unit_weight_received = 0;
		
	}

	label_cell($category_description, '', 'category_description');
	
	textarea_cells(null, 'line_comments', null, 20, 5);

// 	qty_cells(null, 'pkgqty', null, null, null, $dec);
// 	label_cell($_POST['pkgunits'], '', 'pkgunits');
	
// 	hidden('qty');
// 	qty_cell($_POST['qty'], false, $dec);
	qty_cells(null, 'qty', null, null, null, $dec);
	
	qty_cells(null, 'unit_weight', null, null, null, $dec);
	
	qty_cell($qty_rcvd, false, $dec);

	label_cell($_POST['units'], '', 'units');
	
	qty_cell($unit_weight_received, false, $dec);
	
	if ($order->trans_type != ST_PURCHORDER)
	{
		qty_cells(null, 'passed', null, null, null, $dec);
	}
	
// 	if ($order->trans_type == ST_PURCHORDER)
// 		date_cells(null, 'req_del_date', '', null, 0, 0, 0);
		
//09092017::Ticket#402: Unable to modify quantity and price in New Service Invoice
// 16092019::Feature#101::v3 Enhancement - Packing & Stuffing
    if ($qty_rcvd > 0 && !$_SESSION['PROCESSING_SO'])
	{
   		amount_decimal_cell($_POST['price']);
   		hidden('price', $_POST['price']);
   	}
   	else if ($qty_rcvd > 0 && !$_SESSION['PROCESSING_ST'])
   	{
   	    amount_decimal_cell($_POST['price']);
   	    hidden('price', $_POST['price']);
   	}
   	else
		amount_cells(null, 'price', null, null, null, $dec2);
   	
    qty_cell( $_POST['tax'], false, $dec, 'tax');

	//$line_total = $_POST['qty'] * $_POST['price'] * (1 - $_POST['Disc'] / 100);
	$line_total = round(input_num('qty') * input_num('price'),  user_price_dec());
	amount_cell($line_total, false, '','line_total');

	if ($id!=-1)
	{
		button_cell('UpdateLine', _("Update"),
				_('Confirm changes'), ICON_UPDATE);
		button_cell('CancelUpdate', _("Cancel"),
				_('Cancel changes'), ICON_CANCEL);
		hidden('line_no', $line_no);
	//	set_focus('qty'); //YIS::Modified::10082016::#67 - Associate dimension with an item
		set_focus('pkgqty');
	}
	else
	{
		submit_cells('EnterLine', _("Add Item"), "colspan=2 align='center'",
		    _('Add new item to document'), true);
	}

	end_row();
}

//---------------------------------------------------------------------------------------------------
