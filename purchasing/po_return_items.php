<?php
/**********************************************************************
    Added::14032017::Return deliverd items to supplier
    15092017::Ticket#411-Purchase Delivery Return - Show weight
    17092017::Ticket#414: Return purchase order items not generating custom reference number
    29092017::Ticket#432: Move Work Flow requests from Trigger to code
    28112018::Ticket#974: Purchase order return throwing SQL error
    12012019::Ticket#998: Unable to process prchase return for quantities greater and 999
***********************************************************************/
$page_security = 'SA_GRNRETURN';
$path_to_root = "..";
include_once($path_to_root . "/purchasing/includes/po_class.inc");

include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/reporting/includes/reporting.inc");

include_once($path_to_root . "/purchasing/includes/purchasing_db.inc");
include_once($path_to_root . "/purchasing/includes/purchasing_ui.inc");

include_once($path_to_root . "/inventory/includes/db/items_db.inc");
include_once($path_to_root . "/admin/db/workflow_db.inc");

$js = "";
if ($use_popup_windows)
	$js .= get_js_open_window(900, 500);
if ($use_date_picker)
	$js .= get_js_date_picker();
page(_($help_context = "Return Delivered Purchase Order Items"), false, false, "", $js);

//---------------------------------------------------------------------------------------------------------------
if (isset($_GET['AddedID']))
{
    $order_no = $_GET['AddedID'];
    $trans_type = ST_PURCHASERETURNS;
    
    display_notification_centered(_("Purchase Returns has been processed."));
    
    display_note(get_trans_view_str($trans_type, $order_no, _("&View this Returns")), 0, 1);

    display_note(print_document_link($order_no, _("&Print Out-pass"), true, $trans_type), 0, 1);

    hyperlink_no_params($path_to_root . "/purchasing/inquiry/po_search_completed.php", _("Select An &Purchase Order for Return"));

    display_footer_exit();
            
}
// if (isset($_GET['success']))
// {
//     $success = $_GET['success'];
// 	if ($success == "true")
// 	   display_notification_centered(_("Purchase Returns has been processed."));
// 	else 
// 	   display_notification_centered(_("Purchase Returns failed."));
// }

//--------------------------------------------------------------------------------------------------

if ((!isset($_GET['PONumber']) || $_GET['PONumber'] == 0) && !isset($_SESSION['PO']))
{
	die (_("This page can only be opened if a purchase order has been selected. Please select a purchase order first."));
}

//--------------------------------------------------------------------------------------------------
function display_po_return_items()
{
    div_start('grn_items');
    start_table(TABLESTYLE, "colspan=7 width='90%'");
//     $th = array(_("Item Code"), _("Description"), _("Category"), _("Comments"), _("Ordered"), _("Units"), _("Received"),
//             _("Outstanding"), _("This Delivery"), _("Price"), _("Total"));
//     table_header($th);

    //Get the GRNs associated with the PO
    $po_grns = get_po_grns($_SESSION['PO']->order_no);
    
    $th = array(_("Delivery"), _("Item"), _("Description"), _("Category"), _("Comments"),
            _("Received On"), _("Quantity Received"),  _("Quantity Invoiced"), _("Unit"),
            _("This Return"), _("Wht. Received"), _("This Return(Kg)"),_("Price"), _("Line Total"), _("Qty Landed\n/Returned"), _("Kg Landed\n/Returned"));
    table_header($th);
    $total_grn_value = 0;
    $i = $k = 0;
    
    
    while ($po_grns_row = db_fetch($po_grns))
    {
        alt_table_row_color($k);
        $result = get_grn_items($po_grns_row["id"]);
        while ($myrow = db_fetch($result))
        {
            $grn_already_on_invoice = false;
            if ($grn_already_on_invoice == false)
            {
                alt_table_row_color($k);
                
                $n = $myrow["id"];
                label_cell(get_trans_view_str(25, $myrow["grn_batch_id"]).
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
                
//                 qty_cells(null, 'this_quantity_ret'.$n, number_format2($myrow["qty_recd"] - $myrow["quantity_inv"], $dec),
//                         null, null, $dec);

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
                
                $unit_price = $myrow["unit_price"] == '' ? 0 : $myrow["unit_price"];
                amount_cell($unit_price);
                //amount_cell(price_decimal_format($unit_price), user_price_dec());
                amount_cell(round2($myrow["unit_price"] * ($myrow["qty_recd"] - $myrow["quantity_inv"]), user_price_dec()));
                
                label_cell($myrow["qty_landed"] . "/" . $myrow["qty_rejected"]);
                //qty_cell($myrow["qty_landed"] . "/" . $myrow["qty_rejected"], false, $dec);
                label_cell($myrow["unit_weight_landed"]. "/" . $myrow["unit_weight_rejected"]);
                //qty_cell($myrow["unit_weight_landed"]. "/" . $myrow["unit_weight_rejected"], false, $dec);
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
    $result = get_po_items($_SESSION['PO']->order_no);
    
    $line_no = 0;
    while ($myrow = db_fetch($result))
    {
        $ln_item = $_SESSION['PO']->line_items[$line_no];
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
    $po_grns = get_po_grns($_SESSION['PO']->order_no);
    while ($po_grns_row = db_fetch($po_grns))
    {
        $result = get_grn_items($po_grns_row["id"]);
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
//16092017::Ticket#411: Purchase delivery return - add weight
function process_return()
{
    global $Refs;
    
    if (!can_process())
        return;
    
        if (check_po_changed())
        {
            display_error(_("This order has been changed or invoiced since this delivery was started to be actioned. Processing halted. To enter a return against this purchase order, it must be re-selected and re-read again to update the changes made by the other user."));
        
            hyperlink_no_params("$path_to_root/purchasing/inquiry/po_search.php",
                    _("Select a different purchase order for returning goods against"));
        
            hyperlink_params("$path_to_root/purchasing/po_return_items.php",
                    _("Re-Read the updated purchase order for returning goods against"),
                    "PONumber=" . $_SESSION['PO']->order_no);
        
                    unset($_SESSION['PO']->line_items);
                    unset($_SESSION['PO']);
                    unset($_POST['ProcessGoodsReturn']);
                    $Ajax->activate('_page_body');
                    display_footer_exit();
        }
        begin_transaction();
    //First insert the  header into 0_grn_qc
        $date = date2sql($_POST['DefaultReceivedDate']);
        $sql = "INSERT INTO " . TB_PREF . "grn_qc (type, purch_order_no, delivery_date, supplier_id, reference, loc_code, 
                delivery_notes, created_by, created_at)
			VALUES (" . ST_PURCHASERETURNS . "," .
			$_SESSION['PO']->order_no . ", " . db_escape($date) . ", " .
			db_escape($_SESSION['PO']->supplier_id) . ", " . db_escape($_POST['ref']) . ", " .
			db_escape($_POST['Location']) . ", " . db_escape($_POST['comments']) . "," . $_SESSION["wa_current_user"]->user . "," .
			"now())";
			
		error_log(sprintf(_("YIS::po_return_items.php::process_return()::SQL:: %s "), $sql));
			
		db_query($sql, "A grn qc record could not be inserted.");
		$insert_id = db_insert_id();
			error_log("QC ID:: " . $insert_id);
        
    //12012019::Ticket#998: Unable to process prchase return for quantities greater and 999
    $po_grns = get_po_grns($_SESSION['PO']->order_no);
    while ($po_grns_row = db_fetch($po_grns))
    {
        $result = get_grn_items($po_grns_row["id"]);
        while ($myrow = db_fetch($result))
        {
            $n = $myrow["id"];
            if (input_num('this_quantity_ret'.$n) > 0)
            {
                return_grn($n, $insert_id, input_num('this_quantity_ret'.$n), input_num('this_weight_ret'.$n));
            }
        }
    }
    
    $Refs->save(ST_PURCHASERETURNS, $insert_id, $_POST['ref']);
    add_audit_trail(ST_PURCHASERETURNS, $insert_id, Today(), "GRN Returns", ST_AUDIT_NEW);
    
    commit_transaction();
//     meta_forward($_SERVER['PHP_SELF'], "POGRNReturn=" . $insert_id . "&success=true");
    unset($_SESSION['PO']);
    meta_forward($_SERVER['PHP_SELF'], "AddedID=$insert_id");
}

//--------------------------------------------------------------------------------------------------
//12102019::Feature#57: Purchase Return & Rejection Return
if (isset($_GET['PONumber']) && $_GET['PONumber'] > 0)
{
	create_new_po(ST_PURCHORDER, $_GET['PONumber']);
	//$_SESSION['PO']->trans_type = ST_SUPPRECEIVE;
	$_SESSION['PO']->trans_type = ST_PURCHASERETURNS;
	//$_SESSION['PO']->reference = $Refs->get_next(ST_SUPPRECEIVE);
	//$_SESSION['PO']->reference = $Refs->get_supp_next(ST_SUPPRECEIVE, $_SESSION['PO']->supplier_id);
	$_SESSION['PO']->reference = $Refs->get_next(ST_PURCHASERETURNS);
	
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

display_grn_summary($_SESSION['PO'], true);
display_heading(_("Items to be Returned"));
display_po_return_items();

echo '<br>';
submit_center_first('Update', _("Update"), '', true);
submit_center_last('ProcessGoodsReturn', _("Process Return Items"), _("Clear all GL entry fields"), 'default');

end_form();

//--------------------------------------------------------------------------------------------------
end_page();
?>

