<?php
/**********************************************************************
 Copyright (C) YIS.
 YIS::Added::18022016::Employee Salary payment history Listing - Not used as of now
 ***********************************************************************/
$page_security = 'SA_HCMANALYTIC';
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
	page(_($help_context = "Pay Details"), isset($_GET['empl_id']), false, "", $js);
}

if (isset($_GET['empl_id']))
{
	$_POST['empl_id'] = $_GET['empl_id'];
}

//------------------------------------------------------------------------------------------------


if (!@$_GET['popup'])
	start_form();
start_table(TABLESTYLE_NOBORDER);
start_row();

// text_cells("Ticket#", 'ticket_id', null, 10);

if (!@$_GET['popup'])
	employee_list_cells ( _ ( "Select an employee:" ), 'empl_id', null, "Select one", true, false, !@$_GET['popup'] );
	//crm_customers_list_cells ( _ ( "Select an employee:" ), 'cust_ref', null, "Select one", true, false, !@$_GET['popup'] );

hrm_year_list( _("Year:"), 'year', null);
hrm_months_list( _("Month:"), 'month', null);

// crm_ticket_status_list_cells("Ticket Status:", 'ticket_status', null, "Select a status", false);

// date_cells(_("From:"), 'TransAfterDate', '', null, -30);
// date_cells(_("To:"), 'TransToDate', '', null);

submit_cells('RefreshInquiry', _("Search"),'',_('Refresh Inquiry'), 'default');
end_row();
end_table();

//------------------------------------------------------------------------------------------------
function code($row)
{
	return $row["empl_code"];
}
function name($row)
{
	return $row["empl_name"];
}
function year($row)
{
	return $row["year"];
}
function month($row)
{
	return $row["month"];
}
function basic($row)
{
	return $row["basic"];
}
function da($row)
{
	return $row["da"];
}
function hra($row)
{
	return $row["hra"];
}
function conv($row)
{
	return $row["convey_allow"];
}
function other($row)
{
	return $row["edu_other_allow"];
}
function pf($row)
{
	return $row["pf"];
}
function lop($row)
{
	return $row["lop_amount"];
}

function ded($row)
{
	return $row["total_ded"];
}

function pay($row)
{
	return $row["total_net"];
}

function paid($row)
{
	return $row["date_of_pay"];
}

function get_employee_name($employee_id)
{
	$employee_row = get_emp($employee_id);
	if ($employee_row["empl_name"])
		return $employee_row["empl_name"];
	else return "";
}

function get_sql_for_pay_inquiry()
{
// 	$date_after = date2sql($_POST['TransAfterDate']);
// 	$date_to = date2sql($_POST['TransToDate']);

	$sql = "SELECT pay.*, empl.empl_name, empl.empl_code 
			FROM " .TB_PREF."empl_payslip pay, " .TB_PREF."empl_info empl 
					WHERE year = " . $_POST['year'] . " AND month = " . $_POST['month'] . " AND empl.empl_id = pay.empl_id";

	if ($_POST['empl_id'])
		$sql .= " AND pay.empl_id = " . $_POST['empl_id'];

	error_log(sprintf(_("YIS::salary_inquiry.php::get_sql_for_pay_inquiry()::SQL:: %s "), $sql));
	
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
$sql = get_sql_for_pay_inquiry();
$cols = array(
		_("ID#") => array('fun'=>'code', 'ord'=>''),
		_("Name") => array('fun'=>'name', 'ord'=>''),
		_("Year") => array('fun'=>'year', 'ord'=>''),
		_("Month") => array('fun'=>'month', 'ord'=>''),
		_("Basic") => array('fun'=>'basic'),
		_("DA") => array('fun'=>'da'),
		_("HRA") => array('fun'=>'hra'),
		_("Conveyance") => array('fun'=>'conv'),
		_("Other Allowances") => array('fun'=>'other'),
		_("PF") => array('fun'=>'pf'),
		_("LOP") => array('fun'=>'lop'),
		_("Deduction") => array('fun'=>'ded'),
		_("Net Pay") => array('fun'=>'pay'),
		_("Paid On") => array('type'=>'date', 'fun'=>'paid')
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