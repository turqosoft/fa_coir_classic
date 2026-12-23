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
    $transfer = get_receive_location_transfer(ST_LOCSEND, $trans_no);
    
    $myrow = db_fetch($transfer);
    $to = get_location_name($myrow['to_loc']);
    $from = get_location_name($myrow['from_loc']);
    
    $adjustment_type = get_movement_type($myrow['adj_type']) ;
    global $Refs;

    start_outer_table(TABLESTYLE, "width=70%");

    table_section(1);
    start_row();
    label_cells(_("Transfered From Location:"), $from, "class='tableheader2'");
    hidden('loc_from', $myrow['from_loc']);//On receive of item location_to will become location_from
    end_row();

    start_row();
    label_cells(_("Receiving Into Location:"), $to, "class='tableheader2'");
    hidden('loc_to', $myrow['to_loc']);
    end_row();
    
    start_row();
    label_cells(_("Transfered Date:"), sql2date($myrow['tran_date']), "class='tableheader2'");
    start_row();
    label_cells(_("Transfered Type:"), $adjustment_type['name'], "class='tableheader2'");
    end_row();

    table_section(2, "53%");
    ref_row(_("Reference:"), 'ref', '', $Refs->get_next(ST_LOCTRANSFER));
    start_row();
    date_row(_("Receive Date:"), 'AdjDate', '', true);
    start_row();
//     locations_list_row(_("Return To Location:"), 'ToStockLocation', null);
    end_outer_table(1); // outer table
}

// ---------------------------------------------------------------------------------
function display_receive_loc_transfer_items($title, $trans_no)
{
    global $path_to_root;

    display_heading($title);
    div_start('items_table');
    start_table(TABLESTYLE, "width=80%");
    $th = array(
        _("Item Code"),
        _("Item Description"),
        _("Category"),
        _("Send Qty."),
        _("Received Qty."),
        _("Receive Qty."),
        _("Unit")
    );
    table_header($th);
    $transfer_items = get_receive_location_transfer_details(ST_LOCSEND, $trans_no);

    $k = 0;
    while ($item = db_fetch($transfer_items)) {
        $delivery_qty = 0;
        alt_table_row_color($k);
//         label_cell($item['stock_id']);
        view_stock_status_cell($item["stock_id"], $item["stock_id"]);
        $item_result = get_item($item['stock_id']);
        label_cell($item_result['description']);

        $category_description = $item_result['category_description'];
        label_cell($category_description);
        // Addition ends here
        
        $dec = get_qty_dec($item['stock_id']);
        qty_cell($item['send_qty'], $dec);
        
        $_POST[$item["id"] . 'receive_qty'] = $delivery_qty;
        $return_items = get_received_loc($item['id']);
        
        while ($items = db_fetch($return_items)) {
            amount_cell($items['received_qty']);
            if ($items['transfer_id'] == null || $items['received_qty'] != $items['send_qty']) {
                
                qty_cells(null, $item["id"] . 'receive_qty',number_format2(0, $dec), "align=right", null, $dec);
            } else if ($items['send_qty'] == $items['received_qty']) {
                label_cell(price_format($items['received_qty']));
            }
        
            label_cell($item['units']);
            end_row();
        }
    }

    end_table();
    div_end();
}

function receive_loc_transfer_controls()
{
    echo "<br>";
    start_table();

    textarea_row(_("Memo"), 'memo_', null, 50, 3);

    end_table(1);
}

// ---------------------------------------------------------------------------------

?>