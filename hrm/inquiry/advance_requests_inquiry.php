<?php
/**********************************************************************
 * YIS::Added::17012016::Ticket#137::HCM&Payroll Enhancements
 * 01042020::Bug #238- Wrong journal entries being posted while paying out advance payment(loan) to employees.
 ***********************************************************************/
$page_security = 'SA_SALADVVIEW';
$path_to_root = "../..";

include ($path_to_root . "/includes/db_pager.inc");
include_once ($path_to_root . "/includes/session.inc");

include_once ($path_to_root . "/includes/date_functions.inc");
include_once ($path_to_root . "/includes/ui.inc");
include_once ($path_to_root . "/includes/data_checks.inc");

include_once ($path_to_root . "/hrm/employee_advances_db.inc");


$js = "";
if ($use_popup_windows)
    $js .= get_js_open_window(800, 500);
if ($use_date_picker)
    $js .= get_js_date_picker();

add_js_file('reconcile.js');

page(_($help_context = "Employee Advances Inquiry"), false, false, "", $js);

// ------------------------------------------------------------------------------------------------
start_form();
start_table(TABLESTYLE_NOBORDER);
start_row();
// weeks_list(_("Select Week:"), 'week_no', null, true);
date_cells(_("From:"), 'from_date', '', null, - 7);
date_cells(_("To:"), 'to_date', '', null, + 1);
employee_list_cells(_("Employee: "), 'empl_id', null, _('All Employees'), false);
submit_cells('RefreshInquiry', _("List Employees"), '', _('List Employees'), 
        'default');

end_row();
end_table();

function req($myrow)
{
    return get_empl_adv_payment_trans_view_str(ST_EMPL_ADV_PAYMENT, $myrow["id"], $myrow["id"]);
}

function employee ($row)
{
    return "(" . $row["empl_code"] . ") " . $row["empl_name"];
}

function category ($row)
{
    return $row["paymenttype"];
}

function requested_on ($row)
{
    return sql2date($row["date_request"]);
}

function approved_on ($myrow)
{
    return sql2date($myrow["date_approved"]);
}

function paid_on ($myrow)
{
    return sql2date($myrow["date_paid"]);
}

function amount ($myrow)
{
    $value = $myrow["amount"];
    return $value > 0 ? formatInIndianStyle($value) : '0';
}

function repaid ($myrow)
{
    $value = $myrow["amount_repaid"];
    return $value > 0 ? formatInIndianStyle($value) : '0';
}

function apr_view($myrow)
{
//     if ($myrow["amount_repaid"] > 0)
//         return get_apr_view_str($myrow["id"]);
//     else 
//         return "";

return get_apr_view_str($myrow["id"]);
}


if (isset($_POST['RefreshInquiry'])) {
    $Ajax->activate('empl_info');
}

// ------------------------------------------------------------------------------------------------
div_start('empl_info');
$sql = get_sql_for_advance_request_list($_POST['from_date'], $_POST['to_date'], $_POST['empl_id']);

start_outer_table("style='border:1px solid #cccccc;' width=95%");
display_heading("Employee Advances");
end_outer_table(0, false);

$cols = array(
        _("Req#") => array(
            'fun' => 'req',
            'ord' => ''
        ),
        _("Employee") => array(
                'fun' => 'employee',
                'ord' => ''
        ),
        _("Category") => array(
                'fun' => 'category'
        ),
        _("Requested") => array(
                'fun' => 'requested_on'
        ),
        _("Approved") => array(
                'fun' => 'approved_on'
        ),
        _("Paid") => array(
                'fun' => 'paid_on'
        ),
        _("Amount") => array(
                'fun' => 'amount'
        ),
        _("Repaid") => array(
                'fun' => 'repaid'
        ),
        _("Repayments") => array(
            'fun' => 'apr_view'
        )
);
$table = & new_db_pager('trans_tbl', $sql, $cols);

$table->width = "80%";
display_db_pager($table);
div_end();

end_form();

// ------------------------------------------------------------------------------------------------

end_page();

?>
