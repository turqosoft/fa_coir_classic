<?php

//YIS::17092017
function top_customers($inactive=0)
{
    $begin = begin_fiscalyear();
    $today = Today();
    $begin1 = date2sql($begin);
    $today1 = date2sql($today);
    
    $limit = 10;
    
    $sql = "SELECT SUM((ov_amount + ov_discount) * rate * IF(trans.type = " .
             ST_CUSTCREDIT . ", -1, 1)) AS total,d.debtor_no, d.name" . " FROM " .
             TB_PREF . "debtor_trans AS trans, " . TB_PREF .
             "debtors_master AS d" . " WHERE trans.debtor_no=d.debtor_no" .
             " AND (trans.type = " . ST_SALESINVOICE . " OR trans.type = " .
             ST_CUSTCREDIT . ")" .
             " AND tran_date >= '$begin1' AND tran_date <= '$today1'";
    $sql .= " GROUP by d.debtor_no ORDER BY total DESC, d.debtor_no " . " LIMIT " .
            $limit;
    
    error_log(sprintf(_("YIS::dasboard.php::top_customers()::SQL:: %s "), $sql));
                                                
    $result = db_query($sql, "could not get top customers");
        
        while ($data = db_fetch($result, "error"))
        {
            
            $info[] = array(
                    'debtor_no' => $data['debtor_no'],
                    'name' => $data['name'],
                    'total' => $data['total']
            );
        }
        return $info;
}

//YIS::17092017
function top_suppliers($inactive=0)
{
    $begin = begin_fiscalyear();
    $today = Today();
    $begin1 = date2sql($begin);
    $today1 = date2sql($today);
    
    $limit = 10;
    
    $sql = "SELECT SUM((trans.ov_amount + trans.ov_discount) * rate) AS total, s.supplier_id, s.supp_name FROM
            " .
             TB_PREF . "supp_trans AS trans, " . TB_PREF .
             "suppliers AS s WHERE trans.supplier_id=s.supplier_id
            AND (trans.type = " .
             ST_SUPPINVOICE . " OR trans.type = " . ST_SUPPCREDIT . ")
            AND tran_date >= '$begin1' AND tran_date <= '$today1' ";
    $sql .= "GROUP by s.supplier_id ORDER BY total DESC, s.supplier_id " .
            " LIMIT " . $limit;
                                
    error_log(sprintf(_("YIS::dasboard.php::top_suppliers()::SQL:: %s "), $sql));
                    
    $result = db_query($sql, "could not get top suppliers");
    while ($data = db_fetch($result, "error")) {
        
        $info[] = array(
                'supplier_id' => $data['supplier_id'],
                'name' => $data['supp_name'],
                'total' => $data['total']
        );
    }
    return $info;
}

//YIS::17092017
function overdue_sales_invoices()
{
    if (!defined('FLOAT_COMP_DELTA'))
        define('FLOAT_COMP_DELTA', 0.004);
    
    $today = date2sql(Today());
    $sql = "SELECT trans.trans_no, trans.reference, trans.tran_date, trans.due_date, debtor.debtor_no,
        debtor.name, branch.br_name, debtor.curr_code,
        (trans.ov_amount + trans.ov_gst + trans.ov_freight
        + trans.ov_freight_tax + trans.ov_discount) AS total,
        (trans.ov_amount + trans.ov_gst + trans.ov_freight
        + trans.ov_freight_tax + trans.ov_discount - trans.alloc) AS remainder,
        DATEDIFF('$today', trans.due_date) AS days
        FROM " .
             TB_PREF . "debtor_trans as trans, " . TB_PREF . "debtors_master as debtor,
                " . TB_PREF .
             "cust_branch as branch
            WHERE debtor.debtor_no = trans.debtor_no AND trans.branch_code = branch.branch_code
                AND trans.type = " .
             ST_SALESINVOICE .
             " AND (trans.ov_amount + trans.ov_gst + trans.ov_freight
                + trans.ov_freight_tax + trans.ov_discount - trans.alloc) > " .
             FLOAT_COMP_DELTA . "
                AND DATEDIFF('$today', trans.due_date) > 0 ORDER BY days DESC";
            
    error_log(sprintf(_("YIS::dasboard.php::overdue_sales_invoices()::SQL:: %s "), $sql));
            
    $result = db_query($sql, "could not get overdue_sales_invoices");
    while ($data = db_fetch($result, "error")) {
        
        $info[] = array(
                'trans_no' => $data['trans_no'],
                'tran_date' => sql2date($data['tran_date']),
                'due_date' => sql2date($data['due_date']),
                'customer' => $data["debtor_no"]." ".$data["name"],
                'currency' => $data['curr_code'],
                'total' => $data['total'],
                'balance' => $data['remainder'],
                'days' => $data['days']
        );
    }
    return $info;
}

//YIS::17092017
function overdue_purchase_invoices()
{
    if (! defined('FLOAT_COMP_DELTA'))
        define('FLOAT_COMP_DELTA', 0.004);
    
    $today = date2sql(Today());
    $sql = "SELECT trans.trans_no, trans.reference, trans.tran_date, trans.due_date, s.supplier_id,
        s.supp_name, s.curr_code,
        (trans.ov_amount + trans.ov_gst + trans.ov_discount) AS total,
        (trans.ov_amount + trans.ov_gst + trans.ov_discount - trans.alloc) AS remainder,
        DATEDIFF('$today', trans.due_date) AS days
        FROM " . TB_PREF .
             "supp_trans as trans, " . TB_PREF .
             "suppliers as s
            WHERE s.supplier_id = trans.supplier_id
                AND trans.type = " .
             ST_SUPPINVOICE . " AND (ABS(trans.ov_amount + trans.ov_gst +
                    trans.ov_discount) - trans.alloc) > " .
             FLOAT_COMP_DELTA .
             "
                    AND DATEDIFF('$today', trans.due_date) > 0 ORDER BY days DESC";
    error_log(sprintf(_("YIS::dasboard.php::overdue_purchase_invoices()::SQL:: %s "),$sql));
    
    $result = db_query($sql, "could not get overdue_purchase_invoices");
    while ($data = db_fetch($result, "error")) {
        
        $info[] = array(
                'trans_no' => $data['trans_no'],
                'tran_date' => sql2date($data['tran_date']),
                'due_date' => sql2date($data['due_date']),
                'supplier' => $data["supplier_id"] . " " . $data["supp_name"],
                'currency' => $data['curr_code'],
                'total' => $data['total'],
                'balance' => $data['remainder'],
                'days' => $data['days']
        );
    }
    return $info;
}