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
$page_security = 'SA_SALESTRANSVIEW';
$path_to_root = "../..";
include($path_to_root . "/includes/db_pager.inc");
include_once($path_to_root . "/includes/session.inc");

include_once($path_to_root . "/sales/includes/sales_ui.inc");
include_once($path_to_root . "/sales/includes/sales_db.inc");
$js = "";
if ($use_popup_windows)
	$js .= get_js_open_window(900, 500);
page(_($help_context = "Customer Inventory Report"), false, false, "", $js);

//--------------------------------------------------------------------------------

start_form();
	/* show all outstanding receipts and credits to be allocated */

	if (!isset($_POST['customer_id']))
    	$_POST['customer_id'] = get_global_customer();

	/*
	 * Addition by Rosh starts here
	 */    	
//    	customer_list_row(_("Customer:"), 'customer_id', $_POST['customer_id'], false, true, false, true);
//		if ($order->customer_id != get_post('customer_id', -1))
//		{
//			// customer has changed
//			$Ajax->activate('branch_id');
//  		}
//		customer_branches_list_row(_("Branch:"),
//	  	  $_POST['customer_id'], 'branch_id', null, false, true, true, true);
    	
    echo "<center>" . _("Customer: ") . "&nbsp;&nbsp;";
	echo customer_list('customer_id', $_POST['customer_id'], false, true);//Set the 4th param to true to display "All Customers" in the dd 
    echo "&nbsp;&nbsp;";
    echo "&nbsp;&nbsp;" . _("Branch: ") . "&nbsp;&nbsp;";
	echo customer_branches_list($_POST['customer_id'], 'branch_id', null, false, true, true, true);
    echo "<br>";
    
 /*
  * Addition by Rosh ends here
  */
    
    
	echo "</center><br><br>";

	set_global_customer($_POST['customer_id']);

	if (isset($_POST['customer_id']) && ($_POST['customer_id'] == ALL_TEXT))
	{
		unset($_POST['customer_id']);
	}

	/*if (isset($_POST['customer_id'])) {
		$custCurr = get_customer_currency($_POST['customer_id']);
		if (!is_company_currency($custCurr))
			echo _("Customer Currency:") . $custCurr;
	}*/

//	$settled = false; //Commented
//	if (check_value('ShowSettled'))//Commented
//		$settled = true;//Commented

	$customer_id = null;
	if (isset($_POST['customer_id']))
		$customer_id = $_POST['customer_id'];
	if (isset($_POST['branch_id']))//Added
		$branch_id = $_POST['branch_id'];//Added
		
//	display_warning(sprintf(_("Customer = %s "), $customer_id));
//	display_warning(sprintf(_("Branch = %s "), $branch_id));		
		
//--------------------------------------------------------------------------------
function systype_name($dummy, $type)
{
	global $systypes_array;

	return $systypes_array[$type];
}

//function trans_view($trans)
//{
//	return get_trans_view_str($trans["type"], $trans["trans_no"]);
//}

//function alloc_link($row)
//{
//	return pager_link(_("Allocate"),
//		"/sales/allocations/customer_allocate.php?trans_no="
//			.$row["trans_no"] . "&trans_type=" . $row["type"], ICON_MONEY);
//}

//function amount_left($row)
//{
//	return price_format($row["Total"]-$row["alloc"]);
//}

function check_settled($row)
{
	return $row['settled'] == 1;
}


	$sql = "select sc.description as Category, dtd.description as Item, SUM(quantity) AS Sent,SUM(qty_done) as Invoiced, 
			(SUM(quantity) - SUM(qty_done)) as Stock 
			FROM ".TB_PREF."debtor_trans_details dtd, ".TB_PREF."stock_master sm, ".TB_PREF."stock_category sc
			WHERE
			debtor_trans_type=13
			AND
			debtor_trans_no IN (SELECT trans_no FROM 0_debtor_trans WHERE branch_code=".$branch_id.")
			AND
			sm.stock_id = dtd.stock_id
			AND
			sc.category_id = sm.category_id
			GROUP BY dtd.stock_id";

	$cols = array(
	_("Category") => array('name'=>'Category'),
	_("Item") => array('name'=>'Item'),
	_("Sent") => array('name'=>'Sent'),
	_("Invoiced") => array('name'=>'Invoiced'),
	_("Stock") => array('name'=>'Stock')
	);
	

if (isset($_POST['customer_id'])) {
	$cols[_("Customer")] = 'skip';
	$cols[_("Currency")] = 'skip';
}

$table =& new_db_pager('alloc_tbl', $sql, $cols);
//$table->set_marker('check_settled', _("All stock as of today."), 'settledbg', 'settledfg');

$table->width = "75%";

display_db_pager($table);
end_form();

end_page();
?>