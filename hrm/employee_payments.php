<?php
/**********************************************************************
 * YIS::Added::17012017::Ticket#137::HCM&Payroll Enhancements
 * 20032019::Ticket#948: Payroll Implementation - Show tabular view of already setup payments
 * 26032019::Ticket#1040: Ability to enter hours worked in Timesheetq
 ***********************************************************************/
$page_security = 'SA_PYMTEMP';
$path_to_root = "..";

include ($path_to_root . "/includes/db_pager.inc");
include_once ($path_to_root . "/includes/session.inc");

include_once ($path_to_root . "/includes/date_functions.inc");
include_once ($path_to_root . "/includes/ui.inc");
include_once ($path_to_root . "/includes/data_checks.inc");

include_once ($path_to_root . "/hrm/payslip_db.inc");
include_once ($path_to_root . "/hrm/employee_db.inc");
include_once ($path_to_root . "/hrm/timesheet_db.inc");

include_once ($path_to_root . "/hrm/manage/wage_types_db.inc");
include_once ($path_to_root . "/admin/db/users_db.inc");

$js = "";
if ($use_popup_windows)
    $js .= get_js_open_window(800, 500);
if ($use_date_picker)
    $js .= get_js_date_picker();

add_js_file('reconcile.js');

page(_($help_context = "Payments To Employees"), false, false, "", $js);

// ---------------------------------------------------------------------------------------------
function handle_submit ()
{
    global $Ajax;
    
    /*
     * Check if atleast one employee is selected
     */
    if (! check_emp_selected()) { // Check if atleast one employee has been selected.
        display_error(_("Select atleast one employee."));
        return;
    }
    
//     if (! check_data())
//         return;
    $sql = get_sql_employee_list($_POST['empl_id']);
    $results = db_query($sql, "could not get employee list");
    begin_transaction();
    // 2. Iterate through the employee list.
    while ($result = db_fetch_assoc($results)) {
        // 3. If the employee has been selected in the UI for payslip approval
        // revoke.
        if ($_SESSION['selected_employee'][$result['empl_id']] == 1) {
            $gross_salary = 0;
            $rate = 0;
            $fixed_amount = 0;
            $calculated_pay = 0;
            
            // Calculate the amount to be paid if rate is > 0
            if (($_POST['rate'] && input_num('rate') > 0)) {
                $gross_salary = $result['gross'];
                $rate = $_POST['rate'];
                $calculated_pay = $gross_salary * .01 * $rate;
            }
            if ($_POST['fixed_amount'] && input_num('fixed_amount') > 0) {
                $fixed_amount = input_num('fixed_amount');
                $calculated_pay += $fixed_amount;
            }
            
            $trans = misc_payto_employee($result['empl_id'],
                    $_POST['salary_week'], $_POST['salary_year'],
                    $_POST['wage_type'], input_num('rate'),
                    $_POST['fixed_amount'] ? input_num('fixed_amount') : 0,
                    $calculated_pay, $_POST['advance']);
        }
    }
    commit_transaction();
    
    if (! $trans)
        display_notification(_('Payments cannot be processed.'));
    else {
        // $Ajax->activate('empl_info');
        // meta_forward($_SERVER['PHP_SELF'],
        // "AddedID=".$trans[0]."&JE=".$trans[1]);
        // meta_forward($_SERVER['PHP_SELF']);
        uncheck_session($_POST['empl_id']);
        //$Ajax->activate('empl_info');
        display_notification(_('Payments processed successfully.'));
//         $Ajax->activate('empl_info');
//         $Ajax->activate('setpayments');
        
    }
    // $trans = generate_paslip($_POST['date'], $_POST['ref'], $_POST['memo_']);
    
    // meta_forward($_SERVER['PHP_SELF'],
// "AddedID=".$trans[0]."&JE=".$trans[1]);
}

function handle_undo ()
{
    global $Ajax;
    
    if (! check_undo_data())
        return;
    
    $sql = get_sql_employee_list($_POST['empl_id']);
    $results = db_query($sql, "could not get employee list");
    begin_transaction();
    // 2. Iterate through the employee list.
    while ($result = db_fetch_assoc($results)) {
        // 3. If the employee has been selected in the UI for payslip approval
        // revokation.
        if ($_SESSION['selected_employee'][$result['empl_id']] == 1) {
            $trans = undo_misc_payto_employee($result['empl_id'],
                    $_POST['salary_week'], $_POST['salary_year'],
                    $_POST['wage_type']);
        }
    }
    commit_transaction();
    
    if (! $trans) {
        display_notification(_('Payments could not be undone.'));
    } else {
        uncheck_session($_POST['empl_id']);
//         $Ajax->activate('empl_info');
//         $Ajax->activate('setpayments');
        display_notification(_('Payments undone.'));
    }
}

// ---------------------------------------------------------------------------------------------
/*
 * Check if atleast one employee has been selected.
 */
function check_emp_selected ()
{
    $selected = false;
    $sql = get_sql_employee_list($_POST['empl_id']);
    $results = db_query($sql, "could not get employee list");
    
    // 2. Iterate through the employee list.
    while ($result = db_fetch_assoc($results)) {
        // 3. If the employee has been selected in the UI for payslip approval
        // revokation.
        if ($_SESSION['selected_employee'][$result['empl_id']] == 1) {
            $selected = true;
        }
    }
    return $selected;
}

/*
 * Check if payment has already been generated for the combination.
 */
function check_generated ()
{
    $selected = false;
    $sql = get_sql_employee_list($_POST['empl_id']);
    $results = db_query($sql, "could not get employee list");
    
    // 2. Iterate through the employee list.
    while ($result = db_fetch_assoc($results)) {
        // 3. If the employee has been selected in the UI for payslip approval
        // revokation.
        if ($_SESSION['selected_employee'][$result['empl_id']] == 1) {
            // Check if the selected payment has already been generated for this
            // employ for this period
            $result1 = get_misc_pay($result['empl_id'], $_POST['wage_type'],
                    $_POST['salary_week']);
            if (db_num_rows($result1) > 0) {
                $selected = true;
            }
        }
    }
    return $selected;
}

/*
 * Check if payment has already been approved for the combination.
 */
function check_approved ()
{
    $approved = false;
    $sql = get_sql_employee_list($_POST['empl_id']);
    $results = db_query($sql, "could not get employee list");
    
    // 2. Iterate through the employee list.
    while ($result = db_fetch_assoc($results)) {
        // 3. If the employee has been selected in the UI for payslip approval revokation.
        if ($_SESSION['selected_employee'][$result['empl_id']] == 1) {
            // Check if the selected payment has already been generated for this employ for this period
            $result1 = get_misc_pay($result['empl_id'], $_POST['wage_type'], $_POST['salary_week']);
            if (db_num_rows($result1) > 0) {
                // Check if atleast one payment in the seleted list has been approved
                $row = db_fetch($result1);
                if ($row["approved"] == 1)
                    return true;
            }
        }
    }
    return $approved;
}

function check_undo_data ()
{
    $input_error = 0;
    
    $current_week_no = get_week_no(Today());
//     if ($_POST['salary_week'] <= $current_week_no) // Check if salary week is greater than the current week
//     {
//         $input_error = 1;
//         display_error(_('Salary week should be greater than current week.'));
//         set_focus('salary_week');
//         return false;
//     } else 
    if (! check_emp_selected()) { // Check if atleast one employee has been selected.
            $input_error == 1;
            display_error(_("Select atleast one employee."));
            set_focus('rate');
    } else if (check_approved()) { // Check if atleast one payment has been approved.
                $input_error == 1;
                display_error( _("Payment has already been approved for all/some of the selected employees."));
                set_focus('rate');
    }
    
    if ($input_error == 1)
        return false;
    else
        return true;
}

function check_data ()
{
    $input_error = 0;
    
    $current_week_no = get_week_no(Today());
    if ($_POST['salary_week'] <= $current_week_no) // Check if salary week is greater than the current week
    {
        $input_error = 1;
        display_error(_('Salary week should be greater than current week.'));
        set_focus('salary_week');
        return false;
    } else 
        if (! check_num('rate', 0)) {
            $input_error = 1;
            display_error(_("The rate must be numeric."));
            set_focus('rate');
        } else 
            if (! check_num('fixed_amount', 0)) {
                $input_error = 1;
                display_error(_("The fixed amount must be numeric."));
                set_focus('fixed_amount');
            } else 
                if (input_num('fixed_amount') <= 0 && input_num('rate') <= 0) {
                    $input_error = 1;
                    display_error(
                            _("Either rate or fixed amount to be provided."));
                    set_focus('rate');
                } else 
                    if (! check_emp_selected()) { // Check if atleast one employee has been selected.
                        $input_error = 1;
                        display_error(_("Select atleast one employee."));
                        set_focus('rate');
                    } else 
                        if (check_generated()) { // Check if the same pay same employees.
                            $input_error = 1;
                            display_error(_("Payment has already been generated for all/some of the selected employees."));
                            set_focus('rate');
                        }
    
    if ($input_error == 1)
        return false;
    else
        return true;
}

// ------------------------------------------------------------------------------------------------
start_form();
start_table(TABLESTYLE_NOBORDER);
start_row();
// weeks_list(_("Select Week:"), 'week_no', null, true);
date_cells(_("From:"), 'from_date', '', null, - 7);
date_cells(_("To:"), 'to_date', '', null, + 10);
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

function net_amount ($row)
{
    return $row["net_salary"];
}

function gross ($row)
{
    //Get the total number of unique timesheet days for this employee between these days.
    $gross_amount = get_gross($_POST['from_date'], $_POST['to_date'],
            $row['empl_id']);
    return $gross_amount;
}

function work_days ($row)
{
    $work_days = get_timesheet_days($_POST['from_date'], $_POST['to_date'], $row['empl_id']);
    return $work_days;
}

//26032019::Ticket#1040: Ability to enter hours worked in Timesheet
function work_hours ($row)
{
    $work_days = get_timesheet_hours($_POST['from_date'], $_POST['to_date'], $row['empl_id']);
    return $work_days;
}

// function deduction ($row)
// {
// return $row["deduction"];
// }
function pay_view ($row)
{
    // Check if any payment has been generated for the employee for the selecte
    // period
    $employee = $row["emplid"];
    
    // error_log(sprintf(_("YIS::employee_payments.php::pay_view()::from_date::
    // %s -- to_date:: %s -- employee:: %s"), $_POST['from_date'],
    // $_POST['to_date'], $employee));
    
    $result = get_misc_pay_between($_POST['from_date'], $_POST['to_date'],
            $employee);
    if (db_num_rows($result) > 0) {
        return get_mp_view_str($_POST['from_date'], $_POST['to_date'], $employee);
    } else {
        return '';
    }
}

//
// This function can be used directly in table pager
// if we would like to change page layout.
//
function rec_checkbox ($row)
{
    $name = "rec_" . $row['empl_id'];
    $hidden = 'last[' . $row['empl_id'] . ']';
    // $value = $row['approved'] != 0;
    $value = $_SESSION['selected_employee'][$row['empl_id']];
    // save also in hidden field for testing during 'Approval'
    return checkbox(null, $name, $value, true, _('Select this employee')) .
            hidden($hidden, $value, false);
}

//
// Update the session value if respective checkbox value has changed.
//
function change_tpl_flag ($emplid)
{
    global $Ajax;
    
    $approval_value = check_value("rec_" . $emplid);
    
    $_SESSION['selected_employee'][$emplid] = $approval_value;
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

function uncheck_session ($emplid)
{
    global $Ajax;
    $sql = get_sql_employee_list($emplid);
    $results = db_query($sql, "could not get employee list");
    
    while ($result = db_fetch_assoc($results)) {
        $_SESSION['selected_employee'][$result['empl_id']] = 0;
    }
    $Ajax->activate('_page_body');
    $Ajax->activate('empl_info');
}

function id($row)
{
    return $row['id'];
}
function employee_name($row)
{
    return get_empl_name($row['empl_id']);
}

function wage_type($row)
{
    $result =  get_wage_type($row['wage_type_id']);
    return $result['description'];
}
function rate($row)
{
    return $row['rate'];
}
function fixed_amount($row)
{
    return $row['fixed_amount'];
}
function payment_amount($row)
{
    return $row['payment_amount'];
}
function week($row)
{
    return $row['payslip_week'];
}
function year($row)
{
    return $row['payslip_year'];
}
function generated($row)
{
    return $row['date_generated'];
}
function approved($row)
{
    return $row['approved'] == 0 ? "NO" : "YES";
}
function approved_on($row)
{
    return $row['date_approved'];
}
function approved_by($row)
{
    $user_details = get_user($row['approved_by']);
    return $user_details["real_name"];
}
function paid($row)
{
    return $row['paid'] == 0 ? "NO" : "YES";
}
function date_paid($row)
{
    return $row['date_paid'];
}
//Show details of previous pay setup if already available.
function view_controls()
{
    display_heading("Payments Setup");
    
    $sql = get_sql_for_empl_misc_pay_view($_POST['from_date'], $_POST['to_date'], $_POST['empl_id'], $_POST['resp_type']);
    $cols = array(
            //_("Id") => array('fun'=>'id'),
            _("Employee") => array('fun'=>'employee_name'),
            _("Wage Type") => array('fun'=>'wage_type'),
            _("% of Gross") => array('fun'=>'rate', 'type'=>'amount'),
            _("Fixed Amt.") => array('fun'=>'fixed_amount', 'type'=>'amount'),
            _("Pay Amt.") => array('fun'=>'payment_amount', 'type'=>'amount'),
            _("Week") => array('fun'=>'week'),
            _("Year") => array('fun'=>'year'),
            _("Generated On") => array('fun'=>'generated', 'type'=>'date'),
            _("Approved") => array('fun'=>'approved'),
            _("Approved On") => array('fun'=>'approved_on', 'type'=>'date'),
            _("Approved By") => array('fun'=>'approved_by'),
            _("Paid") => array('fun'=>'paid'),
            _("Paid On") => array('fun'=>'date_paid', 'type'=>'date'),
    );
    $table =& new_db_pager('orders_tbl', $sql, $cols);
    $table->width = "80%";
    display_db_pager($table);
    
}

if (isset($_POST['RefreshInquiry'])) {
    uncheck_session($_POST['empl_id']);
//     $Ajax->activate('empl_info');
//     $Ajax->activate('setpayments');
}

if (isset($_POST['SelectAll'])) {
    // Iterate through all employees and set as selected and store in session
    $sql = get_sql_employee_list($_POST['empl_id']);
    $results = db_query($sql, "could not get employee list");
    
    while ($result = db_fetch_assoc($results)) {
        $_SESSION['selected_employee'][$result['empl_id']] = 1;
    }
}
if (isset($_POST['UnSelectAll'])) {
    uncheck_session($_POST['from_date'], $_POST['to_date'], $_POST['empl_id']);
}

// ------------------------------------------------------------------------------------------------
div_start('empl_info');

$sql = get_sql_employee_list($_POST['empl_id']);

start_outer_table("style='border:1px solid #cccccc;' width=95%");
display_heading("Employees");
echo "<td width=50% align='right'>";
submit('SelectAll', _("Select All&nbsp;"), true, false, true);
echo "</td><td width=50% align='right'>";
submit('UnSelectAll', _("UnSelect All"), true, false, true);

end_outer_table(0, false);

$cols = array(
        // _("Requests") => array(
        // 'insert'=>true,
        // 'fun'=>'pay_view'
        // ),
        _("Employee") => array(
                'fun' => 'employee',
                'ord' => ''
        ),
        _("Gross") => array(
                'align' => 'right',
                'fun' => 'gross', 'type'=>'amount'
        ),
        _("Work Days") => array(
                'align' => 'center',
                'fun' => 'work_days'
        ),
        _("Work Hours") => array(
                'align' => 'center',
                'fun' => 'work_hours', 'type'=>'amount'
        ),
        // _("Deduction") => array(
        // 'fun' => 'deduction'
        // ),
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

div_start('price_details');
start_table(TABLESTYLE2);
start_row();
weeks_list(_("Salary Week:"), 'salary_week');
year_list(_("Salary Year:"), 'salary_year');
end_row();
wagetype_list_row(_("Payout Type:"), 'wage_type');
amount_row(_("Rate:"), 'rate', null, null, ' ' . "% of Gross");
// date_cells(_("Request Date:"), 'payment_date', '', null, 0);
// advance_payment_list_row(_("Payment Type:"), 'payment_type', null, "Select a
// payment type", true);
amount_row(_("Fixed Amount:"), 'fixed_amount', null);
yesno_list_row(_("Advance:"), 'advance');
end_table(1);

// submit_center('submit', _("Process Payment"), true, false);
// br(1);
// submit_center('undo', _("Undo Payment"), true, false);
div_end();

// br(1);

start_table();
start_row();
submit_cells('submit', _("Process Payment"), true, false);
submit_cells('undo', _("Undo Payment"), true, false);
end_row();
end_table();


end_form();

// ---------------------------------------------------------------------------------------------

if (get_post('submit'))
    handle_submit();
if (get_post('undo'))
    handle_undo();

// ------------------------------------------------------------------------------------------------
    echo(br(1));
    div_start('setpayments');
    view_controls();
    div_end();
    
end_page();

?>
