<?php
//YIS::Modified::11022017::Get payment account codes
function get_all_wage_types($all=false)
{
//     $sql = "SELECT wt.*, cm.account_name as account
//             FROM ".TB_PREF."wage_types wt, ".TB_PREF."chart_master cm
//             WHERE cm.account_code = wt.account_code";

    $sql = "SELECT wt.*, cm.account_name as account, cm1.account_name as payment_account 
            FROM 0_wage_types wt 
            LEFT JOIN 0_chart_master cm ON cm.account_code = wt.account_code 
            LEFT JOIN 0_chart_master cm1 ON cm1.account_code = wt.payment_account_code 
            WHERE 1=1 ";

    //$sql = "SELECT * FROM ".TB_PREF."job_responsibilities";
    if (!$all)
        $sql .= " AND !wt.inactive";

        error_log(sprintf(_("YIS::wage_types.php::get_all_wage_types()::SQL:: %s "), $sql));

        return db_query($sql, "could not get all wage types");
}
function get_wage_type($selected_id)
{
    $sql = "SELECT * FROM ".TB_PREF."wage_types WHERE id = ".db_escape($selected_id);
    //error_log(sprintf(_("YIS::designation.php::get_emp_designation()::SQL:: %s "), $sql));
    $result = db_query($sql,"The wage type could not be found");
    return db_fetch($result);
}

//YIS::Modified::11022017::Payable account code selection for employer contribution
function add_wage_type($description, $account_code, $oper_type, $add_to_gross, $contribution, 
        $payment_account_code=null, $calculation=0)
{
    if (!$add_to_gross) $add_to_gross = 0;
    $sql = "INSERT INTO ".TB_PREF."wage_types (description, account_code, oper_type, add_to_gross, contribution, payment_account_code, calculation)
            VALUES (".db_escape($description) . "," . db_escape($account_code) . "," . db_escape($oper_type) . "," . db_escape($add_to_gross) . "," . db_escape($contribution) . "," . db_escape($payment_account_code) . "," . db_escape($calculation). ")";
    error_log(sprintf(_("YIS::wage_types.php::add_wage_type()::SQL:: %s "), $sql));
   	db_query($sql,"The wage type could not be added");
}

//YIS::Modified::11022017::Payable account code selection for employer contribution
function update_wage_type($selected_id, $description, $account_code, $oper_type, 
        $add_to_gross, $contribution, $payment_account_code=null, $calculation=0)
{
    if (!$add_to_gross) $add_to_gross = 0;
    $sql = "UPDATE ".TB_PREF."wage_types SET description =".db_escape($description).", account_code =".db_escape($account_code) .
    ", oper_type = ".db_escape($oper_type). ", add_to_gross =".db_escape($add_to_gross). ", contribution =".db_escape($contribution).",  calculation =".db_escape($calculation).",
    payment_account_code =".db_escape($payment_account_code). " WHERE id = ".db_escape($selected_id);
    error_log(sprintf(_("YIS::wage_types.php::update_wage_type()::SQL:: %s "), $sql));
   	db_query($sql,"The wage type could not be updated");
}
function delete_wage_type($selected_id)
{
    $sql = "DELETE FROM ".TB_PREF."wage_types WHERE id = ".db_escape($selected_id);
   	db_query($sql,"The wage type could not be deleted");
}

