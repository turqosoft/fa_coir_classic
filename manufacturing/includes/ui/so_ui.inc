<?php
/**********************************************************************
 YIS::Added::23022017
 06032017::Added projects
 17052017::Ticket#274-Ability to clone a service order
 29072017::Ticket#361:: Capture item weight in Service Order Transactions
 22082017::Ticket#386: Ability to add additional charges in Service Order
 23082017::Ticket#387: User Manufacturing UOM for item in Service Order
 03102017::Ticket#433: Show service tax details in Service Order
 25102017::Ticket#451: Show service order material issue delivery in View service order
 25102017::Ticket#450: Show total service charge & Sales order ref in View Service Order
 10012018::Ticket#505: Modify Quick view of Service Order
 03052018::Ticket#688: SO Delivery Inquiry and Report to classify Delivery and Returns
 08082109::Feature#8::Use Warp & Weft from master in Service Order
 19042020::Feature #242 - Phase 3 - [B15]Return status should be marked separately in Jute Rugs landing other than in comment box.
 ***********************************************************************/
include_once($path_to_root . "/purchasing/includes/purchasing_db.inc");
include_once($path_to_root . "/manufacturing/includes/db/so_grn_db.inc");
include_once($path_to_root . "/manufacturing/includes/servicing_db.inc");

include_once($path_to_root . "/reporting/includes/reporting.inc");


//--------------------------------------------------------------------------------------------------
//19042020::Feature #242 - Phase 3 - [B15]Return status should be marked separately in Jute Rugs landing other than in comment box.
function copy_from_cart()
{
	$cart = &$_SESSION['SO'];

	$_POST['supplier_id'] = $cart->supplier_id;
	$_POST['OrderDate'] = $cart->orig_order_date;
	$_POST['required_by'] = $cart->due_date;
    $_POST['supp_ref'] = $cart->supp_ref;
    $_POST['ref'] = $cart->reference;
	$_POST['Comments'] = $cart->Comments;
    $_POST['StkLocation'] = $cart->Location;
    $_POST['delivery_address'] = $cart->delivery_address;
    
    $_POST['dimension_id'] = $cart->dimension_id;
    
    $_POST['Misc'] = $cart->Misc;
    
    $_POST['type'] = $cart->type;
}
//19042020::Feature #242 - Phase 3 - [B15]Return status should be marked separately in Jute Rugs landing other than in comment box.
function copy_to_cart()
{
	$cart = &$_SESSION['SO'];

	$cart->supplier_id = $_POST['supplier_id'];
	$cart->orig_order_date = $_POST['OrderDate'];
	$cart->due_date = $_POST['required_by'];
	
	$cart->reference = $_POST['ref'];
	$cart->supp_ref = $_POST['supp_ref'];
	$cart->Comments = $_POST['Comments'];
	$cart->Location = $_POST['StkLocation'];
	$cart->delivery_address = $_POST['delivery_address'];
	
	$cart->dimension_id = $_POST['dimension_id'];
	
    $cart->Misc = $_POST['Misc'];
    
    $cart->type = $_POST['type'];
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
//24082017::Ticket#389: Ability to create Service Order from Sales Order
function create_new_so($trans_type, $trans_no, $clone=0, $froms=0)
{
	global $Refs;
	if (isset($_SESSION['SO']))
	{
		unset ($_SESSION['SO']->line_items, $_SESSION['SO']);
	}
	if ($froms > 0 && isset($_SESSION['BATCH_SO'])) {
	    $cart = &$_SESSION['BATCH_SO'];
	    unset ($_SESSION['BATCH_SO']);
	    $cart->sales_order = $froms;
	} else
	    $cart = new service_order;
	    
		
	//$cart = new service_order;
	$_POST['OrderDate'] = new_doc_date();
	if (!is_date_in_fiscalyear($_POST['OrderDate']))
		$_POST['OrderDate'] = end_fiscalyear();
	$cart->due_date = $cart->orig_order_date = $_POST['OrderDate'];

	$cart->dimension_id = 0;
	
	$cart->trans_type = $trans_type;
	$cart->order_no = $trans_no;
	/*read in all the selected order into the Items cart  */
	if($froms)
	{
	    $cart->reference = $Refs->get_next(ST_SERVICEORDER);
	    $cart->order_no = 0;
	    $cart->orig_order_date = new_doc_date();
	    $cart->req_del_date= add_days(new_doc_date(), 10);
	    $_SESSION['PROCESSING_S']=="YES";
	}
	elseif ($trans_no && $clone) {//If both trans_no and clone is set, then clone the order
	    //Ticket#372: Clone a SO - Unable to modify quantity and Ref. not changing to standard convention
	    //If the received quantity is greater than 0, that value is also passed into the new order which is not changable.
	    read_so($trans_no, $cart);
	    
	    //Reset the received quantity to 0
	    foreach ($cart->line_items as $line_no=>$item) {
	        $line = &$cart->line_items[$line_no];
	        $line->qty_received = 0;
	    }
	    
	    $cart->orig_order_date = new_doc_date();
	    $cart->req_del_date= add_days(new_doc_date(), 10);
	    
	    $cart->reference = $Refs->get_next($trans_type);
	    $cart->order_no = 0;
	} else if ($trans_no) {
		read_so($trans_no, $cart);
		$cart->order_no = $trans_no;
	} else
		$cart->reference = $Refs->get_next($trans_type);
	$_SESSION['SO'] = &$cart;
}

//---------------------------------------------------------------------------------------------------
function create_new_so_receive($trans_type, $trans_no)
{
    global $Refs;
    if (isset($_SESSION['SO']))
        unset ($_SESSION['SO']->line_items, $_SESSION['SO']);
        $cart = new service_order;
        $_POST['OrderDate'] = new_doc_date();
        if (!is_date_in_fiscalyear($_POST['OrderDate']))
            $_POST['OrderDate'] = end_fiscalyear();
            $cart->due_date = $cart->orig_order_date = $_POST['OrderDate'];

            $cart->trans_type = $trans_type;
            $cart->order_no = $trans_no;
            /*read in all the selected order into the Items cart  */
            if ($trans_no) {
                read_so($trans_no, $cart);
                $cart->order_no = $trans_no;
            } else
                $cart->reference = $Refs->get_next($trans_type);
                $_SESSION['SO'] = &$cart;
}

//---------------------------------------------------------------------------------------------------

function display_so_header(&$order)
{
	global $Ajax, $Refs;

	$editable = ($order->order_no == 0);

	start_outer_table(TABLESTYLE2, "width=80%");

	table_section(1);
    if ($editable)
    {
        if (!isset($_POST['supplier_id']) && (get_global_supplier() != ALL_TEXT))
        	$_POST['supplier_id'] = get_global_supplier();

    	supplier_list_row(_("Supplier:"), 'supplier_id', null, false, true, false, true);
	}
	else
	{
		hidden('supplier_id', $order->supplier_id);
		label_row(_("Supplier:"), $order->supplier_name);
    }

	if ($order->supplier_id != get_post('supplier_id',-1)) {
		$old_supp = $order->supplier_id;
		get_supplier_details_to_order($order, $_POST['supplier_id']);

	    $Ajax->activate('items_table');
	}
	set_global_supplier($_POST['supplier_id']);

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
	
    date_row(_("Order Date:"), 'OrderDate', '', true, 0, 0, 0, null, true);
    date_row(_("Required By:"), 'required_by', '', true, 0, 0, 0, null, true);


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
    	  	$_SESSION['SO']->Location = $_POST['StkLocation'];
    	  	$_SESSION['SO']->delivery_address = $_POST['delivery_address'];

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
//29072017::Ticket#361:: Capture item weight in Service Order Transactions
//23082017::Ticket#387: User Manufacturing UOM for item in Service Order
//03102017::Ticket#433: Show service tax details in Service Order
//16122017::Ticket#487: Use 5 decimals in Service Order Quantity calculation to reduce error factor in total quantity
//08082109::Feature#8::Use Warp & Weft from master in Service Order
function display_so_items(&$order, $editable=true)
{
    display_heading(_("Order Items"));

    div_start('items_table');
    start_table(TABLESTYLE, "width=90%");

//     $th = array(_("Item Code"), _("Item Description"), _("Category"), _("Quantity"), _("Units"), _("Qty Received"), _("Kg./Sq.Mtr."), _("Weight(Kg)"), 
//             _("Comments"), _("Service Item"), _("Service Charge"), _("Line Total"), "");
    $th = array(_("Item Code"), _("Item Description"), _("Category"), _("Quantity"), _("Units"), _("Qty Received"), _("Weight(Kg)"),
        _("Comments"), _("Service Item"), _("Service Charge"), _("Service Size"), _("Service Unit"),  _("Line Total"), "");
    
   	
	if ($order->trans_type != ST_SERVICEORDER)
	{
		array_remove($th, 11);
	}
    
	if (count($order->line_items)) $th[] = '';
   	table_header($th);

	$id = find_submit('Edit');
	$total = 0;
	$k = 0;
   	foreach ($order->line_items as $line_no => $po_line)
   	{
   	    $line_total = get_item_line_price_total($po_line->stock_id, $po_line->quantity, $po_line->price);
   	    
    	//$line_total =	round($po_line->quantity * $po_line->price,  user_price_dec());
    	//$line_total = $po_line->get_line_total($po_line);
    	
    	if (!$editable || ($id != $line_no))
		{
    		alt_table_row_color($k);
        	label_cell($po_line->stock_id);
    		label_cell($po_line->item_description);


			$item_result_category = get_item($po_line->stock_id);
    		label_cell($item_result_category['category_description']);

    		
            qty_cell($po_line->quantity, false, get_qty_dec($po_line->stock_id));
            label_cell($po_line->units);
            qty_cell($po_line->qty_received, false, get_qty_dec($po_line->stock_id));
            
            //Weight per sq. mtr.
            //qty_cell($po_line->dimension_weight, false, get_qty_dec($po_line->stock_id));
            
            //Received weight
            qty_cell($po_line->unit_weight, false, get_qty_dec($po_line->stock_id));//correct
            
            //label_cell("Warp: ".$po_line->item_warp ."\nWeft: ".$po_line->item_weft);
            //$warpnweft = "Warp: ".$po_line->item_warp ."\nWeft: ".$po_line->item_weft;
            
        	label_cell($po_line->comments);
        	 
        	label_cell('(' . $po_line->service_stock_id . ')' . $po_line->service_item_description);
        	    
    		amount_decimal_cell($po_line->price);
    		
    		//qty_cell($po_line->m_size * $po_line->quantity, false, get_qty_dec($po_line->stock_id));
    		qty_cell($po_line->m_size * $po_line->quantity, false, 5);
    		
    		label_cell($po_line->m_units);
    		
            amount_cell($line_total);

			if ($editable)
			{
					edit_button_cell("Edit$line_no", _("Edit"),
					  _('Edit document line'));
					
					//10052018::Ticket#681: Service order settlement report not showing issued materials on cancelling a line item on order
					if (!order_has_deliveries($order->order_no, $po_line->stock_id))
					{
    					delete_button_cell("Delete$line_no", _("Delete"),
    						_('Remove line from document'));
					} else {
					    label_cell("");
					}
			}
		end_row();
		}
		else
		{
			so_item_controls($order, $k, $line_no);
		}
		$total += $line_total;
    }

	if ($id==-1 && $editable)
		so_item_controls($order, $k);

	$colspan = count($th)-2;
	if (count($order->line_items))
		$colspan--;

	$display_sub_total = price_format($total);

	label_row(_("Sub-total"), $display_sub_total, "colspan=$colspan align=right","align=right", 2);

	$taxes = $order->get_taxes(input_num('freight_cost'));

	$tax_total = display_edit_tax_items($taxes, $colspan, $order->tax_included, 2);
	//$tax_total = 0;//YIS::28022017::Do not add taxes for services
	
// 	start_row();
// 	label_cell(_("Less Service Charge"), "colspan=$colspan align=right");
// 	small_amount_cells(null, 'service_chrage', price_format(get_post('service_chrage',0)));
// 	label_cell('', 'colspan=2');
// 	end_row();
	
// 	start_row();
// 	label_cell(_("Less Landing/Passing"), "colspan=$colspan align=right");
// 	small_amount_cells(null, 'landing_passing', price_format(get_post('landing_passing',0)));
// 	label_cell('', 'colspan=2');
// 	end_row();
	

	$display_total = price_format(($total + input_num('freight_cost') + $tax_total));
	//$display_total = price_format(($total + input_num('freight_cost') + $tax_total - input_num('service_chrage') - input_num('landing_passing')));
	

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

// function display_so_summary(&$po, $is_self=false, $editable=false)
// {
//     start_table(TABLESTYLE, "width=60%");

//     start_row();
//     label_cells(_("Reference"), $po->reference, "class='tableheader2'");

//     label_cells(_("Supplier"), $po->supplier_name, "class='tableheader2'");

//     if (!is_company_currency($po->curr_code))
//     	label_cells(_("Order Currency"), $po->curr_code, "class='tableheader2'");

//     if (!$is_self)
//     {
//     	label_cells(_("Purchase Order"), get_trans_view_str(ST_SERVICEORDER, $po->order_no),
//     		"class='tableheader2'");
//     }
// 	end_row();
// 	start_row();
//     label_cells(_("Date"), $po->orig_order_date, "class='tableheader2'");

//     if ($editable)
//     {
//         if (!isset($_POST['Location']))
//         	$_POST['Location'] = $po->Location;
//         label_cell(_("Deliver Into Location"), "class='tableheader2'");
//         locations_list_cells(null, 'Location', $_POST['Location']);
//     }
//     else
//     {
//     	label_cells(_("Deliver Into Location"), get_location_name($po->Location),
//     		"class='tableheader2'");
//     }

//     if ($po->supp_ref != "")
//     	label_cells(_("Supplier's Reference"), $po->supp_ref, "class='tableheader2'");
//     end_row();

//     if (!$editable)
//     	label_row(_("Delivery Address"), $po->delivery_address, "class='tableheader2'",
//     		"colspan=9");

//     if ($po->Comments != "")
//     	label_row(_("Order Comments"), $po->Comments, "class='tableheader2'",
//     		"colspan=9");
    
//     //Comment::YIS::Add::10012015::Added to carry any additional charges    
//     if ($po->Misc != "")
//     	label_row(_("Charges"), $po->Misc, "class='tableheader2'",
//     		"colspan=9");
//     end_table(1);
// }

//--------------------------------------------------------------------------------
//29072017::Ticket#361:: Capture item weight in Service Order Transactions
//22082017::Ticket#386: Ability to add additional charges in Service Order
//23082017::Ticket#387: User Manufacturing UOM for item in Service Order
//03102017::Ticket#433: Show service tax details in Service Order
//25102017::Ticket#450: Show total service charge & Sales order ref in View Service Order
//08082109::Feature#8::Use Warp & Weft from master in Service Order
function so_item_controls(&$order, &$rowcounter, $line_no=-1)
{
   global $Ajax, $SysPrefs;

	alt_table_row_color($rowcounter);

	$dec2 = 0;
	$id = find_submit('Edit');

	if (($id != -1) && $line_no == $id)//Edit line item
	{
		$_POST['stock_id'] = $order->line_items[$id]->stock_id;
		$dec = get_qty_dec($_POST['stock_id']);
		
		$_POST['qty'] = qty_format($order->line_items[$id]->quantity, $_POST['stock_id'], $dec);
		
		$_POST['price'] = price_decimal_format($order->line_items[$id]->price, $dec2);

		$_POST['units'] = $order->line_items[$id]->units;
		
		//$_POST['warpnweft'] = "Warp: ".$order->line_items[$id]->item_warp ."\nWeft: ".$order->line_items[$id]->item_weft;
		
		//Item weight per Sq. Mtr.
		//$_POST['dimension_weight'] = qty_format($order->line_items[$id]->dimension_weight, $_POST['stock_id'], $dec);
		
		$_POST['unit_weight'] = qty_format($order->line_items[$id]->unit_weight, $_POST['stock_id'], $dec);
		
		$_POST['item_description'] = $order->line_items[$id]->item_description;
		
		$_POST['comments'] = $order->line_items[$id]->comments;
		
		$_POST['service_stock_id'] = $order->line_items[$id]->service_stock_id;

		$item_result_category = get_item($order->line_items[$id]->stock_id);//Comment::YIS::Add::19112013
		$_POST['category_description'] = $item_result_category['category_description'];//Comment::YIS::Add::19112013
		$category_description = $item_result_category['category_description'];//Comment::YIS::Add::20112013
		
		$m_units = $item_result_category['m_units'];
		$m_size = $item_result_category['m_size'];
		$service_size = $order->line_items[$id]->quantity * $m_size;
		
		
		$selected_stock_id = $order->line_items[$id]->stock_id;

		hidden('stock_id', $_POST['stock_id']);
		hidden('category_id', $_POST['category_id']);//Comment::YIS::Add::19112013
		hidden('service_stock_id', $_POST['service_stock_id']);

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
	}
	else
	{
//		hidden('line_no', ($_SESSION['SO']->lines_on_order + 1));
		//Chaitanya : Manufcatured item can be purchased
		stock_items_list_cells(null, 'stock_id', null, false, true, false, true);
		//stock_purchasable_items_list_cells(null, 'stock_id', null, false, true, true);
		if (list_updated('stock_id')) {
			    $Ajax->activate('price');
			    $Ajax->activate('units');
			    $Ajax->activate('qty');
			    $Ajax->activate('unit_weight');
			    $Ajax->activate('comments');
			    //$Ajax->activate('warpnweft');
			    
			    $Ajax->activate('line_total');
			    $Ajax->activate('category_description');
			    $Ajax->activate('m_units');
			    
			    $Ajax->activate('dimension_weight');
		}

		$item_info= get_item($_POST['stock_id']);
		$category_description = $item_info['category_description'];
		$m_units = $item_info['m_units'];
		$m_size = $item_info['m_size'];
		$service_size = input_num('qty') * $m_size;
		
		$selected_stock_id = $_POST['stock_id'];

    	//$item_info = get_item_edit_info($_POST['stock_id']);
		$_POST['units'] = $item_info["units"];
		$warpnweft  = "Warp: ".$item_info["item_warp"] ."\nWeft: ".$item_info["item_weft"];
		//$_POST['warpnweft'] = "Warp: ".$item_info["item_warp"] ."\nWeft: ".$item_info["item_weft"];
		//$dimension_weight = $item_info["dimension_weight"];
		//$_POST['dimension_weight'] = $item_info["dimension_weight"];
   		$dec = $item_info["decimals"];
   		$_POST['qty'] =	number_format2(0, $dec);
		//$_POST['price'] = price_format(get_purchase_price ($order->supplier_id, $_POST['stock_id']));
		//$_POST['price'] = price_decimal_format(get_purchase_price ($order->supplier_id, $_POST['stock_id']), $dec2);
		$_POST['price'] = price_decimal_format(get_service_price ($order->supplier_id, $_POST['stock_id']), $dec2);
		
	    //$_POST['comments'] = $item_info["comments"];
		$_POST['unit_weight'] =	number_format2(0, $dec);
	    $qty = 0;
		$qty_rcvd = 0;
		
		$unit_weight = 0;
		$unit_weight_received = 0;
	}

	label_cell($category_description, '', 'category_description');//Comment::YIS::Add::19112013

	qty_cells(null, 'qty', null, null, null, $dec);
	label_cell($_POST['units'], '', 'units');
	qty_cell($qty_rcvd, false, $dec);
	
	//Weight per Sq. Mtr.
	//qty_cell($dimension_weight, false, $dec);
	//qty_cell($_POST['dimension_weight'], false, $dec, 'dimension_weight');
	
	qty_cells(null, 'unit_weight', null, null, null, $dec);//correct
	
	//label_cell($_POST['warpnweft'], '', 'warpnweft');
	//hidden('warpnweft');

	textarea_cells(null, 'comments', $line_no==-1 ? $warpnweft . "\nWeight: \nFringes Charge: \nTucking Charges: \nNotes:" : '', 30, 6);
	
	service_items_list_cells(null, 'service_stock_id', null);
	
	if ($qty_rcvd > 0)
	{
   		amount_decimal_cell($_POST['price']);
   		hidden('price', $_POST['price']);
   	}
   	else
		amount_cells(null, 'price', null, null, null, $dec2);
   	
    qty_cell($service_size, false, $dec);
   	
    label_cell($m_units, '', 'm_units');

    $line_total = get_item_line_price_total($selected_stock_id, input_num('qty'), input_num('price'));
		
	amount_cell($line_total, false, '','line_total');

	if ($id!=-1)
	{
		button_cell('UpdateLine', _("Update"),
				_('Confirm changes'), ICON_UPDATE);
		button_cell('CancelUpdate', _("Cancel"),
				_('Cancel changes'), ICON_CANCEL);
		hidden('line_no', $line_no);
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
//06032017::Show projects
function display_so_summary($soid, $suppress_view_link=false)
{
    $myrow =get_service_order($soid);

    if (strlen($myrow[0]) == 0)
    {
        display_note(_("The service order number sent is not valid."));
        exit;
    }

   	start_table(TABLESTYLE, "width=80%");
    $th = array(_("#"), _("Reference"), _("Project"), _("Supplier"), _("Address"), _("Deliver To"), _("Order Date"), _("Required By"), _("Order Status"));
    table_header($th);
    start_row();
    if ($suppress_view_link)
        label_cell($myrow["order_no"]);
    else
        label_cell(get_trans_view_str(ST_SERVICEORDER, $myrow["order_no"]));
    
    label_cell($myrow["reference"]);
    
    $dimension_string = get_dimension_string($myrow["dimension_id"]);
    if (!$dimension_string)
        label_cell("NIL");
    else 
        label_cell($dimension_string);
    
    
    label_cell($myrow["supp_name"]);
    label_cell($myrow["supp_address"]);
    label_cell($myrow["location_name"]);
    label_cell(sql2date($myrow["ord_date"]));
    label_cell(sql2date($myrow["required_by"]));
    if ($myrow["is_closed"] == 0) {
        label_cell("Open");
    } else {
        label_cell("Closed");
    }
    
    comments_display_row(ST_SERVICEORDER, $soid);
    $misc_string = get_misc_string(ST_SERVICEORDER, $soid);
    label_cell($misc_string, "colspan=9");
    
    end_table();
    
    if ($myrow["closed"] == true) {
        display_note(_("This service order is closed."));
    }
}

//---------------------------------------------------------------------------------------------------
//29072017::Ticket#361:: Capture item weight in Service Order Transactions
//03102017::Ticket#433: Show service tax details in Service Order
//25102017::Ticket#450: Show total service charge & Sales order ref in View Service Order
//08082109::Feature#8::Use Warp & Weft from master in Service Order
function display_so_details($soid, $suppress_view_link=false)
{
    $myrows = get_service_order_details($soid);
    
    if (db_num_rows($myrows) == 0)
    {
        display_note(_("The service order number sent is not valid."));
        exit;
    }
    
    start_table(TABLESTYLE, "width=80%");
    $th = array(_("#"), _("Item Code"), _("Description"), _("Category"), _("Ordered Qty"), _("Received"), 
        _("Ordered Weight(Kg)"), _("Received Weight(Kg)"), _("Service Item"), _("Service Qty."), _("Rate"), _("Total"), 
        _("Warp & Weft"), _("Comments"), _("Image"));
    table_header($th);
    
    $k = 0; //row colour counter
    while ($myrow = db_fetch($myrows))
    {
        alt_table_row_color($k);
        start_row();
    
        label_cell($myrow["so_detail_item"]);
        label_cell($myrow["item_code"]);
        label_cell($myrow["description"]);
        label_cell($myrow["StockCategory"]);
        label_cell($myrow["quantity_ordered"] . " " . $myrow["units"]);
        label_cell($myrow["quantity_received"]);
        
        label_cell($myrow["unit_weight_ordered"]);
        label_cell($myrow["unit_weight_received"]);
        
        label_cell("(" . $myrow["service_item_code"] . ")" . $myrow["service_item_description"]);
        $item_info = get_item($myrow["item_code"]);
        
        $item_info_size = $item_info['m_size'] * $myrow["quantity_ordered"];
        label_cell($item_info_size);
        label_cell($myrow["unit_service_price"] . "/" . $item_info['m_units']);
        qty_cell($myrow["unit_service_price"] * $item_info_size);
        
        label_cell("Warp: ".$item_info['item_warp'] ."\nWeft: ".$item_info['item_weft']);
        label_cell($myrow["comments"]);
        
        $image = company_path(). "/images/" . item_img_name($myrow['item_code']) . ".jpg";
        if (file_exists($image))
        {
            $stock_img_link = "<img id='item_img' alt = '[".$myrow['item_code'].".jpg".
                    "]' src='".company_path().'/images/'.item_img_name($myrow['item_code']).
                    ".jpg?nocache=".rand()."'"." height='100' border='0'>";
            label_cell($stock_img_link);
        } else {
            label_cell("No Image");
        }
         $k++;   
        end_row();
    }
    end_table();
}

//--------------------------------------------------------------------------------------

function prt_so_issue_link($row)
{
    
    return print_document_link($row['issue_no'], _("Print"), true, ST_SOISSUE, ICON_PRINT);
}

function display_so_issues($soid)
{
    global $path_to_root;

    $result = get_service_order_issues($soid);

    if (db_num_rows($result) == 0)
    {
        display_note(_("There are no Issues for this Order."), 0, 1);
    }
    else
    {
        start_table(TABLESTYLE);
        $th = array(_("#"), _("Reference"), _("Date"));

        table_header($th);

        $k = 0; //row colour counter

        while ($myrow = db_fetch($result))
        {

            alt_table_row_color($k);

            //label_cell(get_trans_view_str(28, $myrow["issue_no"]));
            label_cell(get_trans_view_str(ST_SOISSUE, $myrow["issue_no"]));
            label_cell($myrow['reference']);
            label_cell(sql2date($myrow["issue_date"]));
            //label_cell(prt_so_issue_link($myrow));
            end_row();
        }

        end_table();
    }
}

//10012018::Ticket#505: Modify Quick view of Service Order
function display_so_issue_item_details($so_id, $issue_no=0)
{
    $so_issues = get_service_order_issues($so_id);
    if (db_num_rows($so_issues) == 0)
    {
        display_note(_("There are no Issues for this Order."), 0, 1);
    } else {
        start_table(TABLESTYLE);
        $th = array(_("Issue#"), _("Date"), _("For Item"), _("Issued Item"), _("Issued Quantity"), _("Units"), _("Issued Weight(Kg)"), _("Released Quantity"), _("Released Weight(Kg)"));
        
        table_header($th);
        
        $j = 1;
        $k = 0; //row colour counter
        $total_cost = 0;
        
        while ($so_issue = db_fetch($so_issues))
        {
            $result = get_service_order_issue_details($so_issue["issue_no"]);
            
            if (db_num_rows($result) > 0)
            {
                while ($myrow = db_fetch($result))
                {
                    
                    alt_table_row_color($k);
                    label_cell($myrow["issue_no"]);
                    label_cell(sql2date($myrow["issue_date"]));
                    $item_info = get_item($myrow["soitemcode"]);
                    label_cell($item_info["stock_id"]  . " - " . $item_info["description"]);
                    
                    label_cell($myrow["stock_id"]  . " - " . $myrow["description"]);
                    qty_cell($myrow["qty_issued"]+(.01*$myrow["qty_issued"]*$myrow["wastage"]), false, get_qty_dec($myrow["stock_id"]));
                    label_cell($myrow["units"]);
                    qty_cell($myrow["unit_weight_issued"]+(.01*$myrow["qty_issued"]*$myrow["weight_wastage"]), false, get_qty_dec($myrow["stock_id"]));
                    //Get the quantity delivered
                    $delivery_details = get_service_order_deliveries($myrow["issue_detail_no"]);
                    if (db_num_rows($delivery_details) > 0)
                    {
                        $delivery_detail = db_fetch($delivery_details);
                        qty_cell($delivery_detail["delivered_qty"]);
                        qty_cell($delivery_detail["delivered_weight"]);
                    } else {
                        qty_cell(0);
                        qty_cell(0);
                    }
                    end_row();
                    
                    $j++;
                    If ($j == 12)
                    {
                        $j = 1;
                        table_header($th);
                    }//end of page full new headings if
                }//end of while
            }//end else
        }//end while
        end_table();
    }//end else
}

//20122017::Ticket#505: Modify Quick view of Service Order
//09012018::Ticket#548: Show issue# & delivery reference in Deliveries table of Quick view of service order
//03052018::Ticket#688: SO Delivery Inquiry and Report to classify Delivery and Returns
// function display_so_deliveries($order_no)
// {
//     $result = get_service_order_delivery_summary_for_so($order_no);
    
//     if (db_num_rows($result) == 0)
//     {
//         display_note(_("There are no Deliveries for this Order."), 0, 1);
//     }
//     else
//     {
//         start_table(TABLESTYLE);
//         $th = array(_("#"), _("Date"), _("Issue#"), _("Type"), '');
        
//         table_header($th);
        
//         $k = 0; //row colour counter
        
//         while ($myrow = db_fetch($result))
//         {
            
//             alt_table_row_color($k);
            
//             //label_cell(get_trans_view_str(28, $myrow["issue_no"]));
//             label_cell(get_trans_view_str(ST_DELIVER, $myrow["delivery_no"]));
//             label_cell(sql2date($myrow["date_delivered"]));
//             label_cell($myrow['issueno']);
//             //label_cell(prt_so_issue_link($myrow));
//             end_row();
//         }
        
//         end_table();
//     }
    
// }
function display_so_deliveries($order_no)
{
    $result = get_deliveries_for_so($order_no);
    //$result = get_service_order_delivery_summary_for_so($order_no);
    
    if (db_num_rows($result) == 0)
    {
        display_note(_("There are no Deliveries for this Order."), 0, 1);
    }
    else
    {
        start_table(TABLESTYLE);
        $th = array(_("#"), _("Date"), _("Location"), _("Type"));
        
        table_header($th);
        
        $k = 0; //row colour counter
        
        while ($myrow = db_fetch($result))
        {
            
            alt_table_row_color($k);
            
            //label_cell(get_trans_view_str(28, $myrow["issue_no"]));
            //label_cell(get_trans_view_str(ST_DELIVER, $myrow["id"]));
            label_cell($myrow["id"]);
            label_cell(sql2date($myrow["date_delivered"]));
            
            label_cell($myrow['loc_code']);
            
            if ($myrow['delivery_type'] == 0)
            {
                label_cell("Del");
            } else if ($myrow['delivery_type'] == 1) {
                label_cell("Ret");
            }
            //label_cell(prt_so_issue_link($myrow));
            end_row();
        }
        
        end_table();
    }
    
}

//10012018::Ticket#505: Modify Quick view of Service Order
function display_so_delivery_items($order_no)
{
    $result = get_service_order_delivery_items($order_no);
    
    if (db_num_rows($result) == 0)
    {
        display_note(_("There are no Deliveries for this Order."), 0, 1);
    }
    else
    {
        start_table(TABLESTYLE);
        $th = array(_("#"), _("Date"), _("Issue#"), _("Item"), _("Quantity"), _("Unit"), _("Weight(Kg)"), _("From/To Location"));
        
        table_header($th);
        
        $k = 0; //row colour counter
        
        while ($myrow = db_fetch($result))
        {
            
            alt_table_row_color($k);
            
            //label_cell(get_trans_view_str(28, $myrow["issue_no"]));
            //label_cell(get_trans_view_str(ST_DELIVER, $myrow["delivery_no"]));
            label_cell($myrow['delivery_no']);
            label_cell(sql2date($myrow["date_delivered"]));
            label_cell($myrow['issue_no']);
            label_cell("(". $myrow['stock_id'] . ")" . $myrow['description']);
            label_cell($myrow['qty_delivered']);
            label_cell($myrow['units']);
            label_cell($myrow['weight_delivered']);
            label_cell($myrow['loc_code']);
            //label_cell(prt_so_issue_link($myrow));
            end_row();
        }
        
        end_table();
    }
}

//--------------------------------------------------------------------------------------
// 10052020::Feature #244 - Phase 3 - Service Order Enhancements receipt enhancements
function display_so_receipt($soid)
{
    global $path_to_root;

    $result = get_so_grns($soid);

    if (db_num_rows($result) == 0)
    {
        display_note(_("There are no receipts yet for this Order."), 0, 1);
    }
    else
    {
        start_table(TABLESTYLE);
        $th = array(_("#"), _("Reference"), _("Date"), _("Approved"));

        table_header($th);

        $k = 0; //row colour counter

        while ($myrow = db_fetch($result))
        {

            alt_table_row_color($k);

            label_cell(get_trans_view_str(ST_SORECEIVE, $myrow["id"]));
            label_cell($myrow['reference']);
            label_cell(sql2date($myrow["delivery_date"]));
            label_cell($myrow['approved'] == 1 ? _("YES") : _("NO"));
            end_row();
        }

        end_table();
    }
}

//10012018::Ticket#505: Modify Quick view of Service Order
function display_so_receipt_item_details($soid)
{
    $result = get_so_grn_details($soid);
    
    if (db_num_rows($result) == 0)
    {
        display_note(_("There are no receipts yet for this Order."), 0, 1);
    }
    else
    {
        start_table(TABLESTYLE);
        $th = array(_("#"), _("Reference"), _("Date"), _("Item"), _("Quantity"), _("Unit"), _("Weight"), _("Service"));
        
        table_header($th);
        
        $k = 0; //row colour counter
        
        while ($myrow = db_fetch($result))
        {
            
            alt_table_row_color($k);
            
            label_cell(get_trans_view_str(ST_SORECEIVE, $myrow["id"]));
            label_cell($myrow['reference']);
            label_cell(sql2date($myrow["delivery_date"]));
            label_cell("(".$myrow['item_code'].")" . $myrow['description']);
            label_cell($myrow['qty_recd']);
            label_cell($myrow['units']);
            label_cell($myrow['unit_weight_received']);
            label_cell("(".$myrow['service_item_code'].")" . $myrow['service_item_description']);
            end_row();
        }
        
        end_table();
    }
}

?>