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

//YIS::Modified::08062016::Handle service charge
//YIS::Modified::22082016::#65 - Ability to use dimension(related to UOM) in Sales transactions
//17072017::Ticket#336: Ability to generate custom document reference number for suppliers
//19102017::Ticket#374: Ability to track Shipments
//03012018::Ticket#533: Unable to deliver already partially delivered sales order
//03072018::Ticket#791: Fix issues with Stuffing against sales order and delivery against stuffing
//01012020::Bug #161-Unable to deliver from sales order if not all items are having sufficient stock

//-----------------------------------------------------------------------------
//
//	Entry/Modify Delivery Note against Sales Order
//
$page_security = 'SA_SALESDELIVERY';
$path_to_root = "..";

include_once($path_to_root . "/sales/includes/cart_class.inc");
include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/includes/data_checks.inc");
include_once($path_to_root . "/includes/manufacturing.inc");
include_once($path_to_root . "/sales/includes/sales_db.inc");
include_once($path_to_root . "/sales/includes/sales_ui.inc");
include_once($path_to_root . "/reporting/includes/reporting.inc");
include_once($path_to_root . "/taxes/tax_calc.inc");

include_once($path_to_root . "/admin/db/workflow_db.inc");

$js = "";
if ($use_popup_windows) {
	$js .= get_js_open_window(900, 500);
}
if ($use_date_picker) {
	$js .= get_js_date_picker();
}

if (isset($_GET['ModifyDelivery'])) {
	$_SESSION['page_title'] = sprintf(_("Modifying Delivery Note # %d."), $_GET['ModifyDelivery']);
	$help_context = "Modifying Delivery Note";
	processing_start();
} elseif (isset($_GET['OrderNumber'])) {
	$_SESSION['page_title'] = _($help_context = "Deliver Items for a Sales Order");
	processing_start();
}

page($_SESSION['page_title'], false, false, "", $js);

if (isset($_GET['AddedID'])) {
	$dispatch_no = $_GET['AddedID'];

	display_notification_centered(sprintf(_("Delivery # %d has been entered."),$dispatch_no));

	display_note(get_customer_trans_view_str(ST_CUSTDELIVERY, $dispatch_no, _("&View This Delivery")), 0, 1);

	//Comment::YIS::Modified::21032014::Added . "-" . ST_CUSTDELIVERY
	display_note(print_document_link($dispatch_no . "-" . ST_CUSTDELIVERY, _("&Print Delivery Note"), true, ST_CUSTDELIVERY));
	display_note(print_document_link($dispatch_no, _("&Email Delivery Note"), true, ST_CUSTDELIVERY, false, "printlink", "", 1), 1, 1);
//	display_note(print_document_link($dispatch_no, _("P&rint as Packing Slip"), true, ST_CUSTDELIVERY, false, "printlink", "", 0, 1));
//	display_note(print_document_link($dispatch_no, _("E&mail as Packing Slip"), true, ST_CUSTDELIVERY, false, "printlink", "", 1, 1), 1);

	display_note(get_gl_view_str(13, $dispatch_no, _("View the GL Journal Entries for this Dispatch")),1);

	hyperlink_params("$path_to_root/sales/customer_invoice.php", _("Invoice This Delivery"), "DeliveryNumber=$dispatch_no");

	hyperlink_params("$path_to_root/sales/inquiry/sales_orders_view.php", _("Select Another Order For Dispatch"), "OutstandingOnly=1");

	display_footer_exit();

} elseif (isset($_GET['UpdatedID'])) {

	$delivery_no = $_GET['UpdatedID'];

	display_notification_centered(sprintf(_('Delivery Note # %d has been updated.'),$delivery_no));

	display_note(get_trans_view_str(ST_CUSTDELIVERY, $delivery_no, _("View this delivery")), 0, 1);

	display_note(print_document_link($delivery_no, _("&Print Delivery Note"), true, ST_CUSTDELIVERY));
	display_note(print_document_link($delivery_no, _("&Email Delivery Note"), true, ST_CUSTDELIVERY, false, "printlink", "", 1), 1, 1);
	display_note(print_document_link($delivery_no, _("P&rint as Packing Slip"), true, ST_CUSTDELIVERY, false, "printlink", "", 0, 1));
	display_note(print_document_link($delivery_no, _("E&mail as Packing Slip"), true, ST_CUSTDELIVERY, false, "printlink", "", 1, 1), 1);

	hyperlink_params($path_to_root . "/sales/customer_invoice.php", _("Confirm Delivery and Invoice"), "DeliveryNumber=$delivery_no");

	hyperlink_params($path_to_root . "/sales/inquiry/sales_deliveries_view.php", _("Select A Different Delivery"), "OutstandingOnly=1");

	display_footer_exit();
}
//-----------------------------------------------------------------------------

if (isset($_GET['OrderNumber']) && $_GET['OrderNumber'] > 0) {

	$ord = new Cart(ST_SALESORDER, $_GET['OrderNumber'], true);

	if ($ord->count_items() == 0) {
		hyperlink_params($path_to_root . "/sales/inquiry/sales_orders_view.php",
			_("Select a different sales order to delivery"), "OutstandingOnly=1");
		die ("<br><b>" . _("This order has no items. There is nothing to delivery.") . "</b>");
	}

 	// Adjust Shipping Charge based upon previous deliveries TAM
	adjust_shipping_charge($ord, $_GET['OrderNumber']);

	$_SESSION['Items'] = $ord;
	copy_from_cart();

} elseif (isset($_GET['ModifyDelivery']) && $_GET['ModifyDelivery'] > 0) {

	$_SESSION['Items'] = new Cart(ST_CUSTDELIVERY, $_GET['ModifyDelivery']);

	if ($_SESSION['Items']->count_items() == 0) {
		hyperlink_params($path_to_root . "/sales/inquiry/sales_orders_view.php",
			_("Select a different delivery"), "OutstandingOnly=1");
		echo "<br><center><b>" . _("This delivery has all items invoiced. There is nothing to modify.") .
			"</center></b>";
		display_footer_exit();
	}

	copy_from_cart();

} elseif ( !processing_active() ) {
	/* This page can only be called with an order number for invoicing*/

	display_error(_("This page can only be opened if an order or delivery note has been selected. Please select it first."));

	hyperlink_params("$path_to_root/sales/inquiry/sales_orders_view.php", _("Select a Sales Order to Delivery"), "OutstandingOnly=1");

	end_page();
	exit;

} else {
	check_edit_conflicts();

	if (!check_quantities()) {
		display_error(_("Selected quantity cannot be less than quantity invoiced nor more than quantity	not dispatched on sales order."));

	} elseif(!check_num('ChargeFreightCost', 0)) {
		display_error(_("Freight cost cannot be less than zero"));
		set_focus('ChargeFreightCost');
	}
}

//-----------------------------------------------------------------------------

function check_data()
{
	global $Refs;

	if (!isset($_POST['DispatchDate']) || !is_date($_POST['DispatchDate']))	{
		display_error(_("The entered date of delivery is invalid."));
		set_focus('DispatchDate');
		return false;
	}

	if (!is_date_in_fiscalyear($_POST['DispatchDate'])) {
		display_error(_("The entered date of delivery is not in fiscal year."));
		set_focus('DispatchDate');
		return false;
	}

	if (!isset($_POST['due_date']) || !is_date($_POST['due_date']))	{
		display_error(_("The entered dead-line for invoice is invalid."));
		set_focus('due_date');
		return false;
	}

	if ($_SESSION['Items']->trans_no==0) {
		if (!$Refs->is_valid($_POST['ref'])) {
			display_error(_("You must enter a reference."));
			set_focus('ref');
			return false;
		}
	}
	if ($_POST['ChargeFreightCost'] == "") {
		$_POST['ChargeFreightCost'] = price_format(0);
	}

	if (!check_num('ChargeFreightCost',0)) {
		display_error(_("The entered shipping value is not numeric."));
		set_focus('ChargeFreightCost');
		return false;
	}

	if ($_SESSION['Items']->has_items_dispatch() == 0 && input_num('ChargeFreightCost') == 0) {
		display_error(_("There are no item quantities on this delivery note."));
		return false;
	}

	if (!check_quantities()) {
		return false;
	}

	return true;
}
//------------------------------------------------------------------------------
//19102017::Ticket#374: Ability to track Shipments
function copy_to_cart()
{
	$cart = &$_SESSION['Items'];
	$cart->ship_via = $_POST['ship_via'];
	$cart->freight_cost = input_num('ChargeFreightCost');
	
	//YIS::Added::08062016::Handle service charges
	$cart->service_charge = input_num('ChargeServiceCharge');
	
	$cart->document_date = $_POST['DispatchDate'];
	$cart->due_date =  $_POST['due_date'];
	$cart->Location = $_POST['Location'];
	$cart->Comments = $_POST['Comments'];
	
	//Comment::YIS::Add::12032014
	$cart->Misc = $_POST['Misc'];
	
	$cart->dimension_id = $_POST['dimension_id'];
	$cart->dimension2_id = $_POST['dimension2_id'];
	if ($cart->trans_no == 0)
		$cart->reference = $_POST['ref'];

		$cart->delivery_ref = $_POST['delivery_ref'];
}
//------------------------------------------------------------------------------
//19102017::Ticket#374: Ability to track Shipments
function copy_from_cart()
{
	$cart = &$_SESSION['Items'];
	$_POST['ship_via'] = $cart->ship_via;
	$_POST['ChargeFreightCost'] = price_format($cart->freight_cost);
	
	//YIS::Added::08062016::Handle service charges
	$_POST['ChargeServiceCharge'] = price_format($cart->service_charge);
	
	$_POST['DispatchDate'] = $cart->document_date;
	$_POST['due_date'] = $cart->due_date;
	$_POST['Location'] = $cart->Location;
	$_POST['Comments'] = $cart->Comments;
	
	//Comment::YIS::Add::12032014
	$_POST['Misc']= $cart->Misc;
	
	$_POST['dimension_id'] = $cart->dimension_id;
	$_POST['dimension2_id'] = $cart->dimension2_id;
	$_POST['cart_id'] = $cart->cart_id;
	$_POST['ref'] = $cart->reference;
	
	$_POST['delivery_ref'] = $cart->delivery_ref;
}
//------------------------------------------------------------------------------

/*
 * YIS::Modify::09112014::Addd Marks if updated or not
 * YIS::10062015::Added dispatched package quantity
 * YIS::Modified::22082016::#65 - Ability to use dimension(related to UOM) in Sales transactions
 * 06112017::Ticket#458: Package quantity and Quantity validation in Sales Order entry, Delivery , Invoice
 * 03072018::Ticket#791: Fix issues with Stuffing against sales order and delivery against stuffing
 */
function check_quantities()
{
	$ok =1;
	// Update cart delivery quantities/descriptions
	foreach ($_SESSION['Items']->line_items as $line=>$itm) {
			// $_POST['Line'.$line . 'pkg']=
// 		if (isset ( $_POST ['Line' . $line] )) {
// 			if ($_SESSION ['Items']->trans_no) {
// 				$min = $itm->qty_done;
// 				$max = $itm->quantity;
// 			} else {
// 				$min = 0;
// 				$max = $itm->quantity - $itm->qty_done;
// 			}
			
// 			if (check_num ( 'Line' . $line, $min, $max )) {
// 				$_SESSION ['Items']->line_items [$line]->qty_dispatched = input_num ( 'Line' . $line );
// 				$_SESSION ['Items']->line_items [$line]->package_quantity_dispatched = input_num ( 'Line' . $line . 'pkg' );
// 			} else {
// 				set_focus ( 'Line' . $line );
// 				$ok = 0;
// 			}
// 		}
        //23032017::Ticket#205-Use package qty only if != 0
	    if (isset ( $_POST ['Line' . $line] )) {
	        if ($_SESSION ['Items']->trans_no) {
	            if ($itm->package_quantity > 0) {
	               $min = $itm->qty_done * $itm->package_quantity_done;
	               $max = $itm->quantity * $itm->package_quantity;
	            } else {
	                $min = $itm->qty_done;
	                $max = $itm->quantity;
	            }
	        } else {
	            if ($itm->package_quantity > 0) {
	               $min = 0;
	               $max = ($itm->quantity * $itm->package_quantity) - ($itm->qty_done * $itm->package_quantity_done);
	            } else {
	                $min = 0;
	                $max = $itm->quantity - $itm->qty_done;
	            }
	        }
	        //23032017::Ticket#205-Use package qty only if != 0
            if (input_num ( 'Line' . $line . 'pkg' ) > 0) {
	           $input_quantity = input_num ( 'Line' . $line ) * input_num ( 'Line' . $line . 'pkg' );
            } else {
                $input_quantity = input_num ( 'Line' . $line );
            }
	        $_POST ['Line' . $line . 'TotalQty'] = $input_quantity;
	        
	        if (check_num ( 'Line' . $line . 'TotalQty', $min, $max )) {
	            $_SESSION ['Items']->line_items [$line]->qty_dispatched = input_num ( 'Line' . $line );
	            $_SESSION ['Items']->line_items [$line]->package_quantity_dispatched = input_num ( 'Line' . $line . 'pkg' );
	        } else {
	            set_focus ( 'Line' . $line . 'pkg' );
	            $ok = 0;
	        }
	    }
	    if (input_num ( 'Line' . $line . 'pkg' ) > 0 && input_num ( 'Line' . $line) <= 0)
	    {
	        $ok = 0;
	        set_focus ( 'Line' . $line);
	    }
// 	    03072018::Ticket#791: Fix issues with Stuffing against sales order and delivery against stuffing - Commented below two checks
// 	    if ($itm->package_quantity > 0 && input_num ( 'Line' . $line . 'pkg' ) <= 0 && input_num ( 'Line' . $line) > 0)
// 	    {
// 	        $ok = 0;
// 	        set_focus ( 'Line' . $line . 'pkg');
// 	    }
// 	    if (input_num ( 'Line' . $line . 'pkg' ) > 0 && input_num ( 'Line' . $line) != $itm->quantity)
// 	    {
// 	        $ok = 0;
// 	        set_focus ( 'Line' . $line);
// 	    }
	    
		//Comment::YIS::Added for saving Marks
		if (isset($_POST['Line'.$line.'Marks'])) {
			$line_marks = $_POST['Line'.$line.'Marks'];
			if (strlen($line_marks) > 0) {
				$_SESSION['Items']->line_items[$line]->marks = $line_marks;
			}
		}
		
		if (isset($_POST['Line'.$line.'Desc'])) {
			$line_desc = $_POST['Line'.$line.'Desc'];
			if (strlen($line_desc) > 0) {
				$_SESSION['Items']->line_items[$line]->item_description = $line_desc;
			}
		}
	}
// ...
//	else
//	  $_SESSION['Items']->freight_cost = input_num('ChargeFreightCost');
	return $ok;
}
//------------------------------------------------------------------------------
//01012020::Bug #161-Unable to deliver from sales order if not all items are having sufficient stock
function check_qoh()
{
    global $SysPrefs;
    $dn = &$_SESSION['Items'];
    $newdelivery = ($dn->trans_no==0);
    if (!$SysPrefs->allow_negative_stock()) {
        foreach ($_SESSION['Items']->line_items as $itm) {
            $qty_dispatched = $itm->package_quantity > 0 ? $itm->package_quantity_dispatched * $itm->qty_dispatched : $itm->qty_dispatched;
            if ($qty_dispatched && has_stock_holding($itm->mb_flag)) {
                $qoh_by_date = get_qoh_on_date($itm->stock_id, $_POST['Location'], $_POST['DispatchDate']);
                $qoh_abs = get_qoh_on_date($itm->stock_id, $_POST['Location'], null);
                //If editing current delivery delivered qty should be added
                if (!$newdelivery)
                {
                    $delivered = get_already_delivered($itm->stock_id, $_POST['Location'], key($dn->trans_no));

                    $qoh_abs = $qoh_abs - $delivered;
                    $qoh_by_date = $qoh_by_date - $delivered;
                }
                $qoh = ($qoh_by_date < $qoh_abs ? $qoh_by_date : $qoh_abs);
                if ($qty_dispatched > $qoh) {
                    display_error(_("The delivery cannot be processed because there is an insufficient quantity for item:") .
                        " " . $itm->stock_id . " - " . $itm->item_description);
                    return false;
                }
            }
        }
    }
    return true;
}

//------------------------------------------------------------------------------

if (isset($_POST['process_delivery']) && check_data() && check_qoh()) {
	$dn = &$_SESSION['Items'];

	if ($_POST['bo_policy']) {
		$bo_policy = 0;
	} else {
		$bo_policy = 1;
	}
	$newdelivery = ($dn->trans_no == 0);

	copy_to_cart();
	if ($newdelivery) new_doc_date($dn->document_date);
	$delivery_no = $dn->write($bo_policy);
	if ($delivery_no == -1)
	{
		display_error(_("The entered reference is already in use."));
		set_focus('ref');
	}
	else
	{
		processing_end();
		if ($newdelivery) {
			meta_forward($_SERVER['PHP_SELF'], "AddedID=$delivery_no");
		} else {
			meta_forward($_SERVER['PHP_SELF'], "UpdatedID=$delivery_no");
		}
	}
}

if (isset($_POST['Update']) || isset($_POST['_Location_update']) || isset($_POST['qty'])) {
	$Ajax->activate('Items');
}
//------------------------------------------------------------------------------
start_form();
hidden('cart_id');

start_table(TABLESTYLE2, "width=80%", 5);
echo "<tr><td>"; // outer table

start_table(TABLESTYLE, "width=100%");
start_row();
label_cells(_("Customer"), $_SESSION['Items']->customer_name, "class='tableheader2'");
label_cells(_("Branch"), get_branch_name($_SESSION['Items']->Branch), "class='tableheader2'");
label_cells(_("Currency"), $_SESSION['Items']->customer_currency, "class='tableheader2'");
end_row();
start_row();

//if (!isset($_POST['ref']))
//	$_POST['ref'] = $Refs->get_next(ST_CUSTDELIVERY);
//17072017::Ticket#336: Ability to generate custom document reference number for suppliers
if ($_SESSION['Items']->trans_no==0) {
    $_POST['ref'] = $Refs->get_cust_next(ST_CUSTDELIVERY, $_SESSION['Items']->customer_id);
	ref_cells(_("Reference"), 'ref', '', null, "class='tableheader2'");
} else {
	label_cells(_("Reference"), $_SESSION['Items']->reference, "class='tableheader2'");
}

label_cells(_("For Sales Order"), get_customer_trans_view_str(ST_SALESORDER, $_SESSION['Items']->order_no), "class='tableheader2'");

label_cells(_("Sales Type"), $_SESSION['Items']->sales_type_name, "class='tableheader2'");
end_row();
start_row();

if (!isset($_POST['Location'])) {
	$_POST['Location'] = $_SESSION['Items']->Location;
}
label_cell(_("Delivery From"), "class='tableheader2'");
locations_list_cells(null, 'Location', null, false, true);

if (!isset($_POST['ship_via'])) {
	$_POST['ship_via'] = $_SESSION['Items']->ship_via;
}
label_cell(_("Shipping Company"), "class='tableheader2'");
shippers_list_cells(null, 'ship_via', $_POST['ship_via']);

// set this up here cuz it's used to calc qoh
if (!isset($_POST['DispatchDate']) || !is_date($_POST['DispatchDate'])) {
	$_POST['DispatchDate'] = new_doc_date();
	if (!is_date_in_fiscalyear($_POST['DispatchDate'])) {
		$_POST['DispatchDate'] = end_fiscalyear();
	}
}
date_cells(_("Date"), 'DispatchDate', '', $_SESSION['Items']->trans_no==0, 0, 0, 0, "class='tableheader2'");
end_row();

end_table();

echo "</td><td>";// outer table

start_table(TABLESTYLE, "width=90%");

if (!isset($_POST['due_date']) || !is_date($_POST['due_date'])) {
	$_POST['due_date'] = get_invoice_duedate($_SESSION['Items']->payment, $_POST['DispatchDate']);
}
customer_credit_row($_SESSION['Items']->customer_id, $_SESSION['Items']->credit, "class='tableheader2'");
// 2010-09-03 Joe Hunt
//18022017::Hide dimensions
// $dim = get_company_pref('use_dimension');
// if ($dim > 0) {
// 	start_row();
// 	label_cell(_("Dimension").":", "class='tableheader2'");
// 	dimensions_list_cells(null, 'dimension_id', null, true, ' ', false, 1, false);
// 	end_row();
// }
// else
	hidden('dimension_id', 0);
// if ($dim > 1) {
// 	start_row();
// 	label_cell(_("Dimension")." 2:", "class='tableheader2'");
// 	dimensions_list_cells(null, 'dimension2_id', null, true, ' ', false, 2, false);
// 	end_row();
// }
// else
	hidden('dimension2_id', 0);
//---------
start_row();
date_cells(_("Invoice Dead-line"), 'due_date', '', null, 0, 0, 0, "class='tableheader2'");
end_row();

//19102017::Ticket#374: Ability to track Shipments
text_row(_("Delivery Ref."), 'delivery_ref', null, 15, 30);

end_table();

echo "</td></tr>";
end_table(1); // outer table

$row = get_customer_to_order($_SESSION['Items']->customer_id);
if ($row['dissallow_invoices'] == 1)
{
	display_error(_("The selected customer account is currently on hold. Please contact the credit control personnel to discuss."));
	end_form();
	end_page();
	exit();
}
display_heading(_("Delivery Items"));
div_start('Items');
start_table(TABLESTYLE, "width=80%");

$new = $_SESSION['Items']->trans_no==0;
//Comment::YIS::Modify::25082013::Added Package qty & units
//Comment::YIS::Modify::09112014::Added Marks
// //Comment::YIS::Modify::09062015::Moved Package after uom
// $th = array(_("Item Code"), _("Item Description"),
// 	$new ? _("Ordered") : _("Max. delivery"), _("Units"), $new ? _("Delivered") : _("Invoiced"),
// 	_("This Delivery"), _("Pkg. Quantity"), _("Pkg. Units"), _("Marks"), _("Price"), _("Tax Type"), _("Discount"), _("Total"));

//Comment::YIS::Modify::09062015::Moved Package after uom and added This delivery for package
// $th = array(_("Item Code"), _("Item Description"),
// 	$new ? _("Ordered") : _("Max. delivery"), _("Units"), $new ? _("Delivered") : _("Invoiced"),
// 	_("This Delivery"), _("Pkg. Quantity"), _("Pkg. Units"), _("Pkg. Delivered"), _("This Delivery"), _("Marks"), _("Price"), _("Tax Type"), _("Discount"), _("Total"));

//YIS::Modified::22082016::#65 - Ability to use dimension(related to UOM) in Sales transactions
$th = array(_("Item Code"), _("Item Description"), $new ? _("Pkg. Quantity Ordered") : _("Max. Package delivery"), _("Pkg. Units"), $new ? _("Pkg. Delivered") : _("Pkg. Invoiced"), _("This Delivery"), 
		$new ? _(" Qty Ordered") : _("Max. delivery"), _("Units"), $new ? _("Delivered") : _("Invoiced"), _("This Delivery"), _("Marks"), _("Price"), _("Tax Type"), _("Discount"), _("Total"));


table_header($th);
$k = 0;
$has_marked = false;

foreach ($_SESSION['Items']->line_items as $line=>$ln_itm) {
    //03012018::Ticket#533: Unable to delivery already partially delivered sales order
    $quantity = $ln_itm->package_quantity > 0 ? $ln_itm->package_quantity * $ln_itm->quantity : $ln_itm->quantity;
    $quantity_done = $ln_itm->package_quantity_done > 0 ? $ln_itm->package_quantity_done * $ln_itm->qty_done : $ln_itm->qty_done;
    $quantity_dispatched = $ln_itm->package_quantity_dispatched > 0 ? $ln_itm->package_quantity_dispatched * $ln_itm->qty_dispatched : $ln_itm->qty_dispatched;
    
// 	if ($ln_itm->quantity==$ln_itm->qty_done) {
// 		continue; //this line is fully delivered
// 	}
    if ($quantity==$quantity_done) {
        continue; //this line is fully delivered
    }
    
    if ($ln_itm->package_quantity > 0)
    {
        $ln_itm->qty_dispatched = $ln_itm->quantity;
    }
    
    if(isset($_POST['_Location_update']) || isset($_POST['clear_quantity']) || isset($_POST['reset_quantity'])) {
		// reset quantity
		//$ln_itm->qty_dispatched = $ln_itm->quantity-$ln_itm->qty_done;
        if ($ln_itm->package_quantity > 0)
        {
            $ln_itm->package_quantity_dispatched = $ln_itm->package_quantity - $ln_itm->package_quantity_done;
            $ln_itm->qty_dispatched = $ln_itm->quantity;
        } else {
            $ln_itm->qty_dispatched = $ln_itm->quantity-$ln_itm->qty_done;
        }
	}
	// if it's a non-stock item (eg. service) don't show qoh
	$show_qoh = true;
// 	if ($SysPrefs->allow_negative_stock() || !has_stock_holding($ln_itm->mb_flag) ||
// 		$ln_itm->qty_dispatched == 0) {
// 		$show_qoh = false;
// 	}
	if ($SysPrefs->allow_negative_stock() || !has_stock_holding($ln_itm->mb_flag) ||
        $quantity_dispatched == 0) {
	       $show_qoh = false;
    }
	        
	if ($show_qoh) {
		$qoh = get_qoh_on_date($ln_itm->stock_id, $_POST['Location'], $_POST['DispatchDate']);
	}

// 	if ($show_qoh && ($ln_itm->qty_dispatched > $qoh)) {
// 		// oops, we don't have enough of one of the component items
// 		start_row("class='stockmankobg'");
// 		$has_marked = true;
// 	} else {
// 		alt_table_row_color($k);
// 	}
	if ($show_qoh && ($quantity_dispatched > $qoh)) {
	    // oops, we don't have enough of one of the component items
	    start_row("class='stockmankobg'");
	    $has_marked = true;
	} else {
	    alt_table_row_color($k);
	}
	
	view_stock_status_cell($ln_itm->stock_id);

	if ($ln_itm->descr_editable)
		text_cells(null, 'Line'.$line.'Desc', $ln_itm->item_description, 30, 50);
	else
		label_cell($ln_itm->item_description);

	$dec = get_qty_dec($ln_itm->stock_id);
	
	
	//Comment::YIS::Add::25082013
	qty_cell($ln_itm->package_quantity, false, $dec);
	label_cell($ln_itm->packages);
	
	//Comment::YIS::Modify::09062015::Delivered package count
	qty_cell($ln_itm->package_quantity_done, false, $dec);
	
	//Comment::YIS::Modify::09062015::Provision to enter package count to be delivered
// 	$_POST['Line'.$line . 'pkg']=$ln_itm->package_quantity_dispatched; /// clear post so value displayed in the fiel is the 'new' quantity
// 	small_qty_cells(null, 'Line'. $line . 'pkg', qty_format($ln_itm->package_quantity_dispatched, $ln_itm->stock_id, $dec), null, null, $dec);
	
	$_POST['Line'.$line . 'pkg']=$ln_itm->package_quantity_dispatched; /// clear post so value displayed in the fiel is the 'new' quantity
	if ($ln_itm->package_quantity > 0)
	{
	    small_qty_cells(null, 'Line'. $line . 'pkg', qty_format($ln_itm->package_quantity_dispatched, $ln_itm->stock_id, $dec), null, null, $dec);
	} else {
	    hidden('Line'.$line.'pkg', $ln_itm->package_quantity_dispatched);
	    qty_cell($ln_itm->package_quantity_dispatched, false, $dec);
	}
	
	
	qty_cell($ln_itm->quantity, false, $dec);
	label_cell($ln_itm->units);

	qty_cell($ln_itm->qty_done, false, $dec);

	if(isset($_POST['clear_quantity'])) {
		//$ln_itm->qty_dispatched = 0;
		if ($ln_itm->package_quantity_dispatched > 0)
		{
		    $ln_itm->package_quantity_dispatched = 0;
		    $ln_itm->qty_dispatched = $ln_itm->quantity;
		} else {
		    $ln_itm->qty_dispatched = 0;
		}
	}
	
	
	//18022017::Disable quantity entry, use package entry
// 	$_POST['Line'.$line]=$ln_itm->qty_dispatched; /// clear post so value displayed in the fiel is the 'new' quantity
// 	small_qty_cells(null, 'Line'.$line, qty_format($ln_itm->qty_dispatched, $ln_itm->stock_id, $dec), null, null, $dec);
	
	//Disable usage of dimension
// 	hidden('Line'.$line);
// 	qty_cell($_POST['Line'.$line], false, $dec);

// 	$_POST['Line'.$line]=$ln_itm->qty_dispatched; /// clear post so value displayed in the fiel is the 'new' quantity
// 	small_qty_cells(null, 'Line'.$line, qty_format($ln_itm->qty_dispatched, $ln_itm->stock_id, $dec), null, null, $dec);
	
	$_POST['Line'.$line]=$ln_itm->qty_dispatched;
	if ($ln_itm->package_quantity > 0)
	{
	    hidden('Line'.$line, $ln_itm->qty_dispatched);
	    qty_cell($ln_itm->qty_dispatched, false, $dec);
	} else {
	    small_qty_cells(null, 'Line'.$line, qty_format($ln_itm->qty_dispatched, $ln_itm->stock_id, $dec), null, null, $dec);
	}
	
	
	if ($ln_itm->package_quantity_dispatched > 0) {
	   hidden('Line'.$line.'TotalQty', $ln_itm->package_quantity_dispatched * $ln_itm->qty_dispatched);
	} else {
	    hidden('Line'.$line.'TotalQty', $ln_itm->qty_dispatched);
	}
	
   	/*
	 * Comment::YIS::Add::09112014::Marks for row items
	 */
	textarea_cells(null, 'Line'.$line.'Marks', $ln_itm->marks, 30, 6);

	$display_discount_percent = percent_format($ln_itm->discount_percent*100) . "%";

	if ($ln_itm->package_quantity_dispatched > 0) {
	   $line_total = ($ln_itm->package_quantity_dispatched * $ln_itm->qty_dispatched * $ln_itm->price * (1 - $ln_itm->discount_percent));
	} else {
	   $line_total = ($ln_itm->qty_dispatched * $ln_itm->price * (1 - $ln_itm->discount_percent));
	}

	amount_cell($ln_itm->price);
	label_cell($ln_itm->tax_type_name);
	label_cell($display_discount_percent, "nowrap align=right");
	amount_cell($line_total);

	end_row();
}

$_POST['ChargeFreightCost'] =  get_post('ChargeFreightCost',
	price_format($_SESSION['Items']->freight_cost));

//YIS::Added::08062016::Handle service charge
$_POST['ChargeServiceCharge'] =  get_post('ChargeServiceCharge',
		price_format($_SESSION['Items']->service_charge));


//Comment::YIS::Add::25082013
$colspan = 14;

$inv_items_total = $_SESSION['Items']->get_items_total_dispatch();
//$display_sub_total = price_format($inv_items_total + input_num('ChargeFreightCost') + input_num('ChargeServiceCharge'));
$display_sub_total = price_format($inv_items_total);

label_row(_("Sub-total"), $display_sub_total, "colspan=$colspan align=right","align=right");


start_row();
label_cell(_("Shipping Cost"), "colspan=$colspan align=right");
small_amount_cells(null, 'ChargeFreightCost', $_SESSION['Items']->freight_cost);
end_row();

//YIS::Added::08062016::Handle service charge
start_row();
label_cell(_("Service Charge"), "colspan=$colspan align=right");
small_amount_cells(null, 'ChargeServiceCharge', $_SESSION['Items']->service_charge);
end_row();





$taxes = $_SESSION['Items']->get_taxes(input_num('ChargeFreightCost'));
$tax_total = display_edit_tax_items($taxes, $colspan, $_SESSION['Items']->tax_included);

$display_total = price_format(($inv_items_total + input_num('ChargeFreightCost') + input_num('ChargeServiceCharge') + $tax_total));

label_row(_("Amount Total"), $display_total, "colspan=$colspan align=right","align=right");

end_table(1);

if ($has_marked) {
	display_note(_("Marked items have insufficient quantities in stock as on day of delivery."), 0, 1, "class='red'");
}
start_table(TABLESTYLE2);

policy_list_row(_("Action For Balance"), "bo_policy", null);

textarea_row(_("Memo"), 'Comments', null, 50, 4);

//Comment::YIS::Added::12032014
if ($_POST['Misc'] == "")
	if ($_SESSION['Items']->customer_currency != "Rs")
	{
		//textarea_row(_("Misc"), 'Misc', "Pre-Carriage by: \nPlace of Receipt by Pre-carrier: \nVessel/Flight No.: \nPort of Loading: \nPort of Discharge: \nFinal Destination:", 50, 6);
		textarea_row(_("Misc"), 'Misc', "Pre-Carriage by: \nPlace of Receipt by Pre-carrier: \nVessel/Flight No.: \nPort of Loading: \nPort of Discharge: \nFinal Destination: \nOther References: \nExporter Reference: \nTransport: \nIncoterms: ", 50, 10);
	} else {
		textarea_row(_("Misc"), 'Misc', "L/R No       : \nDated        : \nWeight Kgs   : \nFreight : ", 50, 4);
	}
else 
	textarea_row(_("Misc"), 'Misc', null, 50, 4);

end_table(1);
div_end();
submit_center_first('Update', _("Update"),
	_('Refresh document page'), true);
if(isset($_POST['clear_quantity'])) {
	submit('reset_quantity', _('Reset quantity'), true, _('Refresh document page'));
}
else  {
	submit('clear_quantity', _('Clear quantity'), true, _('Refresh document page'));
}
submit_center_last('process_delivery', _("Process Dispatch"),
	_('Check entered data and save document'), 'default');

end_form();


end_page();

?>
