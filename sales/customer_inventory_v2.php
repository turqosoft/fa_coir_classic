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
$page_security = 'SA_SALESPAYMNT';
$path_to_root = "..";
include_once($path_to_root . "/includes/ui/allocation_cart.inc");
include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/ui.inc");
include_once($path_to_root . "/includes/banking.inc");
include_once($path_to_root . "/includes/data_checks.inc");
include_once($path_to_root . "/sales/includes/sales_db.inc");
//include_once($path_to_root . "/sales/includes/ui/cust_alloc_ui.inc");
include_once($path_to_root . "/reporting/includes/reporting.inc");

$js = "";
if ($use_popup_windows) {
	$js .= get_js_open_window(900, 500);
}
if ($use_date_picker) {
	$js .= get_js_date_picker();
}
add_js_file('payalloc.js');

page(_($help_context = "Customer Sales"), false, false, "", $js);



start_form();

	start_outer_table(TABLESTYLE2, "width=60%", 5);
	table_section(1);

	customer_list_row(_("Customer:"), 'customer_id', null, false, true);

	if (list_updated('customer_id')) {
		//$_SESSION['alloc']->read();
		$Ajax->activate('alloc_tbl');
	}

	if (db_customer_has_branches($_POST['customer_id'])) {
		customer_branches_list_row(_("Branch:"), $_POST['customer_id'], 'BranchID', null, false, true, true);
	} else {
		hidden('BranchID', ANY_NUMERIC);
	}

	//read_customer_data();

	set_global_customer($_POST['customer_id']);

	table_section(2);
	sales_items_list_cells("Items",'stock_id', null, false, true);

	$item_result = get_item($_POST['stock_id']);
	$category_description = $item_result['category_description'];


	text_row(_("Category:"), 'ref', $category_description, 40, 40);

	label_row(_("Unit :"), "PIECE");

	table_section(3);

	date_row(_("Date:"), 'DateBanked', '', true, 0, 0, 0, null, true);

	end_outer_table(1);

	start_table(TABLESTYLE, "width=60%");

	amount_row(_("Quantity:"), 'discount');

	amount_row(_("Unit Price:"), 'amount');

	amount_row(_("Cash:"), 'amount');

	amount_row(_("Credit:"), 'amount');

	label_row(_("Total :"), "12345.00");

	amount_row(_("Consigner Discount %:"), 'amount');

	amount_row(_("Board Discount %:"), 'amount');

	text_row(_("Memo1:"), 'memo1_', "123", 22, 4);

	textarea_row(_("Memo:"), 'memo_', null, 22, 4);
	end_table(1);

	br();

	submit_center('AddPaymentItem', _("Process Sales"), true, '', 'default');

	br();

end_form();
end_page();
?>
