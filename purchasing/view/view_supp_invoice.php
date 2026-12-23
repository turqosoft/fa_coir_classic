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
 * YIS::Modified::06082016::#60 - Additional charges
 * YIS::Modified::07082016::#61: Change format of "View Purchase Invoice" to match the society Purchase invoice
 * YIS::Modified::18102016::#88 - Ability to add notes to sales & Purchase transactions
 * 02032017::Organized columns
 * 13042017::Ticket#252 - Enter round of amount, freight cost in Purchase transactions
 * 13072018::Ticket#797: Show purchase order number and sales order number in View supplier invoice
 * 16102018::Ticket#797: Show purchase order number and sales order number in View supplier invoice
 */
$page_security = 'SA_SUPPTRANSVIEW';
$path_to_root = "../..";

include_once($path_to_root . "/purchasing/includes/purchasing_db.inc");
include_once($path_to_root . "/includes/session.inc");

include_once($path_to_root . "/purchasing/includes/purchasing_ui.inc");

include_once($path_to_root . "/sales/includes/db/sales_order_db.inc");


include_once($path_to_root . "/admin/db/workflow_db.inc");

$js = "";
if ($use_popup_windows)
	$js .= get_js_open_window(900, 500);

			//Comment::Rosh::Added::28032014::Added header
		//echo "<img src='$path_to_root/company/0/images/logo_report_coir2.jpg' alt='YRP' width='886' height='60' onload='fixPNG(this)' />";

page(_($help_context = "View Supplier Invoice"), true, false, "", $js);

if (isset($_GET["trans_no"]))
{
	$trans_no = $_GET["trans_no"];
}
elseif (isset($_POST["trans_no"]))
{
	$trans_no = $_POST["trans_no"];
}

function show_notes($trans_type, $trans_no)
{
    $result = get_supp_trans_notes($trans_no, $trans_type);

    display_heading2(_("Supplier Invoice Notes"));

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

$supp_trans = new supp_trans(ST_SUPPINVOICE);

read_supp_invoice($trans_no, ST_SUPPINVOICE, $supp_trans);

$supplier_curr_code = get_supplier_currency($supp_trans->supplier_id);

display_heading(_("SUPPLIER INVOICE") . " # " . $trans_no);

$supplier_details = get_supplier($supp_trans->supplier_id);

start_table(TABLESTYLE, "width=95%");
start_row();
//label_cells(_("Supplier"), $supp_trans->supplier_name, "class='tableheader2'");
label_cells(_("To"), $supp_trans->supplier_name, "class='tableheader2'");
//label_cells(_("Reference"), $supp_trans->reference, "class='tableheader2'");
label_cells(_("Bill#"), $supp_trans->reference, "class='tableheader2'");
//label_cells(_("Supplier's Reference"), $supp_trans->supp_reference, "class='tableheader2'");
label_cells(_("Supplier's Invoice"), $supp_trans->supp_reference, "class='tableheader2'");
end_row();
start_row();
label_cells(_("Address"), $supplier_details["address"], "class='tableheader2'");
label_cells(_("Invoice Date"), $supp_trans->tran_date, "class='tableheader2'");
//label_cells(_("Due Date"), $supp_trans->due_date, "class='tableheader2'");
if (!is_company_currency($supplier_curr_code))
	label_cells(_("Currency"), $supplier_curr_code, "class='tableheader2'");
label_cells(_("PO Ref"), get_purchase_order_for_trans($supp_trans, $trans_no), "class='tableheader2'");
end_row();

//Comment::Rosh::Added::17052014
start_row();
label_cells(_("Project"), get_dimension_string($supp_trans->dimension_id), "class='tableheader2'", "colspan=3 align=left");
//label_row(_("TOTAL INVOICE"), $display_total, "colspan=1 align=right", "nowrap align=right");
label_cells(_("Sales Ref"), get_sales_order_for_trans($supp_trans, $trans_no), "class='tableheader2'");
end_row();

comments_display_row(ST_SUPPINVOICE, $trans_no);

end_table(1);

$total_gl = display_gl_items($supp_trans, 2);
$total_grn = display_grn_items($supp_trans, 2);

$display_sub_tot = number_format2($total_gl+$total_grn,user_price_dec());

start_table(TABLESTYLE, "width=82%");
label_row(_("Sub Total"), $display_sub_tot, "align=right", "nowrap align=right width=11%");

$tax_items = get_trans_tax_details(ST_SUPPINVOICE, $trans_no);
display_supp_trans_tax_details($tax_items, 1);

if ($supp_trans->freight_cost > 0)
{
    $display_freight_cost = number_format2($supp_trans->freight_cost,user_price_dec());
    label_row(_("Transportation Charge"), $display_freight_cost, "align=right", "nowrap align=right width=15%");
}

if ($supp_trans->service_charge > 0)
{
	$display_service_charge = number_format2($supp_trans->service_charge,user_price_dec());
	label_row(_("Less Service Charge"), $display_service_charge, "align=right", "nowrap align=right width=15%");
}

if ($supp_trans->passing_charge > 0)
{
	$display_passing_charge = number_format2($supp_trans->passing_charge,user_price_dec());
	label_row(_("Less Passing Charge"), $display_passing_charge, "align=right", "nowrap align=right width=15%");
}

if ($supp_trans->roundoff != 0)
{
    $display_roundoff = number_format2($supp_trans->roundoff,user_price_dec());
    label_row(_("Round Off"), $display_roundoff, "align=right", "nowrap align=right width=15%");
}


$display_total = number_format2($supp_trans->ov_amount + $supp_trans->ov_gst + $supp_trans->freight_cost 
        - $supp_trans->service_charge - $supp_trans->passing_charge + $supp_trans->roundoff, user_price_dec());

label_row(_("TOTAL INVOICE"), $display_total, "colspan=1 align=right", "nowrap align=right");
//label_row(_("ADVANCE DUE TO"), $display_total, "colspan=1 align=right", "nowrap align=right");

end_table(1);

$voided = is_voided_display(ST_SUPPINVOICE, $trans_no, _("This invoice has been voided."));

if (!$voided)
{
	display_allocations_to(PT_SUPPLIER, $supp_trans->supplier_id, ST_SUPPINVOICE, $trans_no,
		($supp_trans->ov_amount + $supp_trans->ov_gst));
}

show_notes(ST_SUPPINVOICE, $_GET['trans_no']);

end_page(true, false, false, ST_SUPPINVOICE, $trans_no);

?>