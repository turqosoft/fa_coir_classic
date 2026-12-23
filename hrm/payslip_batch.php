<?php
/**********************************************************************
 * YIS::Added::01012016::Ticket#137::HCM&Payroll Enhancements
 ***********************************************************************/
$page_security = 'SA_PAYSLIP';
$path_to_root = "..";

include ($path_to_root . "/includes/db_pager.inc");
include_once ($path_to_root . "/includes/session.inc");

include_once ($path_to_root . "/includes/date_functions.inc");
include_once ($path_to_root . "/includes/ui.inc");
include_once ($path_to_root . "/includes/data_checks.inc");

include_once ($path_to_root . "/hrm/payslip_db.inc");
include_once ($path_to_root . "/gl/includes/db/gl_db_trans.inc");
include_once ($path_to_root . "/hrm/manage/wage_types_db.inc");
include_once ($path_to_root . "/hrm/timesheet_db.inc");
include_once ($path_to_root . "/hrm/employee_db.inc");
include_once ($path_to_root . "/hrm/slabs_db.inc");


$js = "";
if ($use_popup_windows)
    $js .= get_js_open_window(800, 500);
if ($use_date_picker)
    $js .= get_js_date_picker();

add_js_file('reconcile.js');

page(_($help_context = "Payslip Generation"), false, false, "", $js);

// ------------------------------------------------------------------------------------------------
//---------------------------------------------------------------------------------------------
function handle_submit()
{
    if (!check_data())
    {
        return;
    }
    $trans_result = generate_payslip($_POST['from_date'], $_POST['to_date'], $_POST['empl_id']);
    
    if (sizeof($trans_result) > 0)
    {
        foreach ($trans_result as $key => $value)
        {
            $display_string = "Payslip# {$value} generated for employee id: {$key}";
            display_notification($display_string);
        }
    } else {
        display_notification(_('Payslips could not be generated. Check Timesheets.'));
    }
}

function handle_undo()
{
    global $Ajax;
    
    if (!check_payslips())
        return;
    $count = undo_payslip($_POST['from_date'], $_POST['to_date'], $_POST['empl_id']);
    if ($count == 0)
    {
        display_notification(_('Payslips could not be undone.'));
    } else {
    	uncheck_session($_POST['from_date'], $_POST['to_date'], $_POST['empl_id'],$_POST['resp_type']);
        $Ajax->activate('empl_info');
        display_notification($count . _(' Payslip/s undone.'));
    }
}

//---------------------------------------------------------------------------------------------
//21042020::Bug #245 - Payroll Issues related to Year not being used
function check_data()
{
    //Check if atleast one employee is selected for payslip generation
    $sql = get_sql_for_empl_payslip_list ( $_POST['from_date'], $_POST['to_date'], $_POST['empl_id'] );
    $results = db_query ( $sql, "could not get employee list" );
    $selected_count = 0;
    $selected_generated = 0;
    $week_no = get_week_no ( $_POST['to_date'] );
    $month_no = get_month_no ( $_POST['to_date'] );
    $year_no = get_year ( $_POST['to_date'] );
    
    while ( $result = db_fetch_assoc ( $results ) ) {
        if ($_SESSION ['selected_id'] [$result ['emplid']] == 1
            && ! payslip_generated ( $result ['emplid'], $week_no, $year_no ))
        {
            if (! payslip_generated ( $result ['emplid'], $week_no, $year_no ))
                $selected_count++;
            else 
                $selected_generated++;
            
            //Validate payment frequency - TBD
            //If Weekly from date and to date should be 7 days apart
            //If Monthly from date should be the 1st day of the month and 2 date should be last day of the month
            //If Quarterly from date and to date should be 3 months apart
            //If Half Yearly, from date and to date should be 6 months apart
            //If Annually, from date and to date should be 12 months apart
        }
    }
    if ($selected_generated > 0)//Selected an already generated payslip
    {
        display_error("Please select only pending employees for payslip generation.");
        return false;
    }
    if ($selected_count == 0)//Nothing selected
    {
        display_error("Please select atleast one employee for payslip generation.");
        return false;
    }
    return true;
}
//21042020::Bug #245 - Payroll Issues related to Year not being used
function check_payslips()
{
    //Check if atleast one employee is selected for payslip generation
    $sql = get_sql_for_empl_payslip_list ( $_POST['from_date'], $_POST['to_date'], $_POST['empl_id'] );
    $results = db_query ( $sql, "could not get employee list" );
    $selected_count = 0;
    $selected_generated = 0;
    $week_no = get_week_no ( $_POST['to_date'] );
    $month_no = get_month_no ( $_POST['to_date'] );
    $year_no = get_year ( $_POST['to_date'] );
    
    while ( $result = db_fetch_assoc ( $results ) ) {
        if ($_SESSION ['selected_id'] [$result ['emplid']] == 1)
        {
            $selected_count++;
            if (payslip_generated ( $result ['emplid'], $week_no, $year_no ))
                $selected_generated++;
        }
    }
    if ($selected_generated == 0)//Selected an already generated payslip
    {
        display_error("Please select at least one employee with generated payslip for undo.");
        return false;
    }
    if ($selected_count == 0)//Nothing selected
    {
        display_error("Please select atleast one employee for payslip undo.");
        return false;
    }
    return true;
}

if (get_post('submit'))
{
    handle_submit();
}
if (get_post('undo'))
{
    handle_undo();
}
    
    

// ------------------------------------------------------------------------------------------------
start_form();
start_table(TABLESTYLE_NOBORDER);
start_row();
date_cells(_("From:"), 'from_date', '', null, - 7);
date_cells(_("To:"), 'to_date', '', null, + 5);
responsibility_type_list_cells(_("Responsibility:"), 'resp_type', null, _('All Types'), false);
employee_list_cells(_("Employee: "), 'empl_id', null, _('All Employees'), false);
submit_cells('RefreshInquiry', _("List Employees"), '', 
        _('List Employees'), 'default');

end_row();
end_table();

$selected_id = -1;


function employee ($row)
{
    return "(" . $row["empl_code"] . ") " . $row["empl_name"];
}
function job ($row)
{
    return $row["description"];
}
function frequency ($row)
{
    global $payout_frequency;
    return $payout_frequency[$row["pay_frequency"]];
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
// This function can be used directly in table pager
// if we would like to change page layout.
function rec_checkbox ($row)
{
    $name = "rec_" . $row["emplid"];
    $hidden = 'last[' . $row["emplid"] . ']';
    $value = $_SESSION['selected_id'][$row["emplid"]];
    error_log("Setting value of " . $row["emplid"] . " to " . $value);
    // save also in hidden field for testing during 'Approval'
    return checkbox(null, $name, $value, true, _('Select this employee')) . hidden($hidden, $value, false);
}

// Update the session value if respective checkbox value has changed.
function change_tpl_flag ($empl_id)
{
    global $Ajax;
    
    $approval_value = check_value("rec_" . $empl_id);
    $_SESSION['selected_id'][$empl_id] = $approval_value;
    //update_timesheet_status($timesheet_id, $approval_value);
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

function uncheck_session($fromdate, $todate, $emplid, $resp_type)
{
    $sql = get_sql_for_empl_payslip_list($fromdate, $todate, $emplid, $resp_type);
    $results = db_query($sql, "could not get employee list");
    
    while($result = db_fetch_assoc($results)) {
        $_SESSION['selected_id'][$result['emplid']] = 0;
    }
}

if (isset($_POST['RefreshInquiry']))
{
	uncheck_session($_POST['from_date'], $_POST['to_date'],$_POST['empl_id'],$_POST['resp_type']);
    $Ajax->activate('empl_info');
}

if (isset($_POST['SelectAll']))
{
    //Iterate through all employees and set as selected and store in session
    //$_SESSION['selected_id'][$empl_id] = 1;
    $sql = get_sql_for_empl_payslip_list($_POST['from_date'], $_POST['to_date'], $_POST['empl_id'], $_POST['resp_type']);
    $results = db_query($sql, "could not get employee list");

    while($result = db_fetch_assoc($results)) {
        $_SESSION['selected_id'][$result['emplid']] = 1;
    }
}
if (isset($_POST['UnSelectAll']))
{
    uncheck_session($_POST['from_date'], $_POST['to_date'], $_POST['empl_id'], $_POST['resp_type']);
}


// ------------------------------------------------------------------------------------------------
div_start('empl_info');
$sql = get_sql_for_empl_payslip_list($_POST['from_date'], $_POST['to_date'], $_POST['empl_id'], $_POST['resp_type']);//This list provides only those having timesheet.

start_outer_table("style='border:1px solid #cccccc;' width=95%");
display_heading("Employees");
echo "<td width=50% align='right'>";
submit('SelectAll', _("Select All&nbsp;"), true, false,true);
echo "</td><td width=50% align='right'>";
submit('UnSelectAll', _("UnSelect All"), true, false,true);

end_outer_table(0, false);



$cols = array(
        _("Employee") => array(
                'fun' => 'employee',
                'ord' => ''
        ),
//         _("Responsibility") => array(
//                 'fun' => 'resp'
//         ),
        _("Job") => array(
                'fun' => 'job'
        ),
        _("Payment") => array(
                'fun' => 'frequency'
        ),
        _("Year") => array(
                'fun' => 'year'
        ),
        _("Month") => array(
                'fun' => 'month'
        ),
        _("Week") => array(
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
submit_cells('submit', _("Generate Payslip"), true, false);
submit_cells('undo', _("Undo Generated Payslip"), true, false);
end_row();
end_table();


end_form();
end_page();

?>
