<?php
/**********************************************************************
 * YIS::Added::17012017::Ticket#137::HCM&Payroll Enhancements
 * YIS::Modified::07022017::Ticket#137 - Add bank account
 ***********************************************************************/
$page_security = 'SA_PYMTADVAPPROVE';
$path_to_root = "..";

include ($path_to_root . "/includes/db_pager.inc");
include_once ($path_to_root . "/includes/session.inc");

include_once ($path_to_root . "/includes/date_functions.inc");
include_once ($path_to_root . "/includes/ui.inc");
include_once ($path_to_root . "/includes/data_checks.inc");

include_once ($path_to_root . "/hrm/payslip_db.inc");
include_once ($path_to_root . "/hrm/employee_advances_db.inc");
include_once ($path_to_root . "/gl/includes/db/gl_db_trans.inc");

$js = "";
if ($use_popup_windows)
    $js .= get_js_open_window(800, 500);
if ($use_date_picker)
    $js .= get_js_date_picker();

add_js_file('reconcile.js');

page(_($help_context = "Salary Advances Approval & Payout"), false, false, "", $js);

// ------------------------------------------------------------------------------------------------
function handle_approve ($fromdate, $todate, $emplid=null, $resp_type=null)
{
    if (! check_data())
        return;
    
    $sql = get_sql_for_advance_request_list($fromdate, $todate, $emplid, $resp_type);
    $results = db_query($sql, "could not get advance list");
    while ($result = db_fetch_assoc($results)) {
        if ($_SESSION['selected_emp_req'][$result['id']] == 1)
        {
            //Check if the request is already approved else approve
            if ($result['approved'] == 0)
            {
                begin_transaction();
                approve_payment_request($result['id']);
                commit_transaction();
            }
        }
    }
    display_notification(_('Selected requests approved successfully.'));
 }

function handle_revoke_approve ($fromdate, $todate, $emplid=null, $resp_type=null)
{
    $sql = get_sql_for_advance_request_list($fromdate, $todate, $emplid, $resp_type);
    $results = db_query($sql, "could not get advance request list");
    while ($result = db_fetch_assoc($results)) {
        if ($_SESSION['selected_emp_req'][$result['id']] == 1)
        {
            //Check if the request is already paid else move ahead
            if ($result['paid'] == 0)
            {
                //Check if the request is already approved
                if ($result['approved'] == 1)
                {
                    revoke_approve_payment_request($result['id']);
                }
            }
        }
    }
    display_notification(_('Selected requests revoked successfully.'));
}

function handle_payout ($fromdate, $todate, $emplid=null, $resp_type=null)
{
    $sql = get_sql_for_advance_request_list($fromdate, $todate, $emplid, $resp_type);
    $results = db_query($sql, "could not get advance request list");
    while ($result = db_fetch_assoc($results)) {
        if ($_SESSION['selected_emp_req'][$result['id']] == 1)
        {
            //Check if the request is already paid else move ahead
            if ($result['paid'] == 0)
            {
                //Check if the request is already approved
                if ($result['approved'] == 1)
                {
                    payout_payment_request($result['id'], $_POST['bank_account']);
                }
            }
        }
    }
    display_notification(_('Selected requests paid out successfully.'));
}

// ---------------------------------------------------------------------------------------------
function check_data ()
{
    return true;
}

function check_payslips ()
{
    return true;
}

// ------------------------------------------------------------------------------------------------
start_form();
start_table(TABLESTYLE_NOBORDER);
start_row();
// weeks_list(_("Select Week:"), 'week_no', null, true);
date_cells(_("From:"), 'from_date', '', null, - 7);
date_cells(_("To:"), 'to_date', '', null, + 10);
responsibility_type_list_cells(_("Responsibility:"), 'resp_type', null, _('All Types'), false);
employee_list_cells(_("Employee: "), 'empl_id', null, _('All Employees'), false);
submit_cells('RefreshInquiry', _("List Advance Requests"), '', _('List Advance Requests'), 
        'default');

end_row();

start_row();
bank_accounts_list_row(_("From Bank Account:"), 'bank_account', null, false);
end_row();

end_table();

$selected_id = - 1;

function employee ($row)
{
    return "(" . $row["empl_code"] . ") " . $row["empl_name"];
}

function generated_on ($row)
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

function amount($myrow)
{
    return formatInIndianStyle(abs($myrow["amount"]));
}

function paymenttype($myrow)
{
    return $myrow["paymenttype"];
}

//
// This function can be used directly in table pager
// if we would like to change page layout.
//
// function rec_checkbox ($row)
// {
// if ($row["ps_id"])
// {
// $name = "rec_" . $row['empl_id'];
// $hidden = 'last[' . $row['empl_id'] . ']';
// //$value = $row['approved'] != 0;
// $value = $_SESSION['selected_emp_req'][$row['empl_id']];
// // save also in hidden field for testing during 'Approval'
// return checkbox(null, $name, $value, true, _('Select this employee')) .
// hidden($hidden, $value, false);
// } else {
// return "";
// }
// }
// function rec_checkbox ($row)
// {
// if ($row["ps_id"])
// {
// $name = "rec_" . $row['empl_id'];
// $hidden = 'payslip[' . $row['empl_id'] . ']';
// $hidden_value = $row["ps_id"];
// //$value = $row['approved'] != 0;
// $value = $_SESSION['selected_emp_req'][$row['empl_id']];
// // save also in hidden field for testing during 'Approval'
// return checkbox(null, $name, $value, true, _('Select this employee')) .
// hidden($hidden, $hidden_value, false);
// } else {
// return "";
// }
// }
function rec_checkbox ($row)
{
    if ($row["id"]) {
        $name = "rec_" . $row['id'];
        $hidden = 'last[' . $row['id'] . ']';
        // $value = $row['approved'] != 0;
        $value = $_SESSION['selected_emp_req'][$row['id']];
        // save also in hidden field for testing during 'Approval'
        return checkbox(null, $name, $value, true, _('Select this request')) .
                 hidden($hidden, $value, false);
    } else {
        return "";
    }
}

function ap_view($row)
{
    return get_ap_view_str($row["empl_id"]);
}


//
// Update the session value if respective checkbox value has changed.
//
function change_tpl_flag ($ps_id)
{
    global $Ajax;
    
    $approval_value = check_value("rec_" . $ps_id);
    
    $_SESSION['selected_emp_req'][$ps_id] = $approval_value;
    // update_timesheet_status($timesheet_id, $approval_value);
    return true;
}

$id = find_submit('_rec_');
if ($id != - 1)
    change_tpl_flag($id);

if (isset($_POST['Approve'])) {
    foreach ($_POST['last'] as $id => $value)
        if ($value != check_value('rec_' . $id))
            if (! change_tpl_flag($id))
                break;
    $Ajax->activate('_page_body');
}

function uncheck_session ($fromdate, $todate, $emplid, $resp_type)
{
    $sql = get_sql_for_advance_request_list($fromdate, $todate, $emplid, $resp_type);
    $results = db_query($sql, "could not get employee list");
    while ($result = db_fetch_assoc($results)) {
        $_SESSION['selected_emp_req'][$result['id']] = 0;
    }
}

if (isset($_POST['RefreshInquiry'])) {
    uncheck_session($_POST['from_date'], $_POST['to_date'], $_POST['empl_id'], $_POST['resp_type']);
    $Ajax->activate('empl_info');
}

if (isset($_POST['SelectAll'])) {
    $sql = get_sql_for_advance_request_list($_POST['from_date'], $_POST['to_date'], $_POST['empl_id'], $_POST['resp_type']);
    $results = db_query($sql, "could not get advance request list");
    while ($result = db_fetch_assoc($results)) {
        if ($result["id"]) {
            $_SESSION['selected_emp_req'][$result['id']] = 1;
        }
    }
}
if (isset($_POST['UnSelectAll'])) {
    uncheck_session($_POST['from_date'], $_POST['to_date'], $_POST['empl_id']);
}

// ------------------------------------------------------------------------------------------------
div_start('empl_info');
$sql = get_sql_for_advance_request_list($_POST['from_date'], $_POST['to_date'], $_POST['empl_id'], $_POST['resp_type']); 

start_outer_table("style='border:1px solid #cccccc;' width=95%");
display_heading("Employees");
echo "<td width=50% align='right'>";
submit('SelectAll', _("Select All&nbsp;"), true, false, true);
echo "</td><td width=50% align='right'>";
submit('UnSelectAll', _("UnSelect All"), true, false, true);

end_outer_table(0, false);

$cols = array(
        array('insert'=>true, 'fun'=>'ap_view'),
        _("Employee") => array(
                'fun' => 'employee',
                'ord' => ''
        ),
        _("Amount") => array(
                'fun' => 'amount'
        ),
        _("Payment Type") => array(
                'fun' => 'paymenttype'
        ),
        _("Requested On") => array(
                'fun' => 'generated_on'
        ),
        _("Approved On") => array(
                'fun' => 'approved_on'
        ),
        _("Paid On") => array(
                'fun' => 'paid_on'
        ),
        "Select" => array(
                'align' => 'center',
                'insert' => true,
                'fun' => 'rec_checkbox'
        )
);
$table = & new_db_pager('trans_tbl', $sql, $cols);

$table->width = "80%";
display_db_pager($table);
div_end();

br(1);

start_table();
start_row();
submit_center('approve', _("Approve Selected"), true, false);
br(1);
submit_center('revoke_approve', _("Revoke Approve"), true, false);
br(1);
submit_center('payout', _("Payout"), true, false);
end_row();
end_table();
// submit_js_confirm( _("Generate"), "Generate the payslip");

end_form();

// ---------------------------------------------------------------------------------------------

if (get_post('approve'))
    handle_approve($_POST['from_date'], $_POST['to_date'], $_POST['empl_id'], $_POST['resp_type']);
if (get_post('revoke_approve'))
    handle_revoke_approve($_POST['from_date'], $_POST['to_date'], $_POST['empl_id'], $_POST['resp_type']);

if (get_post('payout'))
    handle_payout($_POST['from_date'], $_POST['to_date'], $_POST['empl_id'], $_POST['resp_type']);
    
    // ------------------------------------------------------------------------------------------------

end_page();

?>
