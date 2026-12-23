<?php
/**********************************************************************
 * YIS::Added::26112018::Ticket#948::HCM&Payroll Enhancements
 ***********************************************************************/
$page_security = 'SA_TIMESHEETAPPROVE';
$path_to_root = "..";

include ($path_to_root . "/includes/db_pager.inc");
include_once ($path_to_root . "/includes/session.inc");

include_once ($path_to_root . "/includes/date_functions.inc");
include_once ($path_to_root . "/includes/ui.inc");
include_once ($path_to_root . "/includes/data_checks.inc");
include_once ($path_to_root . "/includes/sysnames.inc");
include_once ($path_to_root . "/inventory/includes/db/items_category_db.inc");
include_once ($path_to_root . "/hrm/timesheet_db.inc");

$js = "";
if ($use_popup_windows)
    $js .= get_js_open_window(800, 500);
if ($use_date_picker)
    $js .= get_js_date_picker();

add_js_file('reconcile.js');

page(_($help_context = "Apporve Time Sheet"), false, false, "", $js);

//------------------------------------------------------------------------------------------------
if (isset($_POST['Approve']))
{
   $sql = get_sql_for_timesheet_list($_POST['from_date'], $_POST['to_date'],$_POST['empl_id']);
   $result = db_query($sql, "Could not get timesheet details for approval");
   while($row=db_fetch($result)) {
       if ($row['pay_slip'] > 0) continue;//Do not change status of payslip generated timesheets
       $timesheet_id = $row['id'] . "-" . $row['empl_id'];
       $approval_value = 1;
       update_timesheet_status($timesheet_id, $approval_value);
   }
}
if (isset($_POST['UnApprove']))
{
    $sql = get_sql_for_timesheet_list($_POST['from_date'], $_POST['to_date'],$_POST['empl_id']);
    $result = db_query($sql, "Could not get timesheet details for un approval");
    while($row=db_fetch($result)) {
        if ($row['pay_slip'] > 0) continue;//Do not change status of payslip generated timesheets
        $timesheet_id = $row['id'] . "-" . $row['empl_id'];
        $approval_value = 0;
        update_timesheet_status($timesheet_id, $approval_value);
    }
}
//------------------------------------------------------------------------------------------------
start_form();
start_table(TABLESTYLE_NOBORDER);
start_row();
date_cells(_("From:"), 'from_date', '', null);
date_cells(_("To:"), 'to_date', '', null);
employee_list_cells(_("Employee: "), 'empl_id', null,	_('All Employees'), false);
submit_cells('RefreshInquiry', _("List Entries"),'',_('List Timesheet Entries'), 'default');
end_row();
end_table();


function ts_date($row)
{
    return sql2date($row["job_date"]);
}
function ts_employee($row)
{
    return "(" . $row["empl_code"] . ") " . $row["empl_name"];
}

function category($row)
{
	$category = get_category_name($row["item_category"]);
	return $category;
}
function product($myrow)
{
    return ( $myrow["item_description"]);
}

function job($row)
{  $job_name = get_job_responsibility($row["job_id"]);
    return $job_name['description'];
}
	

function rec_checkbox($row)
{
    if ($row['pay_slip'] > 0) return " ";//Do not allow to change timesheet status for payslip generated timesheets
	$name = "rec_" .$row['id']."-".$row['empl_id'];
	$hidden = 'last['.$row['id']."-".$row['empl_id'].']';
	$value = $row['approved'] != 0;
    return checkbox(null, $name, $value, true, _('Approve this entry')). hidden($hidden, $value, false);
}

function change_tpl_flag($timesheet_id)
{
    global	$Ajax;
    
    $approval_value = check_value("rec_".$timesheet_id);
    update_timesheet_status($timesheet_id, $approval_value);
    
    return true;
}

function rate($row)
{
    return $row['job_rate'];
}
function rate_per($row)
{
    //global $ts_units_array;
    //return $ts_units_array[$row['rate_measure']];
    return $row['rate_measure'];
}
function contrib($row)
{
    return $row['contribution'];
}
function amount($row)
{
    return $row['pay_amount'];
}

function length($row)
{
    return $row['length'];
}
function width($row)
{
    return $row['width'];
}
function lw_unit($row)
{
    //global $ts_units_array;
    //return $ts_units_array[$row['dim_measure']];
    return $row['dim_measure'];
}
function quantity($row)
{
    return $row['quantity'];
}
function unit($row)
{
    global $ts_units_array;
    return $ts_units_array[$row['units']];
}


$id = find_submit_string('_rec_');
if ($id != -1)
    change_tpl_flag($id);

if (isset($_POST['Approve'])) {
    foreach ($_POST['last'] as $id => $value)
        if ($value != check_value('rec_' . $id))
            if (! change_tpl_flag($id))
                break;
    $Ajax->activate('_page_body');
}
    
//------------------------------------------------------------------------------------------------
$sql = get_sql_for_timesheet_list($_POST['from_date'], $_POST['to_date'],$_POST['empl_id']);

display_heading("Timesheet List");

$cols =
    array(
            _("Date") => array('fun'=>'ts_date', 'ord'=>''),
            _("Employee") => array('fun'=>'ts_employee', 'ord'=>''),
            _("Category") => array('fun'=>'category'),
            _("Product") => array('fun'=>'product'),
            
            _("Rate") => array('fun'=>'rate'),
            _("per") => array('fun'=>'rate_per'),
            
            _("Length") => array('fun'=>'length'),
            _("Width") => array('fun'=>'width'),
            _("Unit") => array('fun'=>'lw_unit'),
            
            _("Quantity") => array('align'=>'right', 'fun'=>'quantity'),
            _("Q Unit") => array('fun'=>'unit'),
            
            _("Job") => array('fun'=>'job'),
            _("Contribution %") => array('fun'=>'contrib'),
            _("Amount") => array('fun'=>'amount'),
            "Approved"=>array('align'=>'center', 'insert'=>true, 'fun'=>'rec_checkbox')
    );
$table = & new_db_pager('trans_tbl', $sql, $cols);

$table->width = "80%";
display_db_pager($table);

br(1);

submit_center_first('Approve', _("Approve All"));
submit_center_last('UnApprove', _("Un Approve All"));

end_form();

// ------------------------------------------------------------------------------------------------

end_page();

?>
