<?php
/*
 * NEW::30092017::Ticket#428:Split sales delivery into 2 steps - Stuffing + Delivery
 */

//-----------------------------------------------------------------------------
//
//	Entry/Modify Stuffing against Sales Order
//
//$page_security = 'SA_SALESDELIVERY';
$page_security = 'SA_SALESSTUFFING';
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

if (isset($_GET['ModifyStuffing'])) {
	$_SESSION['page_title'] = sprintf(_("Modifying Stuffing # %d."), $_GET['ModifyStuffing']);
	$help_context = "Modifying Stuffing";
	processing_start();
} elseif (isset($_GET['OrderNumber'])) {
	$_SESSION['page_title'] = _($help_context = "Stuffing Items for a Sales Order");
	processing_start();
}

page($_SESSION['page_title'], false, false, "", $js);

if (isset($_GET['AddedID'])) {
	$stuffing_no = $_GET['AddedID'];

	display_notification_centered(sprintf(_("Stuffing # %d has been entered."),$stuffing_no));

	display_note(get_customer_trans_view_str(ST_STUFFING, $stuffing_no, _("&View This Stuffing")), 0, 1);

	//display_note(print_document_link($stuffing_no . "-" . ST_STUFFING, _("&Print Stuffing Note"), true, ST_STUFFING));
	//display_note(print_document_link($stuffing_no, _("&Email Stuffing Note"), true, ST_STUFFING, false, "printlink", "", 1), 1, 1);

	hyperlink_params("$path_to_root/sales/inquiry/sales_orders_view_for_stuffing.php", _("Select Another Order For Stuffing"), "OutstandingOnly=1");

	display_footer_exit();

} elseif (isset($_GET['UpdatedID'])) {

    $stuffing_no= $_GET['UpdatedID'];

    display_notification_centered(sprintf(_('Stuffing # %d has been updated.'),$stuffing_no));

    display_note(get_trans_view_str(ST_STUFFING, $stuffing_no, _("View this Stuffing")), 0, 1);

	//display_note(print_document_link($delivery_no, _("&Print Stuffing Note"), true, ST_STUFFING));
	//display_note(print_document_link($delivery_no, _("&Email Stuffing Note"), true, ST_STUFFING, false, "printlink", "", 1), 1, 1);

	hyperlink_params($path_to_root . "/sales/inquiry/sales_orders_view_for_stuffing.php", _("Select Another Order For Stuffing"), "OutstandingOnly=1");

	display_footer_exit();
}
//-----------------------------------------------------------------------------

if (isset($_GET['OrderNumber']) && $_GET['OrderNumber'] > 0) {

    $ord = new Cart(ST_STUFFING, $_GET['OrderNumber'], true);

	if ($ord->count_items() == 0) {
		hyperlink_params($path_to_root . "/sales/inquiry/sales_orders_view.php",_("Select a different sales order for stuffing"), "OutstandingOnly=1");
		die ("<br><b>" . _("This order has no items. There is nothing to stuff.") . "</b>");
	}

	$_SESSION['Items'] = $ord;
	copy_from_cart();

} elseif (isset($_GET['ModifyStuffing']) && $_GET['ModifyStuffing'] > 0) {

	$_SESSION['Items'] = new Cart(ST_STUFFING, $_GET['ModifyStuffing']);

	if ($_SESSION['Items']->count_items() == 0) {
		hyperlink_params($path_to_root . "/sales/inquiry/sales_orders_view.php",_("Select a different stuffing"), "OutstandingOnly=1");
		echo "<br><center><b>" . _("This stuffing has all items delivered. There is nothing to modify.") .
			"</center></b>";
		display_footer_exit();
	}

	copy_from_cart();

} elseif ( !processing_active() ) {
	/* This page can only be called with an order number for invoicing*/

	display_error(_("This page can only be opened if an order has been selected. Please select it first."));

	hyperlink_params("$path_to_root/sales/inquiry/sales_orders_view.php", _("Select a Sales Order for Stuffing"), "OutstandingOnly=1");

	end_page();
	exit;

} else {
	check_edit_conflicts();

	if (!check_quantities()) {
		display_error(_("Selected quantity cannot be less than quantity delivered nor more than quantity not stuffed on sales order."));

	}
}

//-----------------------------------------------------------------------------

function check_data()
{
	global $Refs;

	if (!isset($_POST['StuffingDate']) || !is_date($_POST['StuffingDate']))	{
		display_error(_("The entered date of stuffing is invalid."));
		set_focus('StuffingDate');
		return false;
	}

// 	if (!is_date_in_fiscalyear($_POST['StuffingDate'])) {
// 		display_error(_("The entered date of stuffing is not in fiscal year."));
// 		set_focus('StuffingDate');
// 		return false;
// 	}

	if ($_SESSION['Items']->trans_no==0) {
		if (!$Refs->is_valid($_POST['ref'])) {
			display_error(_("You must enter a reference."));
			set_focus('ref');
			return false;
		}
	}

	if ($_SESSION['Items']->has_items_dispatch() == 0) {
		display_error(_("There are no item quantities on this stuffing."));
		return false;
	}

	if (!check_quantities()) {
		return false;
	}

	return true;
}
//------------------------------------------------------------------------------
function copy_to_cart()
{
	$cart = &$_SESSION['Items'];
	$cart->document_date = $_POST['StuffingDate'];
	$cart->Location = $_POST['Location'];
	$cart->Comments = $_POST['Comments'];
	
	if ($cart->trans_no == 0)
		$cart->reference = $_POST['ref'];

}
//------------------------------------------------------------------------------

function copy_from_cart()
{
	$cart = &$_SESSION['Items'];
	$_POST['StuffingDate'] = $cart->document_date;
	$_POST['Location'] = $cart->Location;
	$_POST['Comments'] = $cart->Comments;
	$_POST['cart_id'] = $cart->cart_id;
	$_POST['ref'] = $cart->reference;
}
//------------------------------------------------------------------------------

function check_quantities()
{
	$ok =1;
	// Update cart delivery quantities/descriptions
	foreach ($_SESSION['Items']->line_items as $line=>$itm) {
	    if (isset ( $_POST ['Line' . $line] )) {
	        if ($_SESSION ['Items']->trans_no) {
	            if ($itm->package_quantity > 0) {
	                $min = $itm->qty_stuffed * $itm->package_quantity_stuffed;
	                $max = $itm->quantity * $itm->package_quantity;
	            } else {
	                $min = $itm->qty_stuffed;
	                $max = $itm->quantity;
	            }
	        } else {
	            if ($itm->package_quantity > 0) {
	                $min = 0;
	                $max = ($itm->quantity * $itm->package_quantity) - ($itm->qty_stuffed* $itm->package_quantity_stuffed);
	            } else {
	                $min = 0;
	                $max = $itm->quantity - $itm->qty_stuffed;
	            }
	        }
	        
	        if (input_num ( 'Line' . $line . 'pkg' ) > 0) {
	            $input_quantity = input_num ( 'Line' . $line ) * input_num ( 'Line' . $line . 'pkg' );
	        } else {
	            $input_quantity = input_num ( 'Line' . $line );
	        }
	        
	        $_POST ['Line' . $line . 'TotalQty'] = $input_quantity;
	        
	        if (check_num ( 'Line' . $line . 'TotalQty', $min, $max ))
	        {
	           //error_log(sprintf(_("YIS::stuffing.php::check_quantities()::Line Value:: %s "), $_POST ['Line' . $line]));
	           $_SESSION ['Items']->line_items [$line]->qty_dispatched = input_num ( 'Line' . $line );
	           $_SESSION ['Items']->line_items [$line]->package_quantity_dispatched = input_num ( 'Line' . $line . 'pkg' );
	        } else {
	            set_focus ( 'Line' . $line . 'pkg' );
	            $ok = 0;
	        }
	    }
		if (isset($_POST['Line'.$line.'Marks'])) {
			$line_marks = $_POST['Line'.$line.'Marks'];
			if (strlen($line_marks) > 0) {
				$_SESSION['Items']->line_items[$line]->marks = $line_marks;
			}
		}
	}
	return $ok;
}
//------------------------------------------------------------------------------

function check_qoh()
{
    global $SysPrefs;
    $dn = &$_SESSION['Items'];
    $newstuffing = ($dn->trans_no==0);
    if (!$SysPrefs->allow_negative_stock()) {
        foreach ($_SESSION['Items']->line_items as $itm) {

            if ($itm->qty_dispatched && has_stock_holding($itm->mb_flag)) {
                $qoh_by_date = get_qoh_on_date($itm->stock_id, $_POST['Location'], $_POST['StuffingDate']);
                $qoh_abs = get_qoh_on_date($itm->stock_id, $_POST['Location'], null);
                //If editing current delivery delivered qty should be added
                if (!$newstuffing)
                {
                    $delivered = get_already_delivered($itm->stock_id, $_POST['Location'], key($dn->trans_no));

                    $qoh_abs = $qoh_abs - $delivered;
                    $qoh_by_date = $qoh_by_date - $delivered;
                }
                $qoh = ($qoh_by_date < $qoh_abs ? $qoh_by_date : $qoh_abs);
                if ($itm->qty_dispatched > $qoh) {
                    display_error(_("The stuffing cannot be processed because there is an insufficient quantity for item:") .
                        " " . $itm->stock_id . " - " . $itm->item_description);
                    return false;
                }
            }
        }
    }
    return true;
}

//------------------------------------------------------------------------------
//if (isset($_POST['process_stuffing']) && check_data() && check_qoh()) {
if (isset($_POST['process_stuffing']) && check_data()) {
	$dn = &$_SESSION['Items'];

	$newstuffing = ($dn->trans_no == 0);

	copy_to_cart();
	if ($newstuffing) new_doc_date($dn->document_date);
	$dn->trans_type = ST_STUFFING;
	$delivery_no = $dn->write();
	if ($delivery_no == -1)
	{
		display_error(_("The entered reference is already in use."));
		set_focus('ref');
	}
	else
	{
		processing_end();
		if ($newstuffing) {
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

if ($_SESSION['Items']->trans_no==0) {
    $_POST['ref'] = $Refs->get_cust_next(ST_STUFFING, $_SESSION['Items']->customer_id);
	ref_cells(_("Reference"), 'ref', '', null, "class='tableheader2'");
} else {
	label_cells(_("Reference"), $_SESSION['Items']->reference, "class='tableheader2'");
}

label_cells(_("For Sales Order"), get_customer_trans_min_view_str(ST_SALESORDER, $_SESSION['Items']->order_no), "class='tableheader2'");

label_cells(_("Sales Type"), $_SESSION['Items']->sales_type_name, "class='tableheader2'");
end_row();
start_row();

if (!isset($_POST['Location'])) {
	$_POST['Location'] = $_SESSION['Items']->Location;
}
label_cell(_("Stuffing Location"), "class='tableheader2'");
locations_list_cells(null, 'Location', null, false, true);

// set this up here cuz it's used to calc qoh
if (!isset($_POST['StuffingDate']) || !is_date($_POST['StuffingDate'])) {
	$_POST['StuffingDate'] = new_doc_date();
	if (!is_date_in_fiscalyear($_POST['StuffingDate'])) {
		$_POST['StuffingDate'] = end_fiscalyear();
	}
}
date_cells(_("Stuffing Date"), 'StuffingDate', '', $_SESSION['Items']->trans_no==0, 0, 0, 0, "class='tableheader2'");
end_row();

end_table();

echo "</td><td>";// outer table

start_table(TABLESTYLE, "width=90%");

end_table();

echo "</td></tr>";
end_table(1); // outer table

display_heading(_("Ordered Items for Stuffing"));
div_start('Items');
start_table(TABLESTYLE, "width=80%");

$new = $_SESSION['Items']->trans_no==0;
$th = array(_("Item Code"), _("Item Description"), $new ? _("Pkg. Quantity Ordered") : _("Max. Package delivery"), _("Pkg. Units"), _("Pkg. Stuffed"), _("This Stuffing"), 
		$new ? _(" Qty Ordered") : _("Max. delivery"), _("Units"), _("Stuffed"), _("This Stuffing"), _("Memo"), _("Total Qty"));


table_header($th);
$k = 0;
$has_marked = false;

$total_quantity = 0;

foreach ($_SESSION['Items']->line_items as $line=>$ln_itm) {
    $line_total_qty = ($ln_itm->package_quantity > 0 ? $ln_itm->package_quantity * $ln_itm->quantity : $ln_itm->quantity);
    $line_total_qty_done = ($ln_itm->package_quantity_done > 0 ? $ln_itm->package_quantity_done * $ln_itm->qty_done: $ln_itm->qty_done);
    
// 	if ($ln_itm->quantity==$ln_itm->qty_done) {
// 		continue; //this line is fully delivered
// 	}
    if ($line_total_qty==$line_total_qty_done) {
        continue; //this line is fully delivered
    }
    
    if ($ln_itm->package_quantity == 0)
    {
        $ln_itm->qty_dispatched = $ln_itm->quantity - $ln_itm->qty_stuffed;
    } else {
        $ln_itm->qty_dispatched = $ln_itm->quantity;
    }
    $ln_itm->package_quantity_dispatched = $ln_itm->package_quantity - $ln_itm->package_quantity_stuffed;
    
    if(isset($_POST['_Location_update']) || isset($_POST['clear_quantity']) || isset($_POST['reset_quantity'])) {
		// reset quantity
		//$ln_itm->qty_dispatched = $ln_itm->quantity-$ln_itm->qty_done;
		$ln_itm->qty_dispatched = $ln_itm->quantity;
		$ln_itm->package_quantity_dispatched = $ln_itm->package_quantity-$ln_itm->package_quantity_done;
	}
	// if it's a non-stock item (eg. service) don't show qoh
	$show_qoh = true;
	if ($SysPrefs->allow_negative_stock() || !has_stock_holding($ln_itm->mb_flag) ||
		$ln_itm->qty_dispatched == 0) {
		$show_qoh = false;
	}

	if ($show_qoh) {
		$qoh = get_qoh_on_date($ln_itm->stock_id, $_POST['Location'], $_POST['StuffingDate']);
	}

	if ($show_qoh && ($ln_itm->qty_dispatched > $qoh)) {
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
	
	
	qty_cell($ln_itm->package_quantity, false, $dec);
	label_cell($ln_itm->packages);
	
	qty_cell($ln_itm->package_quantity_stuffed, false, $dec);
	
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

	qty_cell($ln_itm->qty_stuffed, false, $dec);

	$_POST['Line'.$line]=$ln_itm->qty_dispatched; /// clear post so value displayed in the fiel is the 'new' quantity
	small_qty_cells(null, 'Line'.$line, qty_format($ln_itm->qty_dispatched, $ln_itm->stock_id, $dec), null, null, $dec);
	
	if ($ln_itm->package_quantity_dispatched > 0) {
	    hidden('Line'.$line.'TotalQty', $ln_itm->package_quantity_dispatched * $ln_itm->qty_dispatched);
	} else {
	    hidden('Line'.$line.'TotalQty', $ln_itm->qty_dispatched);
	}
	
	//textarea_cells(null, 'Line'.$line.'Marks', $ln_itm->marks, 30, 6);
	textarea_cells(null, 'Line'.$line.'Marks', '', 30, 6);

	$line_total = ($_POST['Line'.$line . 'pkg'] > 0 ? $_POST['Line'.$line . 'pkg'] * $_POST['Line'.$line]:$_POST['Line'.$line]);
	$total_quantity += $line_total;
	
	amount_cell($line_total);

	end_row();
}

$colspan = 11;

//$inv_items_total = $_SESSION['Items']->get_items_total_dispatch();

$display_total = price_format($total_quantity);

label_row(_("Total Quantity"), $display_total, "colspan=$colspan align=right","align=right");

end_table(1);

if ($has_marked) {
	display_note(_("Marked items have insufficient quantities in stock as on day of delivery."), 0, 1, "class='red'");
}
start_table(TABLESTYLE2);

textarea_row(_("Memo"), 'Comments', null, 50, 4);

end_table(1);
div_end();
submit_center_first('Update', _("Update"),
	_('Refresh document page'), true);
submit_center_last('process_stuffing', _("Process Stuffing"),
	_('Check entered data and save document'), 'default');

end_form();


end_page();

?>
