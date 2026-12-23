<?php
/**********************************************************************
    Copyright (C) YIS.
    YIS::Added::31082016::Workflow management authorization. Who can approve which flow
    26052017::Ticket#281-Associate Service order to Workflow approval
    18062017::Ticket#303-Work order in inbox for approval
    20092017::Ticket#417: Ability to validate and approve/reject a service order issue.
    28082019::Feature#2::Material Tracking
    02092019::Feature#100::Inventory Transfer
    16092019::Feature#101::v3 Enhancement - Packing & Stuffing
    26052020::Feature #266 - Show printer button for out pass only after approval for Service order delivery
***********************************************************************/
$page_security = 'SA_SETUPCOMPANY';
if (!@$_GET['popup'])
	$path_to_root = "..";
else	
	$path_to_root = "../..";

include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/ui.inc");
include_once($path_to_root . "/includes/banking.inc");
include_once($path_to_root . "/includes/manufacturing.inc");
include_once($path_to_root . "/includes/data_checks.inc");
include_once($path_to_root . "/inventory/includes/inventory_db.inc");

include_once($path_to_root . "/admin/db/workflow_db.inc");


if (!@$_GET['popup'])
{
	$js = "";
	if ($use_popup_windows)
		$js .= get_js_open_window(900, 500);
	page(_($help_context = "Workflow Authorization Preferences"), false, false, "", $js);
}

//--------------------------------------------------------------------------------------

if (isset($_GET['role']))
{
	$_POST['role'] = $_GET['role'];
}

//--------------------------------------------------------------------------------------
if (isset($_POST['UpdateData']))
{
	//error_log ( sprintf ( _ ( "@@@@@@@@@@2YIS::workflow_authorize.php::main()::Role:: %s" ), $_POST['role'] ) );
	add_task_approver_authorization($_POST['role'],
			get_post( array('wf_sales_quote','wf_sales_order','wf_sales_delivery','wf_sales_invoice','wf_sales_payment',
			        'wf_sales_credit','wf_purchase_order', 'wf_purchase_delivery', 'wf_purchase_invoice', 'wf_purchase_payment', 
			    'wf_purchase_debit', 'wf_service_order', 'wf_work_order', 'wf_service_order_issue', 'wf_service_order_delivery',
			    'wf_issue_material','wf_send_loc_transfer','wf_stuffing_order'
			))
			);
	
	display_notification_centered(_("Workflow Authorization has been updated."));
}

if (list_updated('role'))
	$Ajax->activate('cost_table');
//-----------------------------------------------------------------------------------------

if (!@$_GET['popup'])
	start_form();

if (!@$_GET['popup'])
{
	echo "<center>" . _("Role:"). "&nbsp;";
	//echo stock_items_list('stock_id', $_POST['stock_id'], false, true);
	//echo security_roles_list(_("Role:"), 'AccountList', null, true, false);
	echo security_roles_list('role', $_POST['role'], null, true, false);

	echo "</center><hr>";
}
else
	br(2);

$myrow = get_wf_authorizations($_POST['role']);

div_start('cost_table');

start_table(TABLESTYLE2);

	$_POST['wf_sales_quote'] = $myrow["wf_sales_quote"];
	$_POST['wf_sales_order'] = $myrow["wf_sales_order"];
	$_POST['wf_sales_delivery'] = $myrow["wf_sales_delivery"];
	$_POST['wf_sales_invoice'] = $myrow["wf_sales_invoice"];
	$_POST['wf_sales_payment']  = $myrow["wf_sales_payment"];
	$_POST['wf_sales_credit']  = $myrow["wf_sales_credit"];
	
	$_POST['wf_purchase_order']  = $myrow["wf_purchase_order"];
	$_POST['wf_purchase_delivery']  = $myrow["wf_purchase_delivery"];
	$_POST['wf_purchase_invoice']  = $myrow["wf_purchase_invoice"];
	$_POST['wf_purchase_payment']  = $myrow["wf_purchase_payment"];
	$_POST['wf_purchase_debit']  = $myrow["wf_purchase_debit"];
	$_POST['wf_service_order']  = $myrow["wf_service_order"];
	
	$_POST['wf_work_order']  = $myrow["wf_work_order"];
	
	$_POST['wf_service_order_issue']  = $myrow["wf_service_order_issue"];
	$_POST['wf_service_order_delivery']  = $myrow["wf_service_order_delivery"];
	
	$_POST['wf_issue_material']  = $myrow["wf_issue_material"];
	$_POST['wf_send_loc_transfer']  = $myrow["wf_send_loc_transfer"];
	$_POST['wf_stuffing_order']  = $myrow["wf_stuffing_order"]; // 16092019::Feature#101::v3 Enhancement - Packing & Stuffing


if (@$_GET['popup'])
{
	hidden('_tabs_sel', get_post('_tabs_sel'));
	hidden('popup', @$_GET['popup']);
}

table_section_title(_("Sales"));

check_row(_("Quotation"), 'wf_sales_quote', null);
check_row(_("Order"), 'wf_sales_order', null);
check_row(_("Delivery"), 'wf_sales_delivery', null);
check_row(_("Invoice"), 'wf_sales_invoice', null);
check_row(_("Payment"), 'wf_sales_payment', null);
check_row(_("Credit Note"), 'wf_sales_credit', null);
label_row("", "&nbsp;");

table_section_title(_(" 	Purchase"));
check_row(_("Order"), 'wf_purchase_order', null);
check_row(_("Delivery"), 'wf_purchase_delivery', null);
check_row(_("Invoice"), 'wf_purchase_invoice', null);
check_row(_("Payment"), 'wf_purchase_payment', null);
check_row(_("Debit Note"), 'wf_purchase_debit', null);

label_row("", "&nbsp;");

table_section_title(_("Manufacturing"));
check_row(_("Work Order"), 'wf_work_order', null);
check_row(_("Service Order"), 'wf_service_order', null);
check_row(_("Service Order Issue"), 'wf_service_order_issue', null);
check_row(_("Service Order Delivery"), 'wf_service_order_delivery', null);

table_section_title(_("Inventory"));
check_row(_("Issue Material"), 'wf_issue_material', null);
check_row(_("Send Location Transfer"), 'wf_send_loc_transfer', null);
//16092019::Feature#101::v3 Enhancement - Packing & Stuffing
check_row(_("Stuffing Order"), 'wf_stuffing_order', null);


end_table(1);
div_end();
submit_center('UpdateData', _("Update"), true, false, 'default');

if (!@$_GET['popup'])
{
	end_form();
	end_page(@$_GET['popup'], false, false);
}
?>
