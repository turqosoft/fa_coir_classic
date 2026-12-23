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
 * YIS::Modified::08062016::Handle service charge
 * YIS::Modified::18102016::#88 - Ability to add notes to sales & Purchase transactions
 * 24032017::Ticket#205-If package quantity is 0, ignore it from calculation
 * 20072017::Ticket#341: Show total quantity in view sales transactions by combining packag qty and qty
 * 19102017::Ticket#374: Ability to track Shipments
 */

$page_security = 'SA_SALESTRANSVIEW';
$path_to_root = "../..";
include_once($path_to_root . "/includes/session.inc");

include_once($path_to_root . "/sales/includes/sales_ui.inc");

include_once($path_to_root . "/sales/includes/sales_db.inc");

$js = "";
if ($use_popup_windows)
	$js .= get_js_open_window(900, 600);

	page(_($help_context = "View Sales Dispatch"), true, false, "", $js);



if (isset($_GET["trans_no"]))
{
	$trans_id = $_GET["trans_no"];
}
elseif (isset($_POST["trans_no"]))
{
	$trans_id = $_POST["trans_no"];
}

// 3 different queries to get the information - what a JOKE !!!!

$myrow = get_customer_trans($trans_id, ST_CUSTDELIVERY);

$branch = get_branch($myrow["branch_code"]);

$sales_order = get_sales_order_header($myrow["order_"], ST_SALESORDER);

display_heading(sprintf(_("DISPATCH NOTE #%d"),$trans_id));

echo "<br>";
start_table(TABLESTYLE2, "width=95%");
echo "<tr valign=top><td>"; // outer table

/*Now the customer charged to details in a sub table*/
start_table(TABLESTYLE, "width=100%");
$th = array(_("Charge To"));
table_header($th);

label_row(null, $myrow["DebtorName"] . "<br>" . nl2br($myrow["address"]), "nowrap");

end_table();

/*end of the small table showing charge to account details */

echo "</td><td>"; // outer table

/*end of the main table showing the company name and charge to details */

start_table(TABLESTYLE, "width=100%");
$th = array(_("Charge Branch"));
table_header($th);

label_row(null, $branch["br_name"] . "<br>" . nl2br($branch["br_address"]), "nowrap");
end_table();

echo "</td><td>"; // outer table

start_table(TABLESTYLE, "width=100%");
$th = array(_("Delivered To"));
table_header($th);

label_row(null, $sales_order["deliver_to"] . "<br>" . nl2br($sales_order["delivery_address"]),
	"nowrap");
end_table();

echo "</td><td>"; // outer table

start_table(TABLESTYLE, "width=100%");
start_row();
label_cells(_("Reference"), $myrow["reference"], "class='tableheader2'");
label_cells(_("Currency"), $sales_order["curr_code"], "class='tableheader2'");
label_cells(_("Our Order No"),
	get_customer_trans_view_str(ST_SALESORDER,$sales_order["order_no"]), "class='tableheader2'");
end_row();
start_row();
label_cells(_("Customer Order Ref."), $sales_order["customer_ref"], "class='tableheader2'");
label_cells(_("Shipping Company"), $myrow["shipper_name"], "class='tableheader2'");
label_cells(_("Sales Type"), $myrow["sales_type"], "class='tableheader2'");
end_row();
start_row();
label_cells(_("Dispatch Date"), sql2date($myrow["tran_date"]), "class='tableheader2'", "nowrap");
label_cells(_("Due Date"), sql2date($myrow["due_date"]), "class='tableheader2'", "nowrap");
end_row();

start_row();
label_cells(_("Delivery Ref."), $myrow["delivery_ref"], "class='tableheader2'");
end_row();

comments_display_row(ST_CUSTDELIVERY, $trans_id);

//Comment::YIS::Added::13032014
misc_display_row(ST_CUSTDELIVERY, $trans_id);

end_table();

echo "</td></tr>";
end_table(1); // outer table

function show_notes($trans_type, $trans_no)
{
    $result = get_cust_trans_notes($trans_no, $trans_type);

    display_heading2(_("Sales Dispatch Notes"));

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


$result = get_customer_trans_details(ST_CUSTDELIVERY, $trans_id);

start_table(TABLESTYLE, "width=95%");

if (db_num_rows($result) > 0)
{
	//Comment::YIS::Modify::24082013
	//Comment::YIS::Modify::09112014::Added Marks
	$th = array(_("Marks"), _("Item Code"), _("Item Description"), _("Category"), _("Quantity"),//Comment::YIS::Modified::27112013
	        _("Unit"), _("Package"), _("Unit"), _("Total Qty."), _("Price"), _("Discount %"), _("Total"));
	table_header($th);

	$k = 0;	//row colour counter
	$sub_total = 0;
	while ($myrow2 = db_fetch($result))
	{
		if($myrow2['quantity']==0) continue;
		alt_table_row_color($k);

		if ($myrow2["package_quantity"] != 0) {
    		$value = round2(((1 - $myrow2["discount_percent"]) * $myrow2["unit_price"] * $myrow2["quantity"] * $myrow2["package_quantity"]),
    		   user_price_dec());
		} else {
		    $value = round2(((1 - $myrow2["discount_percent"]) * $myrow2["unit_price"] * $myrow2["quantity"]),
		            user_price_dec());
		}
		$sub_total += $value;

	    if ($myrow2["discount_percent"] == 0)
	    {
		  	$display_discount = "";
	    }
	    else
	    {
		  	$display_discount = percent_format($myrow2["discount_percent"]*100) . "%";
	    }

	    //Comment::YIS::Modify::09112014::Added Marks
	    label_cell($myrow2["marks"]);
		label_cell($myrow2["stock_id"]);
		label_cell($myrow2["StockDescription"]);
		label_cell($myrow2["category_description"]);//Comment::YIS::Added::27112013
        qty_cell($myrow2["quantity"], false, get_qty_dec($myrow2["stock_id"]));
        label_cell($myrow2["units"], "align=right");

		//Comment::YIS::Modify::24082013::Added Package
        qty_cell($myrow2["package_quantity"], false, get_qty_dec($myrow2["stock_id"]));
        label_cell($myrow2["packages"], "align=right");
        
        qty_cell(($myrow2["package_quantity"] > 0 ? $myrow2["package_quantity"] * $myrow2["quantity"] : $myrow2["quantity"]), false, get_qty_dec($myrow2["stock_id"]));

        amount_cell($myrow2["unit_price"]);
        label_cell($display_discount, "nowrap align=right");
        amount_cell($value);
	end_row();
	} //end while there are line items to print out
	$display_sub_tot = price_format($sub_total);
	label_row(_("Sub-total"), $display_sub_tot, "colspan=11 align=right",
		"nowrap align=right width=15%");

}
else
	display_note(_("There are no line items on this dispatch."), 1, 2);

$display_freight = price_format($myrow["ov_freight"]);

label_row(_("Shipping"), $display_freight, "colspan=11 align=right", "nowrap align=right");

$display_service_charge = price_format($myrow["ov_service_charge"]);
label_row(_("Service Charge"), $display_service_charge, "colspan=11 align=right", "nowrap align=right");

$tax_items = get_trans_tax_details(ST_CUSTDELIVERY, $trans_id);
display_customer_trans_tax_details($tax_items, 11);

$display_total = price_format($myrow["ov_freight"]+$myrow["ov_amount"]+$myrow["ov_freight_tax"]+$myrow["ov_gst"]+$myrow["ov_service_charge"]);

label_row(_("TOTAL VALUE"), $display_total, "colspan=11 align=right",
	"nowrap align=right");
end_table(1);

is_voided_display(ST_CUSTDELIVERY, $trans_id, _("This dispatch has been voided."));

show_notes($_GET['trans_type'], $_GET['trans_no']);

end_page(true, false, false, ST_CUSTDELIVERY, $trans_id);

?>