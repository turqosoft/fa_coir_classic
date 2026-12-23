<?php
/**********************************************************************
    Added::25092017::Ticket#410: Return approved service order landings posted into inventory
***********************************************************************/
$page_security = 'SA_WORKORDERENTRY';
$path_to_root = "..";
include_once($path_to_root . "/manufacturing/includes/so_class.inc");

include_once($path_to_root . "/includes/session.inc");
//include_once($path_to_root . "/purchasing/includes/purchasing_db.inc");
include_once($path_to_root . "/manufacturing/includes/manufacturing_db.inc");
//include_once($path_to_root . "/purchasing/includes/purchasing_ui.inc");
include_once($path_to_root . "/manufacturing/includes/servicing_ui.inc");

include_once($path_to_root . "/inventory/includes/db/items_db.inc");
//include_once($path_to_root . "/inventory/includes/db/grn_db.inc");

$js = "";
if ($use_popup_windows)
	$js .= get_js_open_window(900, 500);
if ($use_date_picker)
	$js .= get_js_date_picker();
page(_($help_context = "Return Delivered Service Order Items"), false, false, "", $js);

//---------------------------------------------------------------------------------------------------------------

if (isset($_GET['insert_id']) && $_GET['insert_id'] > 0)
{
    $insert_id = $_GET['insert_id'];
    $trans_type = ST_RETURN;
    
    display_notification_centered(_("Service Return#" . $insert_id . " has been processed."));
    
    //display_note(get_trans_view_str($trans_type, $insert_id, _("&View this Return")), 1);
    
    display_note(print_document_link($insert_id, _("Print Service Order Return - Out Pass"), true, $trans_type), 0, 1);
    
    hyperlink_no_params("$path_to_root/manufacturing/inquiry/so_search.php", _("Select a different service order for returning items against"));
        
    display_footer_exit();
}

//--------------------------------------------------------------------------------------------------

//---------------------------------------------------------------------------------------------------------------
if (isset($_GET['insert_id']) && $_GET['insert_id'] == 0)
{
    $insert_id = $_GET['insert_id'];
    if ($insert_id > 0)
	   display_notification_centered(_("Service Returns has been processed."));
	else 
	   display_notification_centered(_("Service Returns failed."));
}
//--------------------------------------------------------------------------------------------------

if ((!isset($_GET['SONumber']) || $_GET['SONumber'] == 0) && !isset($_SESSION['SO']))
{
	die (_("This page can only be opened if a Service Order has been selected. Please select a Service Order first."));
}
//--------------------------------------------------------------------------------------------------
function display_so_return_items()
{
    div_start('grn_items');
    start_table(TABLESTYLE, "colspan=7 width='90%'");

    //Get the GRNs associated with the PO
    //$po_grns = get_po_grns($_SESSION['SO']->order_no);
    $so_grns = get_so_grns($_SESSION['SO']->order_no);
    
    $th = array(_("Delivery"), _("Item"), _("Description"), _("Category"), _("Comments"),
            _("Received On"), _("Quantity Received"),  _("Quantity Invoiced"), _("Unit"),
            _("This Return"), _("Wht. Received"), _("This Return(Kg)"));
    table_header($th);
    $total_grn_value = 0;
    $i = $k = 0;
    
    
    while ($po_grns_row = db_fetch($so_grns))
    {
        alt_table_row_color($k);
        //$result = get_grn_items($po_grns_row["id"]);
        $result = get_so_grn_items($po_grns_row["id"]);
        while ($myrow = db_fetch($result))
        {
            $grn_already_on_invoice = false;
            if ($grn_already_on_invoice == false)
            {
                alt_table_row_color($k);
                
                $n = $myrow["id"];
                label_cell(get_trans_view_str(ST_SORECEIVE, $myrow["so_grn_batch_id"]).
                        hidden('qty_recd'.$n, $myrow["qty_recd"], false).
                        hidden('unit_weight_received'.$n, $myrow["unit_weight_received"], false).
                        hidden('item_code'.$n, $myrow["item_code"], false).
                        hidden('item_description'.$n, $myrow["description"], false).
                        hidden('prev_quantity_inv'.$n, $myrow['quantity_inv'], false).
                        hidden('prev_unit_weight_invoiced'.$n, $myrow['unit_weight_invoiced'], false).
                        hidden('order_price'.$n, $myrow['unit_price'], false).
                        hidden('std_cost_unit'.$n, $myrow['std_cost_unit'], false).
                        hidden('po_detail_item'.$n, $myrow['po_detail_item'], false).
                        hidden('line_comments'.$n, $myrow['line_comments'], false).
                        hidden('location'.$n, $myrow["loc_code"], false));
                label_cell($myrow["item_code"]);
                label_cell($myrow["description"]);
                
                $item_category = get_item($myrow["item_code"]);
                label_cell($item_category['category_description']);
                label_cell($myrow["line_comments"]);
                
                label_cell(sql2date($myrow["delivery_date"]));
                $dec = get_qty_dec($myrow["item_code"]);
                qty_cell($myrow["qty_recd"], false, $dec);
                
                qty_cell($myrow["quantity_inv"], false, $dec);
                
                label_cell($item_category['units']);
                
                if ($myrow["qty_recd"] > 0 && $myrow["qty_recd"] - $myrow["quantity_inv"] > 0)
                {
                    qty_cells(null, 'this_quantity_ret'.$n, number_format2(0, $dec),null, null, $dec);
                } else {
                    label_cell('');
                }
                
                qty_cell($myrow["unit_weight_received"], false, $dec);
                if ($myrow["unit_weight_received"] > 0 && $myrow["unit_weight_received"] - $myrow["unit_weight_invoiced"] > 0)
                {
                    qty_cells(null, 'this_weight_ret'.$n, number_format2(0, $dec),null, null, $dec);
                } else {
                    label_cell('');
                }
            }
        }
    }
    
    end_table();
    div_end();
}
//--------------------------------------------------------------------------------------------------
function check_po_changed()
{
    

    /*Now need to check that the order details are the same as they were when they were read
     into the Items array. If they've changed then someone else must have altered them */
    // Sherifoz 22.06.03 Compare against COMPLETED items only !!
    // Otherwise if you try to fullfill item quantities separately will give error.
    $result = get_so_items($_SESSION['SO']->order_no);
    
    $line_no = 0;
    while ($myrow = db_fetch($result))
    {
        $ln_item = $_SESSION['SO']->line_items[$line_no];
        // only compare against items that are outstanding
        $qty_outstanding = $ln_item->quantity - $ln_item->qty_received;
        if ($qty_outstanding > 0)
        {
            if ($ln_item->qty_inv != $myrow["qty_invoiced"]	||
                    $ln_item->stock_id != $myrow["item_code"] ||
                    $ln_item->quantity != $myrow["quantity_ordered"] ||
                    $ln_item->qty_received != $myrow["quantity_received"])
            {
                return true;
            }
        }
        $line_no++;
    } /*loop through all line items of the order to ensure none have been invoiced */
    
    return false;
    
    
}

//--------------------------------------------------------------------------------------------------
function can_process()
{
    $something_returned = 0;
    $po_grns = get_so_grns($_SESSION['SO']->order_no);
    while ($po_grns_row = db_fetch($po_grns))
    {
        $result = get_so_grn_items($so_grns_row["id"]);
        while ($myrow = db_fetch($result))
        {
            $n = $myrow["id"];
            if ($_POST['this_quantity_ret'.$n] > 0)
            {
                $something_returned = 1;
                //Check if quantity entered is greater than Quantity received
                if ($_POST['this_quantity_ret'.$n] > $myrow["qty_recd"])
                {
                    display_error(_("The entered quantity should not be greater than received quantity."));
                    set_focus('this_quantity_ret'.$n);
                    return false;
                }
                //Check if the quantity entered is greater than the difference between received and invoiced
                if ($_POST['this_quantity_ret'.$n] > $myrow["qty_recd"] - $myrow["quantity_inv"])
                {
                    display_error(_("The entered quantity should not be greater than the difference between received quantity and invoiced quantity."));
                    set_focus('this_quantity_ret'.$n);
                    return false;
                }
            } else if ($_POST['this_quantity_ret'.$n] < 0)
            {
                $something_returned = 0;
            }
        }
    }
    
    if ($something_returned == 0)
    { 	/*Then dont bother proceeding cos nothing to do ! */
        display_error(_("Please enter valid quantities greater than zero."));
        return false;
    }
    
    
    return true;
}

//--------------------------------------------------------------------------------------------------
function process_return()
{
    if (!can_process())
        return;
    
        if (check_po_changed())
        {
            display_error(_("This order has been changed or invoiced since this delivery was started to be actioned. Processing halted. To enter a return against this Service Order, it must be re-selected and re-read again to update the changes made by the other user."));
        
            hyperlink_no_params("$path_to_root/manufacturing/inquiry/so_search.php",
                    _("Select a different Service Order for returning goods against"));
        
            hyperlink_params("$path_to_root/manufacturing/so_return_items.php",
                    _("Re-Read the updated Service Order for returning goods against"),
                    "SONumber=" . $_SESSION['SO']->order_no);
        
                    unset($_SESSION['SO']->line_items);
                    unset($_SESSION['SO']);
                    unset($_POST['ProcessGoodsReturn']);
                    $Ajax->activate('_page_body');
                    display_footer_exit();
        }
        
    
    $insert_id = return_so_grn($_SESSION['SO']->order_no, $_POST['ReturnDate'], $_POST['return_reason'], $_POST['return_comments']);
    
    meta_forward($_SERVER['PHP_SELF'], "SONumber=" . $_SESSION['SO']->order_no . "&insert_id=" . $insert_id);
}

//--------------------------------------------------------------------------------------------------
if (isset($_GET['SONumber']) && $_GET['SONumber'] > 0)
{
    create_new_so(ST_SERVICEORDER, $_GET['SONumber']);
	$_SESSION['SO']->trans_type = ST_SORECEIVE;
	$_SESSION['SO']->reference = $Refs->get_next(ST_SORECEIVE);
	//$_SESSION['SO']->reference = $Refs->get_supp_next(ST_SORECEIVE, $_SESSION['SO']->supplier_id);
	
	copy_from_cart();
}
//--------------------------------------------------------------------------------------------------

if (isset($_POST['ProcessGoodsReturn']))
{
	process_return();
	$Ajax->activate('grn_items');
}
//--------------------------------------------------------------------------------------------------

start_form();

display_so_return_summary($_SESSION['SO'], true);
display_heading(_("Items to be Returned"));
display_so_return_items();
echo '<br>';
start_table(TABLESTYLE2, "width=60%");
textarea_row(_("Comments:"), "return_comments", null, 31, 5);
end_table();

submit_center_first('Update', _("Update"), '', true);
submit_center_last('ProcessGoodsReturn', _("Process Return Items"), _("Clear all GL entry fields"), 'default');

echo "<br>";

start_table(TABLESTYLE, "width=80%", 10);
echo "<tr><td>";
display_so_items_current_returns($_SESSION['SO']->order_no, _("Returned Items"));
echo "</td></tr>";
end_table();


end_form();

//--------------------------------------------------------------------------------------------------
end_page();
?>

