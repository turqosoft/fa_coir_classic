<?php
/**********************************************************************
    Copyright (C) YIS.
    16092019::Feature#101::v3 Enhancement - Packing & Stuffing
    01122019::Bug #143::Unable to cancel/delete a stuffing order
***********************************************************************/

$page_security = 'SA_MANUFTRANSVIEW';
$path_to_root = "../..";
include_once($path_to_root . "/sales/includes/cart_class.inc");

include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/includes/date_functions.inc");

include_once($path_to_root . "/sales/includes/sales_ui.inc");
include_once($path_to_root . "/sales/includes/sales_db.inc");

include_once($path_to_root . "/sales/includes/db/sales_delivery_db.inc");
include_once($path_to_root . "/manufacturing/includes/db/custom_stuffing_order_db.inc");

include_once($path_to_root . "/manufacturing/includes/so_class.inc");
include_once($path_to_root . "/manufacturing/includes/db/sto_db.inc");

include_once($path_to_root . "/includes/current_user.inc");

$js = "";
if ($use_popup_windows)
	$js .= get_js_open_window(900, 600);

page(_($help_context = "View Stuffing Order"), true, false, "", $js);


if ($_GET['trans_no'] != "")
{
    $stuffing_no = $_GET['trans_no'];
}
display_heading(sprintf(_("Stuffing Order #%d"),$stuffing_no));

function display_stuffing_header($stuffing_no)
{
    $myrow = get_stuffing_order_header($stuffing_no,ST_SALESORDER_STUFFING);
    
    br(1);
    start_table(TABLESTYLE);
    $th = array(_("Stuffing #"), _("Reference"),  _("Supplier"), _("Location"), _("Date of Stuffing"));
    table_header($th);
    
    start_row();
    label_cell($myrow["order_no"]);
    label_cell($myrow["reference"]);
    label_cell($myrow["supp_name"]);
    label_cell($myrow["location_name"]);
    label_cell(sql2date($myrow["tran_date"]));
    end_row();
    
    start_row();
//     label_cell($myrow["remarks"]);
    comments_display_row(ST_SALESORDER_STUFFING, $stuffing_no);
    end_row();
    
    end_table(1);
}

//01122019::Bug #143::Unable to cancel/delete a stuffing order
function display_stuffing_details($stuffing_no)
{
    
    $result = get_stuffing_order_details($stuffing_no,ST_SALESORDER_STUFFING);
    
    if (db_num_rows($result) == 0)
    {
        display_note(_("There are no items for this stuffing."));
    }
    else
    {
        start_table(TABLESTYLE);
        $th = array(_("SO#"), _("SO Ref."), _("SL#"), _("Item Code"), _("Name"), _("Quantity"), _("Units"), _("Qty. Stuffed"),  _("Qty. Invoiced"),
            _("Pkg. Quantity"), _("Pkg. Units"), _("Pkg. Stuffed"), _("Pkg. Invoiced"), _("Service"), _("Rate"), _("Total Quantity"),_("Total"), _("Comments"),  );
        
        table_header($th);
        
        $j = 1;
        $k = 0; //row colour counter
        
        $total = 0;
        
        $service_item_code = get_company_pref('default_stuffing_item');
        $stock_item = get_item($service_item_code);
        $service_item_description = $stock_item["description"];
        
        $stuffing_order = new service_order;
        read_stuffing($stuffing_no, $stuffing_order);
        
        
        while ($myrow = db_fetch($result))
        {
            
            alt_table_row_color($k);
            
            label_cell($myrow["so_id"]);
            $so = get_sales_order_header($myrow["so_id"], ST_SALESORDER);
            label_cell($so["reference"]);
            label_cell($myrow["so_slno"]);
            
            label_cell($myrow["stk_code"]);
            label_cell($myrow["description"]);
            
            qty_cell($myrow["quantity"], false, get_qty_dec($myrow["stk_code"]));
            label_cell($myrow["units"]);
            qty_cell($myrow["quantity_stuffed"], false, get_qty_dec($myrow["stk_code"]));
            qty_cell($myrow["quantity_inv"], false, get_qty_dec($myrow["stk_code"]));

            qty_cell($myrow["package_quantity"], false, get_qty_dec($myrow["stk_code"]));
            label_cell($myrow["packages"]);
            qty_cell($myrow["package_quantity_stuffed"], false, get_qty_dec($myrow["stk_code"]));
            qty_cell($myrow["package_quantity_inv"], false, get_qty_dec($myrow["stk_code"]));
            
            label_cell($service_item_description);
            
            qty_cell($myrow["unit_price"], false, get_qty_dec($myrow["stk_code"]));
            qty_cell($myrow["package_quantity"] > 0 ? $myrow["package_quantity"] * $myrow["quantity"] : $myrow["quantity"], false, get_qty_dec($myrow["stk_code"]));
            $quantity = $myrow["package_quantity"] > 0 ? $myrow["package_quantity"] * $myrow["quantity"] : $myrow["quantity"];
            $line_total = round($quantity * $myrow["unit_price"], user_price_dec());
            qty_cell($line_total, false, get_qty_dec($myrow["stk_code"]));
            
            label_cell($myrow["marks"]);
            end_row();
            
            $j++;
            If ($j == 12)
            {
                $j = 1;
                table_header($th);
            }//end of page full new headings if
            
            $total += $line_total;
        }//end of while
        
        $display_sub_tot = price_format($total);
        
        label_row(_("Sub Total"), $display_sub_tot, "align=right colspan=16", "nowrap align=right",2);
        $taxes = $stuffing_order->get_taxes_sto();
        $tax_total = display_edit_tax_items($taxes, 16, $stuffing_order->tax_included,2);
        if (is_numeric($total) && is_numeric($tax_total))
            $display_total = price_format($total + $tax_total);
        else
            $display_total = 0;

        start_row();
        label_cells(_("Amount Total"), $display_total, "colspan=16 align='right'", "align='right'"); // YIS::Modified::Changed 6 to 7 //YIS::Modified::Changed 7 to 9
        label_cell('', "colspan=2");
        end_row();
        
        end_table();
    }
}
//-------------------------------------------------------------------------------------------------

display_stuffing_header($stuffing_no);

display_heading2(_("Stuffing Item List"));

display_stuffing_details($stuffing_no);
// br(1);
// display_heading(_("Issues"));
// display_stuffing_order_issues($stuffing_no);

//-------------------------------------------------------------------------------------------------

echo "<br>";

end_page(true, false, false, ST_SALESORDER_STUFFING, $stuffing_no);
?>
