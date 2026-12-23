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

// --------------------------------------------------------------------------------
function add_to_order(&$order, $new_item, $new_item_qty, $standard_cost, $returnable)
{
    if ($order->find_cart_item($new_item))
        display_error(_("For Part :") . $new_item . " " . "This item is already on this order.  You can change the quantity ordered of the existing line if necessary.");
    else
        $order->add_to_cart(count($order->line_items), $new_item, $new_item_qty, 0, $standard_cost, null, 0, 0, '', 0, $returnable);
}

// --------------------------------------------------------------------------------
function display_order_header(&$order)
{
    global $Refs;

    start_outer_table(TABLESTYLE, "width=70%");

    table_section(1);

    locations_list_row(_("From Location:"), 'FromStockLocation', null);
    supplier_list_row(_("Supplier:"), 'supplier_id', null, true, true, false, true);
    if (isset($_POST['supplier_id']))
    {
        $supplier = get_supplier($_POST['supplier_id']);
        if ($supplier['supp_loc'] != null)
        {
            $supp_location = get_location_name($supplier['supp_loc']);
            $_POST['supp_loc'] = $supplier['supp_loc'];
            hidden('supp_loc', $supplier['supp_loc']);
        } else {
            $supp_location = _("NA");
            hidden('supp_loc', 0);
        }
    } else {
        $supp_location = _("NA");
        hidden('supp_loc', 0);
    }
    label_row(_("To Location:"), $supp_location);
    // locations_list_row(_("To Location:"), 'ToStockLocation', null,false, true);
    table_section(2, "50%");

    ref_row(_("Reference:"), 'ref', '', $Refs->get_supp_next(ST_ISSUEMATERIAL, ''));

    date_row(_("Date:"), 'AdjDate', '', true);

//     table_section(3, "33%");
//     supp_locations_list_row(_("To Location:"), $_POST['supplier_id'], 'ToStockLocation', null, false, true);
    end_outer_table(1); // outer table
}

// ---------------------------------------------------------------------------------
function display_issue_items($title, &$order)
{
    global $path_to_root;

    display_heading($title);
    div_start('items_table');
    start_table(TABLESTYLE, "width=80%");
    $th = array(
        _("Item Code"),
        _("Item Description"),
        _("Category"),
        _("Quantity"),
        _("Unit"),
        _("Returnable/Not"),
        ''
    );
    if (count($order->line_items))
        $th[] = '';
    table_header($th);
    $subtotal = 0;
    $k = 0; // row colour counter

    $id = find_submit('Edit');
    foreach ($order->line_items as $line_no => $stock_item) {

        if ($id != $line_no) {
            alt_table_row_color($k);

            view_stock_status_cell($stock_item->stock_id);
            label_cell($stock_item->item_description);

            $item_result = get_item($stock_item->stock_id);
            $category_description = $item_result['category_description'];
            label_cell($category_description);
            // Addition ends here

            qty_cell($stock_item->quantity, false, get_qty_dec($stock_item->stock_id));

            label_cell($stock_item->units);
            // EDIT
            if ($stock_item->returnable == 1) {
                $value = "Yes";
            } else {
                $value = "No";
            }
            label_cell($value);
            edit_button_cell("Edit$line_no", _("Edit"), _('Edit document line'));
            delete_button_cell("Delete$line_no", _("Delete"), _('Remove line from document'));
            end_row();
        } else {
            issue_material_edit_item_controls($order, $line_no);
        }
    }

    if ($id == - 1)
        issue_material_edit_item_controls($order);

    end_table();
    div_end();
}

// ---------------------------------------------------------------------------------
function issue_material_edit_item_controls(&$order, $line_no = -1)
{
    global $Ajax;
    start_row();

    $id = find_submit('Edit');
    if ($line_no != - 1 && $line_no == $id) {
        $_POST['stock_id'] = $order->line_items[$id]->stock_id;
        $_POST['qty'] = qty_format($order->line_items[$id]->quantity, $order->line_items[$id]->stock_id, $dec);
        $_POST['units'] = $order->line_items[$id]->units;

        //
        $_POST['returnable'] = $order->line_items[$id]->returnable;

        $item_result = get_item($order->line_items[$id]->stock_id);
        $category_description = $item_result['category_description'];
        $_POST['category'] = $category_description;
        // Addition ends here

        hidden('stock_id', $_POST['stock_id']);
        label_cell($_POST['stock_id']);
        label_cell($order->line_items[$id]->item_description);

        $Ajax->activate('items_table');
    } else {
        stock_costable_items_list_cells(null, 'stock_id', null, false, true);
        if (list_updated('stock_id')) {
            $Ajax->activate('units');
            $Ajax->activate('qty');
            $Ajax->activate('category');
            $Ajax->activate('returnable');
        }

        $item_info = get_item_edit_info($_POST['stock_id']);

        $dec = $item_info['decimals'];

        $item_result = get_item($_POST['stock_id']);
        $category_description = $item_result['category_description'];
        $_POST['category'] = $category_description;
        // Addition ends here

        $_POST['qty'] = number_format2(0, $dec);
        $_POST['units'] = $item_info["units"];
    }
    label_cell($_POST['category'], '', 'category');

    small_qty_cells(null, 'qty', $_POST['qty'], null, null, $dec);
    label_cell($_POST['units'], '', 'units');
    return_status_list_cells(null, 'returnable', null, true, true);

    if ($id != - 1) {
        button_cell('UpdateItem', _("Update"), _('Confirm changes'), ICON_UPDATE);
        button_cell('CancelItemChanges', _("Cancel"), _('Cancel changes'), ICON_CANCEL);
        hidden('LineNo', $line_no);
        set_focus('qty');
    } else {
        submit_cells('AddItem', _("Add Item"), "colspan=2", _('Add new item to document'), true);
    }

    end_row();
}

// ---------------------------------------------------------------------------------
function issued_materials_options_controls()
{
    echo "<br>";
    start_table();

    textarea_row(_("Memo"), 'memo_', null, 50, 3);

    end_table(1);
}

// ---------------------------------------------------------------------------------

?>