<?php
/**********************************************************************
 * YIS::Added::04012017::Ticket#137::HCM&Payroll Enhancements
 * YIS::Modified::21022017::Ticket#180 - Payslip Generation - Round the calculated amount before adding up
 * 30032017::Ticket#233-Paysllip inquiry note showing the correct week payslip result
 * 22022019::Ticket#948: Payroll Implementation - Use slabs
 * 22032019::Ticket#1034:Add any payments to employees if they needs to be considered for GROSS amount
 * 30042019::Bug #43:Payments to Employees - Gross column not showing correct value when holiday wages are present
 * 01042020::Bug #237- Payroll is using only Week number for filtering, should use Year number as well
 * 19052020::Bug #263-Payslip payment not working for all selected paysllips
 ***********************************************************************/

// function get_week_no($inp_date)
// {
// 	$week_no = 1;
// 	$sql = "SELECT WEEK(" . db_escape(date2sql($inp_date)) . ") as week_no";
// 	$result = db_query($sql, "could not get week number");
// 	$row = db_fetch($result);
// 	$week_no = $row["week_no"];
// 	return $week_no;
// }

// function get_month_no($inp_date)
// {
// 	$week_no = 1;
// 	$sql = "SELECT MONTH(" . db_escape(date2sql($inp_date)) . ") as month_no";
// 	$result = db_query($sql, "could not get month number");
// 	$row = db_fetch($result);
// 	$month_no = $row["month_no"];
// 	return $month_no;
// }

// function get_year($inp_date)
// {
// 	$year_no = 1;
// 	$sql = "SELECT YEAR(" . db_escape(date2sql($inp_date)) . ") as year_no";
// 	$result = db_query($sql, "could not get year number");
// 	$row = db_fetch($result);
// 	$year_no = $row["year_no"];
// 	return $year_no;
// }

function get_sql_for_employee_list()
{
	$sql = "SELECT * FROM " .TB_PREF."employee";
	
	// 	error_log(sprintf(_("YIS::payslip_db.php::get_sql_for_employee_list()::SQL:: %s "), $sql));
	return $sql;
}

//17042020::Feature #240 - PHASE 3 - [B11]Changes in PaySlip.(Week date and hours worked) - Add year to the filter
function get_sql_for_empl_payslip_inquiry($from_date, $to_date,$resp = null, $empl_id=null)
{
	$week_no = get_week_no($to_date);
	$year_no = get_year($to_date);
	$sql = "SELECT ps.*, emp.empl_code, emp.empl_name
			FROM " .TB_PREF."empl_payslip ps, " .TB_PREF."employee emp,".TB_PREF."job_responsibilities jr
			WHERE 1=1
            AND emp.empl_id = ps.empl_id AND emp.resp_id = jr.id AND ps.week = " . $week_no . " AND ps.year = " . $year_no;
    if ($empl_id)
        $sql .= " AND ps.empl_id=" . db_escape($empl_id);
    if ($resp)
        $sql .= " AND jr.resp_type_id = " . db_escape($resp);
    return $sql;
}
//-----------------------------------------------
//21042020::Bug #245 - Payroll Issues related to Year not being used
function get_sql_for_empl_paid_inquiry($from_date, $to_date, $resp = null, $empl_id = null, $paid_only = false)
{
    $week_no = get_week_no($to_date);
    $year_no = get_year($to_date);

    $sql = "SELECT ps.*, emp.empl_code, emp.empl_name
			FROM " . TB_PREF . "empl_payslip ps, " . TB_PREF . "employee emp," . TB_PREF . "job_responsibilities jr
			WHERE 1=1
            AND emp.empl_id = ps.empl_id AND emp.resp_id = jr.id AND ps.week = " . $week_no . " AND ps.year = " . $year_no;

    if ($empl_id)
        $sql .= " AND ps.empl_id=" . db_escape($empl_id);
    if ($resp)
        $sql .= " AND jr.resp_type_id = " . db_escape($resp);
    if ($paid_only)
        $sql .= " AND ps.date_paid IS NOT NULL ";
    return $sql;
}


function get_payslip($ps_id)
{
	$sql = "SELECT ps.*, emp.*, jr.description as responsibility, ed.description as designation
            FROM " .TB_PREF."empl_payslip ps, " .TB_PREF."employee emp,
            " .TB_PREF."job_responsibilities jr, " .TB_PREF."emp_designation ed
                    WHERE 1=1
            AND emp.empl_id = ps.empl_id AND jr.id = emp.resp_id AND ed.id = emp.desig_id AND ps.id = " . db_escape($ps_id);
	
	return db_query($sql, "could not get payslip");
}

function get_payslip_payment($id){
	
	$sql = "SELECT payslip_id FROM " .TB_PREF."empl_payslip_payment  WHERE id = ".db_escape($id);
	$result = db_query($sql,"could not get payslip_id");
	$row = db_fetch($result);
	
	return $row[0];
}


function get_payslip_view($ps_id)
{
	$sql = "SELECT * FROM " .TB_PREF."v_payslip_details WHERE 1=1
            AND ps_id = " . db_escape($ps_id);
	return db_query($sql, "could not get payslip from view");
}

/*
 * additions=0 : return all payslip items
 * additions=1 : return only deductions
 * additions=2 : return only additions
 */
function get_payslip_items($ps_id, $additions=0)
{
	$sql_psi = "SELECT epi.*, wt.description as wtdescription, wt.*
				FROM ".TB_PREF."empl_payslip_items epi, ".TB_PREF."wage_types wt
            	WHERE payslip_id = " . db_escape($ps_id) . " AND wt.id = epi.wage_type_id";
	if ($additions == 1)
		$sql_psi .= " AND amount < 0";
    else if ($additions == 2)
        $sql_psi .= " AND amount > 0";
    error_log("payslip_db.inc::get_payslip_items()::SQL::: " . $sql_psi);
    return db_query($sql_psi, "could not get payslip items");
}

function get_payslip_items_report($ps_id)
{
	$sql_psi = "SELECT epi.*, wt.description as wtdescription, wt.*
				FROM ".TB_PREF."empl_payslip_items epi, ".TB_PREF."wage_types wt
            	WHERE payslip_id = " . db_escape($ps_id) . " AND wt.id = epi.wage_type_id ORDER BY wt.id ASC";
			return db_query($sql_psi, "could not get payslip items for report");
}





//01042020::Bug #237- Payroll is using only Week number for filtering, should use Year number as well
function get_sql_for_empl_payslip_list($from_date, $to_date, $empl_id=null, $resp_type=null)
{
	//Find out the week number from the from date and to date.
	$week_no = get_week_no($to_date);
	$year_no = get_year($to_date);
	$sql = "SELECT empl.*, ep1.*, jr.*, empl.empl_id as emplid, ep1.id as ps_id
            FROM ".TB_PREF."employee empl";
	$sql .= " LEFT JOIN ".TB_PREF."empl_payslip ep1 ON empl.empl_id = ep1.empl_id AND  ep1.week = " . $week_no . " AND ep1.year = " . $year_no;
	$sql .= " LEFT JOIN ".TB_PREF."job_responsibilities jr ON empl.resp_id = jr.id";
	
	
	
	$sql .= " WHERE 1=1";
	if ($empl_id)
		$sql .= " AND empl.empl_id=" . db_escape($empl_id);
		if ($resp_type)
			$sql .= " AND jr.resp_type_id = ". db_escape($resp_type);
			
			return $sql;
}

function undo_payslip($fromdate, $todate, $emplid)
{
    $undone_count = 0;
	$week_no = get_week_no($todate);
	$month_no = get_month_no($todate);
	$year_no = get_year($todate);
	
	//1. Get the list of all active employees.
	$sql = get_sql_for_empl_payslip_list($fromdate, $todate, $emplid);
	$results = db_query($sql, "could not get employee list");
	
	//2. Iterate through the employee list.
	while($result = db_fetch_assoc($results)) {
		//3. If the employee has been selected in the UI for payslip generation.
		if ($_SESSION['selected_id'][$result['emplid']] == 1)
		{
			begin_transaction();
			
			//3.1 Get the payslip id associated with this employee for the selected period
			$sql_ps = "SELECT id, approved FROM ".TB_PREF."empl_payslip WHERE year = " . db_escape($year_no) . " AND month = " . db_escape($month_no) . " AND week = " . db_escape($week_no) . " AND empl_id = " . db_escape($result['emplid']);
			$results_ps = db_query($sql_ps, "could not get payslip id");
			if (db_num_rows($results_ps) > 0)
			{
				$result_ps = db_fetch($results_ps);
				$payslip_id = $result_ps["id"];
				
				//3.2 Delete the entries from empl_payslip and empl_payslip_items if they are not yet approved.
				if ($result_ps["approved"] != 1)
				{
					$sql_ps_del = "DELETE FROM ".TB_PREF."empl_payslip WHERE id = " . $payslip_id;
					db_query($sql_ps_del, "could not delete from payslip");
					
					$sql_psi_del = "DELETE FROM ".TB_PREF."empl_payslip_items WHERE payslip_id = " . $payslip_id;
					db_query($sql_psi_del, "could not delete from payslip items");
					
					add_audit_trail(ST_EMPLPAYSLIP, $payslip_id, today(), _("Undo payslip for " . $result ['emplid'] . " for period " . $year_no . "-" . $week_no), ST_AUDIT_DELETE);
					
					$undone_count++;
				}
			}
			commit_transaction();
			// 			error_log(sprintf(_("YIS::payslip_db.inc::undo_payslip()::Where::%s "), "Trans commited"));
		}
	}
	return $undone_count;
}

function update_payslip($ps_id, $net_amount, $deduction)
{
	$sql = "UPDATE ".TB_PREF."empl_payslip SET total_net =  " . db_escape($net_amount) . ", total_deduction = " . db_escape($deduction) .
	" WHERE id = " . db_escape($ps_id);
	db_query($sql, "could not update payslip");
}

function update_payslip_item($ps_id, $wage_type_id, $amount)
{
	$sql = "UPDATE ".TB_PREF."empl_payslip_items SET amount =  " . db_escape($amount) .
	" WHERE payslip_id = " . db_escape($ps_id) . " AND wage_type_id = " . db_escape($wage_type_id);
	db_query($sql, "could not update payslip item");
}

//30042019::Bug #43:Payments to Employees - Gross column not showing correct value when holiday wages are present
function get_gross($from_date, $to_date, $empl_id=null, $resp_type=null)
{
	$sql = "SELECT SUM(amount) AS gross FROM ".TB_PREF."v_payslip_details
            WHERE add_to_gross=1 AND date_paid BETWEEN " . db_escape(date2sql($from_date)) . " AND " . db_escape(date2sql($to_date));
	
	if ($empl_id != null)
		$sql .= " AND empl_id = " . db_escape($empl_id);
		$sql .= " GROUP BY(empl_id)";
		
		$gross_amount = 0;
		$results = db_query($sql, "could not get gross");
		$result = db_fetch($results);
		$gross_amount = $result["gross"];
		return $gross_amount;
}

//YIS::Added::08022017::Ticket#137
function get_gross_for_payslip($ps_id)
{
	
	$sql = "SELECT SUM(amount) AS gross FROM ".TB_PREF."v_payslip_details
            WHERE add_to_gross=1 AND ps_id = " . db_escape($ps_id);
	
	$gross_amount = 0;
	$results = db_query($sql, "could not get gross");
	$result = db_fetch($results);
	$gross_amount = $result["gross"];
	return $gross_amount;
}


function get_sql_for_empl_gross_pay_list($from_date, $to_date, $empl_id=null)
{
	$sql = "SELECT empl_id as emplid, empl_name as name, empl_code as code, sum(amount) as gross
            FROM ".TB_PREF."v_payslip_details
                    WHERE add_to_gross = 1
                    AND date_paid BETWEEN " . db_escape(date2sql($from_date)) . " AND " . db_escape(date2sql($to_date));
	if ($empl_id)
		$sql .= " AND empl_id=" . db_escape($empl_id);
		$sql .= " GROUP BY empl_id";
		
		// 		error_log(sprintf(_("YIS::payslip_db.inc::get_sql_for_empl_gross_pay_list()::SQL::%s "), $sql));
		return $sql;
}

function get_sql_for_empl_misc_payments($from_date, $to_date, $empl_id=null)
{
	$sql = "SELECT mp.*, wt.description as wagetype, emp.empl_id as emplid, emp.empl_name as name, emp.empl_code as code
            FROM ".TB_PREF."misc_payments mp,".TB_PREF."employee emp,".TB_PREF."wage_types wt
                    WHERE wt.id = mp.wage_type_id AND emp.empl_id = mp.empl_id
                    AND date_paid BETWEEN " . db_escape(date2sql($from_date)) . " AND " . db_escape(date2sql($to_date));
	if ($empl_id)
		$sql .= " AND mp.empl_id=" . db_escape($empl_id);
		
		// 		error_log(sprintf(_("YIS::payslip_db.inc::get_sql_for_empl_misc_payments()::SQL::%s "), $sql));
		return $sql;
}

//21042020::Bug #245 - Payroll Issues related to Year not being used
function get_sql_for_empl_pay_list($from_date, $to_date, $empl_id = null, $resp_type = null)
{
    // Find out the week number from the from date and to date.
    $from_week_no = get_week_no($from_date);
    $to_week_no = get_week_no($to_date);
    $year_no = get_year($to_date);

    if ($from_week_no > $to_week_no)
        $from_week_no = 0; // Due to Year overlap

    $sql = "SELECT sum(ep.total_net) as net_salary, sum(ep.total_deduction) as deduction, ep.empl_id as emplid, emp.empl_name as name , emp.empl_code as code, jr.resp_type_id, rt.id as rtid, rt.description as rtdescription
            FROM " . TB_PREF . "empl_payslip ep, " . TB_PREF . "employee emp, " . TB_PREF . "job_responsibilities jr, " . TB_PREF . "responsibility_types rt
                    WHERE week BETWEEN " . $from_week_no . " AND " . $to_week_no . " AND yer = " . $year_no;
    if ($empl_id)
        $sql .= " AND ep.empl_id=" . db_escape($empl_id);

    if ($resp_type)
        $sql .= " AND rt.id = " . db_escape($resp_type);

    $sql .= " AND emp.empl_id = ep.empl_id AND jr.id = emp.resp_id AND jr.resp_type_id = rt.id GROUP BY ep.empl_id";

    return $sql;
}

//21042020::Bug #245 - Payroll Issues related to Year not being used
function payslip_generated($empl_id, $week_no, $year_no)
{
	$generated = false;
	$sql = "SELECT * FROM ".TB_PREF."empl_payslip WHERE empl_id = " . db_escape($empl_id) . " AND week = ". db_escape($week_no)
	. " AND year = ". db_escape($year_no);
	$results = db_query($sql);
	if (db_num_rows($results) > 0) $generated = true;
	return $generated;
}

/*
 * Ticket#168-Salary advance deduction not handled correctly if multiple advances taken by employee
 * YIS::Modified::16022017::Ticket#178
 * 21022017::Ticket#180-Round numeric values before adding up
 * 22022019::Ticket#948: Payroll Implementation - Use slabs
 * 22032019::Ticket#1034:Add any payments to employees if they needs to be considered for GROSS amount
 * 28022020::Bug #199 - Wrong salary slip generated on adding Holiday Wages to the slip
 * 21042020::Bug #245 - Payroll Issues related to Year not being used
 */
function generate_payslip($fromdate, $todate, $emplid = ALL_NUMERIC)
{
	$success = false;
	$week_no = get_week_no ( $todate );
	$month_no = get_month_no ( $todate );
	$year_no = get_year ( $todate );
	
	// 1. Get the list of all active employees.
	$sql = get_sql_for_empl_payslip_list ( $fromdate, $todate, $emplid );
	$results = db_query ( $sql, "could not get employee list" );
	
	$success_results = array ();
	
	$default_basic_rate = get_company_pref ( 'default_basic_rate' );
	$default_passig_rate = get_company_pref ( 'default_passing_rate' );
	// 2. Iterate through the employee list.
	while ( $result = db_fetch_assoc ( $results ) ) {
	    $tmp_total_net_value = 0;
		// 3. If the employee has been selected in the UI for payslip generation.
		if ($_SESSION ['selected_id'] [$result ['emplid']] == 1 
		    && ! payslip_generated ( $result ['emplid'], $week_no, $year_no )) {
			begin_transaction ();
			//Get all timesheet details
			$sql = "SELECT SUM(jd.pay_amount) as net_amount,jd.master_job_id  
                FROM " . TB_PREF . "worker_job_details jd ," . TB_PREF . "worker_job_master wm
					WHERE wm.job_date >= " . db_escape ( date2sql ( $fromdate ) ) . "
					AND wm.job_date <= " . db_escape ( date2sql ( $todate ) ) . "
					AND jd.master_job_id = wm.id AND jd.approved = 1
					AND jd.empl_id = " . $result ['emplid'] . "
					GROUP BY jd.empl_id";
// 			error_log("payslip_db.inc::generate_payslip()::::SQL::".$sql);
			$timesheet_results = db_query ( $sql, "could not get timesheet details" );
			$total_net_row = db_fetch ( $timesheet_results );
			
			/*
			 * 22032019::Ticket#1034:Add any payments to employees if they needs to be considered for GROSS amount
			 * 21042020::Bug #245 - Payroll Issues related to Year not being used
			 */
			$sql_misc = "SELECT * FROM " . TB_PREF . "misc_payments WHERE 
                    empl_id = " . $result ['emplid'] . " AND payslip_week = " . $week_no . " AND payslip_year = " . $year_no;
			$misc_result = db_query ( $sql_misc, "Could not get misc payments" );
			if (db_num_rows ( $misc_result ) > 0)
			{
			    while ( $misc_row = db_fetch_assoc ( $misc_result ) )
			    {
			        //Check if the wagetypeid is add to basic
			        $wage_details = get_wage_type($misc_row ["wage_type_id"]);
			        if ($wage_details['add_to_gross'] == 1)
			        {
			            $tmp_total_net_value = $misc_row ["payment_amount"];
			        }
			    }
			}
			
			if($total_net_row > 0){//Timesheet data available
			    //Add any misc payment amount that needs to be added to gross
			    $total_net_value = $total_net_row ['net_amount'];
    			$total_net = round ( $total_net_value );
    			
    			
    			//here 
    			
    			// a. Insert a record into EMPL_PAYSLIP and get the autogenerated id as payslipId.
//     			$sql = "INSERT INTO " . TB_PREF . "empl_payslip (year, month, week, empl_id,total_net,date_generated, generated_by)
//     				    VALUES (" . $year_no . "," . $month_no . "," . $week_no . "," . $result ['emplid'] . "," . round2 ( $total_net, 2 ) . ", now(), " . db_escape ( $_SESSION ["wa_current_user"]->user ) . ")";
    			$sql = "INSERT INTO " . TB_PREF . "empl_payslip (year, month, week, empl_id,total_net,date_generated, generated_by)
    				    VALUES (" . $year_no . "," . $month_no . "," . $week_no . "," . $result ['emplid'] . ",0, now(), " . db_escape ( $_SESSION ["wa_current_user"]->user ) . ")";
    			db_query ( $sql, "could not get insert payslip" );
    			$insert_id = db_insert_id ();
    			$success_results [$result ['emplid']] = $insert_id;
    			$emp_id = $result ['emplid'];
    			
    			
    			add_audit_trail(ST_EMPLPAYSLIP, $insert_id, today(), _("Payslip for " . $result ['emplid'] . " for period " . $year_no . "-" . $week_no), ST_AUDIT_NEW);
    			
    			//Update the timesheet with the generated payslip id
    			update_timesheet_ps ( $total_net_row ["master_job_id"], $emp_id, $insert_id );
    			
    			//Generate payslip lines per the configuration for the worker type
    			$net_amount += insert_wage_type_line($result["emp_type_id"], $insert_id, $result["resp_id"], 
    			        $total_net, $result ['emplid'], $fromdate, $todate, $tmp_total_net_value);
			} else {
			    //TBD::Ticket#1034:Misc payments addition to gross needs to be taken care 
			    
				//What if there are no time sheet entries. eg. for administrative employees
			    $total_net = 0;
			    // a. Insert a record into EMPL_PAYSLIP and get the autogenerated id as payslipId.
			    $sql = "INSERT INTO " . TB_PREF . "empl_payslip (year, month, week, empl_id,total_net,date_generated, generated_by)
    				    VALUES (" . $year_no . "," . $month_no . "," . $week_no . "," . $result ['emplid'] . "," . round2 ( $total_net, 2 ) . ", now(), " . db_escape ( $_SESSION ["wa_current_user"]->user ) . ")";
			    db_query ( $sql, "could not get insert payslip" );
			    $insert_id = db_insert_id ();
			    $success_results [$result ['emplid']] = $insert_id;
			    $emp_id = $result ['emplid'];
			    
				
				$sql = "SELECT emp.* FROM ".TB_PREF."employee emp
                        WHERE emp.empl_id = " . $result['emplid'];
				$emp_results = db_query($sql, "could not get employee details");
				$emp_row = db_fetch($emp_results);
				$net_amount += insert_wage_type_line($emp_row["emp_type_id"], $insert_id, 
				        $emp_row["resp_id"], $tmp_total_net_value, $result ['emplid'], $fromdate, $todate);
// 				$net_amount += insert_wage_type_line($result["emp_type_id"],
// 				        $insert_id, $result["resp_id"], $total_net, $emp_id, $num_days_in_month, $work_days,
// 				        $lop_days);
				add_audit_trail(ST_EMPLPAYSLIP, $insert_id, today(), _("Payslip for " . $result ['emplid'] . " for period " . $year_no . "-" . $week_no), ST_AUDIT_NEW);
			}
			//21042020::Bug #245 - Payroll Issues related to Year not being used
			// d.Manage miscellaneous payments eg. Bonus
			$sql_misc = "SELECT * FROM " . TB_PREF . "misc_payments WHERE empl_id = " . $result ['emplid'] . " AND payslip_week = " . $week_no . " AND payslip_year = " . $year_no;;
			$misc_result = db_query ( $sql_misc, "Could not get misc payments" );
			if (db_num_rows ( $misc_result ) > 0)
			{ 
				while ( $misc_row = db_fetch_assoc ( $misc_result ) )
				{
					add_payslip_line ( $insert_id, $result ["resp_id"], $misc_row ["wage_type_id"], $misc_row ["payment_amount"] );
					$net_amount += $misc_row ["payment_amount"];
				}
			}
			$deductable_rate = 0;
			$deductable_amount = 0;
			$balance_payable = 0;
			
			// e.Manage salary advances
			$sql_adv = "SELECT ap.id as ap_ref, ap.*, apt.* FROM " . TB_PREF . "advance_payments ap,
                    " . TB_PREF . "advance_payment_types apt WHERE empl_id = " . $result ['emplid'] . " AND amount - amount_repaid > 0
                             AND apt.id = ap.advance_payment_type_id AND ap.deductable=1";//21/4/2020::Deduct only those which are allowed for deduction
			$adv_result = db_query ( $sql_adv, "Could not get salary advances" );
// 			error_log("@@@@@@@@@@@@@@@payslip_db.inc::generate_payslip()::11");
			if (db_num_rows ( $adv_result ) > 0) {
				while ( $adv_row = db_fetch_assoc ( $adv_result ) ) {
					$gross_pay = get_gross_for_payslip ( $insert_id );
					// Find out the deductable amount
					$deductable_rate = $adv_row ["deductable_rate"];
					//14052020::Bug #261 - Issues with Payroll Advance Payment deduction during salary cycle
					//Revised to old code per client request.
					$deductable_amount = 0.01 * $deductable_rate * $adv_row["amount"];//Percentage of the loan amount to be deducted
// 					$deductable_amount = 0.01 * $deductable_rate * $gross_pay; // Percentage of the gross pay to be deducted
					$balance_payable = $adv_row ["amount"] - $adv_row ["amount_repaid"];
					// If balance repayable is less than deductable amount, use balance payable as deductable amount
					if ($deductable_amount > $balance_payable)
						$deductable_amount = $balance_payable;
					$deductable_amount = (- 1) * round ( $deductable_amount ); // Deductable
					add_payslip_line ( $insert_id, $result ["resp_id"], $adv_row ["wage_type_id"], $deductable_amount, $adv_row ["ap_ref"] );
				}
			}
			commit_transaction ();
			$success = true;
		}
	}
	
	return $success_results;
}

function is_approved_payslip($ps_id)
{
    $sql = "SELECT approved FROM ".TB_PREF."empl_payslip WHERE id = " . db_escape($ps_id);
    error_log("payslip_db.inc::is_approved_payslip()::SQL::: " . $sql);
    $result = db_query($sql, "could not get payslip info");
    $row = db_fetch($result);
    if ($row[0] == 1) return true; else return false;
}
//19052020::Bug #263-Payslip payment not working for all selected paysllips
function approve_payslip($fromdate, $todate, $emplid)
{
	$success = false;
	//1. Get the list of all active employees.
	$sql = get_sql_for_empl_payslip_list($fromdate, $todate, $emplid);
	$results = db_query($sql, "could not get employee list");
	
	begin_transaction();
	//2. Iterate through the employee list.
	while($result = db_fetch_assoc($results)) {
		//3. If the employee has been selected in the UI for payslip generation.
		//Approve only those payslips which has payslip lines
	    $payslip_lines = get_payslip_items($result['ps_id']);
	    $payslip_lines_count = db_num_rows($payslip_lines);
		if ($_SESSION['selected_psa_emp'][$result['ps_id']] == 1 && $payslip_lines_count > 0)
		{
			
			$sql = "UPDATE ".TB_PREF."empl_payslip SET approved = 1, date_approved = now(), approved_by = " . db_escape($_SESSION["wa_current_user"]->user) .
			" WHERE id = " . $result['ps_id'];
			db_query($sql, "could not update payslip status");
			
			$success = true;
			
		}
	}
	commit_transaction();
	return $success;
}

function revoke_approve_payslip($fromdate, $todate, $emplid)
{
	$success = false;
	//1. Get the list of all active employees.
	$sql = get_sql_for_empl_payslip_list($fromdate, $todate, $emplid);
	$results = db_query($sql, "could not get employee list");
	
	begin_transaction();
	//2. Iterate through the employee list.
	while($result = db_fetch_assoc($results)) {
		//3. If the employee has been selected in the UI for payslip approval revokation.
		if ($_SESSION['selected_psa_emp'][$result['ps_id']] == 1)
		{
			//4. Check if the payment has already been done
			if (!$result['date_paid'])
			{
				$sql = "UPDATE ".TB_PREF."empl_payslip SET approved = 0, date_approved = null, approved_by = 0
                 WHERE id = " . $result['ps_id'];
				db_query($sql, "could not update payslip revoke status");
			}
			
			$success = true;
			
		}
	}
	commit_transaction();
	return $success;
}

//-------------------------------------------------------------------------------------------------------------

// add an employee-related gl transaction
// $date_ is display date (non-sql)
// $amount is in COMPANIY'S currency

function add_gl_trans_employee($type, $type_no, $date_, $account, $dimension, $dimension2,
		$amount, $employee_id, $err_msg="", $rate=0, $memo="")
{
	//error_log(sprintf(_("@@@YIS::payslip_db.inc.inc::add_gl_trans_employee()::COMPANY Currency -- %s"),get_company_currency()));
	if ($err_msg == "")
		$err_msg = "The employee GL transaction could not be inserted";
		
		return add_gl_trans($type, $type_no, $date_, $account, $dimension, $dimension2, $memo,
				$amount, get_company_currency(),
				PT_EMPLOYEE, $employee_id, $err_msg, $rate);
}

//----------------------------------------------------------------------------------------
//19052020::Bug #263-Payslip payment not working for all selected paysllips
function payout_payslip($ps_id, $from_bank_account, $pay_date = null)
{
    global $Refs;
    // 1. Get payslip details
    $result = get_payslip($ps_id);
    $payslip = db_fetch($result);
    
    $trans_id = 0;

    $sql = "SELECT epi.*, wt.*, ep.*, rwt.* FROM " . TB_PREF . "empl_payslip_items epi
                        LEFT JOIN " . TB_PREF . "wage_types wt ON wt.id = epi.wage_type_id
                        LEFT JOIN " . TB_PREF . "empl_payslip ep ON ep.id = epi.payslip_id
                        LEFT JOIN " . TB_PREF . "resp_wage_types rwt ON rwt.id = epi.resp_wagetype_id
						AND rwt.wage_type_id = epi.wage_type_id
                                WHERE payslip_id =" . $ps_id;
    error_log("payout_payslip():: SQL:: " . $sql);
    $results_psl = db_query($sql, "Could not get payslip lines");
    if (db_num_rows($results_psl) > 0) {

        $total = 0;
        $trans_type = ST_EMPLPAYMENT;
        $date_ = Today();
        if ($pay_date != null) {
            // $date_ = date2sql($pay_date);
            $date_ = $pay_date;
        }
        // error_log("Pay Date SQL:::::::::::" . $date_);
        // $date_ = new_doc_date();

        $ref = $Refs->get_next(ST_EMPLPAYMENT);
        $sql = "INSERT INTO " . TB_PREF . "empl_payslip_payment(reference, payslip_id, year, month, week, date_paid)
                    VALUES ('" . $ref . "'," . $ps_id . "," . $payslip['year'] . "," . $payslip['month'] . "," . $payslip['week'] . ",NOW())";
        error_log("Inserting payslip payment : " . $sql);
        db_query($sql, "Could not add payslip payment");

        $trans_id = db_insert_id();

        $Refs->save(ST_EMPLPAYMENT, $trans_id, $ref);

        $dim = 0;
        $dim2 = 0;

        $emplyr_total = 0;

        while ($result_psl = db_fetch_assoc($results_psl)) {
            // error_log(sprintf(_("YIS::payslip_db.inc::payout_payslip()::Payout:: %s Amount::%s"), $result_psl["resp_wagetype_id"], $result_psl["amount"]));
            $memo_ = "Salary for the week of " . $result_psl["week"] . " for Employee ID:" . $result_psl["empl_id"];

            $empl_id = $result_psl["empl_id"];
            // $amount = ($result_psl["contribution"] != 1 ? 1:-1) * $result_psl["amount"];
            if ($result_psl["contribution"] != 1) // Not company contribution
            {
                $amount = $result_psl["amount"];
                // $trans_id = $result_psl["payslip_id"];//use the payment id instead of payslip id. Else will cause conflict on voiding and re-creating payment
                $account_code = $result_psl["account_code"];

                $total += add_gl_trans_employee($trans_type, $trans_id, $date_, $account_code, $dim, $dim2, $amount, $empl_id, "", 0, $result_psl["description"] . "-" . $memo_);

                // If this is a loan deduction, update this payment in the advance_payments
                if ($result_psl["ref_id"] > 0) {
                    repay_advance($result_psl["ref_id"], $empl_id, abs($amount));
                }
            } else { // Post employer contributions
                $memo_ = "Salary for the week of " . $result_psl["week"] . " for Employee ID:" . $result_psl["empl_id"];
                $emplyr_total += add_gl_trans($trans_type, $trans_id, $date_, $result_psl["payment_account_code"], $dim, $dim2, $memo_, $result_psl["amount"], null, PT_EMPLOYEE, $empl_id, "The general ledger transaction for employer contribution could not be added for the Salary Payment for employee id - " . $empl_id);

                $emplyr_total += add_gl_trans($trans_type, $trans_id, $date_, $result_psl["account_code"], $dim, $dim2, $memo_, - $result_psl["amount"], null, PT_EMPLOYEE, $empl_id, "The general ledger transaction for employer contribution could not be added for the Salary Payment for employee id - " . $empl_id);
            }
            // TBD::Handle the organization contribution here
        }
        // Balance total will be the net pay to the employee
        // Default bank account for salary payment

        $salary_bank_account_code = get_bank_gl_account($from_bank_account);
        $total += add_gl_trans($trans_type, $trans_id, $date_, $salary_bank_account_code, $dim, $dim2, $memo_, - $total, null, PT_EMPLOYEE, $empl_id, "The general ledger transaction could not be added for the Salary Payment for employee id - " . $empl_id);

        add_audit_trail(ST_EMPLPAYMENT, $trans_id, $date_);

        // 4. Update the payout date in empl_payslip
        $date = Today();
        if ($pay_date != null)
            $date = sql2date($pay_date);

        $upd_sql = "UPDATE " . TB_PREF . "empl_payslip SET date_paid = " . db_escape($date) . " WHERE id = " . $ps_id;
        error_log(sprintf(_("111YIS::payslip_db.inc::payout_payslip()::SQL:: %s "), $upd_sql));
        db_query($upd_sql, "Could not update payout date");
    }
    return $trans_id;
}
function payout_payslip1($fromdate, $todate, $from_bank_account, $emplid=0, $pay_date=null)
{
	global $Refs;
	$success = false;
	//1. Get the list of all active employees.
	$sql = get_sql_for_empl_payslip_list($fromdate, $todate, $emplid);
	$results = db_query($sql, "could not get employee list");
	
	$success_results = array();
	//2. Iterate through the employee list.
	while($result = db_fetch_assoc($results)) {
		//3. If the employee has been selected in the UI for payslip payout.
		if ($_SESSION['selected_psa_emp'][$result['ps_id']] == 1)
		{
			/*
			 * First check if salary is alareary paid
			 */
			if (!is_paid_salary($result['ps_id']))
			{
				begin_transaction();
				
				//             $sql = "SELECT epi.*, wt.*, ep.*, rwt.* FROM ".TB_PREF."empl_payslip_items epi, ".TB_PREF."wage_types wt, ".TB_PREF."empl_payslip ep, ".TB_PREF."resp_wage_types rwt
				//                     WHERE payslip_id = " . $result['ps_id'] . " AND wt.id = epi.wage_type_id AND ep.id = epi.payslip_id AND rwt.id = epi.resp_wagetype_id AND rwt.wage_type_id = epi.wage_type_id";
				
				
				$sql = "SELECT epi.*, wt.*, ep.*, rwt.* FROM ".TB_PREF."empl_payslip_items epi
                        LEFT JOIN ".TB_PREF."wage_types wt ON wt.id = epi.wage_type_id
                        LEFT JOIN ".TB_PREF."empl_payslip ep ON ep.id = epi.payslip_id
                        LEFT JOIN ".TB_PREF."resp_wage_types rwt ON rwt.id = epi.resp_wagetype_id
						AND rwt.wage_type_id = epi.wage_type_id
                                WHERE payslip_id =". $result['ps_id'];
// 				error_log("payout_payslip():: SQL:: " . $sql);
				$results_psl = db_query($sql, "Could not get payslip lines");
				//Added code starts here
				if (db_num_rows($results_psl) > 0)
				{
					$total = 0;
					$trans_type = ST_EMPLPAYMENT;
					$date_ = Today();
					if ($pay_date != null)
					{
					    //$date_ = date2sql($pay_date);
					    $date_ = $pay_date;
					}
					//error_log("Pay Date SQL:::::::::::" . $date_);
					//$date_ = new_doc_date();
					
					$ref = $Refs->get_next(ST_EMPLPAYMENT);
					$sql = "INSERT INTO ".TB_PREF."empl_payslip_payment(reference, payslip_id, year, month, week, date_paid)
                    VALUES ('" . $ref . "'," . $result['ps_id'] . "," .  $result['year'] . "," .  $result['month'] .
                    "," .  $result['week'] . ",NOW())";
// 					error_log("Inserting payslip payment : " . $sql);
					db_query($sql, "Could not add payslip payment");
					
					$trans_id = db_insert_id();
					
					$Refs->save(ST_EMPLPAYMENT, $trans_id, $ref);
					
					$dim = 0;
					$dim2 = 0;
					
					$emplyr_total = 0;
					
					while($result_psl = db_fetch_assoc($results_psl)) {
// 						error_log(sprintf(_("YIS::payslip_db.inc::payout_payslip()::Payout:: %s Amount::%s"), $result_psl["resp_wagetype_id"], $result_psl["amount"]));
						$memo_ = "Salary for the week of " . $result_psl["week"] . " for Employee ID:" . $result_psl["empl_id"];
						
						$empl_id = $result_psl["empl_id"];
						//$amount = ($result_psl["contribution"] != 1 ? 1:-1) * $result_psl["amount"];
						if ($result_psl["contribution"] != 1 )//Not company contribution
						{
							$amount = $result_psl["amount"];
							//$trans_id = $result_psl["payslip_id"];//use the payment id instead of payslip id. Else will cause conflict on voiding and re-creating payment
							$account_code = $result_psl["account_code"];
							
							$total += add_gl_trans_employee($trans_type, $trans_id, $date_, $account_code,
									$dim, $dim2, $amount, $empl_id, "", 0, $result_psl["description"] . "-" . $memo_);
							
							//If this is a loan deduction, update this payment in the advance_payments
							if ($result_psl["ref_id"] > 0)
							{
							    repay_advance($result_psl["ref_id"], $empl_id, abs($amount));
							}
						} else {//Post employer contributions
							$memo_ = "Salary for the week of " . $result_psl["week"] . " for Employee ID:" . $result_psl["empl_id"];
							$emplyr_total += add_gl_trans($trans_type, $trans_id, $date_,	$result_psl["payment_account_code"],
							        $dim, $dim2, $memo_, $result_psl["amount"], null, PT_EMPLOYEE, $empl_id,
									"The general ledger transaction for employer contribution could not be added for the Salary Payment for employee id - ". $empl_id);
									
						    $emplyr_total += add_gl_trans($trans_type, $trans_id, $date_,	$result_psl["account_code"],
						            $dim, $dim2, $memo_, -$result_psl["amount"], null, PT_EMPLOYEE, $empl_id,
							     "The general ledger transaction for employer contribution could not be added for the Salary Payment for employee id - ". $empl_id);
						}
						//TBD::Handle the organization contribution here
					}
					//Balance total will be the net pay to the employee
					//Default bank account for salary payment
					
					$salary_bank_account_code = get_bank_gl_account($from_bank_account);
					$total += add_gl_trans($trans_type, $trans_id, $date_,	$salary_bank_account_code,
							$dim, $dim2, $memo_, -$total, null, PT_EMPLOYEE, $empl_id,
							"The general ledger transaction could not be added for the Salary Payment for employee id - ". $empl_id);
							
				    add_audit_trail(ST_EMPLPAYMENT, $trans_id, $date_);
							
				    //4. Update the payout date in empl_payslip
				    $date = Today();
				    if ($pay_date != null)
				        $date = sql2date($pay_date);
				    
				    $upd_sql = "UPDATE ".TB_PREF."empl_payslip SET date_paid = " . db_escape($date) . " WHERE id = " . $result['ps_id'];
// 				    error_log(sprintf(_("111YIS::payslip_db.inc::payout_payslip()::SQL:: %s "), $upd_sql));
				    db_query($upd_sql, "Could not update payout date");
							
				    $success = true;
				    commit_transaction();
				    
				    $success_results[$empl_id] = $trans_id;
				    
				}
			} else {
				error_log(sprintf(_("YIS::payslip_db.inc::payout_payslip()::Salary already paid for :: %s "), $result['ps_id']));
			}
		}
	}
	return $success_results;
}

/*
 * Ticket#168-Salary advance deduction not handled correctly if multiple advances taken by employee
 */
function add_payslip_line($insert_id, $resp_wage_type_id, $wage_type_id, $payment_amount, $ref_id=0)
{
	$sql = "INSERT INTO ".TB_PREF."empl_payslip_items (payslip_id, resp_wagetype_id, wage_type_id, ref_id, amount, date_generated, generated_by) VALUES (";
	$sql .= db_escape($insert_id) . "," . $resp_wage_type_id . "," . $wage_type_id . "," . $ref_id . "," .$payment_amount . ", now(), " . db_escape($_SESSION["wa_current_user"]->user) . ")";
// 	error_log("@@@@@@@@@@@@@@@payslip_db.inc::add_payslip_line()::SQL::: " . $sql);
	db_query($sql, "Could not insert employee payslip items");
	
	//Get wage_types.oper_type
	//    $result = get_wage_type(db_escape($wage_type_id));
	//Based on wage_types.oper_type and resp_wage_types.contribution
	//Update the net amount in empl_payslip
	$amount = $payment_amount;
	//   if ($result["oper_type"] == 0) $amount = $amount * -1;
	
	//     //Update net value only for employee contributions
	//     if ($resp_wage_type_result["contribution"] == EMP)
	//     {
	//         $net += $computed_basic;
	//     }
	
	//Update the net and deductions in the payslip
	$sql = "UPDATE ".TB_PREF."empl_payslip SET total_net = total_net + " . $amount;
	if ($amount < 0)
		$sql .= ", total_deduction = total_deduction + " . abs($amount);
		$sql .= " WHERE id = " . db_escape($insert_id);
// 		error_log(sprintf(_("YIS::payslip_db.inc::add_payslip_line()::Update SQL:: %s "), $sql));
		db_query($sql, "Could not update payslip for net salary and deduction");
		
		
}

/*
 * 16022017::Ticket#178
 * 21022017::Ticket#180-Round numeric values before adding up
 * 22032019::Ticket#1034:Add any payments to employees if they needs to be considered for GROSS amount
 */
function insert_wage_type_line($emp_type_id, $insert_id, $cur_resp_id, $base_amount, 
        $empl_id=0, $fromdate='', $todate='', $base_amount_addl=0)
{
    $week_no = get_week_no ( $todate );
    $month_no = get_month_no ( $todate );
    $year_no = get_year ( $todate );
    
	$sql_wt = "SELECT rwt.*, rwt.id as rwtid, wt.* 
        FROM ".TB_PREF."resp_wage_types rwt, ".TB_PREF."wage_types wt
            WHERE rwt.emp_type_id = ". db_escape($emp_type_id) . " AND rwt.resp_id = ". db_escape($cur_resp_id) . " AND rwt.inactive != 1
            AND wt.id = rwt.wage_type_id ORDER BY type_order";
// 	error_log("payslip_db.inc::insert_wage_type_line()::SQL-1 :: " . $sql_wt);
	$resp_wage_type_results = db_query($sql_wt, "could not get responsibility wage type details");
	
	$net = 0; $deduction = 0; $gross_amount = $base_amount_addl;
	
	while($resp_wage_type_result = db_fetch_assoc($resp_wage_type_results))
	{
		$resp_wage_type_id = $resp_wage_type_result["rwtid"];
		$wage_type_id = $resp_wage_type_result["wage_type_id"];
		$rate = $resp_wage_type_result["rate"];
		$rate_of_wage_type_id = $resp_wage_type_result["rate_of_wage_type_id"];
		$constant_amount = $resp_wage_type_result["constant_amount"];
		$slab_group_id = $resp_wage_type_result["slab_group_id"];
		
		$computed_basic = 0;
		// $computed_basic = $base_amount + $constant_amount;
		$computed_basic = $constant_amount;
		
		if ($resp_wage_type_result["calculation"] == CALC_FLAT) {
		    $computed_basic = $resp_wage_type_result["constant_amount"];
		} else if ($resp_wage_type_result["is_basic"] == 0 
		        && $resp_wage_type_result["rate_of_wage_type_id"] > 0)
		{//Not a basic, parent given for calculation
			$parent_computed_basic = 0;
			///////TBD:::Correct this query
			$sql_parent = "SELECT * FROM ".TB_PREF."empl_payslip_items WHERE payslip_id = " . db_escape($insert_id) . " AND wage_type_id = " . db_escape($rate_of_wage_type_id);
// 			error_log("@@@@@@payslip_db.inc::insert_wage_type_line()::Select SQL:: " . $sql_parent);
			$result_parent = db_query($sql_parent, "Could not get the parent details");
			$result_parent_row = db_fetch($result_parent);
			$parent_computed_basic = $result_parent_row["amount"];
			//Not basic, find the computed amount for parent wage_type_id if provided
			$part_of_parent_coputed_basic = $parent_computed_basic *  $rate / 100;
			$computed_basic += $part_of_parent_coputed_basic;
		} else if ($resp_wage_type_result["is_basic"] == 0 
		        && $resp_wage_type_result["rate_of_wage_type_id"] == 0 
		        && $resp_wage_type_result["rate"] != 0)
		//Not basic and parent not provided for calculation. So amount has to be calculated from GROSS
		{
		    $computed_basic += $gross_amount *  $rate * .01;
		} else if ($resp_wage_type_result["is_basic"] == 1)
		//Basic
		{
		    //Check if a different basic is provided for the employee in employee profile.
		    $empl_basic_dflt  = get_employee_basic_pay($empl_id);
            if ($empl_basic_dflt > 0)
            {
                $computed_basic = $empl_basic_dflt;
            } else {
                $computed_basic = $base_amount;
            }
		} else if ($resp_wage_type_result["slab_group_id"] > 0) {
		    //Get the GROSS amount for the past 5 months.
		    //Add the current GROSS to it
		    //Get the details about slab group like pay_frequency, pay period, etccc...
		    $slab_group_detail = get_slab_group($resp_wage_type_result["slab_group_id"]);
		    //Check if there is a payment for the current period
		    if (slabs_is_payable($slab_group_detail['pay_frequency'], $slab_group_detail['pay_period'], $todate))
		    {
		        //Get the net total from previous period to current period
		        //Get the gross
		        //If the pay frequency is weekly then get the total of the weeks
		        if ($slab_group_detail['pay_frequency'] == PAY_FREQ_WEEK)
		        {
		            $period = explode(",", $slab_group_detail['pay_period']);
		            //If there is only one number in the period, the previous period will be same period in the preivious year
		            //If the $current week is the first item in the period, then the previous preiod would be the last item in the list
		            //Else the previous period will always be the previous element
		            if (sizeof($period) == 1)
		            {
		                //Previous week will be same as current week since only one element
		                $week_start = new DateTime();
		                $week_start->setISODate($year_no - 1,$week_no);
		                $from_date = $week_start->format('d-M-Y');
		            } else {
		                //Get the position of the current week in the array
		                $key = array_search($week_no, $period);
		                if ($key == 0)//If the current week is the first element in the period array
		                {
		                    $previous_period = $period[sizeof($period) - 1];
		                    //$current_year = date("Y");
		                    $week_start = new DateTime();
		                    $week_start->setISODate($year_no - 1,$previous_period);
		                    $from_date = $week_start->format('d-M-Y');
		                } else {
		                    $previous_period = $period[$key-1];
		                    $week_start = new DateTime();
		                    $week_start->setISODate($year_no,$previous_period);
		                    $from_date = $week_start->format('d-M-Y');
		                }
		            }
		            $gross_total = get_gross($from_date, $todate, $empl_id);
		        } else if ($slab_group_detail['pay_frequency'] == PAY_FREQ_MONTH)
		        {
		            $period = explode(",", $slab_group_detail['pay_period']);
		            $current_month = get_month_no($todate);

		            //If there is only one number in the period, the previous period will be same period in the preivious year
		            //If the $current_month is the first item in the period, then the previous preiod would be the last item in the list
		            //Else the previous period will always be the previous element
		            if (sizeof($period) == 1)
		            {
		                //Previous period month is same as this
		                $month_start = new DateTime();
		                $month_start->setISODate($year_no - 1,$month_no);
		                $from_date = $month_start->format('d-M-Y');
		            } else {
		                //Get the position of the current month in the array
		                $key = array_search($month_no, $period);
		                if ($key == 0)//If the current month is the first element in the period array
		                {
		                    $previous_period = $period[sizeof($period) - 1];
		                    $month_start = new DateTime();
		                    $month_start->setDate($year_no - 1, $previous_period, 20);//Assume day as 20
		                    $from_date = $month_start->format('d-M-Y');
		                } else {
		                    $previous_period = $period[$key-1];
		                    $month_start = new DateTime();
		                    $month_start->setDate($year_no, $previous_period, 20);//Assume day as 20
		                    $from_date = $month_start->format('d-M-Y');
		                }
		            }
		            $gross_total = get_gross($from_date, $todate, $empl_id);
		        }
		        
		        
		        //Get the slab group details
		        $slab_group_rates = get_slab_group_rates($resp_wage_type_result["slab_group_id"]);
		        while($slab_group_line = db_fetch_assoc($slab_group_rates))
		        {
		            if ($slab_group_line['rate'] != null && $slab_group_line['inactive'] != 1 && $gross_amount >= $slab_group_line['slab_from']
		                    && $gross_amount <= $slab_group_line['slab_to'])
		            {
		                //Check if the amount is flat or based on a value
		                if ($slab_group_line['fixed_amount'] > 0)
		                {
		                    $computed_basic += $slab_group_line['fixed_amount'];
		                } else {
		                    $based_on = $slab_group_line['based_on'];//At present calculation happens only based on GROSS
		                    $based_on_rate = $slab_group_line['calc_rate'];
		                    $computed_basic += $gross_amount *  $based_on_rate * .01;
		                }
		            }
		        }
		    } else {
		        continue;//Nothing to compute for this slab during this period
		    }
		}
		
		/*
		 * Check for lower and upper limits
		 */
		if ($resp_wage_type_result["lower_limit"] != 0 
		        && $computed_basic < $resp_wage_type_result["lower_limit"]) {
			$computed_basic = $resp_wage_type_result["lower_limit"];
		}
		
        if ($resp_wage_type_result["upper_limit"] != 0 
                && $computed_basic > $resp_wage_type_result["upper_limit"]) {
            $computed_basic = $resp_wage_type_result["upper_limit"];
        }
				
	    if ($resp_wage_type_result["add_to_gross"] == 1) {
		  $gross_amount += $computed_basic;
		}
				
        if ($resp_wage_type_result["is_basic"] == 0) {//Round values only for non basic wage lines
		  $computed_basic = round($computed_basic);
        }
					
        //For deductables
	    if ($resp_wage_type_result["oper_type"] == 0) $computed_basic = $computed_basic * -1;
					
        //Update net value only for employee contributions
        if ($resp_wage_type_result["contribution"] == EMP) {
		   $net += $computed_basic;
        }
					
        if ($computed_basic < 0) {
            $deduction = abs($computed_basic);
        } else {
            $deduction = 0;
        }
        if ($computed_basic != 0) {//Added 28022020
            // Insert this into EMPL_PAYSLIP_ITEMS
            $sql = "INSERT INTO " . TB_PREF .
                    "empl_payslip_items (payslip_id, resp_wagetype_id, wage_type_id, amount, date_generated, generated_by) VALUES (";
            $sql .= db_escape($insert_id) . "," . $resp_wage_type_id . "," .
                    $wage_type_id . "," . $computed_basic . ", now(), " .
                    db_escape($_SESSION["wa_current_user"]->user) . ")";
//             error_log("@@@@@@payslip_db.inc::insert_wage_type_line()::Inserting SQL:: " . $sql);
            db_query($sql, "Could not insert employee payslip items");
            
            // Get the net and deduction before updapting, only for view purpose
            $sql = "SELECT * FROM " . TB_PREF . "empl_payslip WHERE id = " . db_escape($insert_id);
    //         error_log("@@@@@@payslip_db.inc::insert_wage_type_line()::Select SQL:: " . $sql);
            $results_view = db_query($sql, "Cannot get details from empl_payslip");
            $row = db_fetch($results_view);
    							
            if ($resp_wage_type_result["contribution"] == EMP) {
    		  //Update the net and deductions in the payslip
    		  $sql = "UPDATE ".TB_PREF."empl_payslip SET total_net = total_net + " . $computed_basic . ", total_deduction = total_deduction + " . $deduction . " WHERE id = " . db_escape($insert_id);
//     		  error_log("@@@@@@payslip_db.inc::insert_wage_type_line()::Update SQL:: " . $sql);
    		  db_query($sql, "Could not update payslip for net salary and deduction");
            }
        }
							
        $computed_basic = 0;
        $deduction = 0;
							
//         //Get the  net and deduction before updapting, only for view purpose
//         $sql = "SELECT * FROM ".TB_PREF."empl_payslip WHERE id = " . db_escape($insert_id);
//         $results_view = db_query($sql, "Cannot get details from empl_payslip");
//         $row = db_fetch($results_view);
	}
	return $net;
}

function misc_payto_employee($empl_id, $salary_week, $salary_year, $wage_type, $rate, $fixed_amount, $calculated_pay, $advance)
{
	$success = false;
	//If this is not an advance payment, check if there are any unsettled advance payments
	//If available deduct the advances from the current payment, which will be the new payto amount
	$chk_sql = "SELECT * FROM ".TB_PREF."misc_payments WHERE wage_type_id = " . db_escape($wage_type) . " AND empl_id = " . db_escape($empl_id) . " AND
            advance = 1 AND adjusted_amount = 0";
	$chk_result = db_query($chk_sql, "Could not get misc payment details");
	$unsettled_amount = 0;
	if (db_num_rows($chk_result) > 0)
	{
		//Get the sum of unsettled amount
		while($chk_row = db_fetch_assoc($chk_result))
		{
			$unsettled_amount += $chk_row["paid"];
		}
		
	}
	$misc_sql = "INSERT INTO ".TB_PREF."misc_payments (empl_id, wage_type_id, rate, fixed_amount, payment_amount, payslip_week, payslip_year, date_generated, generated_by, advance) VALUES ("
			. db_escape($empl_id) . "," . db_escape($wage_type) . "," . $rate . "," . $fixed_amount . "," . ($calculated_pay - $unsettled_amount) . "," . $salary_week . "," . $salary_year. ", now(), " . db_escape($_SESSION["wa_current_user"]->user) . "," . db_escape($advance) . ")";
			db_query($misc_sql, "Could not insert misc payments");
			
			$success = true;
			
			return $success;
}

function approve_misc_payto_employee($misc_pay_id)
{
	$sql = "UPDATE ".TB_PREF."misc_payments SET approved = 1, date_approved = now(), approved_by = " . db_escape($_SESSION["wa_current_user"]->user) . " WHERE id = " . db_escape($misc_pay_id);
	db_query($sql, "Cannot approve misc payments");
	
	if (db_error_no() == 0) return true; else return false;
}

function undo_approve_misc_payto_employee($misc_pay_id)
{
	$sql = "UPDATE ".TB_PREF."misc_payments SET approved = 0, date_approved = null, approved_by = 0 WHERE id = " . db_escape($misc_pay_id);
	db_query($sql, "Cannot undo approved misc payments");
	
	if (db_error_no() == 0) return true; else return false;
}

function is_approved_misc_payto_employee($misc_pay_id)
{
	$sql = "SELECT * FROM ".TB_PREF."misc_payments WHERE id = " . db_escape($misc_pay_id);
	$result = db_query($sql, "Cannot get misc payments");
	$row = db_fetch($result);
	if ($row["approved"] == 1) return true; else return false;
}

function is_paid_misc_payto_employee($misc_pay_id)
{
	$sql = "SELECT * FROM ".TB_PREF."misc_payments WHERE id = " . db_escape($misc_pay_id);
	$result = db_query($sql, "Cannot get misc payments");
	$row = db_fetch($result);
	if ($row["paid"] == 1) return true; else return false;
}

function get_misc_pay($empl_id, $wage_type_id=null, $payslip_week=null)
{
	$sql = "SELECT * FROM ".TB_PREF."misc_payments WHERE empl_id = " . db_escape($empl_id);
	if ($wage_type_id)
		$sql .= " AND wage_type_id = ". db_escape($wage_type_id);
		if ($payslip_week)
			$sql .= " AND payslip_week = ". db_escape($payslip_week);
			
			return db_query($sql, "Cannot get employee misc payment details");
			
}

function get_misc_pay_between($from_date, $to_date, $empl_id = null, $wage_type_id=null)
{
	$sql = "SELECT mp.*, empl.empl_name as empname, empl.empl_code as empcode, wt.description as wagetype
            FROM ".TB_PREF."misc_payments mp, ".TB_PREF."employee empl, ".TB_PREF."wage_types wt
                    WHERE mp.date_paid
                    BETWEEN " . db_escape(date2sql($from_date)) . " AND " . db_escape(date2sql($to_date));
	
	
	if ($empl_id)
		$sql .= " AND mp.empl_id = ". db_escape($empl_id);
		if ($wage_type_id)
			$sql .= " AND mp.wage_type_id = ". db_escape($wage_type_id);
			
			$sql .= " AND mp.empl_id = empl.empl_id AND wt.id = mp.wage_type_id";
			
			return db_query($sql, "Cannot get employee misc payment details between");
			
}



function undo_misc_payto_employee($empl_id, $salary_week, $salary_year, $wage_type)
{
	$success = false;
	
	$sql = "DELETE FROM ".TB_PREF."misc_payments WHERE empl_id = " . db_escape($empl_id) . "
            AND wage_type_id = " . db_escape($wage_type) . "
                    AND payslip_week = " . $salary_week. "
                            AND payslip_year = " . $salary_year . "
                                    AND approved = 0 AND paid = 0";
	db_query($sql, "Could not delete misc payments");
	
	$success = true;
	return $success;
	
}

function get_sql_for_empl_misc_pay_view($from_date, $to_date, $empl_id = null, $wage_type_id=null)
{
    $week = get_week_no($to_date);
    $sql = "SELECT mp.*, empl.empl_name as empname, empl.empl_code as empcode, wt.description as wagetype, jr.resp_type_id, rt.id as rtid, rt.description as rtdescription
            FROM ".TB_PREF."misc_payments mp, ".TB_PREF."employee empl, ".TB_PREF."wage_types wt, ".TB_PREF."job_responsibilities jr, ".TB_PREF."responsibility_types rt
                    WHERE mp.payslip_week = " . db_escape($week);
    if ($empl_id)
        $sql .= " AND mp.empl_id = ". db_escape($empl_id);
        
        $sql .= " AND mp.empl_id = empl.empl_id
                AND wt.id = mp.wage_type_id
                AND jr.id = empl.resp_id
                AND jr.resp_type_id = rt.id";
        
    if ($wage_type_id)
        $sql .= " AND rt.id = ". db_escape($resp_type);
    return $sql;
}

//function get_sql_for_empl_misc_pay($from_date, $to_date, $empl_id=null, $resp_type=null)
function get_sql_for_empl_misc_pay($week, $year, $empl_id=null, $resp_type=null)
{
	$sql = "SELECT mp.*, empl.empl_name as empname, empl.empl_code as empcode, wt.description as wagetype, jr.resp_type_id, rt.id as rtid, rt.description as rtdescription
            FROM ".TB_PREF."misc_payments mp, ".TB_PREF."employee empl, ".TB_PREF."wage_types wt, ".TB_PREF."job_responsibilities jr, ".TB_PREF."responsibility_types rt
                    WHERE mp.payslip_week = " . db_escape($week);
	if ($empl_id)
		$sql .= " AND mp.empl_id = ". db_escape($empl_id);
		
    $sql .= " AND mp.empl_id = empl.empl_id 
                AND wt.id = mp.wage_type_id 
                AND jr.id = empl.resp_id 
                AND jr.resp_type_id = rt.id";
		
    if ($resp_type)
	   $sql .= " AND rt.id = ". db_escape($resp_type);
			
    return $sql;
}

function is_paid_salary($ps_id)
{
	$sql = "SELECT * FROM ".TB_PREF."empl_payslip WHERE id = " . db_escape($ps_id);
	error_log("payslip_db.inc::is_paid_salary()::SQL::: " . $sql);
	$result = db_query($sql, "Cannot get misc payments");
	$row = db_fetch($result);
	if ($row["date_paid"] != null) return true; else return false;
}

function exists_payslip($ps_no)
{
	$sql = "SELECT id FROM ".TB_PREF."empl_payslip WHERE id=".db_escape($ps_no);
	$result = db_query($sql, "Cannot retreive a payslip");
	
	return (db_num_rows($result) > 0);
}

function exists_payslip_payment($pymt_id)
{
    $sql = "SELECT id FROM ".TB_PREF."empl_payslip_payment WHERE id=".db_escape($pymt_id);
    $result = db_query($sql, "Cannot retreive a payslip payment");
    
    return (db_num_rows($result) > 0);
}


function get_wage_type_payments_between($from_date, $to_date, $wage_type_id=null)
{
	$sql = "SELECT *
            FROM ".TB_PREF."v_payslip_details
                    WHERE date_paid
                    BETWEEN " . db_escape(date2sql($from_date)) . " AND " . db_escape(date2sql($to_date));
	
	if ($wage_type_id)
		$sql .= " AND wage_type_id = ". db_escape($wage_type_id);
		
		return db_query($sql, "Cannot get wage type payment details between");
		
}
//------------------------------------ for voiding payout-----------
function post_void_payslip($type,$type_no)
{
    begin_transaction();
    $select_sql = "SELECT * FROM ".TB_PREF."empl_payslip_payment WHERE id = " . db_escape($type_no);
    $result = db_query($select_sql, "Could not get payslip payment details");
    
    if (db_num_rows($result) > 0)
    {
        $row = db_fetch($result);
        $payslip_id = $row['payslip_id'];
        
        void_gl_trans($type, $type_no);
        
        $upd_sql = "UPDATE ".TB_PREF."empl_payslip SET date_paid = NULL  WHERE id = " . db_escape($payslip_id);
        db_query($upd_sql, "Could not update payout date");
        
        $sql = "SELECT epi.*, wt.*, ep.*, rwt.* FROM ".TB_PREF."empl_payslip_items epi
                        LEFT JOIN ".TB_PREF."wage_types wt ON wt.id = epi.wage_type_id
                        LEFT JOIN ".TB_PREF."empl_payslip ep ON ep.id = epi.payslip_id
                        LEFT JOIN ".TB_PREF."resp_wage_types rwt ON rwt.id = epi.resp_wagetype_id
						AND rwt.wage_type_id = epi.wage_type_id
                                WHERE payslip_id =".db_escape($payslip_id);
        $results_psl = db_query($sql, "Could not get payslip lines");
        while($result_psl = db_fetch_assoc($results_psl)) {
            $amount = $result_psl["amount"];
            if ($result_psl["ref_id"] > 0)
            {
                void_repay_advance($result_psl["ref_id"], $result_psl["empl_id"], abs($amount));
            }
        }
        
        $upd_sql = "DELETE FROM ".TB_PREF."empl_payslip_payment WHERE id = " . db_escape($type_no);
        db_query($upd_sql, "Could not delete payment info");
        
        commit_transaction();
    }
    
}
