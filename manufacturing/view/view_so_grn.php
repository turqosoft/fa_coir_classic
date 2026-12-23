<?php
/**********************************************************************
 YIS::Added::26022017
 30072017::Ticket#361:: Capture item weight in Service Order Transactions
 05102017::Ticket#433: Show service tax details in Service Order
 ***********************************************************************/
$page_security = 'SA_WORKORDERENTRY';
$path_to_root = "../..";

include_once($path_to_root . "/includes/session.inc");

include($path_to_root . "/manufacturing/includes/servicing_ui.inc");
//include($path_to_root . "/manufacturing/includes/db/so_grn_db.inc");

include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/ui.inc");
include_once($path_to_root . "/inventory/includes/db/items_db.inc");

include_once($path_to_root . "/manufacturing/includes/ui/so_ui.inc");
include_once($path_to_root . "/manufacturing/includes/db/so_db.inc");

//include_once($path_to_root . "/manufacturing/includes/db/so_grn_db.inc");
include_once($path_to_root . "/manufacturing/includes/ui/so_grn_ui.inc");//display_so_grn_summary

include_once($path_to_root . "/manufacturing/includes/so_class.inc");


$js = "";
if ($use_popup_windows)
	$js .= get_js_open_window(900, 500);

page(_($help_context = "View Service Order Receipt"), true, false, "", $js);


if (!isset($_GET['trans_no']))
{
	die ("<BR>" . _("This page must be called with a Service Order Receipt number to review."));
}

function show_notes($trans_type, $trans_no)
{
    $result = get_supp_trans_notes($trans_no, $trans_type);

    display_heading2(_("GRN Notes"));

    start_table(TABLESTYLE, "width=60%");
    $th = array(_("Sl#"), _("Notes"), _("Added On"), _("By"));

    table_header($th);
    $k = 0;

    while ($myrow = db_fetch($result))
    {

        alt_table_row_color($k);

        label_cell($myrow["id"]);
        label_cell($myrow["notes"]);
        label_cell(sql2date($myrow["notes_date"]));
        $user_info = get_user($myrow["created_user_id"]);
        $user_name = $user_info["real_name"];
        label_cell($user_name);
        end_row();
    }

    end_table(1);
}


//---------
$service_order = new service_order;
read_so_grn($_GET["trans_no"], $service_order);

display_heading(_("Service Order Receipt") . " #" . $_GET['trans_no']);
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

// start_row();
// label_cells(_("Less Service Charge"), price_format($service_order->service_charge), "colspan=7 align='right'","align='right'");
// label_cell('');
// end_row();

// start_row();
// label_cells(_("Less Passing Charge"), price_format($service_order->passing_charge), "colspan=7 align='right'","align='right'");
// label_cell('');
// end_row();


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
label_cells(_("Comments"), $service_order->delivery_notes, "align='left'","align='left'");//YIS::Modified::15042014
end_row();

//YIS::Added::01052015::Display Misc charges

//Get Misc charges
$comments = db_fetch(get_comments(ST_SORECEIVE, $_GET["trans_no"]));
//Iterate through the resultset and get the details for display

start_row();
label_cells(_("Misc"), $comments['misc_'], "align='left'","align='left'");
end_row();



end_table(1);
//YIS::Added::11052014::Add ends here

is_voided_display(ST_SORECEIVE, $_GET['trans_no'], _("This delivery has been voided."));

show_notes(ST_SORECEIVE, $_GET['trans_no']);

end_page(true, false, false, ST_SORECEIVE, $_GET['trans_no']);

?>
