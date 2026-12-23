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
 * YIS::Modified::18102016::#88 - Ability to add notes to sales & Purchase transactions
 * 06032017::Show project
 */

$page_security = 'SA_SUPPTRANSVIEW';
$path_to_root = "../..";

include($path_to_root . "/includes/session.inc");

include_once($path_to_root . "/includes/ui.inc");
include_once($path_to_root . "/purchasing/includes/purchasing_db.inc");
$js = "";
if ($use_popup_windows)
	$js .= get_js_open_window(900, 500);

		//Comment::Rosh::Added::28032014::Added header
		//YIS::Commented::11082016
		//echo "<img src='$path_to_root/company/0/images/logo_report_coir2.jpg' alt='YRP' width='886' height='60' onload='fixPNG(this)' />";

page(_($help_context = "View Payment to Supplier"), true, false, "", $js);

if (isset($_GET["trans_no"]))
{
	$trans_no = $_GET["trans_no"];
}

function show_notes($trans_type, $trans_no)
{
    $result = get_supp_trans_notes($trans_no, $trans_type);

    display_heading2(_("Supplier Payment Notes"));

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

$receipt = get_supp_trans($trans_no, ST_SUPPAYMENT);

$company_currency = get_company_currency();

$show_currencies = false;
$show_both_amounts = false;

if (($receipt['bank_curr_code'] != $company_currency) || ($receipt['SupplierCurrCode'] != $company_currency))
	$show_currencies = true;

if ($receipt['bank_curr_code'] != $receipt['SupplierCurrCode'])
{
	$show_currencies = true;
	$show_both_amounts = true;
}

echo "<center>";

display_heading(_("Payment to Supplier") . " #$trans_no");

echo "<br>";
start_table(TABLESTYLE2, "width=80%");

start_row();
label_cells(_("To Supplier"), $receipt['supplier_name'], "class='tableheader2'");
label_cells(_("From Bank Account"), $receipt['bank_account_name'], "class='tableheader2'");
label_cells(_("Date Paid"), sql2date($receipt['tran_date']), "class='tableheader2'");
end_row();
start_row();
if ($show_currencies)
	label_cells(_("Payment Currency"), $receipt['bank_curr_code'], "class='tableheader2'");
label_cells(_("Amount"), number_format2(-$receipt['BankAmount'], user_price_dec()), "class='tableheader2'");
if ($receipt['ov_discount'] != 0)
	label_cells(_("Discount"), number_format2(-$receipt['ov_discount']*$receipt['rate'], user_price_dec()), "class='tableheader2'");
else
	label_cells(_("Payment Type"), $bank_transfer_types[$receipt['BankTransType']], "class='tableheader2'");

$dimension_string = "NIL";
if ($receipt['dimension_id'] && $receipt['dimension_id'] > 0)
{
    $dimension_string = get_dimension_string($receipt['dimension_id']);
}
label_cells(_("Project"), $dimension_string, "class='tableheader2'");
end_row();

start_row();
if ($show_currencies)
{
	label_cells(_("Supplier's Currency"), $receipt['SupplierCurrCode'], "class='tableheader2'");
}
if ($show_both_amounts)
	label_cells(_("Amount"), number_format2(-$receipt['Total'], user_price_dec()), "class='tableheader2'");
label_cells(_("Reference"), $receipt['ref'], "class='tableheader2'");
end_row();
if ($receipt['ov_discount'] != 0)
{
	start_row();
	label_cells(_("Payment Type"), $bank_transfer_types[$receipt['BankTransType']], "class='tableheader2'");
	end_row();
}
comments_display_row(ST_SUPPAYMENT, $trans_no);

end_table(1);

$voided = is_voided_display(ST_SUPPAYMENT, $trans_no, _("This payment has been voided."));

// now display the allocations for this payment
if (!$voided)
{
	display_allocations_from(PT_SUPPLIER, $receipt['supplier_id'], ST_SUPPAYMENT, $trans_no, -$receipt['Total']);
}

show_notes(ST_SUPPAYMENT, $_GET['trans_no']);

end_page(true, false, false, ST_SUPPAYMENT, $trans_no);
?>