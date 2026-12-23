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
include_once($path_to_root . "/includes/ui.inc");
include_once($path_to_root . "/includes/ui/items_cart.inc");
/*
 * 16092019::Feature#101::v3 Enhancement - Packing & Stuffing
 */
//--------------------------------------------------------------------------------

function add_to_stuffing_order(&$order, $new_item, $new_item_qty, $standard_cost)
{
    if ($order->find_cart_item($new_item))
         display_error(_("For Part :") . $new_item . " " . "This item is already on this issue.  You can change the quantity issued of the existing line if necessary.");
	else
         $order->add_to_cart (count($order->line_items), $new_item, $new_item_qty, 0, $standard_cost);//Comment::Rosh::Modify::14102013
}
//---------------------------------------------------------------------------------

function display_stuffing_order_issue_items($title, &$order)
{
	global $path_to_root;

	display_heading($title);
    div_start('items_table');
	start_table(TABLESTYLE, "width=80% colspan=7");
	$th = array(_("Item Code"), _("Item Description"), _("Quantity"),
		_("Unit"), _("Rate"), '');
	if ( count($order->line_items)) $th[] = '';

	table_header($th);
	$total = 0;
	$k = 0;  //row colour counter
	$id = find_submit('Edit');
	foreach ($order->line_items as $line_no=>$stock_item)
	{

		$total += ($stock_item->standard_cost * $stock_item->quantity);

		if ($id != $line_no)
		{
    		alt_table_row_color($k);

			view_stock_status_cell($stock_item->stock_id);
			label_cell($stock_item->item_description);
    		qty_cell($stock_item->quantity, false, get_qty_dec($stock_item->stock_id));
			label_cell($stock_item->units);
			amount_cell($stock_item->standard_cost);
			edit_button_cell("Edit$line_no", _("Edit"),
				_('Edit document line'));
			delete_button_cell("Delete$line_no", _("Delete"),
				_('Remove line from document'));
			end_row();
		}
		else
		{
		    //if edit inside this part
			stuffing_order_issue_edit_item_controls($order, $line_no);
		}
	}

	if ($id == -1)
	    //not click on edit button
	    stuffing_order_issue_edit_item_controls($order);

	label_row(_("Total"), number_format2($total,user_price_dec()), "colspan=4", "align=right");

    end_table();
	div_end();
}



//---------------------------------------------------------------------------------

function stuffing_order_issue_edit_item_controls(&$order, $line_no=-1)
{
//     error_log("inside stuffing_order_issue_edit_item_controls()------");
	global $Ajax;
	start_row();

	$id = find_submit('Edit');
	if ($line_no != -1 && $line_no == $id)
	{
// 	    error_log("inside if--##########--edit---");
// // 		display_warning(sprintf(_("YIS::work_order_issue_ui.inc:::: %s "), "In IF"));
		$_POST['stock_id'] = $order->line_items[$id]->stock_id;
		$_POST['qty'] = qty_format($order->line_items[$id]->quantity, $order->line_items[$id]->stock_id, $dec);
		$_POST['std_cost'] = price_format($order->line_items[$id]->standard_cost);
		$std_cost = $order->line_items[$id]->standard_cost;
		$_POST['units'] = $order->line_items[$id]->units;
		

		hidden('stock_id', $_POST['stock_id']);
		label_cell($_POST['stock_id']);
		label_cell($order->line_items[$id]->item_description);
	    $Ajax->activate('items_table');
	}
	else
	{
// 	    error_log("inside else--%%%%%%%%%%%%%%%%%%%%%-------".$_SESSION['issue_items']->order_id);
		$stuffing_order_details = get_stuffing_order_details($_SESSION['issue_items']->order_id,ST_SALESORDER_STUFFING);
		$details = db_fetch($stuffing_order_details);
// 		stock_component_items_list_cells(null, 'stock_id', $details['stk_code'], null, false, true);
		stock_items_list_cells(null, 'stock_id', null, false, true);
		if (list_updated('stock_id')) {
			    $Ajax->activate('units');
			    $Ajax->activate('qty');
			    $Ajax->activate('std_cost');
		}

    	$item_info = get_item_edit_info($_POST['stock_id']);

   		$dec = $item_info["decimals"];
   		$_POST['qty'] =	number_format2(0, $dec);
		$_POST['std_cost'] = price_format($item_info["standard_cost"]);
		//$std_cost = $item_info["standard_cost"];
		$_POST['units'] = $item_info["units"];
	}

	qty_cells(null, 'qty', $_POST['qty'], null, null, $dec);
	label_cell($_POST['units'], '', 'units');

	amount_cells(null, 'std_cost', $_POST['std_cost'], null, null, $dec);
	//hidden('std_cost', $std_cost);
	//amount_cell($std_cost);

	if ($id != -1)
	{
		button_cell('UpdateItem', _("Update"),
				_('Confirm changes'), ICON_UPDATE);
		button_cell('CancelItemChanges', _("Cancel"),
				_('Cancel changes'), ICON_CANCEL);
		hidden('LineNo', $line_no);
 		set_focus('qty');
	}
	else
	{
		submit_cells('AddItem', _("Add Item"), "colspan=2",
		    _('Add new item to document'), true);
	}

	end_row();
}
//-----------------------------------------------------------------------------------


function display_current_issues($title, $issue_no) {
    display_heading($title);
    
    //Get the issues associated with this work order
    $sto_issues = get_stuffing_order_issue($issue_no);
    
    start_table(TABLESTYLE, "width=80% colspan=7");
    $th = array(_("Issue#"), _("Reference"), _("Type"), _("Issue Date"), _("Location"), _("Category"), _("Item"), _("Issued Quantity"),  _("Returned Quantity"), _("Unit"));
    if ( count($order->line_items)) $th[] = '';
    
    table_header($th);
    $k = 0;  //row colour counter
    while ($issue_item = db_fetch($sto_issues)) {
        start_row();
        label_cell($issue_item["issue_no"]);
        label_cell($issue_item["reference"]);
        
        if ($issue_item["trans_type"] == ST_STUFFINGORDER_ISSUE)
            label_cell(_("ISSUE"));
        else if ($issue_item["trans_type"] == ST_STUFFINGORDER_ISSUE_RETURN)
            label_cell(_("RETURN"));
        label_cell(sql2date($issue_item["issue_date"]));
        label_cell(get_location_name($issue_item["loc_code"]));
        label_cell($issue_item["categoryname"]);
        label_cell($issue_item["itemname"]);
        
        if ($issue_item["trans_type"] == ST_STUFFINGORDER_ISSUE)
            qty_cell($issue_item["qty_issued"]);
        else 
            qty_cell("");
            
        if ($issue_item["trans_type"] == ST_STUFFINGORDER_ISSUE_RETURN)
            qty_cell(-1 * $issue_item["return_qty"]);
        else 
            qty_cell($issue_item["return_qty"]);
        label_cell($issue_item["itemunits"]);
        end_row();
    }
    end_table();
    div_end();
    
}
//-----------------------------------------------------------------------------------

function display_stuffing_order_items_return_issues($title, $issue_id) {
    global $path_to_root;
    
    display_heading($title);
    div_start('items_table');
    start_table(TABLESTYLE, "width=80% colspan=7");
    $th = array(_("Item Code"), _("Item Description"),
        _("Quantity"),
//         _("Returned Qty."),
//         _("Return Qty.")
        _("Unit"), _("Rate"));
    table_header($th);
    $stuffing_order_issues = get_stuffing_order_issue_items($issue_id);
    $k = 0;  //row colour counter
    while ($issue_item = db_fetch($stuffing_order_issues)) {
        //         start_row();
        $return_qty =0;
        $stock_id =$issue_item["stock_id"];
        alt_table_row_color($k);
        label_cell($issue_item["stock_id"]);
        label_cell($issue_item["description"]);
        $item_info = get_item_edit_info($issue_item["stock_id"]);
        
        $dec = $item_info["decimals"];
//         label_cell(number_format2($issue_item["qty_issued"], $dec));
        // //         $_POST['qty'] =	number_format2($issue_item["qty_issued"], $dec);
        //         $_POST[$issue_item["issue_id"] . 'qty'] = number_format2($issue_item["qty_issued"], $dec);
        // //         qty_cells(null,  $issue_item["issue_id"] . 'qty',null,null, $_POST[$issue_item["issue_id"] . 'qty'], $dec);
        //         qty_cells(null, $issue_item["issue_id"] . 'qty', number_format2(0, $dec), "align=right", null, $dec);
        //         $_POST['return_qty' . $issue_item["issue_id"]] = $return_qty;
                $return_items = get_stuffing_order_issue_items_return($issue_item['issue_id']);
                while ($items = db_fetch($return_items)) {
//                     amount_cell($items['returned_qty']);
                    error_log("return_-----------------".$items['returned_qty']);
                    if ($items['issued_qty'] == null || $items['returned_qty'] != $items['issued_qty']) {
//                         qty_cells(null, 'return_qty'.$stock_id ,number_format2($issue_item["qty_issued"], $dec) , null, null, null, 8);
                        qty_cells(null, 'return_qty'.$stock_id , number_format2($issue_item["qty_issued"], $dec), "align=right", null, $dec);
                        
                    } else if ($items['issued_qty'] == $items['returned_qty']) {
                        label_cell(price_format($items['returned_qty']));
                    }
        label_cell($issue_item["units"]);
        label_cell($issue_item["rate"]);
        end_row();
            }
    }
    end_table();
    div_end();
    
}

//---------------------------------------------------------------------------------

function stuffing_order_issue_options_controls($issue_no = null)
{
    global $Refs, $SysPrefs;

	echo "<br>";
	start_table();
//     ref_row(_("Reference:"), 'ref', '', $Refs->get_next(71));
	if($issue_no==null){
	    ref_row(_("Reference:"), 'ref', '', $Refs->get_supp_next(ST_STUFFINGORDER_ISSUE, ''));
	    if (!isset($_POST['IssueType']))
	        $_POST['IssueType'] = 0;
	        locations_list_row(_("Issue From Location:"), 'Location');
	        
	        hidden('IssueType');
// 	        yesno_list_row(_("Type:"), 'IssueType', $_POST['IssueType'],
// 	            _("Return Items to Location"), _("Issue Items to Stuffing order"));
	        date_row(_("Issue Date:"), 'date_');
	    
	}else{
	    
	    ref_row(_("Reference:"), 'ref', '', $Refs->get_supp_next(ST_STUFFINGORDER_ISSUE_RETURN, ''));
	    if (!isset($_POST['IssueType']))
	        $_POST['IssueType'] = 1;
	        hidden('IssueType');
// 	        yesno_list_row(_("Type:"), 'IssueType', $_POST['IssueType'],
// 	            _("Return Items to Location"), _("Issue Items to Stuffing order"));
	        $result = get_stuffing_order_issued($issue_no,ST_STUFFINGORDER_ISSUE);
	        label_cells(_("Returning to Location:"), $result['location_name']);
	        date_row(_("Return Date:"), 'date_');
	}
//  	if (!isset($_POST['IssueType']))
//  		$_POST['IssueType'] = 0;
//  	yesno_list_row(_("Type:"), 'IssueType', $_POST['IssueType'],
//  		_("Return Items to Location"), _("Issue Items to Stuffing order"));
//  	$location_name = get_location_name($SysPrefs->default_location());
//  	label_cells(_("Issuing to Location:"), $location_name);
//  	locations_list_row(_("Into Location:"), 'Location');
//  	date_row(_("Issue Date:"), 'date_');
	textarea_row(_("Memo"), 'memo_', null, 50, 3);

	end_table(1);
}


function display_stuffing_order_header($stuffing_id, $suppress_view_link = false)
{
//     error_log("inside -----display_stuffing_order_header()---");
    $stuffing_order_header = get_stuffing_orders_header($stuffing_id);
    start_table(TABLESTYLE, "width=80% colspan=7");
    $th = array(
        _("#"),
        _("Reference"),
        _("Supplier"),
        _("Location"),
        _("Date")
    );
    table_header($th);
    while ($myrow1 = db_fetch($stuffing_order_header)) {
        start_row();
        if ($suppress_view_link)
            label_cell($myrow1["order_no"]);
        else
            label_cell(get_manufacturing_trans_view_str(ST_SALESORDER_STUFFING, $myrow1["order_no"]));
            label_cell($myrow1["reference"]);
            label_cell($myrow1["supp_name"]);
            label_cell($myrow1["location_name"]);
            label_cell(sql2date($myrow1["tran_date"]));
            end_row();
    }
    end_table();
    div_end();
}
function display_stuffing_order_details($stuffing_id, $suppress_view_link = false) {
    display_heading( _("Stuffing Order Items"));
    $stuffing_order_details = get_stuffing_order_details($stuffing_id,ST_SALESORDER_STUFFING);
    start_table(TABLESTYLE, "width=80% colspan=7");
    $th = array(
        _("SI#"),
        _("Item Deascription"),
        _("Quantity"),
        _("Units"),
        _("Pkg.Quantity"),
        _("Pkg.Units"),
        _("Total Quantity")
        
    );
    table_header($th);
    $k = 0;  //row colour counter
    $slno =0;
    while ($myrow = db_fetch($stuffing_order_details)) {
        $slno++;
        start_row();
        if ($suppress_view_link)
            label_cell($myrow["order_no"]);
            else
                label_cell($slno);
//                 view_stock_status_cell($myrow["stk_code"], $myrow["description"]);
                label_cell($myrow['stk_code']."-".$myrow['description']);
                qty_cell($myrow["quantity"], false, get_qty_dec($myrow["stk_code"]));
                label_cell($myrow["units"]);
                
                qty_cell($myrow["package_quantity"], false, get_qty_dec($myrow["stk_code"]));
                label_cell($myrow["packages"]);
                $total_qty = round($myrow["quantity"] * $myrow["package_quantity"] , user_price_dec());
                
                label_cell($total_qty);
                
        end_row();
    }
    end_table();
    div_end();
    
}
//---------------------------------------------------------------------------------

?>