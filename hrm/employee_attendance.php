<?php
/**********************************************************************
 * 22112018::Ticket#948-Employee Attendance
 ***********************************************************************/
$page_security = 'SA_EMPATTENDANCE';
$path_to_root = "..";

include ($path_to_root . "/includes/db_pager.inc");
include_once ($path_to_root . "/includes/session.inc");

include_once ($path_to_root . "/includes/date_functions.inc");
include_once ($path_to_root . "/includes/ui.inc");
include_once ($path_to_root . "/includes/data_checks.inc");

include_once ($path_to_root . "/hrm/timesheet_db.inc");
include_once ($path_to_root . "/hrm/payslip_db.inc");

$js = "";
if ($use_popup_windows)
    $js .= get_js_open_window(800, 500);
if ($use_date_picker)
    $js .= get_js_date_picker();

page(_($help_context = "Employee Attendance"), false, false, "", $js);

// ------------------------------------------------------------------------------------------------
if (isset ( $_GET ['NewAttendance'] ))
{
    $current_month = get_month_no(date("d/m/Y"));
    $current_year = get_year(date("d/m/Y"));
    setupDefaultValues($current_month, $current_year);
}

$input_error = 0;
if (isset ( $_POST ['submit'] ))
{
    $year_value = $_POST ['year'];
    $month_value = $_POST ['month'];
    if (! check_num ( 'year', 0 )) {
        $input_error = 1;
        display_error ( _ ( "The Year Entered Must be Numeric." ) );
        set_focus ( 'year' );
    } else if ($_POST ['year'] == null) {
        $input_error = 1;
        display_error ( _ ( "The year Must be Valid ." ) );
        set_focus ( 'year' );
    } else if (strlen ( $year_value ) != 4 || $_POST ['year'] <= 2000) {
        $input_error = 1;
        display_error ( _ ( "The year Must be in Four Digits And Must Grater than 2000." ) );
        set_focus ( 'year' );
    }
    if ($input_error != 1)
    {
        $emp_list = get_employee_list ( $_POST ['month'], $_POST ['year'] );
        while ( $myrow = db_fetch ( $emp_list ) ) 
        { // chech if the record exists in 0_emp_attendance
            $exist = exists_attendance ( $myrow ['empl_id'], $month_value, $year_value ); // check for true or false
            if ($exist)
            {
                update_attendance ( $myrow ['empl_id'], $_POST ['month'], $year_value, $_POST [$myrow ['empl_id'] . 'work_days'], $_POST [$myrow ['empl_id'] . 'leave_days'], $_POST [$myrow ['empl_id'] . 'lop'] );
                $Ajax->activate('Employee_Listing');
                display_notification ( _ ( "The selected Attendance entry has been updated." ) );
            } else {
                insert_attendance ( $myrow ['empl_id'], $month_value, $year_value, $_POST [$myrow ['empl_id'] . 'work_days'], $_POST [$myrow ['empl_id'] . 'leave_days'], $_POST [$myrow ['empl_id'] . 'lop'] );
                $Ajax->activate('Employee_Listing');
                display_notification ( _ ( "The selected Attendance entry has been inserted." ) );
            }
        }
    }
}
// ------------------------------------------------------------------------------------------------
if (isset ( $_POST ['RefreshInquiry'] ))
{
    setupDefaultValues($_POST ['month'], $_POST ['year']);
//    $use_no_days_in_month = get_company_pref('use_days');
//    if ($use_no_days_in_month == 1)
//    {
//        $inp_date = '1/'.$_POST ['month'].'/'.$_POST ['year'];
//        $no_days_in_month = get_num_days_in_month($inp_date);
//        $d = $no_days_in_month;
//    } else {
//        $d = get_company_pref('no_days');
//        if ($d == null || $d == '') $d = 30;
//    }
    
//     $emp_list = get_employee_list ( $_POST ['month'], $_POST ['year'] );
//     while ( $myrow = db_fetch ( $emp_list ) )
//     {
//         if ($myrow ['work_days'] != null && $myrow ['work_days'] != '')
//         {
//             $_POST[$myrow ['empl_id'] . 'work_days'] = $myrow ['work_days'];
//         } else {
//             $_POST[$myrow ['empl_id'] . 'work_days'] = $d;
//         }
//         $_POST[$myrow ['empl_id'] . 'leave_days'] = $myrow ['leave_days'];
//         $_POST[$myrow ['empl_id'] . 'lop'] = $myrow ['lop'];
//     }
//     $Ajax->activate ( 'Employee_Listing' );
}

function setupDefaultValues($month=0,$year=0)
{
    global $Ajax;
    
    $use_no_days_in_month = get_company_pref('use_days');
    if ($use_no_days_in_month == 1)
    {
        $inp_date = '1/'.$month.'/'.$year;
        //$no_days_in_month = get_num_days_in_month($inp_date);
        $no_days_in_month = days_in_month($month, $year);
        $d = $no_days_in_month;
    } else {
        $d = get_company_pref('no_days');
        if ($d == null || $d == '') $d = 30;
    }
    $emp_list = get_employee_list ( $month, $year );
    while ( $myrow = db_fetch ( $emp_list ) )
    {
        if ($myrow ['work_days'] != null && $myrow ['work_days'] != '')
        {
            $_POST[$myrow ['empl_id'] . 'work_days'] = $myrow ['work_days'];
        } else {
            $_POST[$myrow ['empl_id'] . 'work_days'] = $d;
        }
        $_POST[$myrow ['empl_id'] . 'leave_days'] = $myrow ['leave_days'];
        $_POST[$myrow ['empl_id'] . 'lop'] = $myrow ['lop'];
    }
    $Ajax->activate ( 'Employee_Listing' );
}
// ------------------------------------------------------------------------------------------------
start_form();
start_table(TABLESTYLE_NOBORDER);
start_row();
$current_year =date("Y");

if (!isset($_POST['year'])) $_POST['year'] = $current_year;
text_cells ( _ ( "Year:" ), 'year', null, 4, 4 );

if (!isset($_POST['month'])) $_POST['month'] = date('m');
month_list_cells ( _ ( "Month:" ), 'month');

submit_cells ( 'RefreshInquiry', _ ( "List Entries" ), '', _ ( 'List Timesheet Entries' ), 'default' );
end_row();
end_table();
$emp_list = get_employee_list ( $_POST ['month'], $_POST ['year'] );

div_start ( 'Employee_Listing' );
start_table ( TABLESTYLE, "width=25%" );
$th = array (
        _ ( "Emp ID" ),
        _ ( "Name" ),
        _ ( "Days" ),
        _ ( "Leave" ),
        _ ( "LOP" )
);
table_header ( $th );
$k = 0; // row colour counter

while ( $myrow = db_fetch ( $emp_list ) )
{
    alt_table_row_color ( $k );
    label_cell ( $myrow ['empl_id'] );
    label_cell ( $myrow ['empl_name'] );
    
    if (!isset($_POST[$myrow ['empl_id'] . 'work_days']))
    {
        if ($myrow ['work_days'] > 0) $_POST[$myrow ['empl_id'] . 'work_days'] = $myrow ['work_days'];
        if ($myrow ['leave_days'] > 0) $_POST[$myrow ['empl_id'] . 'leave_days'] = $myrow ['leave_days'];
        if ($myrow ['lop'] != NULL && $myrow ['lop'] > 0) $_POST[$myrow ['empl_id'] . 'lop'] = $myrow ['lop'];
    }
    
    text_cells ( "", $myrow ['empl_id'] . 'work_days',null, 2, 2);
    text_cells ( "", $myrow ['empl_id'] . 'leave_days',null, 2, 2);
    text_cells ( "", $myrow ['empl_id'] . 'lop',null, 2, 2);
    
}
end_table ();

br();
submit_center ( 'submit', _ ( "Update Attendance" ), true, '', 'default' );

end_form();

end_page();

?>
