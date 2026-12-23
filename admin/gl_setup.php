<?php
/**********************************************************************
    Copyright (C) YIS
    YIS::Modified::08062016::Handle service charge in sales
    YIS::Modified::30102016::#89-TDS deduction for purchases
    12032017::Default bank account to appear on sales order
    13042017::Ticket#252 - Enter round of amount, freight cost in Purchase transactions
    29052017::Ticket#284-Create purchase invoice against service order receive
    10072017::Ticket#333-Show HSN code in sales and purchase transaction reports
    12082019::Feature#99:V3 Enhancement - Material Tracking
    10102019::Feature#101::v3 Enhancement - Packing & Stuffing
    18042020::Feature #241 - Phase 3 - [7]Wastage should be a setting
***********************************************************************/
$page_security = 'SA_GLSETUP';
$path_to_root="..";
include($path_to_root . "/includes/session.inc");

page(_($help_context = "System and General GL Setup"));

include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/ui.inc");
include_once($path_to_root . "/includes/data_checks.inc");

include_once($path_to_root . "/admin/db/company_db.inc");

//-------------------------------------------------------------------------------------------------
//10072017::Ticket#333-Show HSN code in sales and purchase transaction reports
function can_process()
{
	if (!check_num('po_over_receive', 0, 100))
	{
		display_error(_("The delivery over-receive allowance must be between 0 and 100."));
		set_focus('po_over_receive');
		return false;
	}

	if (!check_num('po_over_charge', 0, 100))
	{
		display_error(_("The invoice over-charge allowance must be between 0 and 100."));
		set_focus('po_over_charge');
		return false;
	}

	if (!check_num('past_due_days', 0, 100))
	{
		display_error(_("The past due days interval allowance must be between 0 and 100."));
		set_focus('past_due_days');
		return false;
	}

	if (!check_num('hsn_size', 0, 20))
	{
	    display_error(_("HSN Size must be between 0 and 20."));
	    set_focus('hsn_size');
	    return false;
	}

	if (!check_num('default_wastage', 0, 20))
	{
	    display_error(_("Default wastage must be between 0 and 20."));
	    set_focus('default_wastage');
	    return false;
	}
	
	$grn_act = get_company_pref('grn_clearing_act');
	if ((get_post('grn_clearing_act') != $grn_act) && db_num_rows(get_grn_items(0, '', true)))
	{
		display_error(_("Before GRN Clearing Account can be changed all GRNs have to be invoiced"));
		$_POST['grn_clearing_act'] = $grn_act;
		set_focus('grn_clearing_account');
		return false;
	}
	if (!is_account_balancesheet(get_post('retained_earnings_act')) || is_account_balancesheet(get_post('profit_loss_year_act')))
	{
		display_error(_("The Retained Earnings Account should be a Balance Account or the Profit and Loss Year Account should be an Expense Account (preferred the last one in the Expense Class)"));
		return false;
	}
	return true;
}

//-------------------------------------------------------------------------------------------------
//YIS::Modified::08062016::Handle service charges
//YIS::MOdified::30102016::Supplier TDS deduction
//12032017::Default bank account
//13042017::Ticket#252 - Enter round of amount, freight cost in Purchase transactions - Default value for roundoff account
//29052017::Ticket#284-Create purchase invoice against service order receive
//10072017::Ticket#333-Show HSN code in sales and purchase transaction reports
//12082019::Feature#99:V3 Enhancement - Material Tracking
//10102019::Feature#101::v3 Enhancement - Packing & Stuffing
//18042020::Feature #241 - Phase 3 - [7]Wastage should be a setting
if (isset($_POST['submit']) && can_process())
{
	update_company_prefs( get_post( array( 'retained_earnings_act', 'profit_loss_year_act',
		'debtors_act', 'pyt_discount_act', 'creditors_act', 'freight_act', 'service_charge_act',
		'exchange_diff_act', 'bank_charge_act', 'default_sales_act', 'default_sales_discount_act','default_bank_act','roundoff_act','default_service_item',
	        'default_prompt_payment_act', 'default_inventory_act', 'default_cogs_act', 'show_sales_hsn'=> 0, 'show_purchase_hsn'=> 0, 'show_service_hsn'=> 0,
	    'default_adj_act', 'default_inv_sales_act', 'default_assembly_act', 'legal_text','default_stuffing_item',
	    'past_due_days', 'default_workorder_required', 'default_dim_required', 'default_general_item_class','default_wastage',
		'default_delivery_required', 'grn_clearing_act', 'pyt_tds_act',
	        'allow_negative_stock'=> 0, 'hsn_size'=> 0, 'accumulate_shipping'=> 0,
		'po_over_receive' => 0.0, 'po_over_charge' => 0.0, 'default_credit_limit'=>0.0
)));

	display_notification(_("The general GL setup has been updated."));

} /* end of if submit */

//-------------------------------------------------------------------------------------------------

start_form();

start_outer_table(TABLESTYLE2);

table_section(1);

if (get_company_pref('grn_clearing_act') === null) { // available from 2.3.1, can be not defined on pre-2.4 installations
	set_company_pref('grn_clearing_act', 'glsetup.purchase', 'varchar', 15, 0);
	refresh_sys_prefs();
}

$myrow = get_company_prefs();

$_POST['retained_earnings_act']  = $myrow["retained_earnings_act"];
$_POST['profit_loss_year_act']  = $myrow["profit_loss_year_act"];
$_POST['debtors_act']  = $myrow["debtors_act"];
$_POST['creditors_act']  = $myrow["creditors_act"];
$_POST['freight_act'] = $myrow["freight_act"];

//YIS::Added::08062016::Handle sales service charges
$_POST['service_charge_act'] = $myrow["service_charge_act"];

//13042017::Ticket#252 - Enter round of amount, freight cost in Purchase transactions
$_POST['roundoff_act'] = $myrow["roundoff_act"];

//29052017::Ticket#284-Create purchase invoice against service order receive
$_POST['default_service_item'] = $myrow["default_service_item"];

$_POST['pyt_discount_act']  = $myrow["pyt_discount_act"];

//YIS::Added::30102016::Handle TDS on purchase payment
$_POST['pyt_tds_act']  = $myrow["pyt_tds_act"];

$_POST['exchange_diff_act'] = $myrow["exchange_diff_act"];
$_POST['bank_charge_act'] = $myrow["bank_charge_act"];
$_POST['default_sales_act'] = $myrow["default_sales_act"];
$_POST['default_sales_discount_act']  = $myrow["default_sales_discount_act"];
$_POST['default_prompt_payment_act']  = $myrow["default_prompt_payment_act"];
$_POST['show_sales_hsn']  = $myrow["show_sales_hsn"];

//12032017::Default bank account
$_POST['default_bank_act']  = $myrow["default_bank_act"];


$_POST['default_inventory_act'] = $myrow["default_inventory_act"];
$_POST['default_cogs_act'] = $myrow["default_cogs_act"];
$_POST['default_adj_act'] = $myrow["default_adj_act"];
$_POST['default_inv_sales_act'] = $myrow['default_inv_sales_act'];
$_POST['default_assembly_act'] = $myrow['default_assembly_act'];

$_POST['allow_negative_stock'] = $myrow['allow_negative_stock'];
$_POST['hsn_size'] = $myrow['hsn_size'];

//12082019::Feature#99:V3 Enhancement - Material Tracking
$_POST['default_general_item_class'] = $myrow['default_general_item_class'];

$_POST['po_over_receive'] = percent_format($myrow['po_over_receive']);
$_POST['po_over_charge'] = percent_format($myrow['po_over_charge']);
$_POST['past_due_days'] = $myrow['past_due_days'];
$_POST['show_purchase_hsn'] = $myrow['show_purchase_hsn'];
$_POST['show_service_hsn'] = $myrow['show_service_hsn'];

$_POST['grn_clearing_act'] = $myrow['grn_clearing_act'];

$_POST['default_credit_limit'] = $myrow['default_credit_limit'];
$_POST['legal_text'] = $myrow['legal_text'];
$_POST['accumulate_shipping'] = $myrow['accumulate_shipping'];

$_POST['default_workorder_required'] = $myrow['default_workorder_required'];
$_POST['default_dim_required'] = $myrow['default_dim_required'];
$_POST['default_delivery_required'] = $myrow['default_delivery_required'];
//10102019::Feature#101::v3 Enhancement - Packing & Stuffing
$_POST['default_stuffing_item'] = $myrow["default_stuffing_item"];
//18042020::Feature #241 - Phase 3 - [7]Wastage should be a setting
$_POST['default_wastage'] = $myrow["default_wastage"];
//---------------


table_section_title(_("General GL"));

text_row(_("Past Due Days Interval:"), 'past_due_days', $_POST['past_due_days'], 6, 6, '', "", _("days"));

gl_all_accounts_list_row(_("Retained Earnings:"), 'retained_earnings_act', $_POST['retained_earnings_act']);

gl_all_accounts_list_row(_("Profit/Loss Year:"), 'profit_loss_year_act', $_POST['profit_loss_year_act']);

gl_all_accounts_list_row(_("Exchange Variances Account:"), 'exchange_diff_act', $_POST['exchange_diff_act']);

gl_all_accounts_list_row(_("Bank Charges Account:"), 'bank_charge_act', $_POST['bank_charge_act']);

//13042017::Ticket#252 - Enter round of amount, freight cost in Purchase transactions
gl_all_accounts_list_row(_("Round Off Account:"), 'roundoff_act', $_POST['roundoff_act']);

bank_accounts_list_row(_("Default Bank Account:"), 'default_bank_act', $_POST['default_bank_act']);//12032017::Default bank account

//---------------

table_section_title(_("Customers and Sales"));

text_row(_("Default Credit Limit:"), 'default_credit_limit', $_POST['default_credit_limit'], 12, 12);

check_row(_("Accumulate batch shipping:"), 'accumulate_shipping', null);

textarea_row(_("Legal Text on Invoice:"), 'legal_text', $_POST['legal_text'], 32, 3);

gl_all_accounts_list_row(_("Shipping Charged Account:"), 'freight_act', $_POST['freight_act']);

//YIS::Added::08062016::Handle service charges in sales
gl_all_accounts_list_row(_("Service Charges:"), 'service_charge_act', $_POST['service_charge_act']);

//---------------

table_section_title(_("Customers and Sales Defaults"));
// default for customer branch
gl_all_accounts_list_row(_("Receivable Account:"), 'debtors_act');

gl_all_accounts_list_row(_("Sales Account:"), 'default_sales_act', null,
	false, false, true);

gl_all_accounts_list_row(_("Sales Discount Account:"), 'default_sales_discount_act');

gl_all_accounts_list_row(_("Prompt Payment Discount Account:"), 'default_prompt_payment_act');

text_row(_("Delivery Required By:"), 'default_delivery_required', $_POST['default_delivery_required'], 6, 6, '', "", _("days"));

//10072017::Ticket#333-Show HSN code in sales and purchase transaction reports
check_row(_("Show HSN Code on Sales Reports:"), 'show_sales_hsn', null);

//----------------

table_section(2);

table_section_title(_("Dimension Defaults"));

text_row(_("Dimension Required By After:"), 'default_dim_required', $_POST['default_dim_required'], 6, 6, '', "", _("days"));
//---------------

table_section_title(_("Suppliers and Purchasing"));

percent_row(_("Delivery Over-Receive Allowance:"), 'po_over_receive');

percent_row(_("Invoice Over-Charge Allowance:"), 'po_over_charge');

//29052017::Ticket#284-Create purchase invoice against service order receive
text_row(_("Default Service Item:"), 'default_service_item', $_POST['default_service_item'], 25, 25);

table_section_title(_("Suppliers and Purchasing Defaults"));

gl_all_accounts_list_row(_("Payable Account:"), 'creditors_act', $_POST['creditors_act']);

gl_all_accounts_list_row(_("Purchase Discount Account:"), 'pyt_discount_act', $_POST['pyt_discount_act']);

gl_all_accounts_list_row(_("GRN Clearing Account:"), 'grn_clearing_act', get_post('grn_clearing_act'), true, false, _("No postings on GRN"));

//YIS::Added::30102016::Deduct TDS from supplier
gl_all_accounts_list_row(_("TDS Account:"), 'pyt_tds_act', $_POST['pyt_tds_act']);

//10072017::Ticket#333-Show HSN code in sales and purchase transaction reports
check_row(_("Show HSN Code on Purchase Reports:"), 'show_purchase_hsn', null);
//10072017::Ticket#333-Show HSN code in sales and purchase transaction reports
check_row(_("Show HSN Code on Service Order Reports:"), 'show_service_hsn', null);

table_section_title(_("Inventory"));

check_row(_("Allow Negative Inventory:"), 'allow_negative_stock', null);
label_row(null, _("Warning:  This may cause a delay in GL postings"), "", "class='stockmankofg' colspan=2"); 

table_section_title(_("Items Defaults"));
gl_all_accounts_list_row(_("Sales Account:"), 'default_inv_sales_act', $_POST['default_inv_sales_act']);

gl_all_accounts_list_row(_("Inventory Account:"), 'default_inventory_act', $_POST['default_inventory_act']);
// this one is default for items and suppliers (purchase account)
gl_all_accounts_list_row(_("C.O.G.S. Account:"), 'default_cogs_act', $_POST['default_cogs_act']);

gl_all_accounts_list_row(_("Inventory Adjustments Account:"), 'default_adj_act', $_POST['default_adj_act']);

gl_all_accounts_list_row(_("Item Assembly Costs Account:"), 'default_assembly_act', $_POST['default_assembly_act']);

//10072017::Ticket#333-Show HSN code in sales and purchase transaction reports
text_row(_("HSN Size:"), 'hsn_size', $_POST['hsn_size'], 6, 6, '', "");

//12082019::Feature#99:V3 Enhancement - Material Tracking
datasheet_types_list_row(_("Default General Item Class:"), 'default_general_item_class', $_POST['default_general_item_class']);

//----------------

table_section_title(_("Manufacturing Defaults"));

text_row(_("Work Order Required By After:"), 'default_workorder_required', $_POST['default_workorder_required'], 6, 6, '', "", _("days"));
// 10102019::Feature#101::v3 Enhancement - Packing & Stuffing
text_row(_("Default Stuffing Service:"), 'default_stuffing_item', $_POST['default_stuffing_item'], 25, 25);

//18042020::Feature #241 - Phase 3 - [7]Wastage should be a setting
text_row(_("Default Wastage:"), 'default_wastage', $_POST['default_wastage'], 7, 5);
//----------------

end_outer_table(1);

submit_center('submit', _("Update"), true, '', 'default');

end_form(2);

//-------------------------------------------------------------------------------------------------

end_page();

?>
