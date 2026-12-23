<?php
function chk_duplicate($empl_code, $empl_id=null) {
    $sql = "SELECT COUNT(*) FROM ".TB_PREF."employee WHERE empl_code=".db_escape($empl_code) . " AND empl_id != ".db_escape($empl_id);
    error_log(sprintf(_("YIS::employee_db.php::chk_duplicate()::SQL:: %s "), $sql));
    if ($empl_id)
        return check_empty_result("SELECT COUNT(*) FROM ".TB_PREF."employee WHERE empl_code=".db_escape($empl_code) . " AND empl_id != ".db_escape($empl_id));
    else
        return check_empty_result("SELECT COUNT(*) FROM ".TB_PREF."employee WHERE empl_code=".db_escape($empl_code));
}
function get_employee($employee_id){
    $sql = "SELECT * FROM ".TB_PREF."employee WHERE empl_id=".db_escape($employee_id);
    $result = db_query($sql, "could not get employee details");

    return db_fetch($result);
}

function get_employee_basic_pay($employee_id){
    $sql = "SELECT basic_pay FROM ".TB_PREF."employee WHERE empl_id=".db_escape($employee_id);
    $result = db_query($sql, "could not get employee basic");
    $row = db_fetch($result);
    return $row[0];
}

function get_empl_name($id) {
    $sql = "SELECT empl_name FROM ".TB_PREF."employee WHERE empl_id=".db_escape($id)."LIMIT 1";

    $result = db_query($sql, "could not get employee name");

    $row = db_fetch_row($result);
    return $row[0];
}


function get_sql_employee_list($emp_id=null, $resp_type=null)
{
    $sql = "SELECT emp.*, jr.resp_type_id, rt.id as rtid, rt.description as rtdescription 
            FROM " .TB_PREF."employee emp , ".TB_PREF."job_responsibilities jr, ".TB_PREF."responsibility_types rt WHERE 1=1";
    if ($emp_id)
        $sql .= " AND empl_id = ".db_escape($emp_id);
    if ($resp_type)
        $sql .= " AND rt.id = ". db_escape($resp_type);
        
    $sql .= " AND jr.id = emp.resp_id AND jr.resp_type_id = rt.id";
        
    error_log(sprintf(_("YIS::employee_db.php::get_employee_list()::SQL:: %s "), $sql));
    return $sql;
}

function get_empl_responsibility($employee_id){
    $sql = "SELECT resp_id FROM ".TB_PREF."employee WHERE empl_id=".db_escape($employee_id);
    //error_log(sprintf(_("YIS::employee_db.inc::get_empl_responsibility::SQL:: %s "), $sql));
    
    $result = db_query($sql, "could not get employee responsibility");

    $row = db_fetch($result);
    return $row[0];
}

function update_employee( $empl_id, $empl_name, $com_address, $per_address, 
        $dob,$case,$mobile_phone, $email, $doj, $empl_code, 
		$emp_type_id, $designation_id, $resp_id, $inactive,$_payment_mode,
        $bank_name, $account_no,$city,$ifscode, $pf_no, $esic_no, $pan, $basic_pay=0, $pay_frequency=0){
    	
    $date_of_birth = date2sql($dob);
    $date_of_join = date2sql($doj);
    
    $sql = "UPDATE ".TB_PREF."employee SET
		empl_name=".db_escape($empl_name).",
		comm_address=".db_escape($com_address).",
		perm_address=".db_escape($per_address).",
		date_of_birth=".db_escape($date_of_birth).",
        gender=".db_escape($case).",
		mobile_phone=".db_escape($mobile_phone).",
		email=".db_escape($email).",
		date_of_join=".db_escape($date_of_join)."	,
		empl_code=".db_escape($empl_code).",
		emp_type_id=".db_escape($emp_type_id).",
		desig_id=".db_escape($designation_id).",
		resp_id=".db_escape($resp_id).",
		inactive=".db_escape($inactive).",
		payment_mode=".db_escape($_payment_mode).",
		bank_name=".db_escape($bank_name).",
		account_no=".db_escape($account_no).",
		city=".db_escape($city).",
		ifscode=".db_escape($ifscode).",
		pf_no=".db_escape($pf_no).",
		esic_no=".db_escape($esic_no).",
        pan=".db_escape($pan).",
        basic_pay=".db_escape($basic_pay).",
		pay_frequency=".db_escape($pay_frequency)."
		        WHERE empl_id=".db_escape($empl_id);

    db_query($sql,"The employee could not be added");

    return  $empl_id;
}
function add_employee($empl_name, $com_address, $per_address, 
		$dob,$case,$mobile_phone, $email, $doj, $empl_code, 
		$emp_type_id, $designation_id, $resp_id,$_payment_mode,
		$bank_name, $account_no,$city,$ifscode,$pf_no, $esic_no, $pan,
        $basic_pay=0, $pay_frequency=0) {
    $date_of_birth = date2sql ( $dob );
    $date_of_join = date2sql ( $doj );
    $sql = "INSERT INTO " . TB_PREF . "employee (  empl_name, comm_address, perm_address,  
            date_of_birth,gender,mobile_phone, email, date_of_join, empl_code, 
            emp_type_id, desig_id, resp_id,payment_mode ,bank_name, account_no,city,ifscode, pf_no, esic_no, pan,
            basic_pay, pay_frequency) VALUES (" .

    db_escape ( $empl_name ) . ", " . db_escape ( $com_address ) . ", " . db_escape ( $per_address ) . ", " 
    		. db_escape ( $date_of_birth ) . ", ". db_escape ( $case) .", " . db_escape ( $mobile_phone ) . ", " . db_escape ( $email ) . ", " . db_escape ( $date_of_join ) . ", " . db_escape ( $empl_code ) . ", " 
                    . db_escape ( $emp_type_id ) . ", " . db_escape ( $designation_id ) . "," . db_escape ( $resp_id ) 
                    . ",". db_escape ( $_payment_mode) ."," . db_escape ( $bank_name ) . "," . db_escape ( $account_no ) . ",". db_escape ( $city ) .",". db_escape ( $ifscode ) ."," . db_escape ( $pf_no ) . "," 
                            . db_escape ( $esic_no ) . "," . db_escape ( $pan )
                            . "," . db_escape ( $basic_pay ). "," . db_escape ( $pay_frequency ).")";
    db_query ( $sql, "The employee could not be added" );
    return db_insert_id ();
}
function delete_employee($empl_id){
    $sql="DELETE FROM ".TB_PREF."employee WHERE empl_id=".db_escape($empl_id);
    db_query($sql, "could not delete the selected Employee");
}




//--------------------------------------------------------------------------------------------


