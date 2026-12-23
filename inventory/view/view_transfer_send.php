<?php
/*
 * 02092019::Feature#100::Inventory Transfer - NEW
 */
$page_security = 'SA_ITEMSTRANSVIEW';
$path_to_root = "../..";

include($path_to_root . "/includes/session.inc");

page(_($help_context = "View Issued Material"), true);

include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/ui.inc");
include_once($path_to_root . "/gl/includes/gl_db.inc");

if (isset($_GET["trans_no"]))
{
    $trans_no = $_GET["trans_no"];
}
error_log("Getting transfer details of : " . $trans_no);

$transfer_items = get_inv_loc_transfer($trans_no);

// $from_trans = $transfer_items[0];
// $to_trans = $transfer_items[1];
$from_trans = $transfer_items[1];
display_heading($systypes_array[ST_LOCSEND] . " #$trans_no");

echo "<br>";
start_table(TABLESTYLE2, "width=90%");

start_row();
$from= get_location_name($from_trans['from_loc']);
$to= get_location_name($from_trans['to_loc']);
label_cells(_("From Location"), $from, "class='tableheader2'");
label_cells(_("To Location"),$to, "class='tableheader2'");
end_row();
start_row();
label_cells(_("Reference"), $from_trans['reference'], "class='tableheader2'");
$adjustment_type = get_movement_type($from_trans['adj_type']) ;
label_cells(_("Movement Reason"), $adjustment_type['name'], "class='tableheader2'");
label_cells(_("Date"), sql2date($from_trans['tran_date']), "class='tableheader2'");
end_row();

comments_display_row(ST_LOCSEND, $trans_no);

end_table(2);

start_table(TABLESTYLE, "width=90%");

$th = array(_("Item"), _("Description"), _("Quantity"), _("Units"));
table_header($th);
$transfer_items = get_inv_loc_transfer_moves(ST_LOCSEND, $trans_no);
$k = 0;
while ($item = db_fetch($transfer_items))
{
    if ($item['from_loc'] == $from_trans['from_loc'] &&  $item['to_loc']  == $from_trans['to_loc'])
    {
        alt_table_row_color($k);
        
        label_cell($item['stock_id']);
        label_cell($item['description']);
        //qty_cell($item['trans_qty'], false, get_qty_dec($item['stock_id']));
        qty_cell($item['send_qty'], false, get_qty_dec($item['stock_id']));
        label_cell($item['units']);
        end_row();;
    }
}

end_table(1);

is_voided_display(ST_LOCSEND, $trans_no, _("This transfer has been voided."));

end_page(true, false, false, ST_LOCSEND, $trans_no);
?>