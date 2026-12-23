<?php
/*
 * YIS::Modified::07022017::Added back account param to payout_payment_request(..)
 * YIS::Modified::10022017::Added repay_advance(..)
 * 01042020::Bug #236-Bug in Advance payment processing in payroll
 * Bug #238- Wrong journal entries being posted while paying out advance payment(loan) to employees.
 */

function process_payment_request($payment_date, $payment_type, $payment_amount)
{
    $success = false;
    //1. Get the list of all active employees.
    $sql = get_sql_employee_list();
    $results = db_query($sql, "could not get employee list");
    
    //2. Iterate through the employee list.
    while($result = db_fetch_assoc($results)) {
        //3. If the employee has been selected in the UI for payslip generation.
        if ($_SESSION['selected_emp'][$result['empl_id']] == 1)
        {
            begin_transaction();
            $sql = "INSERT INTO ".TB_PREF."advance_payments (advance_payment_type_id, empl_id, date_request, amount, issued_by) VALUES 
                    (". db_escape($payment_type) . "," . db_escape($result['empl_id']) . "," . db_escape(date2sql($payment_date)) . "," . db_escape($payment_amount) . "," . 
                            db_escape($_SESSION["wa_current_user"]->user) . ")";
            db_query($sql, "Could not insert into advance_payments");
            commit_transaction();
            $success = true;
        }
    }
    return $success;
}

function approve_payment_request($selected_id)
{
    $sql = "UPDATE ".TB_PREF."advance_payments SET approved = 1, date_approved=now(), approved_by = " . db_escape($_SESSION["wa_current_user"]->user) . 
    " WHERE id = " . db_escape($selected_id);
    
    db_query($sql, "Could not approve selected requests - "  . $selected_id);
}

function revoke_approve_payment_request($selected_id)
{
    $sql = "UPDATE ".TB_PREF."advance_payments SET approved = 0, date_approved=null, approved_by = " . db_escape($_SESSION["wa_current_user"]->user) .
    " WHERE id = " . db_escape($selected_id);

    db_query($sql, "Could not revoke approve selected requests - " . $selected_id);
}

//01042020::Bug #236-Bug in Advance payment processing in payroll
function payout_payment_request($selected_id, $bank_account)
{
    global $Refs;
    $sql = "SELECT ap.*, apt.description as adv_payment_type, wt.description as wage_type, wt.account_code as account  FROM 
                    ".TB_PREF."advance_payments ap, ".TB_PREF."advance_payment_types apt, ".TB_PREF."wage_types wt WHERE 
                        apt.id = ap.advance_payment_type_id
                            AND wt.id = apt.wage_type_id
                            AND ap.id = ". db_escape($selected_id);
    $result = db_query($sql, "Could not get advance pay details for - " . $selected_id);
    $total = 0;
    if (db_num_rows($result) > 0)
    {
        begin_transaction();
        $row = db_fetch($result);
        $trans_type = ST_EMPL_ADV_PAYMENT;
        $trans_id = $row["id"];
        $date_ = Today();
        $account_code = $row["account"];
        $dim = 0;
        $dim2 = 0;
        $amount = $row["amount"];
        $empl_id = $row["empl_id"];
        
        $memo_ = "Employee Advance payment for Employee ID:" . $row["empl_id"];
        
        $total += add_gl_trans_employee($trans_type, $trans_id, $date_, $account_code,
                $dim, $dim2, $amount, $empl_id, "", 0, $row["wage_type"] . "-" . $memo_);
        
        $salary_bank_account_code = get_bank_gl_account($bank_account);
        
        $total += add_gl_trans($trans_type, $trans_id, $date_,	$salary_bank_account_code,
            $dim, $dim2, $memo_, -$amount, null, PT_EMPLOYEE, $empl_id,
                "The general ledger transaction could not be added for the Salary advance Payment for employee id - ". $empl_id);
        
        $ref1 = $Refs->get_next($trans_type);
        $Refs->save($trans_type, $trans_id, $ref1);
        add_audit_trail($trans_type, $trans_id, $date_);
        
        $sqlupd = "UPDATE ".TB_PREF."advance_payments SET paid = 1, date_paid=now() WHERE id = " . db_escape($selected_id);
    
        db_query($sqlupd, "Could not process payment for selected requests - " . $selected_id);
        
        commit_transaction();
    }
}

function get_emp_advance_balance($empl_id)
{
    $sql = "SELECT sum(amount) as disbursed, sum(amount_repaid) as repaid,  sum(amount_repaid) - sum(amount) as balance FROM ".TB_PREF."advance_payments WHERE 
            empl_id = " . db_escape($empl_id) . " GROUP by empl_id";
    $result = db_query($sql, "Could not get advance_payments");
    $row = db_fetch($result);
    return $row;
}

function get_advance_request_list($empl_id=null, $trans_id=null)
{
    $sql = "SELECT ap.*, empl.empl_name, empl.empl_code, apt.description as paymenttype
            FROM ".TB_PREF."employee empl, ".TB_PREF."advance_payments ap, ".TB_PREF."advance_payment_types apt WHERE 1=1 ";
    
    if ($empl_id)
        $sql .= " AND ap.empl_id=" . db_escape($empl_id);
    
    if ($trans_id)
        $sql .= " AND ap.id=" . db_escape($trans_id);
        
    
     $sql .= " AND ap.empl_id = empl.empl_id AND apt.id = ap.advance_payment_type_id";
     return db_query($sql, "Could not get advance_payments list");
}

//Bug #238- Wrong journal entries being posted while paying out advance payment(loan) to employees.
function get_advance_payment($trans_id)
{
    $sql = "SELECT ap.*, empl.empl_name, empl.empl_code, apt.description as paymenttype
            FROM " . TB_PREF . "employee empl, " . TB_PREF . "advance_payments ap, " . TB_PREF . "advance_payment_types apt WHERE 1=1 ";
    $sql .= " AND ap.id=" . db_escape($trans_id);
    $sql .= " AND ap.empl_id = empl.empl_id AND apt.id = ap.advance_payment_type_id";

    return db_query($sql, "Could not get advance_payment");
}


function get_advance_repayment_list($apr_id=null)
{
    $sql = "SELECT apr.*, empl.empl_name, empl.empl_code
             FROM ".TB_PREF."employee empl, ".TB_PREF."advance_repayments apr WHERE 1=1 ";

    if ($apr_id)
        $sql .= " AND apr.advance_payment_id=" . db_escape($apr_id);

        $sql .= " AND apr.empl_id = empl.empl_id";
        return db_query($sql, "Could not get advance repayments list");
}

//01042020::Bug #236-Bug in Advance payment processing in payroll
function get_sql_for_advance_request_list($from_date, $to_date, $empl_id, $resp_type=null)
{
    $sql = "SELECT ap.*, empl.empl_name, empl.empl_code , apt.description as paymenttype, jr.resp_type_id, rt.id as rtid, rt.description as rtdescription
            FROM ".TB_PREF."employee empl, ".TB_PREF."advance_payments ap, ".TB_PREF."advance_payment_types apt, ".TB_PREF."job_responsibilities jr, ".TB_PREF."responsibility_types rt 
                    WHERE ap.date_request BETWEEN " . db_escape(date2sql($from_date)) . " AND " . db_escape(date2sql($to_date)); 
    
    if ($empl_id)
        $sql .= " AND ap.empl_id=" . db_escape($empl_id);
    
    if ($resp_type)
        $sql .= " AND rt.id = ". db_escape($resp_type);
        
    
    $sql .= " AND ap.empl_id = empl.empl_id AND apt.id = ap.advance_payment_type_id  AND jr.id = empl.resp_id AND jr.resp_type_id = rt.id";
    return $sql;
}



//Ticket#168::10022017::Salary advance deduction not handled correctly if multiple advances taken by employee
function get_advance_payment_type($id)
{
    $sql = "SELECT apt.description as advance_payment_type
            FROM " .
             TB_PREF . "advance_payments ap, " .
             TB_PREF . "advance_payment_types apt WHERE 1=1 AND ap.id = " . db_escape($id) . " AND apt.id = ap.advance_payment_type_id";
    
    $result = db_query($sql, "Could not get advance payment type");
    $row = db_fetch($result);
    return $row["advance_payment_type"];
}

//Ticket#168::10022017::Salary advance deduction not handled correctly if multiple advances taken by employee
function repay_advance($id, $empl_id, $amount=0)
{
    $sql = "UPDATE ".TB_PREF . "advance_payments SET amount_repaid = amount_repaid + " . db_escape($amount) . " WHERE id = ". db_escape($id);
    db_query($sql, "Could not update advance payments");
    
    $sql = "INSERT INTO ".TB_PREF . "advance_repayments (advance_payment_id, empl_id, date_repaid, amount) VALUES (" . db_escape($id) . "," . db_escape($empl_id) . ",now()," . $amount . ")";
    db_query($sql, "Could not insert into advance repayments");
}

function void_repay_advance($id, $empl_id, $amount=0)
{
    $sql = "UPDATE ".TB_PREF . "advance_payments SET amount_repaid = amount_repaid - " . db_escape($amount) . " WHERE id = ". db_escape($id);
    db_query($sql, "Could not update advance payments for voiding transaction.");
    
    $sql = "DELETE FROM ".TB_PREF . "advance_repayments  WHERE id = ".db_escape($id);
    db_query($sql, "Could not Delete advance repayments for voiding transanction.");
}