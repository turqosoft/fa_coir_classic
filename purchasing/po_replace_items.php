<?php
/**********************************************************************
 * 12102019::Feature#57: Purchase Return & Rejection Return - NEW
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
page(_($help_context = "Replace Returned PO Items"), false, false, "", $js);

//---------------------------------------------------------------------------------------------------------------
if (isset($_GET['AddedID']))
{
    $order_no = $_GET['AddedID'];
    $trans_type = ST_PURCHASEREPLACE;
    
    display_notification_centered(_("Purchase Returns Replacement has been processed."));
    
    display_note(get_trans_view_str($trans_type, $order_no, _("&View this Replacement")), 0, 1);
    
    display_note(print_document_link($order_no, _("&Print In-pass"), true, $trans_type), 0, 1);
    
    hyperlink_no_params($path_to_root . "/purchasing/inquiry/supplier_inquiry.php", _("Select Another Return for Replacement."));
    
    display_footer_exit();
    
}

// if (isset($_GET['success']))
// {
//     $success = $_GET['success'];
// 	if ($success == "true")
// 	   display_notification_centered(_("Purchase Returns Replacement has been processed."));
// 	else 
// 	   display_notification_centered(_("Purchase Returns Replacement failed."));
// }

//--------------------------------------------------------------------------------------------------

if (isset($_GET['New']) && (!isset($_GET['RtnNumber']) || $_GET['RtnNumber'] == 0))
{
	die (_("This page can only be opened if a purchase GRN return has been selected. Please select a purchase GRN return first."));
}

//--------------------------------------------------------------------------------------------------
function display_po_replacement_items($grn_return_no)
{
    div_start('grn_replace_items');
    start_table(TABLESTYLE, "colspan=7 width='90%'");

    $po_grns_returns = get_grn_return_item_detail($grn_return_no);

    $th = array(
        _("Item"),
        _("Description"),
        _("Category"),
        _("Quantity Returned"),
        _("Quantity Replaced"),
        _("Unit"),
        _("This Replacement"),
        _("Wht. Returned"),
        _("Wht. Replaced"),
        _("This Replacement(Kg)")
    );
    table_header($th);
    $i = $k = 0;

    while ($myrow = db_fetch($po_grns_returns)) {
        alt_table_row_color($k);

        $n = $myrow["id"];
        // label_cell(get_trans_view_str(25, $myrow["grn_batch_id"]).
        // hidden('qty_recd'.$n, $myrow["qty_recd"], false).
        // hidden('unit_weight_received'.$n, $myrow["unit_weight_received"], false).
        // hidden('item_code'.$n, $myrow["item_code"], false).
        // hidden('item_description'.$n, $myrow["description"], false).
        // hidden('prev_quantity_inv'.$n, $myrow['quantity_inv'], false).
        // hidden('prev_unit_weight_invoiced'.$n, $myrow['unit_weight_invoiced'], false).
        // hidden('order_price'.$n, $myrow['unit_price'], false).
        // hidden('std_cost_unit'.$n, $myrow['std_cost_unit'], false).
        // hidden('po_detail_item'.$n, $myrow['po_detail_item'], false).
        // hidden('line_comments'.$n, $myrow['line_comments'], false).
        // hidden('location'.$n, $myrow["loc_code"], false));
        label_cell($myrow["item_code"]);
        label_cell($myrow["description"]);

        $item_category = get_item($myrow["item_code"]);
        label_cell($item_category['category_description']);

        $dec = get_qty_dec($myrow["item_code"]);
        qty_cell($myrow["qty_rejected"], false, $dec);
        qty_cell($myrow["qty_replaced"], false, $dec);
        label_cell($item_category['units']);
        if ($myrow["qty_rejected"] > 0 && $myrow["qty_rejected"] - $myrow["qty_replaced"] > 0) {
            qty_cells(null, 'this_quantity_replaced' . $n, number_format2(0, $dec), null, null, $dec);
        } else {
            label_cell('');
        }

        qty_cell($myrow["unit_weight_rejected"], false, $dec);
        qty_cell($myrow["unit_weight_replaced"], false, $dec);
        if ($myrow["unit_weight_rejected"] > 0 && $myrow["unit_weight_rejected"] - $myrow["unit_weight_replaced"] > 0) {
            qty_cells(null, 'this_weight_replaced' . $n, number_format2(0, $dec), null, null, $dec);
        } else {
            label_cell('');
        }
    }

    end_table();
    div_end();
}


//--------------------------------------------------------------------------------------------------
function can_process($grn_return_no)
{
    //Check if atleast one item has non-zero values entered
    $po_grns_returns = get_grn_return_item_detail($grn_return_no);
    $something_replaced = 0;
    
    while ($myrow = db_fetch($po_grns_returns)) {
        $n = $myrow["id"];
        if ($_POST['this_quantity_replaced'.$n] > 0)
        {
            $something_replaced = 1;
            //Check if the quantity replaced is greater than quantity returned
            if ($_POST['this_quantity_replaced'.$n] > $myrow["qty_rejected"])
            {
                display_error(_("The entered quantity should not be greater than returned quantity."));
                set_focus('this_quantity_replaced'.$n);
                return false;
            }
            //Check if the quantity entered is greater than the difference between returned and replaced
            if ($_POST['this_quantity_replaced'.$n] > $myrow["qty_rejected"] - $myrow["qty_replaced"])
            {
                display_error(_("The entered quantity should not be greater than the difference between returned and replaced quantity."));
                set_focus('this_quantity_replaced'.$n);
                return false;
            }
        }  else if ($_POST['this_quantity_replaced'.$n] < 0)
        {
            $something_replaced = 0;
        }
    }
    
    if ($something_replaced == 0)
    { 	/*Then dont bother proceeding cos nothing to do ! */
        display_error(_("Please enter valid quantities greater than zero."));
        set_focus('this_quantity_replaced0');
        return false;
    }
    return true;
}

//--------------------------------------------------------------------------------------------------
function process_replace($grn_return_no)
{
    global $Refs;
    
    if (!can_process($grn_return_no))
        return;
    
        begin_transaction();
        
        $po_grn_returns_header = get_grn_return_info($grn_return_no);
        $po_grns_returns_details = get_grn_return_item_detail($grn_return_no);
        
    //First insert the  header into 0_grn_qc
        $date = date2sql($_POST['DefaultReceivedDate']);
        $sql = "INSERT INTO " . TB_PREF . "grn_qc (type, purch_order_no, delivery_date, supplier_id, reference, loc_code, 
                delivery_notes, created_by, created_at)
			VALUES (" . ST_PURCHASEREPLACE . "," .
			$po_grn_returns_header['purch_order_no'] . ", " . db_escape($date) . ", " .
			$po_grn_returns_header['supplier_id'] . ", " . db_escape($_POST['ref']) . ", " .
			db_escape($_POST['Location']) . ", " . db_escape($_POST['comments']) . "," . $_SESSION["wa_current_user"]->user . "," .
			"now())";
			
		error_log(sprintf(_("YIS::po_replace_items.php::process_replace()::SQL:: %s "), $sql));
			
		db_query($sql, "A grn qc record could not be inserted.");
		$insert_id = db_insert_id();
        
		while ($myrow = db_fetch($po_grns_returns_details)) {
		    $n = $myrow["id"];
		    if (input_num('this_quantity_replaced'.$n) > 0)
		    {
		        replace_grn($myrow["id"], $myrow['grn_items_id'], $insert_id, input_num('this_quantity_replaced'.$n), input_num('this_weight_replaced'.$n));
		    }
		}
    
		$Refs->save(ST_PURCHASEREPLACE, $insert_id, $_POST['ref']);
		add_audit_trail(ST_PURCHASEREPLACE, $insert_id, Today(), "GRN Returns Replace", ST_AUDIT_NEW);
        commit_transaction();
//         meta_forward($_SERVER['PHP_SELF'], "POGRNReplace=" . $insert_id . "&success=true");
        meta_forward($_SERVER['PHP_SELF'], "AddedID=$insert_id");
}

//--------------------------------------------------------------------------------------------------
// if (isset($_GET['RtnNumber']) && $_GET['RtnNumber'] > 0)
// {
// 	create_new_po(ST_PURCHORDER, $_GET['RtnNumber']);
// 	$_SESSION['PO']->trans_type = ST_PURCHASEREPLACE;
// 	$_SESSION['PO']->reference = $Refs->get_next(ST_PURCHASEREPLACE);
	
// 	copy_from_cart();
// }

//--------------------------------------------------------------------------------------------------

if (isset($_POST['ProcessGoodsReplace']))
{
    error_log("Return ID : " . $_POST['RtnNumber']);
    process_replace($_POST['RtnNumber']);
	$Ajax->activate('grn_replace_items');
}

//--------------------------------------------------------------------------------------------------

start_form();

display_grn_replace_summary($_GET['RtnNumber'], true);
display_heading(_("Items to be Returned"));
display_po_replacement_items($_GET['RtnNumber']);

echo '<br>';
submit_center('ProcessGoodsReplace', _("Process Replace Items"), _("Click to Save the Replacement"));

end_form();

//--------------------------------------------------------------------------------------------------
end_page();
?>

