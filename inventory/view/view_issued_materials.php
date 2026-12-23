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
$page_security = 'SA_ITEMSTRANSVIEW';
$path_to_root = "../..";

include($path_to_root . "/includes/session.inc");

page(_($help_context = "View Issued Material"), true);

include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/ui.inc");
include_once($path_to_root . "/gl/includes/gl_db.inc");
include_once($path_to_root . "/inventory/includes/db/issuing_materials_db.inc");

if (isset($_GET["trans_no"]))
{
	$trans_no = $_GET["trans_no"];
}
$transfer_items = get_issuing_material($trans_no);
// $from_trans = $transfer_items[0];
// $to_trans = $transfer_items[1];
$from_trans = $transfer_items[1];

display_heading($systypes_array[ST_ISSUEMATERIAL] . " #$trans_no");

echo "<br>";
start_table(TABLESTYLE2, "width=90%");

start_row();
label_cells(_("Item"), $from_trans['stock_id'] . " - " . $from_trans['description'], "class='tableheader2'");
$from= get_location_name($from_trans['loc_from']);
$to= get_location_name($from_trans['loc_to']);
label_cells(_("From Location"), $from, "class='tableheader2'");
label_cells(_("To Location"), $to, "class='tableheader2'");
end_row();
start_row();
label_cells(_("Reference"), $from_trans['reference'], "class='tableheader2'");
$supplier = get_supplier_name($from_trans['supplier_id']) ;
label_cells(_("Supplier"), $supplier, "class='tableheader2'");
label_cells(_("Date"), sql2date($from_trans['tran_date']), "class='tableheader2'");
end_row();

comments_display_row(ST_ISSUEMATERIAL, $trans_no);

end_table(2);

start_table(TABLESTYLE, "width=90%");

$th = array(_("Item"), _("Description"), _("Quantity"), _("Units"), _("Returnable/Not"));
table_header($th);
$issued_items = get_issued_materials(ST_ISSUEMATERIAL, $trans_no);
$k = 0;
while ($item = db_fetch($issued_items))
{
    
    if ($item['loc_from'] == $from_trans['loc_from'] &&  $item['loc_to']  == $from_trans['loc_to'])
	{
        alt_table_row_color($k);

        label_cell($item['stock_id']);
        label_cell($item['description']);
        qty_cell($item['qty'], false, get_qty_dec($item['stock_id']));
        label_cell($item['units']);
        if($item['returnable'] ==1)
            $value = 'Yes';
        else
            $value ='No';
        label_cell($value);
        end_row();;
	}
}

end_table(1);

is_voided_display(ST_ISSUEMATERIAL, $trans_no, _("This transfer has been voided."));

end_page(true, false, false, ST_ISSUEMATERIAL, $trans_no);
?>