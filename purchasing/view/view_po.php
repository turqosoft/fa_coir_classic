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
 * YIS::Modified::04082016::#60 Additional charges
 * YIS::Modified::17102016::#88 - Ability to add notes to sales & Purchase transactions
 * 01032017::Show line comments
 * 06032017::Show project information
 * 06032017::Remove package qty and unit
 * 30032017::Ticket#230-Show images
 * 13042017::Ticket#252 - Enter round of amount, freight cost in Purchase transactions
 * 19062017::Ticket#304-Show item image for Service invoice
 * 27072017::Ticket#360: Capture item weight in Purchase transactions
 */

$page_security = 'SA_SUPPTRANSVIEW';
$path_to_root = "../..";
include($path_to_root . "/purchasing/includes/po_class.inc");

include($path_to_root . "/includes/session.inc");
include($path_to_root . "/purchasing/includes/purchasing_ui.inc");

//include_once($path_to_root . "/includes/currency_functions.inc");

//Added an include to purchasing_ui.inc

$js = "";
if ($use_popup_windows)
	$js .= get_js_open_window(900, 500);

page(_($help_context = "View Purchase Order"), true, false, "", $js);


if (!isset($_GET['trans_no']))
{
	die ("<br>" . _("This page must be called with a purchase order number to review."));
}

display_heading(_("Purchase Order") . " #" . $_GET['trans_no']);

$purchase_order = new purch_order;

read_po($_GET['trans_no'], $purchase_order);
echo "<br>";
display_po_summary($purchase_order, true);

start_table(TABLESTYLE, "width=90%", 6);
echo "<tr><td valign=top>"; // outer table

display_heading2(_("Line Details"));

start_table(TABLESTYLE, "colspan=9 width=100%");

//YIS::Modified::21112013::Added Category
//YIS::Modified::13042014::Added Package
$th = array(_("Item Code"), _("Image"), _("Item Description"), _("Category"), _("Comments"), _("Quantity"), _("Unit"), _("Weight(Kg)"), _("Price"),
        _("Requested By"), _("Line Total"), _("Quantity Received"), _("Quantity Invoiced"), _("Weight Received"), _("Weight Invoiced"));
table_header($th);
$total = $k = 0;
$overdue_items = false;

foreach ($purchase_order->line_items as $stock_item)
{

	$line_total = $stock_item->quantity * $stock_item->price;

	// if overdue and outstanding quantities, then highlight as so
	if (($stock_item->quantity - $stock_item->qty_received > 0)	&&
		date1_greater_date2(Today(), $stock_item->req_del_date))
	{
    	start_row("class='overduebg'");
    	$overdue_items = true;
	}
	else
	{
		alt_table_row_color($k);
	}

	label_cell($stock_item->stock_id);
	
	$line_comments_new = $stock_item->line_comments;
	
	$image = company_path(). "/images/" . item_img_name($stock_item->stock_id) . ".jpg";
	if (file_exists($image))
	{
	    $stock_img_link = "<img id='item_img' alt = '[".$stock_item->stock_id.".jpg".
	            "]' src='".company_path().'/images/'.item_img_name($stock_item->stock_id).
	            ".jpg?nocache=".rand()."'"." height='100' border='0'>";
	    label_cell($stock_img_link);
	} else {
	    //19062017::Ticket#304-Show item image for Service invoice
	    //Check if a stock id has been mentioned in service invoice line comments, if so set that image.
	    //Get the line comments
	    $line_comments = $stock_item->line_comments;
	    //Get the first part of the line comment separated by :, if available
	    $line_comments_exploded = explode(":", $line_comments);
	    //Check if the first part is numeric
	    if (is_numeric(trim($line_comments_exploded[0]))) {
	        $image = company_path(). "/images/" . item_img_name(trim($line_comments_exploded[0])) . ".jpg";
	        if (file_exists($image)) {
	            $stock_img_link = "<img id='item_img' alt = '[". trim($line_comments_exploded[0]) .".jpg".
	       	            "]' src='".company_path().'/images/'.item_img_name(trim($line_comments_exploded[0])).
	       	            ".jpg?nocache=".rand()."'"." height='100' border='0'>";
	            label_cell($stock_img_link);
	        } else {
	            label_cell("No Image");
	        }
	        $line_comments_new = $line_comments_exploded[1];
	    } else {
	        label_cell("No Image 1");
	    }
	}
	
	label_cell($stock_item->item_description);

	$item_result_category = get_item($stock_item->stock_id);//YIS::Add::19112013
	$category_description = $item_result_category['category_description'];//YIS::Add::20112013
	label_cell($category_description);
	
	label_cell($line_comments_new);

	$dec = get_qty_dec($stock_item->stock_id);
	qty_cell($stock_item->quantity, false, $dec);
	label_cell($stock_item->units);
	
	qty_cell($stock_item->unit_weight, false, $dec);
	
	amount_decimal_cell($stock_item->price);

	//YIS::Add::13042014
// 	qty_cell($stock_item->pkg_quantity, false, $dec);
// 	label_cell($stock_item->packages);


	label_cell($stock_item->req_del_date);
	amount_cell($line_total);
	qty_cell($stock_item->qty_received, false, $dec);
	qty_cell($stock_item->qty_inv, false, $dec);
	
	qty_cell($stock_item->unit_weight_received, false, $dec);
	qty_cell($stock_item->unit_weight_invoiced, false, $dec);
	
	end_row();

	$total += $line_total;
}

//$display_sub_tot = number_format2($total,user_price_dec()); //YIS::Modified::Commented

$display_sub_tot = price_format($total);

label_row(_("Sub Total"), $display_sub_tot,
	"align=right colspan=10", "nowrap align=right",2);//YIS::Modified::Changed 6 to 7//YIS::Modified::Changed 7 to 9

$tmptotal = $total;

$taxes = $purchase_order->get_taxes();
$tax_total = display_edit_tax_items($taxes, 10, $purchase_order->tax_included,2);

$display_freight_cost = price_format($purchase_order->freight_cost);
$display_service_charge = price_format($purchase_order->service_charge);
$display_passing_charge = price_format($purchase_order->passing_charge);

label_row(_("Transportation Charge"), $display_freight_cost,"align=right colspan=10", "nowrap align=right",2);

//YIS::Added::04082016::#60 Additional charges
label_row(_("Less Service Charge"), $display_service_charge,"align=right colspan=10", "nowrap align=right",2);
label_row(_("Less Passing Charge"), $display_passing_charge,"align=right colspan=10", "nowrap align=right",2);


label_row(_("Round Off"), $purchase_order->roundoff,"align=right colspan=10", "nowrap align=right",2);

//$display_total = price_format(($total + $tax_total)); //YIS::Modified::Commented
//YIS::Add::13042014::Format currency in indian style
//YIS::Modified::04082016::#60 Additional charges
if(is_numeric($total) && is_numeric($tax_total))
	$display_total = price_format($total + $tax_total + $purchase_order->freight_cost - $purchase_order->service_charge - $purchase_order->passing_charge 
	        + $purchase_order->roundoff);
else
	$display_total = 0;

start_row();
label_cells(_("Amount Total"), $display_total, "colspan=10 align='right'","align='right'");//YIS::Modified::Changed 6 to 7 //YIS::Modified::Changed 7 to 9
label_cell('', "colspan=2");
end_row();

end_table();

if ($overdue_items)
	display_note(_("Marked items are overdue."), 0, 0, "class='overduefg'");

	function show_notes($trans_type, $trans_no)
	{
	    $result = get_supp_trans_notes($trans_no, $trans_type);
	
	    display_heading2(_("PO Notes"));
	    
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
	

//----------------------------------------------------------------------------------------------------

$k = 0;

$grns_result = get_po_grns($_GET['trans_no']);

if (db_num_rows($grns_result) > 0)
{

    echo "</td><td valign=top>"; // outer table

    display_heading2(_("Deliveries"));
    start_table(TABLESTYLE);
    $th = array(_("#"), _("Reference"), _("Delivered On"));
    table_header($th);
    while ($myrow = db_fetch($grns_result))
    {
		alt_table_row_color($k);

    	label_cell(get_trans_view_str(ST_SUPPRECEIVE,$myrow["id"]));
    	label_cell($myrow["reference"]);
    	label_cell(sql2date($myrow["delivery_date"]));
    	end_row();
    }
    end_table();;
}

$invoice_result = get_po_invoices_credits($_GET['trans_no']);

$k = 0;

if (db_num_rows($invoice_result) > 0)
{

    echo "</td><td valign=top>"; // outer table

    display_heading2(_("Invoices/Credits"));
    start_table(TABLESTYLE);
    $th = array(_("#"), _("Date"), _("Total"));
    table_header($th);
    while ($myrow = db_fetch($invoice_result))
    {
    	alt_table_row_color($k);

    	label_cell(get_trans_view_str($myrow["type"],$myrow["trans_no"]));
    	label_cell(sql2date($myrow["tran_date"]));
    	amount_cell($myrow["Total"]);
    	end_row();
    }
    end_table();
}

echo "</td></tr>";

end_table(1); // outer table

show_notes(ST_PURCHORDER, $_GET['trans_no']);

//----------------------------------------------------------------------------------------------------

end_page(true, false, false, ST_PURCHORDER, $_GET['trans_no']);

?>
