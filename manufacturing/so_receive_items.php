<?php
/**********************************************************************
 YIS::Added::25022017
 21072017::Ticket#346: Custom reference numbering for all transactions - removed multiuser support check
 29072017::Ticket#361:: Capture item weight in Service Order Transactions
 23082017::Ticket#387: Use Manufacturing UOM for item in Service Order
 05102017::Ticket#433: Show service tax details in Service Order
 29122017::Ticket#521: Ability to print SO Receipt (In pass) immediately on receiving items
 29012018::Ticket#553: Ability to modify service order receipts
 08032018::Ticket#624: Ability to receive any weight in service order receipt
 27042018::Ticket#679: Not able to modify service order receipt weight if it is 0
 19042020::Feature #242 - Phase 3 - [B15]Return status should be marked separately in Jute Rugs landing other than in comment box.
 29042020::Feature #244 - Phase 3 - Service Order Enhancements receipt enhancements
 ***********************************************************************/

$page_security = 'SA_WORKORDERENTRY';
$path_to_root = "..";

include_once($path_to_root . "/manufacturing/includes/so_class.inc");
include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/manufacturing/includes/servicing_ui.inc");
include_once($path_to_root . "/manufacturing/includes/ui/so_grn_ui.inc");

include_once($path_to_root . "/inventory/includes/db/items_db.inc");

$js = "";
if ($use_popup_windows)
	$js .= get_js_open_window(900, 500);
if ($use_date_picker)
	$js .= get_js_date_picker();

	if (isset($_GET['ModifyReceiptNumber']))
	{
	    $selected_id = $_GET['ModifyReceiptNumber'];
	    $page_title = "Modify Receipt#". $_GET['ModifyReceiptNumber'] . " against Service Order#" . $_GET['SONumber'];
	    $id = $_GET['SONumber'];
	} else {
	    $page_title = "Receive Items against Service Order#" . $_GET['SONumber'];
	}
	
page(_($help_context = $page_title), false, false, "", $js);
//---------------------------------------------------------------------------------------------------------------

if (isset($_GET['AddedID']))
{
    $grn = $_GET['AddedID'];
    $trans_type = ST_SORECEIVE;

    display_notification_centered(_("Service Order Receipt has been processed"));

    display_note(get_trans_view_str($trans_type, $grn, _("&View this Delivery")), 1);
    
    display_note(print_document_link($grn, _("Service Order Receipt - In Pass"), true, ST_SORECEIVE), 0, 1);
    
    $clearing_act = get_company_pref('grn_clearing_act');
    if ($clearing_act)
        display_note(get_gl_view_str($trans_type, $grn, _("View the GL Journal Entries for this Delivery")), 1);

//        hyperlink_params("$path_to_root/purchasing/supplier_invoice.php", _("Entry purchase &invoice for this receival"), "New=1");

        hyperlink_no_params("$path_to_root/manufacturing/inquiry/so_search.php", _("Select a different service order for receiving items against"));

        display_footer_exit();
}
if (isset($_GET['UpdatedID']))
{
    $grn = $_GET['UpdatedID'];
    $trans_type = ST_SORECEIVE;
    
    display_notification_centered(_("Service Order Receipt has been modified"));
    display_note(get_trans_view_str($trans_type, $grn, _("&View this Receipt")), 1);
    display_note(print_document_link($grn, _("Service Order Receipt - In Pass"), true, ST_SORECEIVE), 0, 1);
    hyperlink_no_params("$path_to_root/manufacturing/inquiry/so_search.php", _("Select a different service order for receiving items against"));
    display_footer_exit();
}

//--------------------------------------------------------------------------------------------------


//--------------------------------------------------------------------------------------------------

if ((!isset($_GET['SONumber']) || $_GET['SONumber'] == 0) && !isset($_SESSION['SO']))
{
	die (_("This page can only be opened if a service order has been selected. Please select a service order first."));
}

//--------------------------------------------------------------------------------------------------
//29072017::Ticket#361:: Capture item weight in Service Order Transactions
//27042018::Ticket#679: Not able to modify service order receipt weight if it is 0
function display_so_receive_items()
{
	div_start('so_grn_items');
    start_table(TABLESTYLE, "colspan=7 width=90%");
    $th = array(_("Item Code"), _("Description"), _("Category"), _("Qty. Ordered"), _("Unit"), _("Received"), _("This Delivery"),
            _("Outstanding"), _("Ordered Wt.(Kg)"), _("Received Wt.(Kg)"), _("This Wt. (Kg)"), _("Outstanding Wt. (Kg)"), _("Comments"), _("Reqd. By"), _("Service"), _("Service Charge"), _("Total"));
    table_header($th);

    /*show the line items on the order with the quantity being received for modification */

    $total = 0;
    $k = 0; //row colour counter

    if (count($_SESSION['SO']->line_items)> 0 )
    {
       	foreach ($_SESSION['SO']->line_items as $ln_itm)
       	{

			alt_table_row_color($k);
    		$qty_outstanding = $ln_itm->quantity - $ln_itm->qty_received;

 			if (!isset($_POST['Update']) && !isset($_POST['ProcessGoodsReceived']) && $ln_itm->receive_qty == 0)
    	  	{   //If no quantites yet input default the balance to be received
    	    	$ln_itm->receive_qty = $qty_outstanding;
    		}

    		
    		$line_total = round2(get_item_line_price_total($ln_itm->stock_id, $ln_itm->receive_qty, $ln_itm->price), user_price_dec());
    		//$line_total = ($ln_itm->receive_qty * $ln_itm->price);
    		$total += $line_total;

			label_cell($ln_itm->stock_id);
//Do not need to edit item name here, so disable it
// 			if ($qty_outstanding > 0)
// 				text_cells(null, $ln_itm->line_no . "Desc", $ln_itm->item_description, 30, 50);
// 			else
				label_cell($ln_itm->item_description);

			$item_result_category = get_item($ln_itm->stock_id);
			label_cell($item_result_category['category_description']);

			$dec = get_qty_dec($ln_itm->stock_id);
			
			qty_cell($ln_itm->quantity, false, $dec);
			label_cell($ln_itm->units);
			qty_cell($ln_itm->qty_received, false, $dec);
			
			if ($ln_itm->quantity - $ln_itm->qty_received > 0)
			{
			    //qty_cells(null, $ln_itm->line_no, number_format2($ln_itm->quantity - $ln_itm->qty_received, $dec), "align=right", null, $dec);
			    qty_cells(null, $ln_itm->line_no, number_format2(0, $dec), "align=right", null, $dec);
			} else {
			    qty_cell(0, false, $dec);
			}
			qty_cell($qty_outstanding, false, $dec);
			
			//29072017::Ticket#361:: Capture item weight in Service Order Transactions
			$wt_outstanding = $ln_itm->unit_weight - $ln_itm->unit_weight_received;
			qty_cell($ln_itm->unit_weight, false, $dec);
			qty_cell($ln_itm->unit_weight_received, false, $dec);
			
			//27042018::Ticket#679: Not able to modify service order receipt weight if it is 0
			if ($ln_itm->quantity - $ln_itm->qty_received > 0)
			//if ($ln_itm->unit_weight - $ln_itm->unit_weight_received > 0)
			{
			    qty_cells(null, 'weight'.$ln_itm->line_no, number_format2(0, $dec), "align=right", null, $dec);
			} else {
			    qty_cell(0, false, $dec);
			}
			qty_cell($wt_outstanding, false, $dec);
			
			if ($ln_itm->quantity - $ln_itm->qty_received > 0) {
			     textarea_cells(null, $ln_itm->line_no . 'comments', $ln_itm->comments, 20, 6);
			} else {
			    label_cell($ln_itm->comments);
			}
			
			if (!isset($_POST['Update']) && !isset($_POST['ProcessGoodsReceived']) && $ln_itm->receive_pkg_qty == 0)
			{   //If no quantites yet input default the balance to be received
				$ln_itm->receive_pkg_qty = $pkg_qty_outstanding;
			}
				
			label_cell($ln_itm->req_del_date);
			
			label_cell("(".$ln_itm->service_stock_id.")".$ln_itm->service_item_description);
			
			//get_item_service_rate_uom($stock_id)
			label_cell($ln_itm->price . "/" . get_item_service_rate_uom($ln_itm->stock_id));
			//amount_decimal_cell($ln_itm->price);
			amount_cell($line_total);
			end_row();
       	}
    }

	$colspan = count($th)-1;

	$display_sub_total = price_format($total/* + input_num('freight_cost')*/);

	label_row(_("Sub-total"), $display_sub_total, "colspan=$colspan align=right","align=right");
	$taxes = $_SESSION['SO']->get_taxes(input_num('freight_cost'), true);

	//$tax_total = display_edit_tax_items($taxes, $colspan, $_SESSION['SO']->tax_included);
	$tax_total = 0;

	$display_total = price_format(($total + input_num('freight_cost') + $tax_total));
	//$display_total = price_format(($total + input_num('freight_cost') + $tax_total - input_num('service_charge') - input_num('passing_charge')));


	start_row();
	label_cells(_("Amount Total"), $display_total, "colspan=$colspan align='right'","align='right'");
	end_row();
    end_table();

    display_heading(_('Delivery Notes'));
    start_table(TABLESTYLE2, "width=60%");

    //supplier_list_row(_("Delivered By:"), 'deliveredby', null, false, false);
    supplier_list_row(_("Delivered By:"), 'deliveredby', $_SESSION['SO']->supplier_id, false, false);
    textarea_row(_("Comments:"), "Comments", null, 31, 5);
		
    //textarea_row(_("Charges:"), "Misc", null, 31, 5);
		
    end_table();

	div_end();
}
//--------------------------------------------------------------------------------------------------
//29012018::Ticket#553: Ability to modify service order receipts
function display_so_receive_items_for_modify($receipt_no)
{
    div_start('so_grn_items');
    start_table(TABLESTYLE, "colspan=7 width=90%");
    $th = array(_("Item Code"), _("Description"), _("Category"), _("Qty. Ordered"), _("Unit"), _("Received"), _("This Delivery"),
            _("Outstanding"), _("Ordered Wt.(Kg)"), _("Received Wt.(Kg)"), _("This Wt. (Kg)"), _("Outstanding Wt. (Kg)"), _("Comments"), _("Reqd. By"), _("Service"), _("Service Charge"), _("Total"));
    table_header($th);
    
    /*show the line items on the order with the quantity being received for modification */
    
    $total = 0;
    $k = 0; //row colour counter
    
    if (count($_SESSION['SO']->line_items)> 0 )
    {
        foreach ($_SESSION['SO']->line_items as $ln_itm)
        {
            //Get the quantity received for the passed GRN for this sodetail line item.
            $so_grn_item_info = get_so_grn_item($ln_itm->po_detail_rec, $receipt_no);
            
            alt_table_row_color($k);
            $qty_outstanding = $ln_itm->quantity - $ln_itm->qty_received;
            
            if (!isset($_POST['Update']) && !isset($_POST['ProcessGoodsReceived']) && $ln_itm->receive_qty == 0)
            {   //If no quantites yet input default the balance to be received
                $ln_itm->receive_qty = $qty_outstanding;
            }
            
            
            $line_total = round2(get_item_line_price_total($ln_itm->stock_id, $ln_itm->receive_qty, $ln_itm->price), user_price_dec());
            //$line_total = ($ln_itm->receive_qty * $ln_itm->price);
            $total += $line_total;
            
            label_cell($ln_itm->stock_id);
            //Do not need to edit item name here, so disable it
            // 			if ($qty_outstanding > 0)
                // 				text_cells(null, $ln_itm->line_no . "Desc", $ln_itm->item_description, 30, 50);
            // 			else
            label_cell($ln_itm->item_description);
            
            $item_result_category = get_item($ln_itm->stock_id);
            label_cell($item_result_category['category_description']);
            
            $dec = get_qty_dec($ln_itm->stock_id);
            
            qty_cell($ln_itm->quantity, false, $dec);
            label_cell($ln_itm->units);
            qty_cell($ln_itm->qty_received, false, $dec);
            
            $_POST[$ln_itm->line_no] = $so_grn_item_info['qty_recd'];
            $_POST['actual'.$ln_itm->line_no] = $so_grn_item_info['qty_recd'];
            if ($so_grn_item_info['qty_recd'] > 0)
            {
                qty_cells(null, $ln_itm->line_no, number_format2(0, $dec), "align=right", null, $dec);
                hidden('actual'.$ln_itm->line_no);
            } else {
                qty_cell(0, false, $dec);
            }
            
            qty_cell($qty_outstanding, false, $dec);
            
            $wt_outstanding = $ln_itm->unit_weight - $ln_itm->unit_weight_received;
            qty_cell($ln_itm->unit_weight, false, $dec);
            qty_cell($ln_itm->unit_weight_received, false, $dec);
            
            $_POST['weight'.$ln_itm->line_no] = $so_grn_item_info['unit_weight_received'];
            $_POST['actual'.'weight'.$ln_itm->line_no] = $so_grn_item_info['unit_weight_received'];
            //if ($so_grn_item_info['unit_weight_received'] > 0)
            if ($so_grn_item_info['qty_recd'] > 0)
            {
                qty_cells(null, 'weight'.$ln_itm->line_no, number_format2(0, $dec), "align=right", null, $dec);
                hidden('actual'.'weight'.$ln_itm->line_no);
            } else {
                qty_cell(0, false, $dec);
            }
            
            qty_cell($wt_outstanding, false, $dec);
            
//             if ($ln_itm->quantity - $ln_itm->qty_received > 0) {
//                 textarea_cells(null, $ln_itm->line_no . 'comments', $ln_itm->comments, 20, 6);
//             } else {
//                 label_cell($ln_itm->comments);
//             }
            
            label_cell($ln_itm->comments);
            
            if (!isset($_POST['Update']) && !isset($_POST['ProcessGoodsReceived']) && $ln_itm->receive_pkg_qty == 0)
            {   //If no quantites yet input default the balance to be received
                $ln_itm->receive_pkg_qty = $pkg_qty_outstanding;
            }
            
            label_cell($ln_itm->req_del_date);
            
            label_cell("(".$ln_itm->service_stock_id.")".$ln_itm->service_item_description);
            
            //get_item_service_rate_uom($stock_id)
            label_cell($ln_itm->price . "/" . get_item_service_rate_uom($ln_itm->stock_id));
            //amount_decimal_cell($ln_itm->price);
            amount_cell($line_total);
            end_row();
        }
    }
    
    $colspan = count($th)-1;
    
    $display_sub_total = price_format($total/* + input_num('freight_cost')*/);
    
    label_row(_("Sub-total"), $display_sub_total, "colspan=$colspan align=right","align=right");
    $taxes = $_SESSION['SO']->get_taxes(input_num('freight_cost'), true);
    
    //$tax_total = display_edit_tax_items($taxes, $colspan, $_SESSION['SO']->tax_included);
    $tax_total = 0;
    
    $display_total = price_format(($total + input_num('freight_cost') + $tax_total));
    //$display_total = price_format(($total + input_num('freight_cost') + $tax_total - input_num('service_charge') - input_num('passing_charge')));
    
    
    start_row();
    label_cells(_("Amount Total"), $display_total, "colspan=$colspan align='right'","align='right'");
    end_row();
    end_table();
    
    display_heading(_('Delivery Notes'));
    start_table(TABLESTYLE2, "width=60%");
    
    //supplier_list_row(_("Delivered By:"), 'deliveredby', null, false, false);
    supplier_list_row(_("Delivered By:"), 'deliveredby', $_SESSION['SO']->supplier_id, false, false);
    textarea_row(_("Comments:"), "Comments", null, 31, 5);
    
    //textarea_row(_("Charges:"), "Misc", null, 31, 5);
    
    end_table();
    
    div_end();
}
//--------------------------------------------------------------------------------------------------


function check_so_changed()
{
    /*Now need to check that the order details are the same as they were when they were read
     into the Items array. If they've changed then someone else must have altered them */
    // Sherifoz 22.06.03 Compare against COMPLETED items only !!
    // Otherwise if you try to fullfill item quantities separately will give error.
    $result = get_so_items($_SESSION['PO']->order_no);

    	$line_no = 0;
    	while ($myrow = db_fetch($result))
        	{
    		$ln_item = $_SESSION['PO']->line_items[$line_no];
    		// only compare against items that are outstanding
    		$qty_outstanding = $ln_item->quantity - $ln_item->qty_received;
    		if ($qty_outstanding > 0)
        		{
            		if ($ln_item->qty_inv != $myrow["qty_invoiced"]	||
            			$ln_item->stock_id != $myrow["item_code"] ||
            			$ln_item->quantity != $myrow["quantity_ordered"] ||
            			$ln_item->qty_received != $myrow["quantity_received"])
                		{
            			return true;
            		}
        		}
        	 	$line_no++;
        	} /*loop through all line items of the order to ensure none have been invoiced */

        return false;
}

//--------------------------------------------------------------------------------------------------

function can_process()
{
    global $SysPrefs, $Refs;

    if (!isset($_SESSION['SO']))
    {
        display_error(_("There is nothing to process. Session not yet set."));
        return false;
    }

    if (count($_SESSION['SO']->line_items) <= 0)
    {
        display_error(_("There is nothing to process. Please enter valid quantities greater than zero."));
        return false;
    }

    if (!is_date($_POST['DefaultReceivedDate']))
    {
        display_error(_("The entered date is invalid."));
        set_focus('DefaultReceivedDate');
        return false;
    }

    if (!is_date_in_fiscalyear($_POST['DefaultReceivedDate']))
    {
        display_error(_("The entered date is not in fiscal year"));
        set_focus('DefaultReceivedDate');
        return false;
    }

    if (!$Refs->is_valid($_POST['ref']))
    {
        display_error(_("You must enter a reference."));
        set_focus('ref');
        return false;
    }

    if (!is_new_reference($_POST['ref'], ST_SORECEIVE))
    {
        display_error(_("The entered reference is already in use."));
        set_focus('ref');
        return false;
    }

    $something_received = 0;
    foreach ($_SESSION['SO']->line_items as $order_line)
    {
        if ($order_line->receive_qty > 0)
        {
            $something_received = 1;
            break;
        }
    }

        // Check whether trying to deliver more items than are recorded on the actual purchase order (+ overreceive allowance)
        $delivery_qty_too_large = 0;
    	foreach ($_SESSION['SO']->line_items as $order_line)
        	{
        	  	if ($order_line->receive_qty+$order_line->qty_received >
        	  		$order_line->quantity * (1+ ($SysPrefs->over_receive_allowance() / 100)))
            	  	{
        			$delivery_qty_too_large = 1;
        			break;
        	  	}
        	}

        if ($something_received == 0)
        { 	/*Then dont bother proceeding cos nothing to do ! */
            display_error(_("There is nothing to process. Please enter valid quantities greater than zero."));
            return false;
        }
        elseif ($delivery_qty_too_large == 1)
        {
            display_error(_("Entered quantities cannot be greater than the quantity entered on the service order including the allowed over-receive percentage") . " (" . $SysPrefs->over_receive_allowance() ."%)."
                    . "<br>" .
                    _("Modify the ordered items on the purchase order if you wish to increase the quantities."));
            return false;
        }

        return true;
}

//--------------------------------------------------------------------------------------------------
//06092018::Ticket#840: Do not show payment link if so grn is replacement -- Commented check_so_changed()..
function process_receive_so($close=false)
{
    global $path_to_root, $Ajax;

    if (!can_process())
        return;
//         if (check_so_changed())
//         {
//             display_error(_("This order has been changed or invoiced since this delivery was started to be actioned. Processing halted. To enter a delivery against this service order, it must be re-selected and re-read again to update the changes made by the other user."));

//             hyperlink_no_params("$path_to_root/manufacturing/inquiry/so_search.php",
//                     _("Select a different service order for receiving goods against"));

//             hyperlink_params("$path_to_root/manufacturing/so_receive_items.php",
//                     _("Re-Read the updated service order for receiving goods against"),
//                     "SONumber=" . $_SESSION['SO']->order_no);

//                     unset($_SESSION['SO']->line_items);
//                     unset($_SESSION['SO']);
//                     unset($_POST['ProcessGoodsReceived']);
//                     $Ajax->activate('_page_body');
//                     display_footer_exit();
//         }

        $grn = &$_SESSION['SO'];

        $grn->orig_order_date = $_POST['DefaultReceivedDate'];

        /*
         * Multi user support entries starts here
         */
        //Current reference may already be incremented because of insert from another user. So use the new reference
//         $current_ref = get_next_reference(ST_SORECEIVE);
//         if ($_POST['ref'] != $current_ref)
//         {
//             $grn->reference = $current_ref;
//         } else {
//             $grn->reference = $_POST['ref'];
//         }
        /*
         * Multi user support entries ends here
         */

        $grn->Location = $_POST['Location'];

        $grn->less_charges = $_POST['less_charges'];

        $grn->delivered_by = $_POST['deliveredby'];
        $grn->delivery_notes = $_POST['Comments'];

//         $grn->service_charge = $_POST['service_charge'];
//         $grn->passing_charge = $_POST['passing_charge'];

        $grn->misc = $_POST['Comments'];
        
        //19042020::Feature #242 - Phase 3 - [B15]Return status should be marked separately in Jute Rugs landing other than in comment box.
        $grn->type = $_POST['type'];


        $grn_no = add_so_grn($grn, $close);

        new_doc_date($_POST['DefaultReceivedDate']);
        unset($_SESSION['SO']->line_items);
        unset($_SESSION['SO']);

        meta_forward($_SERVER['PHP_SELF'], "AddedID=$grn_no");
}

//29012018::Ticket#553: Ability to modify service order receipts
//19042020::Feature #242 - Phase 3 - [B15]Return status should be marked separately in Jute Rugs landing other than in comment box.
function process_receive_update_so($close=false)
{
    global $path_to_root, $Ajax;
    
    $grn = &$_SESSION['SO'];
    //$grn->orig_order_date = $_POST['DefaultReceivedDate'];
    $grn->delivery_date = $_POST['DefaultReceivedDate'];
    //$grn->Location = $_POST['Location'];
    $grn->delivered_by = $_POST['deliveredby'];
    //$grn->delivery_notes = $_POST['Comments'];
    $grn->misc = $_POST['Comments'];
    
    $grn->type = $_POST['type'] == '' ? 0 : 1;
    
    update_so_grn($grn, $_POST['selected_so_receipt'], $close);
    
    new_doc_date($_POST['DefaultReceivedDate']);
    unset($_SESSION['SO']->line_items);
    unset($_SESSION['SO']);
    meta_forward($_SERVER['PHP_SELF'], "UpdatedID=".$_POST['selected_so_receipt']);
}
//Modify a Service order receipt
//--------------------------------------------------------------------------------------------------
if (isset($_GET['SONumber']) && $_GET['SONumber'] > 0 && !isset($_POST['Update']) && isset($_GET['ModifyReceiptNumber']))
{
    create_new_so_receive(ST_SERVICEORDER, $_GET['SONumber']);
    $_SESSION['SO']->trans_type = ST_SORECEIVE;
    
    //Get reference number for the receipt to be modified.
    $sogrnbatch = get_so_grn_batch($_GET['ModifyReceiptNumber']);
    $reference = $sogrnbatch['reference'];
    
    $_POST['selected_so_receipt'] = $_GET['ModifyReceiptNumber'];
    
    $_SESSION['SO']->reference = $reference;
    $_SESSION['SO']->delivery_date = sql2date($sogrnbatch['delivery_date']);
    $_SESSION['SO']->type = $sogrnbatch['type'];
    
    copy_from_cart();
}
//New Service order receipt
//29042020::Feature #244 - Phase 3 - Service Order Enhancements receipt enhancements
if (isset($_GET['SONumber']) && $_GET['SONumber'] > 0 && !isset($_POST['Update']) && !isset($_GET['ModifyReceiptNumber']))
{
    create_new_so_receive(ST_SERVICEORDER, $_GET['SONumber']);
	$_SESSION['SO']->trans_type = ST_SORECEIVE;
	$_SESSION['SO']->reference = $Refs->get_next(ST_SORECEIVE);
	copy_from_cart();
	$_POST['Comments'] = '';
}


//--------------------------------------------------------------------------------------------------
if (isset($_POST['ProcessGoodsReceived'])  || isset($_POST['ProcessAndClose']))
{
    
    foreach ($_SESSION['SO']->line_items as $line)
    {
        if( ($line->quantity - $line->qty_received) > 0) {
            $_POST[$line->line_no] = max($_POST[$line->line_no], 0);
            if (!check_num($line->line_no))
                $_POST[$line->line_no] = number_format2(0, get_qty_dec($line->stock_id));
    
            if (!isset($_POST['DefaultReceivedDate']) || $_POST['DefaultReceivedDate'] == "")
                $_POST['DefaultReceivedDate'] = new_doc_date();
    
            $_SESSION['SO']->line_items[$line->line_no]->receive_qty = input_num($line->line_no);
                        	
            if (isset($_POST[$line->line_no . "Desc"]) && strlen($_POST[$line->line_no . "Desc"]) > 0)
            {
                $_SESSION['SO']->line_items[$line->line_no]->item_description = $_POST[$line->line_no . "Desc"];
            }

            if (isset($_POST[$line->line_no . "comments"]) && strlen($_POST[$line->line_no . "comments"]) > 0)
            {
                $_SESSION['SO']->line_items[$line->line_no]->comments = $_POST[$line->line_no . "comments"];
            }
            
            //30072017::Ticket#361:: Capture item weight in Service Order Transactions
//             if (isset($_POST["weight".$line->line_no]) && strlen($_POST["weight".$line->line_no]) > 0)
//             {
//                 $_SESSION['SO']->line_items[$line->line_no]->receive_unit_weight= $_POST["weight".$line->line_no];
//             }
    //29122017::Ticket#520: Weight not saved on receiving service order items
            $_SESSION['SO']->line_items[$line->line_no]->receive_unit_weight = input_num("weight".$line->line_no);
        }
    }
    $Ajax->activate('grn_items');
}

//29012018::Ticket#553: Ability to modify service order receipts
if (isset($_POST['ProcessUpdateGoodsReceived']))
{
    foreach ($_SESSION['SO']->line_items as $line)
    {
        if( ($line->quantity - ($line->qty_received - $_POST['actual'.$line->line_no])) > 0)
        {
            $_POST[$line->line_no] = max($_POST[$line->line_no], 0);
            if (!check_num($line->line_no))
            {
                $_POST[$line->line_no] = number_format2(0, get_qty_dec($line->stock_id));
            }
            $_SESSION['SO']->line_items[$line->line_no]->receive_qty = input_num($line->line_no);
            $_SESSION['SO']->line_items[$line->line_no]->receive_unit_weight = input_num("weight".$line->line_no);
        }
    }
    $Ajax->activate('grn_items');
}
//--------------------------------------------------------------------------------------------------

if (isset($_POST['ProcessGoodsReceived']))
{
    process_receive_so();
}
if (isset($_POST['ProcessAndClose']))
{
    process_receive_so(true);
}
if (isset($_POST['ProcessUpdateGoodsReceived']))
{
    process_receive_update_so();
}


//--------------------------------------------------------------------------------------------------

start_form();

hidden('selected_so_receipt');

if ($_GET['ModifyReceiptNumber'] > 0)
{
    display_so_grn_summary($_SESSION['SO'], false, $_GET['ModifyReceiptNumber']);
    display_heading(_("Items already Received for Modification"));
    display_so_receive_items_for_modify($_GET['ModifyReceiptNumber']);
} else {
    display_so_grn_summary($_SESSION['SO'], true);
    display_heading(_("Items to Receive"));
    display_so_receive_items();
}
echo '<br>';

if ($_GET['ModifyReceiptNumber'] > 0)
{
    submit_center_first('ProcessUpdateGoodsReceived', _("Process Update"), '', 'default');
} else 
{
    submit_center_first('ProcessGoodsReceived', _("Process Receive Items"), '', 'default');
    //submit_center_last('ProcessAndClose', _("Process Receive And Close Order"), '', true);
}


end_form();

//--------------------------------------------------------------------------------------------------
end_page();
?>

