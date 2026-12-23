<?php
/**********************************************************************
 * YIS::Added::02022016::Ticket#137::HCM&Payroll Enhancements
 ***********************************************************************/
$page_security = 'SA_MISCEMPPYMTVIEW';
$path_to_root = "../..";

include ($path_to_root . "/includes/db_pager.inc");
include_once ($path_to_root . "/includes/session.inc");

include_once ($path_to_root . "/includes/date_functions.inc");
include_once ($path_to_root . "/includes/ui.inc");
include_once ($path_to_root . "/includes/data_checks.inc");

include_once ($path_to_root . "/hrm/employee_advances_db.inc");
include_once ($path_to_root . "/hrm/payslip_db.inc");


$js = "";
if ($use_popup_windows)
    $js .= get_js_open_window(800, 500);
if ($use_date_picker)
    $js .= get_js_date_picker();

add_js_file('reconcile.js');

page(_($help_context = "Employee Payments Inquiry"), false, false, "", $js);

// ------------------------------------------------------------------------------------------------
start_form();
start_table(TABLESTYLE_NOBORDER);
start_row();
// weeks_list(_("Select Week:"), 'week_no', null, true);
date_cells(_("From:"), 'from_date', '', null, - 7);
date_cells(_("To:"), 'to_date', '', null, + 1);
employee_list_cells(_("Employee: "), 'empl_id', null, _('All Employees'), false);
submit_cells('RefreshInquiry', _("List Payments"), '', _('List Payments'), 
        'default');

end_row();
end_table();

function employee ($row)
{
    return "(" . $row["code"] . ") " . $row["name"];
}

function category ($row)
{
    return $row["wagetype"];
}

function paid_on ($myrow)
{
    return sql2date($myrow["date_paid"]);
}

function amount ($myrow)
{
    $value = $myrow["payment_amount"];
    return $value > 0 ? formatInIndianStyle($value) : '0';
}


if (isset($_POST['RefreshInquiry'])) {
    $Ajax->activate('empl_info');
}

// ------------------------------------------------------------------------------------------------
div_start('empl_info');
$sql = get_sql_for_empl_misc_payments($_POST['from_date'], $_POST['to_date'], $_POST['empl_id']);

start_outer_table("style='border:1px solid #cccccc;' width=95%");
display_heading("Miscellaneous Employee Payments");
end_outer_table(0, false);

$cols = array(
        _("Employee") => array(
                'fun' => 'employee',
                'ord' => ''
        ),
        _("Category") => array(
                'fun' => 'category'
        ),
        _("Payment Date") => array(
                'fun' => 'paid_on'
        ),
        _("Amount") => array(
                'fun' => 'amount'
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
