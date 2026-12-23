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
 **********************************************************************/
/*
 * 12082019::Feature#2::Material Tracking - NEW
 */
include_once ($path_to_root . "/includes/ui.inc");
include_once ($path_to_root . "/includes/ui/items_cart.inc");

function display_order_header($trans_no)
{
    $issued_items = get_issued_materials(ST_ISSUEMATERIAL, $trans_no);
    $myrow = db_fetch($issued_items);
    $from = get_location_name($myrow['loc_from']);
    $supplier = get_supplier_name($myrow['supplier_id']);
    global $Refs;

    start_outer_table(TABLESTYLE, "width=70%");

    table_section(1);

    label_cells(_("Issued From Location:"), $from, "class='tableheader2'");
    start_row();
    label_cells(_("Supplier:"), $supplier, "class='tableheader2'");
    hidden('loc_from', $myrow['loc_to']);//On return of item location_to will become location_from
    end_row();
    start_row();
    label_cells(_("Issued Date:"), sql2date($myrow['tran_date']), "class='tableheader2'");
    end_row();

    table_section(2, "53%");
    ref_row(_("Reference:"), 'ref', '', $Refs->get_supp_next(ST_ISSUEMATERIAL_RETURN, ''));
    start_row();
    date_row(_("Return Date:"), 'AdjDate', '', true);
    start_row();
    locations_list_row(_("Return To Location:"), 'ToStockLocation', null);
    end_outer_table(1); // outer table
}

// ---------------------------------------------------------------------------------
function display_return_items($title, $trans_no)
{
    global $path_to_root;

    display_heading($title);
    div_start('items_table');
    start_table(TABLESTYLE, "width=80%");
    $th = array(
        _("Item Code"),
        _("Item Description"),
        _("Category"),
        _("Issued Qty."),
        _("Returned Qty."),
        _("Return Qty."),
        _("Unit")
    );
    // error_log("inside ---1111---GET['AddedID']------".$added_id);
    table_header($th);
    $issued_items = get_return_issued_materials(ST_ISSUEMATERIAL, $trans_no);

    $k = 0;
    while ($item = db_fetch($issued_items)) {
        // error_log("inside ---while---------".$trans_no);
        $delivery_qty = 0;
        alt_table_row_color($k);
        label_cell($item['stock_id']);
        $item_result = get_item($item['stock_id']);
        label_cell($item_result['description']);

        $category_description = $item_result['category_description'];
        label_cell($category_description);
        // Addition ends here
        amount_cell($item['qty']);
        $dec = get_qty_dec($item['stock_id']);
        $_POST['return_qty' . $item["issue_id"]] = $delivery_qty;
        // $return_items = get_return_materials(ST_ISSUEMATERIAL_RETURN, $item['trans_no'], $item['issue_id']);
        $return_items = get_return_materials(ST_ISSUEMATERIAL_RETURN, $item['issue_id']);
        // amount_cell($items['returned_qty']);
        while ($items = db_fetch($return_items)) {
            amount_cell($items['returned_qty']);
            if ($items['issued_qty'] == null || $items['returned_qty'] != $items['issued_qty']) {
                qty_cells(null, $item["issue_id"] . 'return_qty', number_format2(0, $dec), "align=right", null, $dec);
            } else if ($items['issued_qty'] == $items['returned_qty']) {
                label_cell(price_format($items['returned_qty']));
            }
            label_cell($item['units']);
            end_row();
        }
    }

    end_table();
    div_end();
}

function return_materials_options_controls()
{
    echo "<br>";
    start_table();

    textarea_row(_("Memo"), 'memo_', null, 50, 3);

    end_table(1);
}

// ---------------------------------------------------------------------------------

?>