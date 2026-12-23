<?php
/**********************************************************************
    Copyright (C) YIS.
    New::31052016::New file created for stuffing lan inquiry
    New::05072016::New file cloned from stuffing_plan_view.php for selecting the plan that will undergo stuffing.
***********************************************************************/
$path_to_root = "../..";

include_once($path_to_root . "/includes/db_pager.inc");
include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/sales/includes/sales_ui.inc");
include_once($path_to_root . "/reporting/includes/reporting.inc");

$page_security = 'SA_SALESTRANSVIEW';

$trans_type = ST_SALESORDER;

$_SESSION['page_title'] = _($help_context = "Select Stuffing Plan for Stuffing");

if (!@$_GET['popup'])
{
	$js = "";
	if ($use_popup_windows)
		$js .= get_js_open_window(900, 600);
	if ($use_date_picker)
		$js .= get_js_date_picker();
	page($_SESSION['page_title'], false, false, "", $js);
}

if (isset($_GET['selected_customer']))
{
	$selected_customer = $_GET['selected_customer'];
}
elseif (isset($_POST['selected_customer']))
{
	$selected_customer = $_POST['selected_customer'];
}
else
	$selected_customer = -1;

if ($_POST['customer_id'] != ALL_TEXT)
	$selected_customer = $_POST['customer_id'];
else
	$selected_customer = -1;

//---------------------------------------------------------------------------------------------
//	Query format functions
//
function check_overdue($row)
{
	global $trans_type;
	if ($trans_type == ST_SALESQUOTE)
		return (date1_greater_date2(Today(), sql2date($row['delivery_date'])));
	else
		return ($row['type'] == 0
			&& date1_greater_date2(Today(), sql2date($row['ord_date']))
			&& ($row['TotDelivered'] < $row['TotQuantity']));
}

function view_plan_link($dummy, $plan_no)
{
	//global $trans_type;
	return  get_customer_trans_view_str(ST_STUFFING, $plan_no);//YIS::This has to be corrected to show stuffing plan view
}
function view_order_link($dummy, $order_no)
{
	//global $trans_type;
	return  get_customer_trans_view_str(ST_SALESORDER, $order_no);
}

function edit_link($row)
{
	if (@$_GET['popup'])
		return '';
	global $trans_type;
	$modify = "ModifyPlan";
	return pager_link( _("Edit"),
			"/sales/customer_stuffing_plan.php?$modify=" . $row['plan_no'], ICON_EDIT);
}
function stuff_link($row)
{
	return pager_link( _("Stuffing"),
			"/sales/customer_stuffing.php?StuffingPlan=" .$row['plan_no'], ICON_DOC);
}
function prt_link($row)
{
	global $trans_type;
	return print_document_link($row['plan_no'], _("Stuffing Plan"), true, $trans_type, ICON_PRINT);
}




if (isset($_POST['Update']) && isset($_POST['last'])) {
	foreach($_POST['last'] as $id => $value)
		if ($value != check_value('chgtpl'.$id))
			change_tpl_flag($id);
}

$show_dates = !in_array($_POST['order_view_mode'], array('OutstandingOnly', 'InvoiceTemplates', 'DeliveryTemplates'));
//---------------------------------------------------------------------------------------------
//	Order range form
//
if (get_post('_OrderNumber_changed') || get_post('_OrderReference_changed')) // enable/disable selection controls
{
	$disable = get_post('OrderNumber') !== '' || get_post('PlanReference') !== '';

  	if ($show_dates) {
			$Ajax->addDisable(true, 'PlansAfterDate', $disable);
			$Ajax->addDisable(true, 'PlansToDate', $disable);
	}

	$Ajax->activate('orders_tbl');
}

if (!@$_GET['popup'])
	start_form();

start_table(TABLESTYLE_NOBORDER);
start_row();
ref_cells(_("#:"), 'OrderNumber', '',null, '', true);
ref_cells(_("Ref"), 'PlanReference', '',null, '', true);
if ($show_dates)
{
  	//date_cells(_("from:"), 'PlansAfterDate', '', null, -30);
  	//YIS::17032015::Show less 6 months
  	date_cells(_("from:"), 'PlansAfterDate', '', null, -180);
  	date_cells(_("to:"), 'PlansToDate', '', null, 1);
}

if($show_dates) {
	end_row();
	end_table();

	start_table(TABLESTYLE_NOBORDER);
	start_row();
}

end_row();
start_row();
if (!@$_GET['popup'])
	customer_list_cells(_("Select a customer: "), 'customer_id', null, true, true);
if ($trans_type == ST_SALESQUOTE)
	check_cells(_("Show All:"), 'show_all');

submit_cells('SearchOrders', _("Search"),'',_('Select documents'), 'default');
hidden('order_view_mode', $_POST['order_view_mode']);
hidden('type', $trans_type);

end_row();
end_table(1);
//---------------------------------------------------------------------------------------------
//	Orders inquiry table
//
$sql = get_sql_for_stuffing_plan_view($selected_customer, @$_POST['PlansAfterDate'], @$_POST['PlansToDate'], @$_POST['PlanReference'], @$_POST['OrderNumber'], $_POST['customer_id']);

if ($trans_type == ST_SALESORDER)
	$cols = array(
		_("Plan #") => array('fun'=>'view_plan_link', 'ord' => ''),
		_("Ref") => array('type' => 'stf.reference', 'ord' => '') ,
			_("Planned On") => array('type' =>  'date', 'ord' => ''),
		_("Order #") => array('fun'=>'view_order_link', 'ord' => ''),
			_("Order Date") => array('type' =>  'date', 'ord' => ''),
			_("Delivery Planned For") => array('type' =>  'date', 'ord' => ''),
			
		_("Customer") => array('type' => 'debtor.name' , 'ord' => '') ,
		_("Branch"));
	
	
	array_append($cols,array(
	array('insert'=>true, 'fun'=>'stuff_link')));
	

$table =& new_db_pager('orders_tbl', $sql, $cols);
$table->set_marker('check_overdue', _("Marked items are overdue."));

$table->width = "80%";

display_db_pager($table);
submit_center('Update', _("Update"), true, '', null);

if (!@$_GET['popup'])
{
	end_form();
	end_page();
}
?>
