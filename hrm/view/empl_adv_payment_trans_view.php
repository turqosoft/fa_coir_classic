<?php
/**********************************************************************
 Copyright (C) YIS
 01042020::Bug #238- Wrong journal entries being posted while paying out advance payment(loan) to employees.
 ***********************************************************************/
$page_security = 'SA_HCMANALYTIC';
$path_to_root = "../..";

include ($path_to_root . "/includes/session.inc");

page(_($help_context = "Payslip For Adavance Salary"), true);

include_once ($path_to_root . "/includes/date_functions.inc");
include_once ($path_to_root . "/includes/ui.inc");

include_once ($path_to_root . "/hrm/payslip_db.inc");
include_once ($path_to_root . "/hrm/manage/responsibility_wagetype_db.inc");
include_once ($path_to_root . "/hrm/employee_advances_db.inc");

if (isset($_GET["trans_no"])) {
	$payment_id = $_GET["trans_no"];
}
if (isset($_GET["type_id"])) {
    $payment_type_id = $_GET["type_id"];
}


$result = get_advance_payment($payment_id);

if (db_num_rows($result) != 1)
	display_db_error("duplicate payslip found", "");
	
	$payslip = db_fetch($result);
	
	display_heading(_("Salary Advance Payslip # ") . $payment_id);
	
	echo "<br>";
	start_table(TABLESTYLE, "width=80%");
	
	$colspan1 = 3;
	$colspan2 = 6;
	
	/*
	 * Payslip Header
	 */
	start_row();
	label_cells(_("Employee"), $payslip['empl_name'],"class='tableheader2'", "colspan=5");
	end_row();
	start_row();
	if ($payslip['date_paid']) {
	    $paydate = sql2date($payslip['date_paid']);
	    $year = get_year($paydate);
	    $month = get_month_no($paydate);
	    $week = get_week_no($paydate);
	    label_cells(_("Year"), $year,"class='tableheader2'");
	    label_cells(_("Month"), $month,"class='tableheader2'");
	    label_cells(_("Week"), $week,"class='tableheader2'");
	} else {
	    label_cells(_("Year"), _("NA"),"class='tableheader2'");
	    label_cells(_("Month"), _("NA"),"class='tableheader2'");
	    label_cells(_("Week"), _("NA"),"class='tableheader2'");
	}
	end_row();
	
	start_row();
	label_cells(_("Generated On"), sql2date($payslip['date_request']), "class='tableheader2'");
	label_cells(_("Approved On"), sql2date($payslip['date_approved']), "class='tableheader2'");
	label_cells(_("Paid On"), sql2date($payslip['date_paid']), "class='tableheader2'");
	end_row();
	

	end_table(1);
	$total_amount = 0;
	
	/*
	 * Payslip Items
	 */
	
	$th = array("Payment Type", "Amount");
	display_heading2(_("Payment Details"));
	echo "<br>";
	start_table(TABLESTYLE, "width=80%");
	table_header($th);
	start_row();
	label_cell($payslip['paymenttype'], " align=left");
	label_cell(number_format2($payslip['amount'], user_price_dec()), " align=right");
	end_row();
	end_table(1);
	
	start_table(TABLESTYLE, "width=80%");
	
	start_row();
	label_cells(_("Total&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;"), number_format2($payslip['amount'], user_price_dec()),"class='tableheader2',align='right'");
	end_row();
	end_table(1);
	
	
	end_page(true, false, false, SA_TIMESHEETAPPROVE, $ps_id);
	?>