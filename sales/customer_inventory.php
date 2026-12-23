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
$page_security = 'SA_SALESINVOICE';
$path_to_root = "..";
//include_once($path_to_root . "/includes/ui/allocation_cart.inc");
include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/ui.inc");
//include_once($path_to_root . "/includes/banking.inc");
//include_once($path_to_root . "/includes/data_checks.inc");
//include_once($path_to_root . "/sales/includes/sales_db.inc");
//include_once($path_to_root . "/sales/includes/ui/cust_alloc_ui.inc");
//include_once($path_to_root . "/reporting/includes/reporting.inc");

$js = "";
if ($use_popup_windows) {
	$js .= get_js_open_window(900, 500);
}
if ($use_date_picker) {
	$js .= get_js_date_picker();
}
add_js_file('payalloc.js');

page(_($help_context = "Customer Inventory Update"), false, false, "", $js);

$new = 1;
$old_ref = 0;



//----------------------------------------------------------------------------------------------
$new = !$_SESSION['alloc']->trans_no;
start_form();

	start_outer_table(TABLESTYLE2, "width=60%", 5);
	table_section(1);

	if ($new)
		customer_list_row(_("From Customer:"), 'customer_id', null, false, true);
	else {
		label_cells(_("From Customer:"), $_POST['customer_name'], "class='label'");
		hidden('customer_id', $_POST['customer_id']);
	}

	if (db_customer_has_branches($_POST['customer_id'])) {
		customer_branches_list_row(_("Branch:"), $_POST['customer_id'], 'BranchID', null, false, true, true);
	} else {
		hidden('BranchID', ANY_NUMERIC);
	}

	set_global_customer($_POST['customer_id']);

	table_section(2);

	sales_items_list_cells("Items",'stock_id', null, false, true);

	$item_result = get_item($_POST['stock_id']);
	$category_description = $item_result['category_description'];

	//text_row(_("Category:"), 'ref', $_POST['stock_id'], 20, 40);
	label_row(_("Category :"), $category_description);

	//display_warning(sprintf(_("ROSH::customer_inventory.php::read_customer_data()::categoryy %s "), $category_description));

	//label_cells(_("Category:"), $_POST['$category_description'], "class='label'");
	//label_cells(_("Category:"), $category_description, "class='label'");
	//text_row(_("Reference:"), 'ref',$_POST[$category_description], 20, 40);
	//label_cell($_POST['stock_id'], '', 'category_description');

	table_section(3);

	date_row(_("Sale Date:"), 'DateBanked', '', true, 0, 0, 0, null, true);

	end_outer_table(1);

//	if ($cust_currency == $bank_currency) {
//		div_start('alloc_tbl');
//		show_allocatable(false); //Rosh::This line brings up a table
//		div_end();
//	}

	start_table(TABLESTYLE, "width=60%");

	$currentstockquantity = 0.0;
	$currentstock = get_stock($_POST['stock_id'], $_POST['BranchID']);
	$currentstockquantity = $currentstock['quantity'];

	//amount_row(_("Current Stock:"), 'curstock', $currentstockquantity);

//display_warning(sprintf(_("ROSH::customer_inventory.php::read_customer_data()::current stock %s "), $currentstockquantity));

	label_row(_("Current Stock :"), $currentstockquantity);

	//amount_row(_("Quantity:"), 'quantity');

	//amount_row(_("Rate:"), 'rate');

	//amount_row(_("Cash:"), 'cash');

	//amount_row(_("Credit:"), 'credit');

	amount_row(_("Discount %:"), 'discount' );

	amount_row(_("Amount:"), 'amount', $currentstockquantity);

	textarea_row(_("Memo:"), 'memo_', null, 22, 4);
	end_table(1);

	if ($cust_currency != $bank_currency)
		display_note(_("Amount and discount are in customer's currency."));

	br();

	if ($new)
		submit_center('AddPaymentItem', _("Update Payment"), true, '', 'default');
	else
		submit_center('AddPaymentItem', _("Add Payment"), true, '', 'default');

	br();

end_form();
end_page();
?>
