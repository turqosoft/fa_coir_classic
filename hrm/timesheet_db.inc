<?php
/**********************************************************************
 * YIS::Added::30122016::Ticket#137::HCM&Payroll Enhancements
 * YIS::Modified::07022017::Ticket#137::Modified get_timesheet_list(..), added empl_id filter, job_resp_type filter
 * 21122018::Ticket#948: Payroll Implementation
 * 26032019::Ticket#1040: Ability to enter hours worked in Timesheet
 * 17042020::Feature #240 - PHASE 3 - [B11]Changes in PaySlip.(Week date and hours worked)
 ***********************************************************************/
function get_timesheet_inquiry($from_date, $to_date)
{
    $sql = "SELECT  wm.*,jd.empl_id,jd.approved,emp.empl_code,emp.empl_name FROM ".TB_PREF."worker_job_details jd,".TB_PREF."worker_job_master wm,".TB_PREF."employee emp WHERE job_date >= ".db_escape(date2sql($from_date))
	. " AND job_date <= ".db_escape(date2sql($to_date))."AND wm.id = jd.master_job_id AND jd.empl_id = emp.empl_id " ;
	
	if ($_POST['empl_id'])
	$sql .= " AND emp.empl_id = " . $_POST['empl_id'];
	if ($_POST['job_resp_type'])
	$sql .= " AND wm.job_id = " . $_POST['job_resp_type'];
	$sql .= " ORDER BY  wm.job_date";
	error_log("SQL:: " . $sql);
    return db_query($sql,"timesheet entries could not be retreived");
}

function get_timesheet_list($from_date)
{
    $sql = "SELECT * FROM ".TB_PREF."worker_job_master WHERE job_date = ".db_escape(date2sql($from_date));
    return db_query($sql,"timesheet entry could not be retreived");
}

function get_timesheet_details($selected_id)
{
    $sql = "SELECT * FROM ".TB_PREF."worker_job_details WHERE master_job_id = ".db_escape($selected_id);
    return db_query($sql,"timesheet entry could not be retreived");
}

function get_sql_for_timesheet_list($from_date, $to_date, $empl_id) {
    $sql = "SELECT  wm.*,jd.empl_id,jd.approved, jd.pay_amount, jd.contribution, jd.pay_slip, emp.empl_code,emp.empl_name 
		FROM " . TB_PREF . "worker_job_details jd," . TB_PREF . "worker_job_master wm," . TB_PREF . "employee emp 
		WHERE job_date >= " . db_escape ( date2sql ( $from_date ) ) . " 
		AND job_date <= " . db_escape ( date2sql ( $to_date ) ) . "AND wm.id = jd.master_job_id AND jd.empl_id = emp.empl_id ";
	
	if ($_POST ['empl_id'])
		$sql .= " AND emp.empl_id = " . $_POST ['empl_id'];
	
	$sql .= " ORDER BY  wm.job_date";
	return $sql;
}

function get_timesheet_days($from_date, $to_date, $empl_id)
{
    $sql = "SELECT  DISTINCT job_date
		FROM " . TB_PREF . "worker_job_details jd," . TB_PREF . "worker_job_master wm," . TB_PREF . "employee emp
		WHERE job_date >= " . db_escape ( date2sql ( $from_date ) ) . "
		AND job_date <= " . db_escape ( date2sql ( $to_date ) ) . "AND wm.id = jd.master_job_id AND jd.empl_id = emp.empl_id ";
    
    $sql .= " AND emp.empl_id = " . db_escape($empl_id);
    $sql .= " ORDER BY  wm.job_date";
    $result = db_query($sql, "Could not get timesheet details");
    return db_num_rows($result);
}

//26032019::Ticket#1040: Ability to enter hours worked in Timesheet
function get_timesheet_hours($from_date, $to_date, $empl_id)
{
    $sql = "SELECT  SUM(jd.work_hours) as workhours
		FROM " . TB_PREF . "worker_job_details jd," . TB_PREF . "worker_job_master wm," . TB_PREF . "employee emp
		WHERE job_date >= " . db_escape ( date2sql ( $from_date ) ) . "
		AND job_date <= " . db_escape ( date2sql ( $to_date ) ) . "AND wm.id = jd.master_job_id AND jd.empl_id = emp.empl_id ";
    
    $sql .= " AND emp.empl_id = " . db_escape($empl_id);
    $sql .= " ORDER BY  wm.job_date";
    $result = db_query($sql, "Could not get work hours from timesheet details");
    $row = db_fetch($result);
    return $row['workhours'];
}

function get_timesheet($selected_id)
{
    $sql = "SELECT wjm.*, cat.description 
        FROM ".TB_PREF."worker_job_master wjm , ".TB_PREF."stock_category cat
        WHERE wjm.item_category = cat.category_id AND
        id = ".db_escape($selected_id);
    $result = db_query($sql,"timesheet entry could not be deleted");
    return db_fetch($result);
}

//YIS::Added::10022017::Ticke$_POST['worker_id']t#167- Show timesheet entries in payslip
function update_timesheet_ps($timesheet_id, $empl_id, $ps_id)
{
    $sql = "UPDATE ".TB_PREF."worker_job_details SET pay_slip = " . db_escape($ps_id) . " 
    		WHERE master_job_id = ". db_escape($timesheet_id) . " AND empl_id = " . db_escape($empl_id);
    db_query($sql,"timesheet entries could not be updated");
}

function get_timesheet_ps($ps_id)
{
    $sql = "SELECT tm.*, emp.empl_name, emp.empl_code, sm.description as product, sc.description as category, jr.description as job
            FROM ".TB_PREF."timesheet tm, ".TB_PREF."employee emp, ".TB_PREF."stock_master sm, ".TB_PREF."job_responsibilities jr , ".TB_PREF."stock_category sc
                    WHERE sm.stock_id = tm.stock_id AND jr.id = tm.resp_id AND sc.category_id = sm.category_id
                            AND emp.empl_id = tm.empl_id AND tm.payslip_id = ". db_escape($ps_id);
    
    return db_query($sql,"could not get timesheet for ps");
}

function delete_timesheet($selected_id)
{
    $sql = "DELETE FROM ".TB_PREF."worker_job_master WHERE id = ". db_escape($selected_id);
    db_query($sql,"timesheet entries could not be deleted");
}

function delete_timesheet_details($selected_id)
{
    $sql = "DELETE FROM ".TB_PREF."worker_job_details
    		WHERE master_job_id = ". db_escape($selected_id);
    db_query($sql,"timesheet entries could not be deleted");
}

//26032019::Ticket#1040: Ability to enter hours worked in Timesheet
function add_timesheet($category_id,$job,$rate, $rate_measure, $i_description, $length=0, $width=0, $dim_measure, $quantity,
        $qty_units,$amount,$notes, $from_date, $hours=0)
{
    $sql = "INSERT INTO ".TB_PREF."worker_job_master (item_category,job_id,job_rate, rate_measure, item_description,
    length, width, dim_measure, 
    quantity,units,amount,job_notes,job_date, work_hours) 
    		VALUES (" . db_escape($category_id) . ","  . db_escape($job) . ",".db_escape($rate) . ",".db_escape($rate_measure) . "," . db_escape($i_description) . 
    		"," . db_escape($length) ."," . db_escape($width) ."," . db_escape($dim_measure) ."," . db_escape($quantity) ."," . db_escape($qty_units) ."," . db_escape($amount) 
    		.",". db_escape($notes) ."," . db_escape(date2sql($from_date)) ."," . db_escape($hours) .")";
    db_query($sql,"can't add details");
    $insert_id = db_insert_id();
    return $insert_id;
}

//26032019::Ticket#1040: Ability to enter hours worked in Timesheet
function update_timesheet($selected_id, $category_id,$job,$rate, $rate_measure, $i_description, $length=0, $width=0, $dim_measure, $quantity,
        $qty_units,$amount,$notes='', $hours=0)
{
    $sql = "UPDATE ".TB_PREF."worker_job_master SET item_category= " . db_escape($category_id) . "
        ,job_id=". db_escape($job) .",job_rate= " . db_escape($rate) . ", rate_measure= " . db_escape($rate_measure) . 
        ", item_description= " . db_escape($i_description) .",
        length= " . db_escape($length) .", width= " . db_escape($width) .", dim_measure= " . db_escape($dim_measure) .",
        quantity= " . db_escape($quantity) .",units= " . db_escape($qty_units) 
        .",amount= " . db_escape($amount) .",job_notes= " . db_escape($notes) .",work_hours= " . db_escape($hours)
        . " WHERE id = ". db_escape($selected_id);    
    
    db_query($sql,"timesheet entries could not be updated");
}

//26032019::Ticket#1040: Ability to enter hours worked in Timesheet
function add_timesheet_worker($fk_id, $worker_id, $contribution,$pay_amount, $hours=0)
{
    $sql = "INSERT INTO ".TB_PREF."worker_job_details (master_job_id,empl_id,contribution,pay_amount, work_hours) 
    		VALUES (" . db_escape($fk_id) . "," . db_escape($worker_id) 
    		.",". db_escape($contribution) .",".db_escape($pay_amount) .",".db_escape($hours).")";
    db_query($sql,"can't add details");
}

//26032019::Ticket#1040: Ability to enter hours worked in Timesheet
function update_timesheet_details($update_id, $worker_id, $contribution,$pay_amount, $hours=0)
{
	$sql = "UPDATE ".TB_PREF."worker_job_details SET contribution = " . db_escape($contribution)
	.", pay_amount =". db_escape($pay_amount) .", work_hours =". db_escape($hours) ."
		WHERE  master_job_id = ". db_escape($update_id)."AND empl_id =".db_escape($worker_id);
    db_query($sql,"can't add details");
}

function get_job_responsibility($selected_id)
{
    $sql = "SELECT * FROM ".TB_PREF."job_responsibilities WHERE id = ".db_escape($selected_id);
    $result = db_query($sql,"The job responsibility could not be found");
    return db_fetch($result);
}

function get_contribution($selected_id,$empid)
{
    $sql = "SELECT contribution FROM ".TB_PREF."worker_job_details 
    		WHERE  	master_job_id = ".db_escape($selected_id). "
    		AND empl_id=".db_escape($empid);
    $result = db_query($sql,"setting   contribution error ");
    $row  = db_fetch($result);
    return $row['0'];
}
//17042020::Feature #240 - PHASE 3 - [B11]Changes in PaySlip.(Week date and hours worked)
function get_work_hours($empid, $from_date, $to_date)
{
    $sql = "SELECT SUM(wjd.work_hours) FROM ".TB_PREF."worker_job_details wjd, ".TB_PREF."worker_job_master wjm
    		WHERE  	wjd.master_job_id = wjm.id
    		AND wjd.empl_id=".db_escape($empid) . " AND wjm.job_date BETWEEN " . db_escape(date2sql($from_date)) . " AND " . db_escape(date2sql($to_date));
//     error_log("timesheet_db.inc:: get_work_hours SQL ::: " . $sql);
    $result = db_query($sql,"setting   contribution error ");
    $row  = db_fetch($result);
    return $row['0'];
}


function get_worker_count($selected_id)
{
    $sql = "SELECT count(*) FROM ".TB_PREF."worker_job_details
    		WHERE  	master_job_id = ".db_escape($selected_id);
    $result = db_query($sql,"Could not get worker count");
    $row  = db_fetch($result);
    return $row['0'];
}

function get_basic_product_details($category_id,$job_res)
{
    $sql = "SELECT basic_factor FROM ".TB_PREF."item_category_basic_rate 
    		WHERE category_id = ".db_escape($category_id). "
    		AND resp_id = ".db_escape($job_res);
    $factor = db_query($sql,"can't get basic rate");
    $val = db_fetch($factor);
    return  $val['0'];
}

function update_attendance($selected_id,$month,$year,$work_days,$leave_days,$lop)
{
    $sql = "UPDATE ".TB_PREF."emp_attendance SET work_days = " . db_escape($work_days) . ",
    		leave_days =". db_escape($leave_days) .",lop = " . db_escape($lop)."
    		WHERE emp_id = ". db_escape($selected_id). "AND ".TB_PREF."emp_attendance.month =".db_escape($month)."
    		AND ".TB_PREF."emp_attendance.year =".db_escape($year);
    db_query($sql,"Attendance entries could not be updated");
}
	
function get_employee_list($month,$year)
{
    $inactive = 0;
    $sql = "SELECT ".TB_PREF."employee.empl_id,".TB_PREF."employee.empl_name ,".TB_PREF."emp_attendance .*
    		FROM ".TB_PREF."employee 
    		LEFT JOIN ".TB_PREF."emp_attendance 
    		ON ".TB_PREF."employee.empl_id = ".TB_PREF."emp_attendance.emp_id
    		AND ".TB_PREF."emp_attendance.month =".db_escape($month)."AND ".TB_PREF."emp_attendance.year =".db_escape($year)." 
    		WHERE ".TB_PREF."employee.inactive =".db_escape($inactive);
    	
    return db_query($sql,"can't getEmployee");
}

function exists_attendance($empid,$month,$year)
{
    $sql = "SELECT * FROM  ".TB_PREF."emp_attendance 
    		WHERE ".TB_PREF."emp_attendance.emp_id =" .db_escape($empid)."AND ".TB_PREF."emp_attendance.month = ".db_escape($month)." 
    		AND ".TB_PREF."emp_attendance.year =".db_escape($year);
    $row = db_query($sql,"can't get Employee Attendance");
    	if(db_num_rows($row) > 0)
    	{
    		return true;
    	}
    	else {
    		return false;
    	}
}

function insert_attendance($empl_id,$month,$year,$work_days,$leave_days,$lop)
{
    $sql = "INSERT INTO ".TB_PREF."emp_attendance (emp_id,month,year,work_days,leave_days,lop)
     		VALUES (". db_escape($empl_id) . ",". db_escape($month) . ",". db_escape($year). ",".
    		db_escape($work_days) . "," . db_escape($leave_days) .",". db_escape($lop) .")";
    return db_query($sql,"can't add details");
}

function update_timesheet_status($selected_id, $status_code)
{ 
    $timesheet= split ("-", $selected_id); 
    $value1 = $timesheet[0];
    $value2 = $timesheet[1];	
    $sql = "UPDATE ".TB_PREF."worker_job_details SET approved = " . db_escape($status_code) . ",
     		approved_on = CURDATE(),approved_by = " . db_escape($_SESSION["wa_current_user"]->user) . "
    		WHERE  master_job_id = ".db_escape($value1). "AND empl_id =".db_escape($value2);
    db_query($sql,"timesheet status could not be updated");
}

function get_attendance($empl_id,$month,$year)
{
    $sql = "SELECT * FROM  ".TB_PREF."emp_attendance
    		WHERE ".TB_PREF."emp_attendance.emp_id =" .db_escape($empl_id)
    		."AND ".TB_PREF."emp_attendance.month = ".db_escape($month)."
    		AND ".TB_PREF."emp_attendance.year =".db_escape($year);
    error_log("timesheet_db.inc::get_attendance()::SQL:: " . $sql);
    return db_query($sql,"can't get Employee Attendance");
}

?>

