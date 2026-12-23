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
 * YIS::Modified::04102016::83 - Multiuser support
 */
$page_security = 'SA_INVENTORYADJUSTMENT';
$path_to_root = "..";
include_once($path_to_root . "/includes/ui/items_cart.inc");

include_once($path_to_root . "/includes/session.inc");

include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/data_checks.inc");

include_once($path_to_root . "/inventory/includes/item_adjustments_ui.inc");
include_once($path_to_root . "/inventory/includes/inventory_db.inc");
include_once($path_to_root . "/inventory/includes/db/items_db.inc");

$js = "";
if ($use_popup_windows)
	$js .= get_js_open_window(800, 500);
if ($use_date_picker)
	$js .= get_js_date_picker();
page(_($help_context = "Inventory Adjustment"), false, false, "", $js);


function handle_new_order()
{
	if (isset($_SESSION['adj_items_positive']))
	{
		$_SESSION['adj_items_positive']->clear_items();
		unset ($_SESSION['adj_items_positive']);
	}
	if (isset($_SESSION['adj_items_negative']))
	{
	    $_SESSION['adj_items_negative']->clear_items();
	    unset ($_SESSION['adj_items_negative']);
	}
	
    $_SESSION['adj_items_positive'] = new items_cart(ST_INVADJUST);
    $_SESSION['adj_items_negative'] = new items_cart(ST_INVADJUST);
    
    
    $_SESSION['adj_items_positive']->tran_date = '31-03-2018';
    $_SESSION['adj_items_negative']->tran_date = '31-03-2018';
}

//-----------------------------------------------------------------------------------------------


//-------------------------------------------------------------------------------

if (isset($_POST['Process'])){
    error_log("Starting process");
    //Get the stock of all items as on 31st March, 2018
    
    //1. Get all stock items
    $items = get_items();
    if (db_num_rows($items) > 0)
    {
        error_log("Total Items = " . db_num_rows($items));
        while ($item_myrow = db_fetch($items))
        {
            error_log("Checking Item::: " . $item_myrow['stock_id']);
            //Ignore service items
            if ($item_myrow['mb_flag'] == 'D') {
                continue;
            } else {
                    $qoh = get_qoh_on_date($item_myrow['stock_id'], $_POST['StockLocation'], '31/03/2018');
                    error_log("QOH at Location " . $location_myrow['loc_code'] . " = " . $qoh);
                    $standard_cost = get_standard_cost($item_myrow['stock_id']);
                    if ($qoh != 0 && $qoh != '')
                    {
                        if ($qoh > 0)
                        {
                            error_log("Negative");
                            add_to_order($_SESSION['adj_items_negative'], $item_myrow['stock_id'], $qoh, $standard_cost);
                        } else {
                            error_log("Positive");
                            add_to_order($_SESSION['adj_items_positive'], $item_myrow['stock_id'], -1*$qoh, $standard_cost);
                        }
                    }

            }
        }
    }
    
    $reference= get_next_reference(ST_INVADJUST);
    
	$trans_no_positive = add_stock_adjustment($_SESSION['adj_items_positive']->line_items,
	        $_POST['StockLocation'], '31/03/2018',	1, true,
		$reference, 'Reset stock to zero as closing stock');
	$_SESSION['adj_items_positive']->clear_items();
	unset($_SESSION['adj_items_positive']);
	
	$trans_no_negative = add_stock_adjustment($_SESSION['adj_items_negative']->line_items,
	        $_POST['StockLocation'], '31/03/2018',	1, false,
	        $reference, 'Reset stock to zero as closing stock');
	$_SESSION['adj_items_negative']->clear_items();
	unset($_SESSION['adj_items_negative']);
	

   	meta_forward($_SERVER['PHP_SELF'], "AddedID=$trans_no");
} /*end of process credit note */

//-----------------------------------------------------------------------------------------------

if (isset($_GET['NewAdjustment']))
{
	handle_new_order();
}

//-----------------------------------------------------------------------------------------------
start_form();

start_outer_table(TABLESTYLE2, "width=70%"); // outer table
table_section(1);

locations_list_row(_("Location:"), 'StockLocation', null);
end_outer_table();

submit_center_first('Update', _("Update"), '', null);
submit_center_last('Process', _("Process Adjustment"), '', 'default');

end_form();
end_page();

?>
