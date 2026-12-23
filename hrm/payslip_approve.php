<?php
/**********************************************************************
 * YIS::Added::11012017::Ticket#137::HCM&Payroll Enhancements
 * YIS::Modified::10022017::Handle loan repayments
 * 19052020::Bug #263-Payslip payment not working for all selected paysllips
 ***********************************************************************/
$page_security = 'SA_PAYSLIPAPPROVE';
$path_to_root = "..";

include ($path_to_root . "/includes/db_pager.inc");
include_once ($path_to_root . "/includes/session.inc");

include_once ($path_to_root . "/includes/date_functions.inc");
include_once ($path_to_root . "/includes/ui.inc");
include_once ($path_to_root . "/includes/ui/items_cart.inc");

include_once ($path_to_root . "/includes/data_checks.inc");

include_once ($path_to_root . "/hrm/payslip_db.inc");
include_once ($path_to_root . "/hrm/employee_advances_db.inc");
include_once ($path_to_root . "/gl/includes/db/gl_db_bank_accounts.inc");

$js = "";
if ($use_popup_windows)
    $js .= get_js_open_window(800, 500);
if ($use_date_picker)
    $js .= get_js_date_picker();

add_js_file('reconcile.js');

page(_($help_context = "Payslip Approval & Payout"), false, false, "", $js);

global $Ajax;
// ------------------------------------------------------------------------------------------------
function handle_approve ()
{
    if (! check_data())
        return;
    $trans = approve_payslip($_POST['from_date'], $_POST['to_date'], 
            $_POST['empl_id']);
    
    if (! $trans)
        display_notification(
                _('Payslips could not be approved. Check Timesheets.'));
    else {
        display_notification(_('Selected Payslips approved successfully.'));
    }
}

function handle_revoke_approve ()
{
    $trans = revoke_approve_payslip($_POST['from_date'], $_POST['to_date'], 
            $_POST['empl_id']);
    
    if (! $trans)
        display_notification(_('Approvals cannot be revoked.'));
    else {
        display_notification(
                _('Selected Payslip approvals revoked successfully.'));
    }
}
//19052020::Payslip payment not working for all selected paysllips
function handle_payout ()
{
    global $Ajax;
    $selected_count = 0;
    
    if (check_selected ()) {
        if (check_payslips()) {
            if(isset($_SESSION['selected_psa_emp']) && !empty($_SESSION['selected_psa_emp'])) {
                begin_transaction();
                foreach($_SESSION['selected_psa_emp'] as $key=>$value){
                    if ($_SESSION['selected_psa_emp'][$key] == 1) {
                        error_log("Payout out.... " . $key);
                        $trans_result = payout_payslip($key, $_POST['bank_account'], $_POST['pay_date']);
                        error_log("Payout result = " . $trans_result);
                        if ($trans_result>0) $selected_count++;
                        error_log("Payout out.... " . $key . " Completed....");
                    }
                }
                commit_transaction();
            }
            error_log("Payout completed....");
            if ($selected_count == 0) {
                display_notification(_('Payout could not be completed. Check payslips.'));
            } else {
               // $display_string = "Payslip generated for {$selected_count} payouts.";
                $display_string = "Payslip generation completed for " . $selected_count . " Payslips.";
                display_notification($display_string);
            }
        }
    }
    
    
//     if (! check_payslips())
//     {
//         display_error("Please slect only approved and unpaid payslips for payment");
//         return;
//     }
//     if (check_selected ()) {
//         error_log("Ccheck select passed...");
//         if (check_payslips()) {
//             error_log("Paying out payslip...");
//             $trans_result = payout_payslip($_POST['from_date'], $_POST['to_date'], $_POST['bank_account'], $_POST['empl_id'], $_POST['pay_date']);
//             if (sizeof($trans_result) > 0)
//             {
//                 foreach ($trans_result as $key => $value)
//                 {
//                     if ($value != 0)
//                         $display_string = "Payslip# {$value} payout completed for employee id: {$key}";
//                     else 
//                         $display_string = "Payslip# {$value} payout not completed for employee id: {$key}";
//                     display_notification($display_string);
//                 }
//                 uncheck_session($_POST['from_date'], $_POST['to_date'], $_POST['empl_id']);
//                 $Ajax->activate('empl_info');
//             } else {
//                 display_notification(_('Payout could not be completed. Check payslips.'));
//             }
//         }
//     }
}

// ----------------------------------------------------------------------------------------------
if (get_post('approve'))
{
    handle_approve();
}
if (get_post('revoke_approve'))
{
    handle_revoke_approve();
}
        
if (get_post('payout'))
{
    handle_payout();
}
// ---------------------------------------------------------------------------------------------
function check_selected ()
{
    $selected_count = 0;
    if(isset($_SESSION['selected_psa_emp']) && !empty($_SESSION['selected_psa_emp'])) {
        foreach($_SESSION['selected_psa_emp'] as $key=>$value){
            if ($_SESSION['selected_psa_emp'][$key] == 1) {
                $selected_count++;
            }
        }
    }
    if ($selected_count == 0) {
        display_error(_("Please select atleast 1 payslip."));
        return false;
    }
    return true;
}

//Check if the payslip has already been approved.
function check_data ()
{
    $selected_count = 0;
    if(isset($_SESSION['selected_psa_emp']) && !empty($_SESSION['selected_psa_emp'])) {
        foreach($_SESSION['selected_psa_emp'] as $key=>$value){
            if ($_SESSION['selected_psa_emp'][$key] == 1) {
                if (is_approved_payslip($key)) {
                    display_error(_("Please select only un-approved payslips for approval."));
                    return false;
                }
                $selected_count++;
            }
        }
    }
    if ($selected_count == 0) {
        display_error(_("Please select atleast 1 payslip for approval."));
        return false;
    }
    return true;
}

function check_payslips ()
{
    error_log("In check payslips...");
    $selected_count = 0;
    $error_count = 0;
    if(isset($_SESSION['selected_psa_emp']) && !empty($_SESSION['selected_psa_emp'])) {
        error_log("In check payslips...1");
        foreach($_SESSION['selected_psa_emp'] as $key=>$value){
            error_log("Checking payslip ::: " . $key);
            if ($_SESSION['selected_psa_emp'][$key] == 1  && is_approved_payslip($key)) {
                if (!is_paid_salary($key)) {
                    $selected_count++;
                } else {
                    $error_count++;
                }
            }
        }
    }
    error_log("In check payslips...passed with count : " . $selected_count);
    if ($selected_count == 0 || $error_count > 0) {
        display_error(_("Please select approved and unpaid payslip for payout."));
        return false;
    }
    
//     //Check if all the selected payslips have been approved
//     $sql = get_sql_for_empl_payslip_list($_POST['from_date'], $_POST['to_date'], $_POST['empl_id']);
//     $results = db_query($sql, "could not get employee list");
    
//     $success_results = array();
//     //2. Iterate through the employee list.
//     while($result = db_fetch_assoc($results)) {
//         //3. If the employee has been selected in the UI for payslip payout.
//         if ($_SESSION['selected_psa_emp'][$result['ps_id']] == 1 && !is_approved_payslip($result['ps_id']))
//             return false;
//         if (is_paid_salary($result['ps_id'])) return false;
//     }
    
    return true;
}

// ------------------------------------------------------------------------------------------------
start_form();
start_table(TABLESTYLE_NOBORDER);
start_row();
// weeks_list(_("Select Week:"), 'week_no', null, true);
date_cells(_("From:"), 'from_date', '', null, - 7);
date_cells(_("To:"), 'to_date', '', null, + 1);
// end_row();

// start_row();
responsibility_type_list_cells(_("Responsibility:"), 'resp_type', null, 
        _('All Types'), false);
employee_list_cells(_("Employee: "), 'empl_id', null, _('All Employees'), false);
submit_cells('RefreshInquiry', _("List Employees"), '', _('List Employees'), 
        'default');

end_row();

end_table();

$selected_id = - 1;

function employee ($row)
{
    return "(" . $row["empl_code"] . ") " . $row["empl_name"];
}

function resp ($row)
{
    return $row["description"];
}

function job ($row)
{
    return $row["description"];
}

function generated_on ($row)
{
    return sql2date($row["date_generated"]);
}

function approved_on ($myrow)
{
    return sql2date($myrow["date_approved"]);
}

function payout_on ($myrow)
{
    return sql2date($myrow["date_paid"]);
}

function ps_view ($row)
{
    if ($row["ps_id"])
        return get_ps_view_str($row["ps_id"]);
    else
        return "";
}


function rec_checkbox ($row)
{
    if ($row["ps_id"]) {
        $name = "rec_" . $row['ps_id'];
        $hidden = 'last[' . $row['ps_id'] . ']';
        $value = $_SESSION['selected_psa_emp'][$row['ps_id']];
        return checkbox(null, $name, $value, true, _('Select this employee')) .
                 hidden($hidden, $value, false);
    } else {
        return "";
    }
}

// Update the session value if respective checkbox value has changed.
function change_tpl_flag ($ps_id)
{
    global $Ajax;
    
    $approval_value = check_value("rec_" . $ps_id);
    
    $_SESSION['selected_psa_emp'][$ps_id] = $approval_value;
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

function uncheck_session ($fromdate, $todate, $emplid, $resp_type=null)
{
    $sql = get_sql_for_empl_payslip_list($fromdate, $todate, $emplid, 
            $resp_type);
    $results = db_query($sql, "could not get employee list");
    
    while ($result = db_fetch_assoc($results)) {
        $_SESSION['selected_psa_emp'][$result['ps_id']] = 0;
    }
    unset($_SESSION['selected_psa_emp']);
}

if (isset($_POST['RefreshInquiry'])) {
    uncheck_session($_POST['from_date'], $_POST['to_date'], $_POST['empl_id'], 
            $_POST['resp_type']);
    $Ajax->activate('empl_info');
}

if (isset($_POST['SelectAll'])) {
    $selected_count = 0;
    $sql = get_sql_for_empl_payslip_list($_POST['from_date'], $_POST['to_date'], 
            $_POST['empl_id'], $_POST['resp_type']);
    $results = db_query($sql, "could not get employee list");
    
    while ($result = db_fetch_assoc($results)) {
        if ($result["ps_id"]) {
            $_SESSION['selected_psa_emp'][$result['ps_id']] = 1;
            $selected_count++;
        }
    }
    display_notification($selected_count . _(" Payslips Selected."));
    $Ajax->activate('empl_info');
}
if (isset($_POST['UnSelectAll'])) {
    $selected_count = 0;
    if(isset($_SESSION['selected_psa_emp']) && !empty($_SESSION['selected_psa_emp'])) {
        foreach($_SESSION['selected_psa_emp'] as $key=>$value){
            if ($_SESSION['selected_psa_emp'][$key] == 1) {
                $_SESSION['selected_psa_emp'][$key] = 0;
                $selected_count++;
            }
        }
    }
    display_notification($selected_count . _(" Payslips Un-Selected."));
    $Ajax->activate('empl_info');
    
    
    
//     uncheck_session($_POST['from_date'], $_POST['to_date'], $_POST['empl_id'], 
//             $_POST['resp_type']);
//     $Ajax->activate('empl_info');
}

// ------------------------------------------------------------------------------------------------
div_start('empl_info');
$sql = get_sql_for_empl_payslip_list($_POST['from_date'], $_POST['to_date'], 
        $_POST['empl_id'], $_POST['resp_type']); // This
                                                                                                                              // list
start_outer_table("style='border:1px solid #cccccc;' width=95%");
display_heading("Employees");
echo "<td width=50% align='right'>";
submit('SelectAll', _("Select All&nbsp;"), true, false, true);
echo "</td><td width=50% align='right'>";
submit('UnSelectAll', _("UnSelect All"), true, false, true);

end_outer_table(0, false);

$cols = array(
        _("Employee") => array(
                'fun' => 'employee',
                'ord' => ''
        ),
        _("Job") => array(
                'fun' => 'job'
        ),
        _("Generated") => array(
                'fun' => 'generated_on'
        ),
        _("Approved") => array(
                'fun' => 'approved_on'
        ),
        _("Payout") => array(
                'fun' => 'payout_on'
        ),
        array(
                'insert' => true,
                'fun' => 'ps_view'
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
submit_cells('approve', _("Approve Payslip"), true, false);
submit_cells('revoke_approve', _("Revoke Approve"), true, false);
end_row();
end_table();

start_table();
start_row();
bank_accounts_list_cells(_("From Bank Account:"), 'bank_account', null, false);
date_cells(_("Pay Out Date:"), 'pay_date', '', null);
submit_cells('payout', _("Payout"), true, false);
end_row();
end_table();


//start_cell();
//submit_center('approve', _("Approve Payslip"), true, false);
//end_cell();
//br(1);
//start_cell();
//submit_center('revoke_approve', _("Revoke Approve"), true, false);
//end_cell();
//end_row();
//end_table();


//br(1);
//start_row();
//bank_accounts_list_row(_("From Bank Account:"), 'bank_account', null, false);
//end_row();

//submit_center('payout', _("Payout"), true, false);
//end_row();
//end_table();

end_form();

// ---------------------------------------------------------------------------------------------

end_page();

?>
