<?php
/**********************************************************************
 Copyright (C) YIS.
 YIS::Added::18022016::Employee Listing
 ***********************************************************************/
$page_security = 'SA_EMPVIEW';
$path_to_root = "../..";

include_once($path_to_root . "/includes/db_pager.inc");
include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/sales/includes/sales_ui.inc");

if (!@$_GET['popup'])
{
	$js = "";
	if ($use_popup_windows)
		$js .= get_js_open_window(900, 500);
	if ($use_date_picker)
		$js .= get_js_date_picker();
	page(_($help_context = "Employee Listing"), isset($_GET['empl_id']), false, "", $js);
}

if (isset($_GET['ticket_id']))
{
	$_POST['ticket_id'] = $_GET['ticket_id'];
}

//------------------------------------------------------------------------------------------------

if (!@$_GET['popup'])
	start_form();
start_table(TABLESTYLE_NOBORDER);
start_row();

text_cells("Name:", 'empl_name', null, 20, 50);
text_cells("Employee ID:", 'empl_code', null, 10, 10);
text_cells("Mobile:", 'mobile', null, 15, 10);

responsibility_type_list_cells(_ ( "Department:"), 'dept', null, "Select a department");
responsibility_list_cells(_ ( "Job:"), 'resp_type', null, "Select a job type");

// if (!@$_GET['popup'])
// 	crm_customers_list_cells ( _ ( "Select a customer:" ), 'cust_ref', null, "Select a customer", true, false, !@$_GET['popup'] );

// crm_ticket_status_list_cells("Ticket Status:", 'ticket_status', null, "Select a status", false);

// date_cells(_("From:"), 'TransAfterDate', '', null, -30);
// date_cells(_("To:"), 'TransToDate', '', null);

submit_cells('RefreshInquiry', _("Search"),'',_('Refresh Inquiry'), 'default');
end_row();
end_table();

//------------------------------------------------------------------------------------------------
function empl_code($row)
{
	return $row["empl_code"];
}
function empl_name($row)
{
	return $row["empl_name"];
}
function dob($row)
{
	return $row["date_of_birth"];
}
function age($row)
{
	return $row["age"];
}
function mobile($row)
{
	return $row["mobile_phone"];
}
function email($row)
{
	return $row["email"];
}
function doj($row)
{
	return $row["date_of_join"];
}
function job($row)
{
	return $row["job"];
}
function dept($row)
{
	return $row["dept"];
}
// function designation($row)
// {
// 	//return $row["designation"];
// 	return get_designation($row["designation"]);
// }
// function supervisor($row)
// {
// 	return get_employee_name($row["supervisor"]);
// }

function get_employee_name($employee_id)
{
	$employee_row = get_emp($employee_id);
	if ($employee_row["empl_name"])
		return $employee_row["empl_name"];
	else return "";
}

function get_sql_for_employee_inquiry()
{
// 	$date_after = date2sql($_POST['TransAfterDate']);
// 	$date_to = date2sql($_POST['TransToDate']);

// 	$sql = "SELECT empl.*, dept.dept_description, desig.desig_description, grade.grade_description, supervisor.empl_name 
// 			FROM " .TB_PREF."empl_info empl, " .TB_PREF."hrm_department dept," .TB_PREF."hrm_designation desig," .TB_PREF."hrm_grade grade
// 					," .TB_PREF."empl_info supervisor
// 					WHERE dept.id = empl.department AND desig.id = empl.designation AND grade.id = empl.grade AND supervisor.empl_id = empl.empl_id";
    $sql = "SELECT empl.*, jr.description as job, rt.description as dept
			FROM " .TB_PREF."employee empl, ".TB_PREF."job_responsibilities jr,".TB_PREF."responsibility_types rt WHERE jr.id = empl.resp_id AND 
			        rt.id = jr.resp_type_id";
    
    if ($_POST['empl_name'])
        $sql .= " AND empl.empl_name LIKE " . db_escape($_POST['empl_name'] . '%');
    
	
	if ($_POST['empl_code'])
		$sql .= " AND empl.empl_code LIKE " . db_escape($_POST['empl_code'] . '%');
	
		if ($_POST['mobile'])
		    $sql .= " AND empl.mobile_phone LIKE " . db_escape($_POST['mobile'] . '%');

		    if ($_POST['dept'])
		        $sql .= " AND rt.id = " . db_escape($_POST['dept']);
		    
		    if ($_POST['resp_type'])
		        $sql .= " AND empl.resp_id = " . db_escape($_POST['resp_type']);
		    
		        error_log(sprintf(_("YIS::employee_inquiry.php::get_sql_for_employee_inquiry()::SQL:: %s "), $sql));

// 	//error_log(sprintf(_("YIS::trouble_tickets_db.inc::get_sql_for_troubleticket_inquiry()::Customer***:: %s "), $_POST['cust_ref']));
// 	if ($_POST['cust_ref'])
// 	{
// 		$myrow = get_regcustomer_by_ref($_POST['cust_ref']);
// 		$sql .= " AND ctt.customer_code = " . $myrow["cust_code"];
// 	}
// 	if ($_POST['ticket_status'])
// 	{
// 		$sql .= " AND ctt.status = " . $_POST['ticket_status'];
// 	}

	return $sql;
}


//--------------------------------------------------------------------------------------------------
//error_log(sprintf(_("YIS::troubleticket_inquiry.php::::inside:: %s "), "Inside"));
$sql = get_sql_for_employee_inquiry();
$cols = array(
		_("ID#") => array('fun'=>'empl_code', 'ord'=>''),
		_("Name") => array('fun'=>'empl_name', 'ord'=>''),
		_("DOB") => array('type'=>'date', 'fun'=>'dob'),
		_("Age") => array('fun'=>'age', 'ord'=>''),
		_("Mobile") => array('fun'=>'mobile'),
		_("E-Mail") => array('fun'=>'email'),
		_("DOJ") => array('type'=>'date', 'fun'=>'doj'),
        _("Department") => array('fun'=>'dept'),
        _("Job") => array('fun'=>'job'),
		
// 		_("Grade") => array('fun'=>'grade'),
// 		_("Department") => array('fun'=>'department'),
// 		_("Designation") => array('fun'=>'designation'),
// 		_("Supervisor") => array('fun'=>'supervisor')
		//_("") => array('insert'=>true, 'fun'=>'appointment_link')
);
$table =& new_db_pager('empl_tbl', $sql, $cols);
$table->width = "85%";

display_db_pager($table);

if (!@$_GET['popup'])
{
	end_form();
	end_page(@$_GET['popup'], false, false);
}
//--------------------------------------------------------------------------------------------------



?>