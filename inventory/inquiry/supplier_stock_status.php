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
/*
 * 27092018::Ticket#869: Handle supplier stock v2 - View supplier stock status - NEW
 */
$page_security = 'SA_ITEMSSTATVIEW';
$path_to_root = "../..";
include_once($path_to_root . "/includes/session.inc");

if (!@$_GET['popup'])
{
	if (isset($_GET['supplier_id'])){
		page(_($help_context = "Supplier Inventory Item Status"), true);
	} else {
		page(_($help_context = "Supplier Inventory Item Status"));
	}
}
if (isset($_GET['supplier_id']))
	$_POST['supplier_id'] = $_GET['supplier_id'];
include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/ui.inc");
include_once($path_to_root . "/includes/manufacturing.inc");
include_once($path_to_root . "/includes/data_checks.inc");

include_once($path_to_root . "/inventory/includes/inventory_db.inc");

include_once($path_to_root . "/inventory/includes/db/datasheet_items_db.inc");
include_once($path_to_root . "/manufacturing/includes/db/service_order_issues_db.inc");
include_once($path_to_root . "/manufacturing/includes/db/so_db.inc");

if (isset($_GET['supplier_id']))
{
    $_POST['supplier_id'] = $_GET['supplier_id'];
}
//----------------------------------------------------------------------------------------------------

if (!@$_GET['popup'])
	start_form();

hidden('supplier_id');

//Get the list of products delivered by the supplier.
$so_grn_items = get_so_grn_items_summary_for_supplier($_POST['supplier_id']);
$components = array();
while ($myrow = db_fetch($so_grn_items))
{
    $item = get_item($myrow['item_code']);
    if ($item['mb_flag'] ==  'D') continue;
    //Get the net quantity of raw materials for the supplier
    $sql = get_sql_for_service_order_delivery_items_summary('01/01/2000', new_doc_date(), $_POST['supplier_id']);
    $result_sodis = db_query($sql);
    //Iterate through the result
    while ($row_sodis = db_fetch($result_sodis))
    {
        //For each item get the corresponding requirement from data sheet wrt item_code
        $wht_required = get_material_requirement($myrow['item_code'], $row_sodis['stock_id'], $myrow['qty'], true);
        //If weight required is greather than 0 add it to the component list array
        if (array_key_exists($row_sodis['stock_id'],$components))
        {
            $components[$row_sodis['stock_id']] += $wht_required;
        } else {
            $components[$row_sodis['stock_id']] = $wht_required;
        }
    }
}

display_heading(_("Raw Material Status"));
start_table(TABLESTYLE);
$th = array(_("Item"), _("Unit"), _("Weight Required(Kg)"), _("Weight Issued(Kg)"),
        _("Balance(Kg)"));
table_header($th);
//$dec = get_qty_dec($_POST['stock_id']);
$j = 1;
$k = 0; //row colour counter
//Iterate through the array and print it
foreach ($components as $key => $value) {
    alt_table_row_color($k);
    error_log("ITEM:: " . $key . "   WEIGHT:: " . $value);
    $item = get_item($key);
    label_cell("(".$key.")".$item['description']);
    label_cell($item['units']);
    qty_cell($value);
    //Get the weight consumed for this component
    $sql = get_sql_for_service_order_delivery_items_summary('01/01/2000',
            new_doc_date(), $_POST['supplier_id'], $key);
    $result_sodis = db_query($sql);
    $row_sodis = db_fetch($result_sodis);
    
    qty_cell($row_sodis['qty']);
    //qty_cell($value - $row_sodis['qty']);
    qty_cell($row_sodis['qty'] - $value);
}


end_table();
echo("<br>");


// $sql = get_sql_for_service_order_delivery_items_summary('01/01/2000',
//         new_doc_date(), $_POST['supplier_id']);
// $result = db_query($sql);
// display_heading(_("Service Order Material Deliveries & Returns Summary"));
// start_table(TABLESTYLE);
// $th = array(_("Item"), _("Quantity"), _("UOM"), _("Weight(Kg)"));
// table_header($th);
// $qty_total = $wht_total = $k = 0; //row colour counter
// while ($myrow = db_fetch($result))
// {
//     alt_table_row_color($k);
//     $item = get_item($myrow['stock_id']);
//     label_cell("(".$myrow['stock_id'].")".$item['description']);
//     qty_cell($myrow['qty']);
//     //label_cell($myrow['qty']);
//     label_cell($item['units']);
    
//     label_cell($myrow['wht']);
//     $qty_total += $myrow['qty'];
//     $wht_total += $myrow['wht'];
// }
// end_table();


div_end();
if (!@$_GET['popup'])
{
	end_form();
	end_page(@$_GET['popup'], false, false);
}	

?>
