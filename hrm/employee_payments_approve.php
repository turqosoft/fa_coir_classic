<?php
/**********************************************************************
 * YIS::Added::17012017::Ticket#137::HCM&Payroll Enhancements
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
    if (! check_data_for_approve())
        return;
        $sql = get_sql_for_empl_misc_pay($_POST['salary_week'], $_POST['salary_year'],$_POST['empl_id'], $_POST['resp_type']);
        $results = db_query($sql, "Cannot get payment list");
        begin_transaction();
        //2. Iterate through the employee list.
        while($result = db_fetch_assoc($results)) {
            //3. If the employee has been selected in the UI.
            if ($_SESSION['selected_employee'][$result['empl_id']] == 1)
            {
                //Check if the record is already approved
                if (is_approved_misc_payto_employee($result['id']))
                {
                    display_error(_('Payments could not be approved. Uncheck already approved paymets.'));
                    return;
                } else {
                    $trans = approve_misc_payto_employee($result['id']);
                    
                    if (!$trans)
                    {
                        display_error(_('Payments could not be approved.'));
                        return;
                    }
                }
            }
        }
        commit_transaction();
        display_notification(_('Selected payments approved successfully.'));
}

function handle_undo ()
{
    global $Ajax;
    
    if (!check_selected()) {//Check if atleast one employee has been selected.
        display_error(_("Select atleast one record for processing."));
        return;
    }
    
    $sql = get_sql_for_empl_misc_pay($_POST['salary_week'], $_POST['salary_year'],$_POST['empl_id'], $_POST['resp_type']);
    $results = db_query($sql, "Cannot get payment list");
    
    begin_transaction();
    //2. Iterate through the employee list.
    while($result = db_fetch_assoc($results)) {
        //3. If the employee has been selected in the UI.
        if ($_SESSION['selected_employee'][$result['empl_id']] == 1)
        {
            //Check if the record is already approved
            if (is_approved_misc_payto_employee($result['id']) && !is_paid_misc_payto_employee($result['id']))
            {
                $trans = undo_approve_misc_payto_employee($result['id']);
                if (!$trans)
                {
                    display_error(_('Approved payments could not be undone.'));
                    return;
                }
            }
        }
    }
    commit_transaction();
    
    uncheck_session($_POST['from_date'], $_POST['to_date'], $_POST['empl_id']);
    $Ajax->activate('empl_info');
    display_notification(_('Selected approved payments undone successfully.'));
}


// ---------------------------------------------------------------------------------------------
//Check if atleast one record has been selected for processing
function check_selected()
{
    //Check if atleast on record has been selected for processing.
    $sql = get_sql_for_empl_misc_pay($_POST['salary_week'], $_POST['salary_year'],$_POST['empl_id'], $_POST['resp_type']);
    $results = db_query($sql, "Cannot get payment list");
    
    //2. Iterate through the employee list.
    while($result = db_fetch_assoc($results)) {
        //3. If the employee has been selected in the UI.
        if ($_SESSION['selected_employee'][$result['empl_id']] == 1)
        {
            error_log("Selected " . $result['empl_id']);
            return true;
        }
    }
    return false;//None of the record has been selected, so return false
}

function check_data_for_approve ()
{
    $input_error = 0;
    
    if (!check_selected()) {//Check if atleast one employee has been selected.
        $input_error = 1;
        display_error(_("Select atleast one record for processing."));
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
weeks_list(_("Salary Week:"), 'salary_week');
year_list(_("Salary Year:"), 'salary_year');
responsibility_type_list_cells(_("Responsibility:"), 'resp_type', null, _('All Types'), false);
employee_list_cells(_("Employee: "), 'empl_id', null, _('All Employees'), false);
submit_cells('RefreshInquiry', _("List Employees"), '', _('List Employees'), 'default');

end_row();
end_table();

$selected_id = - 1;

function employee ($row)
{
    return "(" . $row["empcode"] . ") " . $row["empname"];
}

function wage_type ($row)
{
    return $row["wagetype"];
}

function rate ($row)
{
    return $row["rate"] . "%";
}

function fixed_amount ($row)
{
    return $row["fixed_amount"];
}

function advance ($row)
{
    if ($row["advance"] == 1)
        return "YES";
        else
            return "NO";
}

function pay_week ($row)
{
    return $row["payslip_week"];
}

function amount ($row)
{
    return $row["payment_amount"];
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
    $sql = get_sql_employee_list($emplid);
    $results = db_query($sql, "could not get employee list");
    
    while ($result = db_fetch_assoc($results)) {
        $_SESSION['selected_employee'][$result['empl_id']] = 0;
    }
}

if (isset($_POST['RefreshInquiry'])) {
    uncheck_session($_POST['empl_id']);
    $Ajax->activate('empl_info');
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

$sql = get_sql_for_empl_misc_pay($_POST['salary_week'], $_POST['salary_year'],$_POST['empl_id'], $_POST['resp_type']); 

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
        _("Type") => array(
                'fun' => 'wage_type'
        ),
        _("Rate") => array(
                'fun' => 'rate'
        ),
        _("Fixed Amount") => array(
                'fun' => 'fixed_amount'
        ),
        _("Advance") => array(
                'fun' => 'advance'
        ),
        _("Pay Week") => array(
                'fun' => 'pay_week'
        ),
        _("Amount") => array(
                'fun' => 'amount'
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
submit_center('submit', _("Approve Selected Payments"), true, false);
br(1);
submit_center('undo', _("Undo Approvals"), true, false);
end_row();
end_table();


end_form();

// ---------------------------------------------------------------------------------------------

if (get_post('submit'))
    handle_submit();
if (get_post('undo'))
    handle_undo();

// ------------------------------------------------------------------------------------------------

end_page();

?>
