<?php
/**********************************************************************
 * 24102019::Feature#101::v3 Enhancement - Packing & Stuffing
 ***********************************************************************/
$page_security = 'SA_WORKORDERENTRY';
$path_to_root = "..";

include_once ($path_to_root . "/manufacturing/includes/so_class.inc");
include_once ($path_to_root . "/includes/session.inc");
include_once ($path_to_root . "/manufacturing/includes/ui/so_grn_ui.inc");

include_once ($path_to_root . "/inventory/includes/db/items_db.inc");
include_once ($path_to_root . "/manufacturing/includes/db/sto_db.inc");
include_once ($path_to_root . "/includes/ui.inc");
include_once ($path_to_root . "/manufacturing/includes/ui/stuffing_ui.inc");
include_once ($path_to_root . "/sales/includes/db/sales_order_db.inc");
include_once ($path_to_root . "/includes/ui.inc");
include_once ($path_to_root . "/admin/db/workflow_db.inc");



$js = "";
if ($use_popup_windows)
    $js .= get_js_open_window(900, 500);
if ($use_date_picker)
    $js .= get_js_date_picker();

if (isset($_GET['STONumber'])) {
    $page_title = "Stuffing Items against Stuffing Order#" . $_GET['STONumber'];
}

page(_($help_context = $page_title), false, false, "", $js);
// ---------------------------------------------------------------------------------------------------------------

if (isset($_GET['UpdatedID'])) {
    $st_no = $_GET['UpdatedID'];
    display_notification_centered(_("Stuffing Receipt has been processed"));

    hyperlink_no_params("$path_to_root/manufacturing/inquiry/sto_search.php", _("Select a different stuffing order for stuffing items against"));

    display_footer_exit();
}


// --------------------------------------------------------------------------------------------------

if ((! isset($_GET['STONumber']) || $_GET['STONumber'] == 0) && ! isset($_SESSION['PO'])) {
    die(_("This page can only be opened if a stuffing order has been selected. Please select a stuffing order first."));
}

// --------------------------------------------------------------------------------------------------

function display_stuffing_history()
{
    echo("<br><br>");
    display_heading(_("Stuffing History"));
    div_start('st_items_history');
    start_table(TABLESTYLE, "colspan=7 width=90%");
    $th = array(
        _("Sl#"),
        _("SO.Sl#"),
        _("Item"),
        _("Qty/Pkg."),
        _("Unit"),
        _("Stuffed Qty."),
        _("Pkg. Qty."),
        _("Pkg. Unit"),
        _("Stuffed Pkg.Qty."),
        _("Total Quantity Stuffed"),
        _("Date")
    );
    
    
    table_header($th);
    
    $slno = 0;
    $st_history = get_stuffing_history($_SESSION['PO']->order_no);
    while ($order_item = db_fetch($st_history)) {
        $slno++;
        start_row();
        label_cell($slno);
        label_cell($order_item['so_slno']);
        label_cell($order_item['stk_code'] . "-" . $order_item['description']);
        label_cell($order_item['quantity']);
        label_cell($order_item['units']);
        label_cell($order_item['quantity_stuffed']);
        label_cell($order_item['package_quantity']);
        label_cell($order_item['packages']);
        label_cell($order_item['package_quantity_stuffed']);
        label_cell($order_item['package_quantity_stuffed'] > 0 ? $order_item['package_quantity_stuffed'] * $order_item['quantity_stuffed'] : $order_item['quantity_stuffed']);;
        label_cell($order_item['created_at']);
        end_row();
    }
    
    end_table();
    div_end();
}

// --------------------------------------------------------------------------------------------------
function display_st_items()
{
    div_start('st_items');
    start_table(TABLESTYLE, "colspan=7 width=90%");
    $th = array(
        _("Sl#"),
        _("Order#"),
        _("Ref"),
        _("Order Date"),
        _("Due Date"),
        _("BuyerOrder#"),
        _("SO.Sl#"),
        _("Item"),
        _("Category"),
        _("Comments"),
        _("Stuffing Service"),
        _("Qty/Pkg."),
        _("Unit"),
        _("Outstanding Qty."),
        _("This Stuffing"),
        _("Pkg. Qty."),
        _("Pkg. Unit"),
        _("Outstanding Pkg.Qty."),
        _("This Stuffing"),
        _("Total Quantity"),
        _("Rate"),
        _("Line Total")
    );
    
    
    table_header($th);

    /* show the line items on the order with the quantity being received for modification */

    $total = 0;
    $k = 0; // row colour counter
    $slno = 0;
    if (count($_SESSION['PO']->line_items) > 0) {
        foreach ($_SESSION['PO']->line_items as $ln_itm) {
            $slno ++;
            $order_item = get_sales_order_header($ln_itm->sales_order_no, ST_SALESORDER);
            
            $quantity_stuffed = $_POST[$ln_itm->line_no . 'qty_stuffed'];
            $package_quantity_stuffed = $_POST[$ln_itm->line_no . 'pkg_qty_stuffed'];
            
            alt_table_row_color($k);
            $qty_outstanding = $ln_itm->quantity -  $ln_itm->qty_received ;
            $pkg_qty_outstanding =$ln_itm->pkg_quantity - $ln_itm->pkg_qty_received ;
            
            if ( !isset($_POST['ProcessStuffing']) && $ln_itm->qty_received == 0 )
            {   //If no quantites yet input default the balance to be received
                $ln_itm->quantity = $qty_outstanding;
            }
            if ( !isset($_POST['ProcessStuffing']) && $ln_itm->pkg_qty_received == 0 )
            {   //If no quantites yet input default the balance to be received
                $ln_itm->pkg_quantity = $pkg_qty_outstanding;
            }
            
            $total_qty = round($ln_itm->quantity * $ln_itm->pkg_quantity , user_price_dec());
            $line_total = round($ln_itm->quantity * $ln_itm->pkg_quantity * $ln_itm->price, user_price_dec());
            
            $total += $line_total;
            
            hidden($ln_itm->line_no . 'line', $ln_itm->line_no);
            
            label_cell($slno);
            label_cell($ln_itm->sales_order_no);
            
            label_cell($order_item['reference']);
            
            label_cell(sql2date($order_item['ord_date']));
            label_cell(sql2date($order_item['delivery_date']));
            
            label_cell($ln_itm->buyer_order_no);
            label_cell($ln_itm->so_slno);
            
            label_cell($ln_itm->stock_id . "-" . $ln_itm->item_description);
            
            $item_result_category = get_item($ln_itm->stock_id);
            label_cell($item_result_category['category_description']);

            label_cell($ln_itm->comments);
            label_cell($ln_itm->service_stock_id . "-" . $ln_itm->service_item_description);
            
            $dec = get_qty_dec($ln_itm->stock_id);
            
            qty_cell($ln_itm->quantity, false, $dec);
            label_cell($ln_itm->units);
            qty_cell($qty_outstanding, false, $dec);
            
            
            //Quantity value should never be changed, only package quantity can be changed.
            hidden($ln_itm->line_no . 'qty_stuffed', $ln_itm->quantity);
            qty_cell($ln_itm->quantity, false, $dec);
            
//             if ($ln_itm->quantity - $quantity_stuffed > 0) {
//                 qty_cells(null, $ln_itm->line_no . 'qty_stuffed', number_format2(0, $dec), "align=right", null, $dec);
//                 hidden($ln_itm->line_no . 'qty_stuffed');
//             } else {
//                 qty_cell(0, false, $dec);
//             }

            qty_cell($ln_itm->pkg_quantity, $dec);
            label_cell($ln_itm->units);
            qty_cell($pkg_qty_outstanding, false, $dec);
            
            
            if ($ln_itm->pkg_quantity - $ln_itm->pkg_qty_received > 0) {
                qty_cells(null, $ln_itm->line_no . 'pkg_qty_stuffed', number_format2(0, $dec), "align=right", null, $dec);
            } else {
                qty_cell(0, false, $dec);
            }
            qty_cell($total_qty, $dec);
            qty_cell($ln_itm->price, $dec);
            amount_cell($line_total);
            
            end_row();
        }
    }

    $colspan = count($th) - 1;

    $display_sub_total = price_format($total /* + input_num('freight_cost') */
    );

    label_row(_("Sub-total"), $display_sub_total, "colspan=$colspan align=right", "align=right");
    $taxes = $_SESSION['PO']->get_taxes(input_num('freight_cost'), true);
    
    $taxes = $_SESSION['PO']->get_taxes_sto();
    $tax_total = display_edit_tax_items($taxes, $colspan, $_SESSION['PO']->tax_included,2);

    $display_total = price_format(($total + input_num('freight_cost') + $tax_total));
    // $display_total = price_format(($total + input_num('freight_cost') + $tax_total - input_num('service_charge') - input_num('passing_charge')));

    start_row();
    label_cells(_("Amount Total"), $display_total, "colspan=$colspan align='right'", "align='right'");
    end_row();
    end_table();

    display_heading(_('Stuffing Notes'));
    start_table(TABLESTYLE2, "width=60%");

//     supplier_list_row(_("Delivered By:"), 'deliveredby', $_SESSION['PO']->supplier_id, false, false);
    textarea_row(_("Comments:"), "Comments", null, 31, 5);
    end_table();

    div_end();
}

// --------------------------------------------------------------------------------------------------

function can_process()
{
    global $SysPrefs, $Refs;

    if (! isset($_SESSION['PO'])) {
        display_error(_("There is nothing to process. Session not yet set."));
        return false;
    }

    if (count($_SESSION['PO']->line_items) <= 0) {
        display_error(_("There is nothing to process. Please enter valid quantities greater than zero."));
        return false;
    }

    if (! is_date($_POST['DefaultReceivedDate'])) {
        display_error(_("The entered date is invalid."));
        set_focus('DefaultReceivedDate');
        return false;
    }

    if (! is_date_in_fiscalyear($_POST['DefaultReceivedDate'])) {
        display_error(_("The entered date is not in fiscal year"));
        set_focus('DefaultReceivedDate');
        return false;
    }

//     if (! $Refs->is_valid($_POST['ref'])) {
//         display_error(_("You must enter a reference."));
//         set_focus('ref');
//         return false;
//     }

//     if (! is_new_reference($_POST['ref'], ST_SALESORDER_STUFFING)) {
//         display_error(_("The entered reference is already in use."));
//         set_focus('ref');
//         return false;
//     }

    //Atleast one orderline should have a stuffing associated with it
    $something_stuffed = 0;
    foreach ($_SESSION['PO']->line_items as $order_line) {
        $qty_stuffed = $_POST[$order_line->line_no . 'pkg_qty_stuffed'];
        if ($qty_stuffed > 0) {
            $something_stuffed = 1;
            break;
        }
    }

    // Check whether trying to stuff more items than are recorded on the actual stuffing order
    $stuffing_qty_too_large = 0;
    foreach ($_SESSION['PO']->line_items as $order_line) {
        $order_qty = $order_line->pkg_quantity > 0 ? $order_line->pkg_quantity * $order_line->quantity : $order_line->quantity;
        $current_stuffing_qty = $order_line->receive_pkg_qty > 0 ? $order_line->receive_pkg_qty * $order_line->receive_qty : $order_line->receive_qty;
        $stuffed_qty = $order_line->pkg_qty_received > 0 ? $order_line->pkg_qty_received * $order_line->qty_received : $order_line->qty_received;
        
        if ($current_stuffing_qty + $stuffed_qty > $order_qty) {
            $stuffing_qty_too_large = 1;
            break;
        }
    }

    if ($something_stuffed == 0) { /* Then dont bother proceeding cos nothing to do ! */
        display_error(_("There is nothing to process. Please enter valid quantities greater than zero."));
        return false;
    } elseif ($stuffing_qty_too_large == 1) {
        display_error(_("Entered quantities cannot be greater than the quantity entered on the stuffing order"). "<br>" . _("Modify the ordered items on the stuffing order if you wish to increase the quantities."));
        return false;
    }

    return true;
}

// --------------------------------------------------------------------------------------------------
function process_st($close = false)
{
    global $path_to_root, $Ajax;

    if (! can_process())
        return;
    $cart = &$_SESSION['PO'];
    
    $order_no = update_sto_stuffing($cart, $close);
    unset($_SESSION['PO']);
    meta_forward($_SERVER['PHP_SELF'], "UpdatedID=$order_no&Updated=1");
}


// --------------------------------------------------------------------------------------------------

if (isset($_GET['STONumber']) && $_GET['STONumber'] > 0 ) {
    create_new_sto(ST_SALESORDER_STUFFING, $_GET['STONumber']);
    copy_from_cart();
}

// --------------------------------------------------------------------------------------------------
// if (isset($_POST['ProcessStuffing']) ) {

//     foreach ($_SESSION['SO']->line_items as $line) {
//         if (($line->quantity - $line->qty_received) > 0) {
//             $_POST[$line->line_no] = max($_POST[$line->line_no], 0);
//             if (! check_num($line->line_no))
//                 $_POST[$line->line_no] = number_format2(0, get_qty_dec($line->stock_id));

//             if (! isset($_POST['DefaultReceivedDate']) || $_POST['DefaultReceivedDate'] == "")
//                 $_POST['DefaultReceivedDate'] = new_doc_date();

//             $_SESSION['SO']->line_items[$line->line_no]->receive_qty = input_num($line->line_no);

//             if (isset($_POST[$line->line_no . "Desc"]) && strlen($_POST[$line->line_no . "Desc"]) > 0) {
//                 $_SESSION['SO']->line_items[$line->line_no]->item_description = $_POST[$line->line_no . "Desc"];
//             }

//             if (isset($_POST[$line->line_no . "comments"]) && strlen($_POST[$line->line_no . "comments"]) > 0) {
//                 $_SESSION['SO']->line_items[$line->line_no]->comments = $_POST[$line->line_no . "comments"];
//             }

//             // 30072017::Ticket#361:: Capture item weight in Service Order Transactions
//             // if (isset($_POST["weight".$line->line_no]) && strlen($_POST["weight".$line->line_no]) > 0)
//             // {
//             // $_SESSION['SO']->line_items[$line->line_no]->receive_unit_weight= $_POST["weight".$line->line_no];
//             // }
//             // 29122017::Ticket#520: Weight not saved on receiving service order items
//             $_SESSION['SO']->line_items[$line->line_no]->receive_unit_weight = input_num("weight" . $line->line_no);
//         }
//     }
//     $Ajax->activate('grn_items');
// }

// --------------------------------------------------------------------------------------------------

if (isset($_POST['ProcessStuffing'])) {
    foreach ($_SESSION['PO']->line_items as $ln_itm) {
        if ($_POST[$ln_itm->line_no . 'pkg_qty_stuffed'] > 0) {
            $ln_itm->receive_qty = $ln_itm->quantity;
            //$ln_itm->receive_pkg_qty = $_POST[$ln_itm->line_no . 'pkg_qty_stuffed'];
            $ln_itm->receive_pkg_qty = input_num($ln_itm->line_no . 'pkg_qty_stuffed');
        }
        $_SESSION['PO']->Comments = $_POST['Comments'];
    }
    process_st();
}

// --------------------------------------------------------------------------------------------------

start_form();

hidden('selected_so_receipt');

if ($_GET['STONumber'] > 0) {
    display_st_summary($_SESSION['PO'], true);
    display_heading(_("Items for Stuffing"));
    display_st_items();
}
echo '<br>';

if ($_GET['STONumber'] > 0) {
 
    submit_center_first('ProcessStuffing', _("Process Stuffing"), '', 'default');
}

end_form();

display_stuffing_history();

// --------------------------------------------------------------------------------------------------
end_page();
?>

