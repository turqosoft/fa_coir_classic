<?php
/*
 * YIS::Modified::Ticket#137::Payroll enhancements
 * YIS::Modified::Ticket#137::Payroll enhancements - Added Modify payslip
 * 19022019::Ticket#948: Payroll Implementation - SLABS
 */
class hrm_app extends application{
	var $apps;
	function hrm_app()	{
		$this->application("HRM", _($this->help_context = "Pay&roll"));
		$this->add_module(_("Transactions"));
// 		$this->add_lapp_function(0, _('Time Sheet_old'), 'hrm/timesheet.php', 'SA_TIMESHEET', MENU_TRANSACTION);
		
		$this->add_lapp_function(0, _('Time Sheet'), 'hrm/timesheet.php', 'SA_TIMESHEET', MENU_TRANSACTION);
		$this->add_lapp_function(0, _('Approve Time Sheet'), 'hrm/timesheet_approval.php', 'SA_TIMESHEETAPPROVE', MENU_TRANSACTION);
		
		$this->add_rapp_function(0, _('Pay Slip'), 'hrm/payslip_batch.php', 'SA_PAYSLIP', MENU_TRANSACTION);
		$this->add_rapp_function(0, _('Modify Pay Slip'), 'hrm/payslip_list.php', 'SA_PAYSLIPMODIFY', MENU_TRANSACTION);
		$this->add_rapp_function(0, _('Approve Pay Slip & Payout'), 'hrm/payslip_approve.php', 'SA_PAYSLIPAPPROVE', MENU_TRANSACTION);
		$this->add_rapp_function(0, _('Payment Advances'), 'hrm/employee_advances.php', 'SA_PYMTADV', MENU_TRANSACTION);
		$this->add_rapp_function(0, _('Approve Advances & Payout'), 'hrm/employee_advances_approve.php', 'SA_PYMTADVAPPROVE', MENU_TRANSACTION);
		$this->add_rapp_function(0, _('Payments to Employees'), 'hrm/employee_payments.php', 'SA_PYMTEMP', MENU_TRANSACTION);
		$this->add_rapp_function(0, _('Approve Payments to Employees'), 'hrm/employee_payments_approve.php', 'SA_PYMTEMPAPPROVE', MENU_TRANSACTION);
		$this->add_rapp_function(0, _('Employee Attendance'), 'hrm/employee_attendance.php?NewAttendance=Yes', 'SA_EMPATTENDANCE', MENU_TRANSACTION);
		
		//$this->add_extensions();
		
		$this->add_module(_("Inquiries & Reports"));
		$this->add_lapp_function(1, _('Employee Listing'), 'hrm/inquiry/employee_inquiry.php', 'SA_EMPVIEW', MENU_INQUIRY);
		$this->add_lapp_function(1, _('Timesheet'), 'hrm/inquiry/timesheet_inquiry.php', 'SA_TIMESHEETVIEW', MENU_INQUIRY);
		$this->add_lapp_function(1, _('Pay Slip'), 'hrm/inquiry/payslip_inquiry.php', 'SA_PAYSLLIPVIEW', MENU_INQUIRY);
		//$this->add_rapp_function(1, _('Pay History'), 'hrm/payhistory.php', 'SA_HRMANALYTIC', MENU_INQUIRY);
		$this->add_lapp_function(1, _('Salary Register'), 'hrm/inquiry/salary_register_inquiry.php', 'SA_PAYSLLIPVIEW', MENU_INQUIRY);
		$this->add_rapp_function(1, _("Payroll Reports"),"reporting/reports_main.php?Class=9", 'SA_PAYSLLIPVIEW', MENU_REPORT);
		
		$this->add_rapp_function(1, _('Salary Advances'), 'hrm/inquiry/advance_requests_inquiry.php', 'SA_SALADVVIEW', MENU_INQUIRY);
		$this->add_rapp_function(1, _('Miscellaneous Employee Payments'), 'hrm/inquiry/payments_inquiry.php', 'SA_MISCEMPPYMTVIEW', MENU_INQUIRY);
		$this->add_rapp_function(1, _('Wage Type Payments'), 'hrm/inquiry/wagetype_payment_inquiry.php', 'SA_WAGETYPPYMTVIEW', MENU_INQUIRY);
		
		$this->add_module(_("Maintenance"));
		$this->add_lapp_function(2, _('Employee Profile'), 'hrm/employee.php', 'SA_EMPPROF', MENU_MAINTENANCE);
		$this->add_lapp_function(2, _('Designation'), 'hrm/manage/designation.php', 'SA_DESIGNATION', MENU_MAINTENANCE);
		$this->add_lapp_function(2, _('Employee Types'), 'hrm/manage/employee_types.php', 'SA_EMPTYPES', MENU_MAINTENANCE);
		
		$this->add_lapp_function(2, _('Responsibility Types'), 'hrm/manage/responsibility_types.php', 'SA_RESPTYPES', MENU_MAINTENANCE);
		$this->add_lapp_function(2, _('Jobs'), 'hrm/manage/job_responsibilities.php', 'SA_JOBRESPS', MENU_MAINTENANCE);
		
		$this->add_rapp_function(2, _('Basic Rates'), 'hrm/manage/category_basic_rates.php', 'SA_BASICRATES', MENU_MAINTENANCE);
		
		$this->add_rapp_function(2, _('Wage Types'), 'hrm/manage/wage_types.php', 'SA_WAGETYPES', MENU_MAINTENANCE);
		$this->add_rapp_function(2, _('Salary Structure'), 'hrm/manage/responsibility_wagetype.php', 'SA_JOBWAGES', MENU_MAINTENANCE);
		$this->add_rapp_function(2, _('Advance Payment Types'), 'hrm/manage/advance_payment_types.php', 'SA_ADVPYMTTYPES', MENU_MAINTENANCE);
		$this->add_rapp_function(2, _('Slabs'), 'hrm/slabs.php', 'SA_SLABS', MENU_MAINTENANCE);
		$this->add_rapp_function(2, _('Slab Groups'), 'hrm/slab_groups.php', 'SA_SLABS', MENU_MAINTENANCE);
		$this->add_rapp_function(2, _('Payroll &Settings'), 'hrm/payroll_setting.php', 'SA_EMPTYPES', MENU_MAINTENANCE);
		
	}
}

?>