<?php
/**********************************************************************
 Copyright (C) FrontAccounting, LLC.
 Released under the terms of the GNU General Public License, GPL,
 as published by the Free Software Foundation, either version 3
 of the License, or (at your option) any later version.
 This program is distributed in the hope that it will be useful,
 but WITHOUT ANY WARRANTY; without even the implied warranty of
 MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
 See the License here <http://www.gnu.org/licenses/gpl-3.0.html>.
 ***********************************************************************/
/*
 * 08042019::Ticket#5-Wages to Bank Report
 * 10042019::Ticket#5-Wages to Bank Report
 * 30042019::Bug#44-Wrong data in Salary Payment Register report
 */
$page_security = 'SA_HCMANALYTIC';
// ----------------------------------------------------------------
$path_to_root = "..";

include_once ($path_to_root . "/includes/session.inc");
include_once ($path_to_root . "/includes/date_functions.inc");
include_once ($path_to_root . "/includes/data_checks.inc");
include_once ($path_to_root . "/gl/includes/gl_db.inc");
include_once ($path_to_root . "/hrm/employee_db.inc");
include_once ($path_to_root . "/hrm/payslip_db.inc");

// ----------------------------------------------------------------------------------------------------

print_employee_details();
//10042019::Ticket#5-Wages to Bank Report
function get_emp_details_for_reporting ($date_to, $empl_id = ALL_TEXT)
{
	$month = get_month_no($date_to);
	$year = get_year($date_to);
	$week = get_week_no($date_to);
	
	$sql = "SELECT ps.*, emp.empl_code, emp.empl_name, emp.account_no,emp.ifscode
			FROM " . TB_PREF .
			"empl_payslip ps, " . TB_PREF .
			"employee emp
			WHERE 1=1
            AND emp.empl_id = ps.empl_id  AND ps.month= " .
            db_escape($month) . "AND ps.year=" . db_escape($year) . "AND ps.week=" . db_escape($week);
            if ($empl_id)
            	$sql .= " AND ps.empl_id=" . db_escape($empl_id);
            	
            	$sql .= " ORDER BY emp.empl_id ASC";
            	error_log("SQL:: " . $sql);
            	return db_query($sql, "Could not get payment details");
}

// ----------------------------------------------------------------------------------------------------
function print_employee_details ()
{
	global $path_to_root;
	
	$end_date = $_POST['PARAM_0'];
	$employee = $_POST['PARAM_1'];
	$comments = $_POST['PARAM_2'];
	$destination = $_POST['PARAM_3'];
	$orientation = 'P';
	if ($destination)
		include_once ($path_to_root . "/reporting/includes/excel_report.inc");
		else
			include_once ($path_to_root . "/reporting/includes/pdf_report.inc");
			
			$orientation = ($orientation ? 'L' : 'P');
			
			if ($employee == ALL_TEXT)
				$from = _('All');
				else {
					$from = get_empl_name($employee);
				}
	//10042019::Ticket#5-Wages to Bank Report
				$cols = array(
						0,
						50, // Serial No
						120, //Employee Code
						210, // Employee Name
						270, //Account Number
						350,//IFSC
						450 // Net Amount
				);
				$headers = array(
						_('Serial No'),
						_('Employee Code'),
						_('   Name'),
						_('Account Number'),
						_('IFSC Code'),
						_('Net Salary')
				);
				$header_cols = array(
						0,
						0,
						0,
						0,
						0
				);
				$limit = count($header_cols);
				$aligns = array(
						'left',
						'left',
						'left',
						'left',
						'right',
						'right'
				);
				$params = array(
						0 => $comments,
						1 => array(
								'text' => _('Duration'),
								'to' => $end_date
						),
						2 => array(
								'text' => _('Employee'),
								'from' => $from,
								'to' => ''
						)
				);
				
				$rep = new FrontReport(_('Employee Salary Payments'), "SalaryDetails",
						user_pagesize(), 9, $orientation);
				if ($orientation == 'L')
					recalculate_cols($cols);
					
					$rep->Font();
					$rep->Info($params, $cols, $headers, $aligns);
					$rep->NewPage();
					$payment_details = get_emp_details_for_reporting($end_date, $employee);//account_no
					$sl = 0;
					$total = 0;
					//10042019::Ticket#5-Wages to Bank Report
					while ($myrow = db_fetch($payment_details)) {
						if ($myrow['empl_id']) {
							$rep->NewLine(1.5);
							$sl ++;
						}
						$rep->TextCol(0, 1, $sl);
						$rep->TextCol(1, 2, $myrow['empl_code']);
						$rep->TextCol(2, 3, $myrow['empl_name']);
						$rep->TextCol(3, 4, $myrow['account_no']);
						$rep->TextCol(4, 5, $myrow['ifscode']);
						$rep->TextCol(5, 6, price_format($myrow['total_net']));
						$total += $myrow['total_net'];
					}
					
					$rep->NewLine(2.5);
					$rep->TextCol(4, 5, _('Total'));
					$rep->TextCol(5, 6, price_format($total));
					
					$rep->End();
}

