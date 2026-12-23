<?php
/**********************************************************************
 * YIS::Added::06022016::Ticket#137::HCM&Payroll Enhancements-Modify unapproved payslip
 ***********************************************************************/
$page_security = 'SA_PAYSLIPMODIFY';
$path_to_root = "..";

include ($path_to_root . "/includes/db_pager.inc");
include_once ($path_to_root . "/includes/session.inc");

include_once ($path_to_root . "/includes/date_functions.inc");
include_once ($path_to_root . "/includes/ui.inc");
include_once ($path_to_root . "/includes/data_checks.inc");

include_once ($path_to_root . "/hrm/payslip_db.inc");
include_once ($path_to_root . "/reporting/includes/reporting.inc");

$js = "";
if ($use_popup_windows)
    $js .= get_js_open_window(800, 500);
if ($use_date_picker)
    $js .= get_js_date_picker();

add_js_file('reconcile.js');

page(_($help_context = "Pay Slip List"), false, false, "", $js);

// ------------------------------------------------------------------------------------------------
start_form();
start_table(TABLESTYLE_NOBORDER);
start_row();
// weeks_list(_("Select Week:"), 'week_no', null, true);
date_cells(_("From:"), 'from_date', '', null, - 7);
date_cells(_("To:"), 'to_date', '', null, + 1);
employee_list_cells(_("Employee: "), 'empl_id', null, _('All Employees'), false);
submit_cells('RefreshInquiry', _("List Pay Slips"), '', _('List Pay Slips'), 
        'default');

end_row();
end_table();

function employee ($row)
{
    return "(" . $row["empl_code"] . ") " . $row["empl_name"];
}

function year ($row)
{
    return $row["year"];
}

function month ($row)
{
    return $row["month"];
}

function week ($row)
{
    return $row["week"];
}

function generated_on ($row)
{
    return sql2date($row["date_generated"]);
}

function approved_on ($myrow)
{
    return sql2date($myrow["date_approved"]);
}

function paid_on ($myrow)
{
    return sql2date($myrow["date_paid"]);
}

function net_pay ($row)
{
    $value = $row["total_net"];
    return $value > 0 ? price_format($value) : '';
    
    // return $row["total_net"];
}

function deduction ($myrow)
{
    $value = $row["total_deduction"];
    return $value > 0 ? price_format($value) : '';
    // return $row["total_deduction"];
}

function ps_view ($row)
{
    return get_ps_view_str($row["id"]);
}

// function ps_print ($row)
// {
//     return print_document_link($row["id"], _("Payslip"), true, ST_EMPLPAYMENT, 
//             ICON_PRINT);
// }

function edit_link($row)
{
   if ($row["approved"] == 0)
        return pager_link(_("Modify"), "/hrm/payslip_modify.php?ModifyPayslipId=" . $row['id'], ICON_EDIT);
   else 
       return "Approved";
}

if (isset($_POST['RefreshInquiry'])) {
    $Ajax->activate('empl_info');
}

// ------------------------------------------------------------------------------------------------
div_start('empl_info');

$sql = get_sql_for_empl_payslip_inquiry($_POST['from_date'], $_POST['to_date'],$_POST['empl_id']);

start_outer_table("style='border:1px solid #cccccc;' width=95%");
display_heading("Employee Payslips");
end_outer_table(0, false);

$cols = array(
        _("Employee") => array(
                'fun' => 'employee',
                'ord' => ''
        ),
        _("Year") => array(
                'fun' => 'year'
        ),
        _("Month") => array(
                'fun' => 'month'
        ),
        _("Week#") => array(
                'fun' => 'week'
        ),
        _("Generated") => array(
                'fun' => 'generated_on'
        ),
        _("Approved") => array(
                'fun' => 'approved_on'
        ),
        _("Paid") => array(
                'fun' => 'paid_on'
        ),
        _("Net Amount") => array(
                'fun' => 'net_pay'
        ),
        _("Deduction") => array(
                'fun' => 'deduction'
        ),
        array(
                'insert' => true,
                'fun' => 'ps_view'
        ),
        array(
                'insert' => true,
                'fun' => 'edit_link'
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
