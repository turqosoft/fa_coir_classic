<?php
/*
 * Created on Dec 7, 2013
 *
 * To change the template for this generated file go to
 * Window - Preferences - PHPeclipse - PHP - Code Templates
 */

$page_security = 'SA_SALESINVOICE';
$path_to_root = "..";

include_once($path_to_root . "/includes/session.inc");

$js = "";
if ($use_popup_windows)
	$js .= get_js_open_window(900, 500);
if ($use_date_picker)
	$js .= get_js_date_picker();

page(_($help_context = "CustomerInventory"), @$_REQUEST['popup'], false, "", $js);

include_once($path_to_root . "/includes/ui.inc");
include_once($path_to_root . "/sales/includes/ui/sales_inventory_management_ui.inc");
include_once($path_to_root . "/includes/db/inventory_db.inc");
include_once($path_to_root . "/inventory/includes/db/items_db.inc");


start_form();

	start_table(TABLESTYLE_NOBORDER);
	start_row();
	customer_list_row(_("Customer:"), 'customer_id', null, false, true);

	if (db_customer_has_branches($_POST['customer_id'])) {
		customer_branches_list_row(_("Branch:"), $_POST['customer_id'], 'BranchID', null, false, true, true);
	} else {
		hidden('BranchID', ANY_NUMERIC);
	}
	end_table(1);

	//display_warning(sprintf(_("ROSH::testpage.php::change::Barnch ID %s "), $_POST['BranchID']));

	start_table(TABLESTYLE, "width=80%", 10);
	echo "<tr><td>";
	display_inventory_summary($_POST['BranchID'], true);
	echo "</td></tr>";
	end_table(1);

hidden('popup', @$_REQUEST['popup']);
end_form();
end_page(@$_REQUEST['popup']);
?>
