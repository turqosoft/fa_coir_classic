<?php
/**********************************************************************
    Copyright (C) YIS.
    YIS::New::19052016::New file created for updating stuffing
    YIS::Modified::08072016::1001	After full stuffing of a single line item, check quantities throwing error
    YIS::Modified::09072016::1.1.7	Maintain history of stuffing
***********************************************************************/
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
} elseif (isset($_GET['StuffingPlan'])) {
	$_SESSION['page_title'] = sprintf(_("Stuffing for Plan # %d."), $_GET['StuffingPlan']);
	$help_context = "Stuffing In Progress";
	processing_start();
}

page($_SESSION['page_title'], false, false, "", $js);

if (isset($_GET['UpdatedID'])) {

	$stuffingplan_no = $_GET['UpdatedID'];

	display_notification_centered(sprintf(_('Stuffing Plan # %d has been updated.'),$stuffingplan_no));

	display_note(get_trans_view_str(ST_STUFFING, $stuffingplan_no, _("View this stuffing")), 0, 1);

//	display_note(print_document_link($stuffingplan_no, _("&Print Stuffing Plan"), true, ST_STUFFING)); 
//	display_note(print_document_link($stuffingplan_no, _("&Email Stuffing Plan"), true, ST_STUFFING, false, "printlink", "", 1), 1, 1);

	display_footer_exit();
}
//-----------------------------------------------------------------------------

if (isset($_GET['StuffingPlan']) && $_GET['StuffingPlan'] > 0) {

	/*
	 * Check if this is a valid stuffing plan else throw an error message
	 */
	if (is_valid_stuffing_plan($_GET['StuffingPlan']))
	{
		//$_SESSION['Items'] = new Cart(ST_CUSTDELIVERY, $_GET['ModifyDelivery']);
		$_SESSION['Items'] = new Cart(ST_STUFFING, $_GET['StuffingPlan']);
		
		if ($_SESSION['Items']->count_stuffed_items() == 0) {
			hyperlink_params($path_to_root . "/sales/inquiry/stuffing_plan_sp_view.php?type=45",
					_("Select a different stuffing plan"), "OutstandingOnly=1");
			echo "<br><center><b>" . _("This plan has all items delivered. There is nothing to modify.") .
			"</center></b>";
			display_footer_exit();
		}
		
		copy_from_cart();
	} else {
		display_error(_("Invalid stuffing plan selected. Please select a valid stuffing plan."));
		end_page();
		exit;
	}
} elseif ( !processing_active() ) {
	display_error(_("This page can only be opened if a Stuffing Plan has been selected. Please select it first."));

	hyperlink_params("$path_to_root/sales/inquiry/stuffing_plan_sp_view.php?type=45", _("Select a Stuffing Plan"), "OutstandingOnly=1");

	end_page();
	exit;

} else {
	if (!check_quantities()) {
		display_error(_("Entered quantity cannot be more than the planned/remaining quantity."));
	}
}

//-----------------------------------------------------------------------------

function check_data()
{
	global $Refs;

	if (!isset($_POST['StuffingDate']) || !is_date($_POST['StuffingDate']))	{
		display_error(_("The entered date of stuffing invalid."));
		set_focus('StuffingDate');
		return false;
	}

	if ($_SESSION['Items']->has_items_stuffing() == 0) {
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
	$cart->Comments = $_POST['Comments'];
}
//------------------------------------------------------------------------------

function copy_from_cart()
{
	$cart = &$_SESSION['Items'];
	$_POST['StuffingDate'] = $cart->document_date;
	$_POST['Comments'] = $cart->Comments;
}
//------------------------------------------------------------------------------

function check_quantities()
{
	$ok =1;
	foreach ($_SESSION['Items']->line_items as $line=>$itm) {
//		if (isset($_POST['Line'.$line])) {

// 		error_log(sprintf(_("!!!!!!!!!!!!YIS::customer_stuffing.php::check_quantities()::package_quantity :: %s"), $itm->package_quantity));
// 		error_log(sprintf(_("!!!!!!!!!!!!YIS::customer_stuffing.php::check_quantities()::package_quantity_done :: %s"), $itm->package_quantity_done));
// 		error_log(sprintf(_("!!!!!!!!!!!!YIS::customer_stuffing.php::check_quantities()::package_quantity_dispatched :: %s"), $itm->package_quantity_dispatched));
		
		if ($itm->package_quantity <= $itm->package_quantity_done)
		{
			//error_log(sprintf(_("!!!!!!!!!!!!YIS::customer_stuffing.php::check_quantities()::Continuing.. :: %s"), "Continuing..."));
			$_SESSION['Items']->line_items[$line]->package_quantity_dispatched = 0;
			continue;
		}
		
// 			if($_SESSION['Items']->trans_no) {
// 				$min = $itm->package_quantity_done;
// 				$max = $itm->package_quantity;
// 			} else {
// 				$min = 0;
// 				$max = $itm->package_quantity - $itm->package_quantity_done;
// 			}

			$min = 0;
			$max = $itm->package_quantity - $itm->package_quantity_done;
				
			
// 			error_log(sprintf(_("!!!!!!!!!!!!YIS::customer_stuffing.php::check_quantities()::min :: %s"), $min));
// 			error_log(sprintf(_("!!!!!!!!!!!!YIS::customer_stuffing.php::check_quantities()::max :: %s"), $max));
				
			if (check_num('Line'.$line . 'pkg_stuff', $min, $max)) {
				$_SESSION['Items']->line_items[$line]->package_quantity_dispatched =
				input_num('Line'. $line . 'pkg_stuff');
			} else {
				set_focus('Line'.$line. 'pkg_stuff');
				$ok = 0;
			}
//		}
	}
	return $ok;
}
//------------------------------------------------------------------------------


//------------------------------------------------------------------------------
if (isset($_POST['process_stuffing_plan']) && check_data()) {
	$dn = &$_SESSION['Items'];

	//sales_type
	$newstuffingplan = ($dn->trans_no == 0);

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

if (isset($_POST['Update']) || isset($_POST['pkg_qty'])) {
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
label_cells(_("Container Height(Ft)"), $_SESSION['Items']->container_height, "class='tableheader2'");
label_cells(_("Space Availability(%)"), $_SESSION['Items']->space_availability, "class='tableheader2'");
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

label_cells(_("Container Width(Ft)"), $_SESSION['Items']->container_width, "class='tableheader2'");
label_cells(_("Packing Correction(%)"), $_SESSION['Items']->packing_correction, "class='tableheader2'");
end_row();
start_row();

if (!isset($_POST['Location'])) {
	$_POST['Location'] = $_SESSION['Items']->Location;
}
label_cell(_("Stuffing At"), "class='tableheader2'");
locations_list_cells(null, 'Location', null, false, true);

// set this up here cuz it's used to calc qoh
if (!isset($_POST['StuffingDate']) || !is_date($_POST['StuffingDate'])) {
	$_POST['StuffingDate'] = new_doc_date();
	if (!is_date_in_fiscalyear($_POST['StuffingDate'])) {
		$_POST['StuffingDate'] = end_fiscalyear();
	}
}
//date_cells(_("Date"), 'StuffingPlanDate', '', $_SESSION['Items']->trans_no==0, 0, 0, 0, "class='tableheader2'");
date_cells(_("Stuffing Date"), 'StuffingDate', '', $_SESSION['Items']->trans_no==0, 0, 0, 0, "class='tableheader2'");

label_cells(_("&nbsp;"), " ");

label_cells(_("Container Depth(Ft)"), $_SESSION['Items']->container_depth, "class='tableheader2'");
label_cells(_("Planned Date"), $_SESSION['Items']->stuffing_date, "class='tableheader2'");
end_row();

end_table();

echo "</td>";// outer table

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
display_heading(_("Stuffing Items"));
div_start('Items');
start_table(TABLESTYLE, "width=80%");

$new = $_SESSION['Items']->trans_no==0;

$th = array(_("Item Code"), _("Item Description"),
		_("Pkg. Units"), _("Pkg. Stuffed"), _("Planned"), _("This Stuffing"), _("Height(cm)"), _("Width(cm)"), _("Length(cm)"), _("Volume(cm<sup>3</sup>)"));


table_header($th);
$k = 0;
$has_marked = false;

foreach ($_SESSION['Items']->line_items as $line=>$ln_itm) {
	if ($ln_itm->package_quantity<=$ln_itm->package_quantity_done) {
		continue; //this line is fully stuffed
	}
	
// 	error_log(sprintf(_("!!!!!!!!!!!!YIS::customer_stuffing.php::main()::package_quantity :: %s"), $ln_itm->package_quantity));
// 	error_log(sprintf(_("!!!!!!!!!!!!YIS::customer_stuffing.php::main()::package_quantity_done :: %s"), $ln_itm->package_quantity_done));
// 	error_log(sprintf(_("!!!!!!!!!!!!YIS::customer_stuffing.php::main()::package_quantity_dispatched :: %s"), $ln_itm->package_quantity_dispatched));
	
	if(isset($_POST['clear_quantity']))
	{
		$ln_itm->package_quantity_dispatched = 0;
		$_POST['Line'.$line . 'pkg_stuff']="0.0";
	} else if (isset($_POST['reset_quantity'])) {
		$ln_itm->package_quantity_dispatched = $ln_itm->package_quantity-$ln_itm->package_quantity_done;
		$_POST['Line'.$line . 'pkg_stuff']=$ln_itm->package_quantity_dispatched;
	}
	else if(!isset($_POST['Update'])){
		//$_POST['Line'.$line . 'pkg_stuff']=$ln_itm->package_quantity_dispatched - $ln_itm->package_quantity_done;
		$ln_itm->package_quantity_dispatched = $ln_itm->package_quantity-$ln_itm->package_quantity_done;
		$_POST['Line'.$line . 'pkg_stuff']=$ln_itm->package_quantity-$ln_itm->package_quantity_done;
	}
	
// 	if(isset($_POST['clear_quantity'])) {
// 		$ln_itm->package_quantity_dispatched = 0;
// 	}
	
// 	if(isset($_POST['clear_quantity']) || isset($_POST['reset_quantity'])) {
// 		// reset quantity
// 		$ln_itm->package_quantity_dispatched = $ln_itm->package_quantity-$ln_itm->package_quantity_done;
// 		$_POST['Line'.$line . 'pkg_stuff']=$ln_itm->package_quantity_dispatched;
// 	} else if (!isset($_POST['update'])){
// 		$_POST['Line'.$line . 'pkg_stuff']=$ln_itm->package_quantity_dispatched - $ln_itm->package_quantity_done;
// 	}
	// if it's a non-stock item (eg. service) don't show qoh
	$show_qoh = true;
	if ($SysPrefs->allow_negative_stock() || !has_stock_holding($ln_itm->mb_flag) ||
		$ln_itm->package_quantity_dispatched == 0) {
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

	label_cell($ln_itm->item_description);

	
   	label_cell($ln_itm->packages);//Package Unit
   	qty_cell($ln_itm->package_quantity_done, false, $dec);//Package already stuffed
   	label_cell(qty_format($ln_itm->package_quantity, $ln_itm->stock_id, $dec));//Package count planned for stuffing

   	//$_POST['Line'.$line . 'pkg_stuff']=$ln_itm->package_quantity_dispatched - $ln_itm->package_quantity_done; //Package count being stuffed
   //	$_POST['Line'.$line . 'pkg_stuff']=$ln_itm->package_quantity_dispatched; //Package count being stuffed
//   	small_qty_cells(null, 'Line'. $line . 'pkg_stuff', qty_format($ln_itm->package_quantity_dispatched - $ln_itm->package_quantity_done, $ln_itm->stock_id, $dec), null, null, $dec);
   	small_qty_cells(null, 'Line'. $line . 'pkg_stuff', '', null, null, $dec);
   	
	
	//Height of the package
   	label_cell(qty_format($ln_itm->package_height, $ln_itm->stock_id, $dec));
	//Width of the package
   	label_cell(qty_format($ln_itm->package_width, $ln_itm->stock_id, $dec));
	//Length/Depth of the package
	label_cell(qty_format($ln_itm->package_length, $ln_itm->stock_id, $dec));
	
	$line_total = $ln_itm->package_height * $ln_itm->package_width * $ln_itm->package_length * $ln_itm->package_quantity_dispatched;
	//$line_total = ($ln_itm->qty_dispatched * $ln_itm->price * (1 - $ln_itm->discount_percent));

	amount_cell($line_total);

	end_row();
}

//Comment::YIS::Add::25082013
$colspan = 9;

$stuffing_plan_volume_total = $_SESSION['Items']->get_items_volume_stuffing();
label_row(_("Sub-total(cm<sup>3</sup>)"), $stuffing_plan_volume_total, "colspan=$colspan align=right","align=right");

$stuffing_correction = $_SESSION['Items']->stuffing_correction;
label_row(_("Stuffing Correction(CFt)"), $stuffing_correction, "colspan=$colspan align=right","align=right");

$total_volume = 0.000035 * $stuffing_plan_volume_total + $stuffing_correction;
//$display_total = price_format(($stuffing_plan_volume_total + input_num('stuffing_correction')));

label_row(_("Total Volume(CFt)"), qty_format($total_volume, $ln_itm->stock_id, $dec), "colspan=$colspan align=right","align=right");

$container_volume = $_SESSION['Items']->container_height * $_SESSION['Items']->container_width * $_SESSION['Items']->container_depth;
$container_space_availabe = ($container_volume * $_SESSION['Items']->space_availability) / 100;
$packing_correction = $_SESSION['Items']->packing_correction;
$adjusted_volume = $container_space_availabe - ($container_space_availabe * $packing_correction/100);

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
submit_center_last('process_stuffing_plan', _("Process Stuffing"),
	_('Check entered data and save document'), 'default');

end_form();


end_page();

?>
