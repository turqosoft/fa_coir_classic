<?php
/**********************************************************************
 22042020::Feature #244 - Phase 3 - Service Order Enhancements receipt enhancements - (NEW)
 ***********************************************************************/

$page_security = 'SA_WORKORDERENTRY';
$path_to_root = "..";

include_once($path_to_root . "/manufacturing/includes/so_class.inc");
include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/manufacturing/includes/servicing_ui.inc");
include_once($path_to_root . "/manufacturing/includes/ui/so_grn_ui.inc");

include_once($path_to_root . "/inventory/includes/db/items_db.inc");

$page_title = "Approval of Received Items against Service Order#" . $_GET['SONumber'] . " For Receipt#" . $_GET['ApproveReceiptNumber'];
page(_($help_context = $page_title), false, false, "", $js);
//---------------------------------------------------------------------------------------------------------------
if (isset($_GET['ApprovedID']))
{
    $grn = $_GET['ApprovedID'];

    display_notification_centered(_("Service Order Receipt" . $grn . "has been approved."));

    hyperlink_no_params("$path_to_root/manufacturing/inquiry/so_receipts.php", _("Select a different service receipt for approval."));

    display_footer_exit();
}
//--------------------------------------------------------------------------------------------------
// if ((!isset($_GET['ApproveReceiptNumber']) || $_GET['ApproveReceiptNumber'] == 0) && !isset($_SESSION['SONumber']))
// {
// 	die (_("This page can only be opened if a service order receipt has been selected. Please select a service order receipt first."));
// }
//--------------------------------------------------------------------------------------------------
function process_receive_approve()
{
    $result = approve_so_grn($_POST['selected_so_receipt']);
    if ($result)
        meta_forward($_SERVER['PHP_SELF'], "ApprovedID=" . $_POST['selected_so_receipt']);
    else
        display_error($msg);
}
//--------------------------------------------------------------------------------------------------
if (isset($_GET['ApproveReceiptNumber']) && $_GET['ApproveReceiptNumber'] > 0)
{
    $_POST['selected_so_receipt'] = $_GET['ApproveReceiptNumber'];
}
if (isset($_POST['ProcessApprove']))
{
    process_receive_approve();
}
//--------------------------------------------------------------------------------------------------
start_form();

hidden('selected_so_receipt');

$service_order = new service_order;
read_so_grn($_GET["ApproveReceiptNumber"], $service_order);

display_heading(_("Service Order Receipt") . " #" . $_GET['ApproveReceiptNumber']);
echo "<BR>";
display_so_grn_summary($service_order);

display_heading2(_("Line Details"));

start_table(TABLESTYLE, "colspan=9 width=90%");
$th = array(_("Item Code"), _("Item Description"), _("Category"), _("Receipt Date"), _("Quantity"),//YIS::Modified::07122013::Added Category
    _("Unit"), _("Weight(Kg)"), _("Service"), _("Size"), _("Rate"), _("Line Total"), _("Comments"));//YIS::Added::15042014
    
    table_header($th);
    
    $total = 0;
    $k = 0;  //row colour counter
    
    foreach ($service_order->line_items as $stock_item)
    {
        
        //$line_total = $stock_item->qty_received * $stock_item->price;
        
        alt_table_row_color($k);
        
        $item_info = get_item($stock_item->stock_id);
        $item_info_size = $item_info['m_size'] * $stock_item->qty_received;
        $line_total = $item_info_size * $stock_item->price;
        
        label_cell($stock_item->stock_id);
        label_cell($stock_item->item_description);
        
        $item_result_category = get_item($stock_item->stock_id);//YIS::Add::07122013
        label_cell($item_result_category['category_description']);//YIS::Add::07122013
        
        label_cell($stock_item->req_del_date, "nowrap align=right");
        $dec = get_qty_dec($stock_item->stock_id);
        qty_cell($stock_item->qty_received, false, $dec);
        label_cell($stock_item->units);
        
        qty_cell($stock_item->unit_weight_received, false, $dec);
        
        label_cell("(" . $stock_item->service_stock_id . ")" . $stock_item->service_item_description);
        
        label_cell($item_info_size . " " . $item_info['m_units']);
        
        amount_decimal_cell($stock_item->price);
        
        amount_cell($line_total);
        label_cell($stock_item->comments);
        end_row();
        
        $total += $line_total;
    }
    
    $display_sub_tot = number_format2($total,user_price_dec());
    label_row(_("Sub Total"), $display_sub_tot,
        "align=right colspan=10", "nowrap align=right", 1);//YIS::Modified::07122013//YIS::Modified::15042014
    
    $taxes = $service_order->get_taxes(null, true);
    $tax_total = display_edit_tax_items($taxes, 10, $service_order->tax_included, 1);

    $display_total = price_format(($total + $tax_total));
    
    start_row();
    label_cells(_("Amount Total"), $display_total, "colspan=10 align='right'","align='right'");//YIS::Modified::15042014
    label_cell('');
    end_row();
    
    
    end_table(1);
    
    //YIS::Added::11052014::Add start here
    start_table(TABLESTYLE, "colspan=1 width=50%");
    start_row();
    label_cells(_("Delivered By"), get_supplier_name($service_order->delivered_by), "align='left'","align='left'");
    end_row();
    start_row();
    label_cells(_("Comments"), $service_order->delivery_notes, "align='left'","align='left'");
    end_row();
    
    //YIS::Added::01052015::Display Misc charges
    
    //Get Misc charges
    $comments = db_fetch(get_comments(ST_SORECEIVE, $_GET["trans_no"]));
    start_row();
    label_cells(_("Misc"), $comments['misc_'], "align='left'","align='left'");
    end_row();
    
    
    
    end_table(1);
     
echo '<br>';

submit_center_first('ProcessApprove', _("Approve Received Items"), '', 'default');

end_form();

//--------------------------------------------------------------------------------------------------
end_page();
?>

