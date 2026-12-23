<?php
/**********************************************************************
    Copyright (C) YIS.
    New::19052016::New file created for creating stuffing plan
    Modified::08072016::1.1.6	Do not create a new stuffing plan if one has already been created for an order
    29092017::Ticket#432: Move Work Flow requests from Trigger to code
***********************************************************************/
//-----------------------------------------------------------------------------
//
//	Entry/Modify Stuffing Plan against Sales Order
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

if (isset($_GET['ModifyPlan'])) {
	$_SESSION['page_title'] = sprintf(_("Modifying Stuffing Plan # %d."), $_GET['ModifyPlan']);
	$help_context = "Modifying Stuffing Plan";
	processing_start();
} elseif (isset($_GET['OrderNumber'])) {
	$_SESSION['page_title'] = _($help_context = "Create Stuffing Plan for a Sales Order");
	processing_start();
}

page($_SESSION['page_title'], false, false, "", $js);

if (isset($_GET['AddedID'])) {
	$plan_no = $_GET['AddedID'];

	display_notification_centered(sprintf(_("Stuffing Plan # %d has been entered."),$plan_no));

	display_note(get_customer_trans_view_str(ST_STUFFING, $plan_no, _("&View This Plan")), 0, 1);

//	display_note(print_document_link($plan_no . "-" . ST_STUFFING, _("&Print Stuffing Plan"), true, ST_STUFFING));
//	display_note(print_document_link($plan_no, _("&Email Stuffing Plan"), true, ST_STUFFING, false, "printlink", "", 1), 1, 1);

	display_footer_exit();

} elseif (isset($_GET['UpdatedID'])) {

	$stuffingplan_no = $_GET['UpdatedID'];

	display_notification_centered(sprintf(_('Stuffing Plan # %d has been updated.'),$stuffingplan_no));

	display_note(get_trans_view_str(ST_STUFFING, $stuffingplan_no, _("View this stuffing plan")), 0, 1);

//	display_note(print_document_link($stuffingplan_no, _("&Print Stuffing Plan"), true, ST_STUFFING)); 
//	display_note(print_document_link($stuffingplan_no, _("&Email Stuffing Plan"), true, ST_STUFFING, false, "printlink", "", 1), 1, 1);

	display_footer_exit();
}
//-----------------------------------------------------------------------------

if (isset($_GET['OrderNumber']) && $_GET['OrderNumber'] > 0) {
	//Check if a stuffing plan has already been created for this order.
	//If so, display a link to open the stuffing plan for editing.
	if (is_stuffing_plan_available($_GET['OrderNumber']))
	{
		$result = get_stuffing_plan_for_order($_GET['OrderNumber']);
		$row = db_fetch($result);
		
		display_notification_centered(sprintf(_('Stuffing Plan # %d already created for order # %d.'),$row["plan_no"], $_GET['OrderNumber']));
		hyperlink_params($path_to_root . "/sales/customer_stuffing_plan.php",
				_("Select this plan for modifying"), "ModifyPlan=" . $row["plan_no"]);
		
//		display_footer_exit();
		end_page();
		exit;
	} else {
		//$ord = new Cart(ST_SALESORDER, $_GET['OrderNumber'], true);
		$ord = new Cart(ST_SALESORDER_STUFFING, $_GET['OrderNumber'], true);
		
		if ($ord->count_items() == 0) {
			hyperlink_params($path_to_root . "/sales/inquiry/sales_orders_view.php",
					_("Select a different sales order to create stuffing plan"), "OutstandingOnly=1");
			die ("<br><b>" . _("This order has no items. There is nothing to create stuffing plan.") . "</b>");
		}
		
		$_SESSION['Items'] = $ord;
		copy_from_cart();
	}
} elseif (isset($_GET['ModifyPlan']) && $_GET['ModifyPlan'] > 0) {

	//$_SESSION['Items'] = new Cart(ST_CUSTDELIVERY, $_GET['ModifyDelivery']);
	$_SESSION['Items'] = new Cart(ST_STUFFING, $_GET['ModifyPlan']);

	if ($_SESSION['Items']->count_stuffed_items() == 0) {
		hyperlink_params($path_to_root . "/sales/inquiry/stuffing_plan_view.php",
			_("Select a different stuffing plan"), "OutstandingOnly=1");
		echo "<br><center><b>" . _("This plan has all items delivered. There is nothing to modify.") .
			"</center></b>";
		display_footer_exit();
	}

	copy_from_cart();

} elseif ( !processing_active() ) {
	display_error(_("This page can only be opened if an order or Stuffing Plan has been selected. Please select it first."));

	hyperlink_params("$path_to_root/sales/inquiry/sales_orders_view.php", _("Select a Sales Order to Delivery"), "OutstandingOnly=1");

	end_page();
	exit;

} else {
	if (!check_quantities()) {
		display_error(_("Selected quantity cannot be less than quantity invoiced nor more than quantity	not dispatched on sales order."));

	} elseif(!check_num('stuffing_correction', 0)) {
		display_error(_("Stuffing correction cannot be less than zero"));
		set_focus('stuffing_correction');
	}
}

//-----------------------------------------------------------------------------

function check_data()
{
	global $Refs;

	if (!isset($_POST['StuffingPlanDate']) || !is_date($_POST['StuffingPlanDate']))	{
		display_error(_("The entered date of stuffing plan is invalid."));
		set_focus('StuffingPlanDate');
		return false;
	}

	if (!is_date_in_fiscalyear($_POST['StuffingPlanDate'])) {
		display_error(_("The entered date of stuffing plan is not in fiscal year."));
		set_focus('StuffingPlanDate');
		return false;
	}

	if ($_SESSION['Items']->trans_no==0) {
		if (!$Refs->is_valid($_POST['ref'])) {
			display_error(_("You must enter a reference."));
			set_focus('ref');
			return false;
		}
	}
// 	if ($_POST['space_availability'] == "") {
// 		$_POST['space_availability'] = price_format(100);
// 	}

	if (trim($_POST['container_height']) == "") {
		display_error(_("Enter a valid container height."));
		set_focus('container_height');
		return false;
	}
	if (!check_num('container_height',0)) {
		display_error(_("Enter a valid container height."));
		set_focus('container_height');
		return false;
	}
	if (trim($_POST['container_width']) == "") {
		display_error(_("Enter a valid container width."));
		set_focus('container_width');
		return false;
	}
	if (!check_num('container_width',0)) {
		display_error(_("Enter a valid container width."));
		set_focus('container_width');
		return false;
	}
	if (trim($_POST['container_depth']) == "") {
		display_error(_("Enter a valid container depth."));
		set_focus('container_depth');
		return false;
	}
	if (!check_num('container_depth',0)) {
		display_error(_("Enter a valid container depth."));
		set_focus('container_depth');
		return false;
	}

	
	if (trim($_POST['space_availability']) == "") {
		display_error(_("Enter a valid value for available space."));
		set_focus('space_availability');
		return false;
	}
	
	if (!check_num('space_availability',0)) {
		display_error(_("Enter a valid value for available space."));
		set_focus('space_availability');
		return false;
	}
	
	
	if ($_POST['packing_correction'] == "") {
		$_POST['packing_correction'] = price_format(0);
	}
	if ($_POST['stuffing_correction'] == "") {
		$_POST['stuffing_correction'] = price_format(0);
	}
	
	
	
// 	if (!check_num('ChargeFreightCost',0)) {
// 		display_error(_("The entered shipping value is not numeric."));
// 		set_focus('ChargeFreightCost');
// 		return false;
// 	}

// 	if ($_SESSION['Items']->has_items_dispatch() == 0 && input_num('ChargeFreightCost') == 0) {
// 		display_error(_("There are no item quantities on this stuffing plan."));
// 		return false;
// 	}

	if (!check_quantities()) {
		return false;
	}

	return true;
}
//------------------------------------------------------------------------------
function copy_to_cart()
{
	$cart = &$_SESSION['Items'];
	$cart->document_date = $_POST['StuffingPlanDate'];
	$cart->stuffing_date =  $_POST['stuffing_date'];
	$cart->Comments = $_POST['Comments'];
	
	
	if ($cart->trans_no == 0)
		$cart->reference = $_POST['ref'];
	
	$cart->container_height = $_POST['container_height'];
	$cart->container_width = $_POST['container_width'];
	$cart->container_depth = $_POST['container_depth'];
	$cart->space_availability = $_POST['space_availability'];
	$cart->packing_correction = $_POST['packing_correction'];
	$cart->stuffing_correction = $_POST['stuffing_correction'];
}
//------------------------------------------------------------------------------

function copy_from_cart()
{
	$cart = &$_SESSION['Items'];
	$_POST['StuffingPlanDate'] = $cart->document_date;
	$_POST['stuffing_date'] = $cart->stuffing_date;
	$_POST['Comments'] = $cart->Comments;
	$_POST['ref'] = $cart->reference;
	
	$_POST['container_height'] = $cart->container_height;
	$_POST['container_width'] = $cart->container_width;
	$_POST['container_depth'] = $cart->container_depth;
	$_POST['space_availability'] = $cart->space_availability;
	$_POST['packing_correction'] = $cart->packing_correction;
	$_POST['stuffing_correction'] = $cart->stuffing_correction;
	
}
//------------------------------------------------------------------------------

function check_quantities()
{
	$ok =1;
	// Update cart delivery quantities/descriptions
	foreach ($_SESSION['Items']->line_items as $line=>$itm) {
		if (isset($_POST['Line'.$line])) {
		if($_SESSION['Items']->trans_no) {
			$min = $itm->qty_done;
			$max = $itm->quantity;
		} else {
			$min = 0;
			$max = $itm->quantity - $itm->qty_done;
		}

			if (check_num('Line'.$line, $min, $max)) {
				$_SESSION['Items']->line_items[$line]->qty_dispatched =
				  input_num('Line'.$line);
				$_SESSION['Items']->line_items[$line]->package_quantity_dispatched =
				input_num('Line'. $line . 'pkg');
			} else {
				set_focus('Line'.$line);
				$ok = 0;
			}

		}
		
// 		if (isset($_POST['Line'.$line.'Desc'])) {
// 			$line_desc = $_POST['Line'.$line.'Desc'];
// 			if (strlen($line_desc) > 0) {
// 				$_SESSION['Items']->line_items[$line]->item_description = $line_desc;
// 			}
// 		}
		
		if (isset($_POST['Line'.$line.'height'])) {
			$line_height = $_POST['Line'.$line.'height'];
			if (strlen($line_height) > 0) {
				$_SESSION['Items']->line_items[$line]->package_height = $line_height;
			}
		} else {
			set_focus('Line'.$line.'height');
			$ok = 0;
		}
		if (isset($_POST['Line'.$line.'width'])) {
			$line_width = $_POST['Line'.$line.'width'];
			if (strlen($line_width) > 0) {
				$_SESSION['Items']->line_items[$line]->package_width = $line_width;
			}
		}
		if (isset($_POST['Line'.$line.'length'])) {
			$line_length = $_POST['Line'.$line.'length'];
			if (strlen($line_length) > 0) {
				$_SESSION['Items']->line_items[$line]->package_length = $line_length;
			}
		}
	}
// ...
//	else
//	  $_SESSION['Items']->freight_cost = input_num('ChargeFreightCost');
	return $ok;
}
//------------------------------------------------------------------------------


//------------------------------------------------------------------------------
if (isset($_POST['process_stuffing_plan']) && check_data()) {
	$dn = &$_SESSION['Items'];

	//sales_type
	$newstuffingplan = ($dn->trans_no == 0);

	$dn->trans_type = ST_STUFFING;
	
	copy_to_cart();
	if ($newstuffingplan) new_doc_date($dn->document_date);
	$stuffingplan_no = $dn->write($bo_policy);
	if ($stuffingplan_no == -1)
	{
		display_error(_("The entered reference is already in use."));
		set_focus('ref');
	}
	else
	{
		processing_end();
		if ($newstuffingplan) {
			meta_forward($_SERVER['PHP_SELF'], "AddedID=$stuffingplan_no");
		} else {
			meta_forward($_SERVER['PHP_SELF'], "UpdatedID=$stuffingplan_no");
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

if ($_SESSION['Items']->trans_no==0) {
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
if (!isset($_POST['StuffingPlanDate']) || !is_date($_POST['StuffingPlanDate'])) {
	$_POST['StuffingPlanDate'] = new_doc_date();
	if (!is_date_in_fiscalyear($_POST['StuffingPlanDate'])) {
		$_POST['StuffingPlanDate'] = end_fiscalyear();
	}
}
date_cells(_("Date"), 'StuffingPlanDate', '', $_SESSION['Items']->trans_no==0, 0, 0, 0, "class='tableheader2'");
end_row();

end_table();

echo "</td>";// outer table
echo "<td>";

start_table(TABLESTYLE, "width=90%");
text_row(_("<b>Container Height</b>"), 'container_height', null, 5, 3, null, "class='tableheader2'");
text_row(_("<b>Container Width</b>"), 'container_width', null, 5, 3, null, "class='tableheader2'");
text_row(_("<b>Container Depth</b>"), 'container_depth', null, 5, 3, null, "class='tableheader2'");
end_table();

echo "</td>";


echo "<td>";

start_table(TABLESTYLE, "width=90%");
text_row(_("<b>Space Availability(%)</b>"), 'space_availability', null, 5, 3, null, "class='tableheader2'");
text_row(_("<b>Packing Correction(%)</b>"), 'packing_correction', null, 5, 3, null, "class='tableheader2'");
date_cells(_("Stuffing Date"), 'stuffing_date', '', $_SESSION['Items']->trans_no==0, 0, 0, 0, "class='tableheader2'");
end_table();

echo "</td>";


echo "</tr>";

end_table(1); // outer table

$row = get_customer_to_order($_SESSION['Items']->customer_id);
if ($row['dissallow_invoices'] == 1)
{
	display_error(_("The selected customer account is currently on hold. Please contact the credit control personnel to discuss."));
	end_form();
	end_page();
	exit();
}
display_heading(_("Stuffing Plan"));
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
// $th = array(_("Item Code"), _("Item Description"),
// 		_("Ordered Qty."), _("Units"), _("Delivered"),
// 		_("This Plan"), _("Ordered Pkg. Qty."), _("Pkg. Units"), _("Pkg. Delivered"), _("This Plan"), _("Height(Ft)"), _("Width(Ft)"), _("Length(Ft)"), _("Volume(CFt)"));


$th = array(_("Item Code"), _("Item Description"),
		_("Ordered Qty."), _("Units"), _("Delivered"),
		_("Ordered Pkg. Qty."), _("Pkg. Units"), _("Pkg. Delivered"), _("This Plan"), _("Height(cm)"), _("Width(cm)"), _("Length(cm)"), _("Volume(cm<sup>3</sup>)"));

table_header($th);
$k = 0;
$has_marked = false;

foreach ($_SESSION['Items']->line_items as $line=>$ln_itm) {
// 	error_log(sprintf(_("!!!!!!!!!!!!YIS::customer_stuffing_plan.php::main()::Traversing line :: %s"), $ln_itm->id));
// 	error_log(sprintf(_("!!!!!!!!!!!!YIS::customer_stuffing_plan.php::main()::Package height :: %s"), $ln_itm->package_height));
// 	error_log(sprintf(_("!!!!!!!!!!!!YIS::customer_stuffing_plan.php::main()::Item code :: %s"), $ln_itm->stock_id));
// 	error_log(sprintf(_("!!!!!!!!!!!!YIS::customer_stuffing_plan.php::main()::Quantity :: %s"), $ln_itm->quantity));
// 	error_log(sprintf(_("!!!!!!!!!!!!YIS::customer_stuffing_plan.php::main()::Quantity Done :: %s"), $ln_itm->qty_done));
// 	error_log(sprintf(_("!!!!!!!!!!!!YIS::customer_stuffing_plan.php::main()::Package Quantity :: %s"), $ln_itm->package_quantity));
// 	error_log(sprintf(_("!!!!!!!!!!!!YIS::customer_stuffing_plan.php::main()::Package Quantity Done :: %s"), $ln_itm->package_quantity_done));
	// 	if ($ln_itm->quantity==$ln_itm->qty_done) {
// 		continue; //this line is fully delivered
// 	}
	if ($ln_itm->package_quantity==$ln_itm->package_quantity_done) {
		continue; //this line is fully delivered
	}
	if(isset($_POST['_Location_update']) || isset($_POST['clear_quantity']) || isset($_POST['reset_quantity'])) {
		// reset quantity
		$ln_itm->qty_dispatched = $ln_itm->quantity-$ln_itm->qty_done;
	}
	// if it's a non-stock item (eg. service) don't show qoh
	$show_qoh = true;
	if ($SysPrefs->allow_negative_stock() || !has_stock_holding($ln_itm->mb_flag) ||
		$ln_itm->qty_dispatched == 0) {
		$show_qoh = false;
	}

	if ($show_qoh && ($ln_itm->qty_dispatched > $qoh)) {
		// oops, we don't have enough of one of the component items
		start_row("class='stockmankobg'");
		$has_marked = true;
	} else {
		alt_table_row_color($k);
	}
	view_stock_status_cell($ln_itm->stock_id);

// 	if ($ln_itm->descr_editable)
// 		text_cells(null, 'Line'.$line.'Desc', $ln_itm->item_description, 30, 50);
// 	else
	$category_description = $ln_itm->category_description;
	$item_description = $ln_itm->item_description;
	$product_name = "<b>Category:</b>" . $category_description . "<br>" . "<b>Item:</b>" . $item_description;

	label_cell($product_name);
	//label_cell($ln_itm->item_description);

	$dec = get_qty_dec($ln_itm->stock_id);
	qty_cell($ln_itm->quantity, false, $dec);
	label_cell($ln_itm->units);

	qty_cell($ln_itm->qty_done, false, $dec);

	if(isset($_POST['clear_quantity'])) {
		$ln_itm->qty_dispatched = 0;
	}
// 	$_POST['Line'.$line]=$ln_itm->qty_dispatched; /// clear post so value displayed in the fiel is the 'new' quantity
// 	small_qty_cells(null, 'Line'.$line, qty_format($ln_itm->qty_dispatched, $ln_itm->stock_id, $dec), null, null, $dec);
	
   	//Comment::YIS::Add::25082013
   	qty_cell($ln_itm->package_quantity, false, $dec);
   	label_cell($ln_itm->packages);
   	
   	//Comment::YIS::Modify::09062015::Delivered package count
   	qty_cell($ln_itm->package_quantity_done, false, $dec);

   	/*
   	 * Package count to be part of the stuffing plan
   	 */
	$_POST['Line'.$line . 'pkg']=$ln_itm->package_quantity_dispatched; /// clear post so value displayed in the fiel is the 'new' quantity
	small_qty_cells(null, 'Line'. $line . 'pkg', qty_format($ln_itm->package_quantity_dispatched, $ln_itm->stock_id, $dec), null, null, $dec);

	
	
	//Height of the package
	$_POST['Line'.$line . 'height']=$ln_itm->package_height; /// clear post so value displayed in the fiel is the 'new' quantity
	small_qty_cells(null, 'Line'. $line . 'height', qty_format($ln_itm->package_height, $ln_itm->stock_id, $dec), null, null, $dec);
	//error_log(sprintf(_("YIS::customer_stuffing_plan.php::main()::height:: %s "), $_POST['Line'.$line.'height']));
	
	
	
	//Width of the package
	$_POST['Line'.$line . 'width']=$ln_itm->package_width; /// clear post so value displayed in the fiel is the 'new' quantity
	small_qty_cells(null, 'Line'. $line . 'width', qty_format($ln_itm->package_width, $ln_itm->stock_id, $dec), null, null, $dec);
	//error_log(sprintf(_("YIS::customer_stuffing_plan.php::main()::width:: %s "), $_POST['Line'.$line.'width']));
	
	
	
	
	//Length/Depth of the package
	$_POST['Line'.$line . 'length']=$ln_itm->package_length; /// clear post so value displayed in the fiel is the 'new' quantity
	small_qty_cells(null, 'Line'. $line . 'length', qty_format($ln_itm->package_length, $ln_itm->stock_id, $dec), null, null, $dec);
	//error_log(sprintf(_("YIS::customer_stuffing_plan.php::main()::length:: %s "), $_POST['Line'.$line.'length']));
	
	
	$line_total = $ln_itm->package_height * $ln_itm->package_width * $ln_itm->package_length * $ln_itm->package_quantity_dispatched;
	//$line_total = ($ln_itm->qty_dispatched * $ln_itm->price * (1 - $ln_itm->discount_percent));

	amount_cell($line_total);

	end_row();
}

$_POST['ChargeFreightCost'] =  get_post('ChargeFreightCost',
	price_format($_SESSION['Items']->freight_cost));

//Comment::YIS::Add::25082013
$colspan = 12;

$stuffing_plan_volume_total = $_SESSION['Items']->get_items_volume_stuffing();

label_row(_("Sub-total(cm<sup>3</sup>)"), $stuffing_plan_volume_total, "colspan=$colspan align=right","align=right");

start_row();
label_cell(_("Stuffing Correction(CFt)"), "colspan=$colspan align=right");
small_amount_cells(null, 'stuffing_correction', $_SESSION['Items']->stuffing_correction);
end_row();


$total_volume = 0.000035 * $stuffing_plan_volume_total+ input_num('stuffing_correction');
//$display_total = price_format(($stuffing_plan_volume_total + input_num('stuffing_correction')));

label_row(_("Total Volume(CFt)"), $total_volume, "colspan=$colspan align=right","align=right");

$container_volume = input_num('container_height') * input_num('container_width') * input_num('container_depth');
$container_space_availabe = ($container_volume * input_num('space_availability')) / 100;
$packing_correction = input_num('packing_correction');
$adjusted_volume = $container_space_availabe - ($container_space_availabe * $packing_correction/100);

$remaining_space = $adjusted_volume - $package_volume;

label_row(_("Container Volume(CFt)"), $container_volume, "colspan=$colspan align=right","align=right");
label_row(_("Available Volume(CFt)"), $container_space_availabe, "colspan=$colspan align=right","align=right");
label_row(_("Adjusted Volume(CFt)"), $adjusted_volume, "colspan=$colspan align=right","align=right");

label_row(_("Space Remaining(CFt)"), $adjusted_volume - $total_volume, "colspan=$colspan align=right","align=right");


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
if(isset($_POST['clear_quantity'])) {
	submit('reset_quantity', _('Reset quantity'), true, _('Refresh document page'));
}
else  {
	submit('clear_quantity', _('Clear quantity'), true, _('Refresh document page'));
}
submit_center_last('process_stuffing_plan', _("Process Stuffing Plan"),
	_('Check entered data and save document'), 'default');

end_form();


end_page();

?>
