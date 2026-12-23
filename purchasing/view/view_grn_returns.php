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
 * 12102019::Feature#57: Purchase Return & Rejection Return - NEW
 */
$page_security = 'SA_SUPPTRANSVIEW';
$path_to_root = "../..";

include($path_to_root . "/includes/session.inc");

$js = "";
if ($use_popup_windows)
	$js .= get_js_open_window(900, 500);

page(_($help_context = "View Purchase Order Delivery Returns"), true, false, "", $js);

include($path_to_root . "/purchasing/includes/purchasing_ui.inc");

function display_grn_return_summary($grn_return_no)
{
    $grn_return_details = get_grn_return_info($grn_return_no);
    
    start_table(TABLESTYLE2, "width=90%");
    
    start_row();
    label_cells(_("Supplier"), $grn_return_details['supp_name'], "class='tableheader2'");
    
    label_cells(_("For Purchase Order"), get_trans_view_str(ST_PURCHORDER, $grn_return_details['purch_order_no']),
            "class='tableheader2'");
        
    $purch_order_ino = get_po_info($grn_return_details['purch_order_no']);
    
    label_cells(_("Ordered On"), sql2date($purch_order_ino['ord_date']), "class='tableheader2'");
    end_row();
        
    start_row();
    label_cells(_("Reference"), $grn_return_details['reference'], "class='tableheader2'");
    label_cells(_("From Location"), get_location_name($grn_return_details['loc_code']), "class='tableheader2'");
    label_cells(_("Returned On"), sql2date($grn_return_details['delivery_date']), "class='tableheader2'");
    end_row();
    
    label_row(_("Comments"), $grn_return_details['delivery_notes'], "class='tableheader2'", "colspan=9");
    end_table(1);
}

if (!isset($_GET['trans_no']))
{
	die ("<BR>" . _("This page must be called with a Purchase Order Delivery Returns number to review."));
}

$grn_return_no = $_GET["trans_no"];

display_heading(_("Purchase Order Delivery Return") . " #" . $_GET['trans_no']);
echo "<BR>";
display_grn_return_summary($grn_return_no);

display_heading2(_("Line Details"));

start_table(TABLESTYLE, "colspan=9 width=90%");
$th = array(_("Item Code"), _("Item Description"), _("Category"), _("Quantity"), _("Unit"), _("Weight(Kg)"), _("Replaced"));

table_header($th);

$total = 0;
$k = 0;  //row colour counter

$grn_return_details = get_grn_return_item_detail($_GET['trans_no']);
while ($grn_return_row = db_fetch($grn_return_details))
{
    alt_table_row_color($k);
    label_cell($grn_return_row['item_code']);
    label_cell($grn_return_row['description']);
    $item_result_category = get_item($grn_return_row['item_code']);
    label_cell($item_result_category['category_description']);
    qty_cell($grn_return_row['qty_rejected'], false, $dec);
    label_cell($item_result_category['units']);
    qty_cell($grn_return_row['unit_weight_rejected'], false, $dec);
    qty_cell($grn_return_row['qty_replaced'], false, $dec);
}

end_table(1);

is_voided_display(ST_PURCHASERETURNS, $_GET['trans_no'], _("This grn returns has been voided."));

end_page(true, false, false, ST_PURCHASERETURNS, $_GET['trans_no']);

?>
