<?php
/**********************************************************************
 * YIS::Added::02012017::Ticket#137::HCM&Payroll Enhancements
 * YIS::Modified::04022017::Remove contribution, added it to wage_types
 * YIS::Modified::16022017::Ticket#178
 ***********************************************************************/

//YIS::Modified::16022017::Ticket#178
function get_resp_wagetype_list($emp_type_id, $resp_id, $wage_type_id)
{
    $sql = "SELECT rwt.*, empt.description as employee_type, jr.description as responsibility, wt.description as wage_type, wt1.description as parent_wage_type 
            FROM ".TB_PREF."resp_wage_types rwt";
    
    $sql .= " LEFT JOIN ".TB_PREF."emp_types empt ON rwt.emp_type_id = empt.id";
    $sql .= " LEFT JOIN ".TB_PREF."job_responsibilities jr ON rwt.resp_id = jr.id";
    $sql .= " LEFT JOIN ".TB_PREF."wage_types wt ON rwt.wage_type_id = wt.id";
    $sql .= " LEFT JOIN ".TB_PREF."wage_types wt1 ON rwt.rate_of_wage_type_id = wt1.id";
    
    $sql .= " WHERE 1=1";
    
    if ($emp_type_id)
        $sql .= " AND emp_type_id = " . db_escape($emp_type_id);
    if ($resp_id)
        $sql .= " AND resp_id = " . db_escape($resp_id);
    if ($wage_type_id)
        $sql .= " AND wage_type_id = " . db_escape($wage_type_id);
    
        $sql .= " ORDER BY rwt.type_order";
    
    error_log(sprintf(_("YIS::responsibility_wagetype_db.inc::get_resp_wagetype_list()::SQL:: %s "), $sql));
    
    return db_query($sql,"responsibility wage type list could not be retreived");
}

function get_resp_wagetype($selected_id)
{
    $sql = "SELECT rwt.* FROM ".TB_PREF."resp_wage_types rwt WHERE 1=1";
    $sql .= " AND id = " . db_escape($selected_id);
    
    $result = db_query($sql,"responsibility wage type could not be retreived");
    return db_fetch($result);
}

//YIS::Modified::16022017::Ticket#178
function get_resp_wage( $emp_type_id, $resp_id, $wage_type_id)
{
    $sql = "SELECT rwt.* FROM ".TB_PREF."resp_wage_types rwt WHERE 1=1";
    $sql .= " AND emp_type_id = " . db_escape($emp_type_id);
    $sql .= " AND resp_id = " . db_escape($resp_id);
    $sql .= " AND wage_type_id = " . db_escape($wage_type_id);

    error_log(sprintf(_("YIS::responsibility_wagetype_db.inc::get_resp_wage()::SQL:: %s "), $sql));
    $result = db_query($sql,"responsibility wage type could not be retreived");
    return db_fetch($result);
}

//YIS::Modified::16022017::Ticket#178
function add_resp_wagetype($type_order, $emp_type_id, $resp_id, $wage_type_id, $rate, $rate_of_wage_type_id, $constant_amount, $basic, $upper_limit, $lower_limit, $slab_group_id=0)
{
    $sql = "INSERT into ".TB_PREF."resp_wage_types (type_order, emp_type_id, resp_id, wage_type_id, rate, rate_of_wage_type_id, constant_amount, is_basic, upper_limit, lower_limit, slab_group_id) VALUES ("
            . db_escape($type_order) . ",". db_escape($emp_type_id). ",". db_escape($resp_id) . "," . db_escape($wage_type_id) . "," . db_escape($rate) . "," . db_escape($rate_of_wage_type_id) . "," . db_escape($constant_amount) . "," . db_escape($basic) . "," . db_escape($upper_limit) . "," . db_escape($lower_limit) . "," . db_escape($slab_group_id) . ")";
    error_log(sprintf(_("YIS::responsibility_wagetype_db.inc::add_resp_wagetype()::SQL:: %s "), $sql));
    db_query($sql, "new responsibility wage type could not be added");
}

//YIS::Modified::16022017::Ticket#178
function update_resp_wagetype($selected_id, $type_order, $emp_type_id, $resp_id, $wage_type_id, $rate, $rate_of_wage_type_id, $constant_amount, $basic, $upper_limit, $lower_limit, $slab_group_id=0)
{
    $sql = "UPDATE ".TB_PREF."resp_wage_types SET type_order = " . db_escape($type_order) . ",emp_type_id = " . db_escape($emp_type_id). ",resp_id = " . db_escape($resp_id) . ", wage_type_id = " . db_escape($wage_type_id) .
    ", rate = " . db_escape($rate) . ", rate_of_wage_type_id = " . db_escape($rate_of_wage_type_id) . ", constant_amount = " . db_escape($constant_amount) .", is_basic = " . db_escape($basic) . ", upper_limit = " . db_escape($upper_limit) . ", lower_limit = " . db_escape($lower_limit)  . ", slab_group_id = " . db_escape($slab_group_id) .
    " WHERE id = " . db_escape($selected_id);
    error_log(sprintf(_("YIS::responsibility_wagetype_db.inc::update_resp_wagetype()::SQL:: %s "), $sql));
    db_query($sql, "responsibility wage type could not be updated");
}

function delete_resp_wagetype($selected_id)
{
    $sql = "DELETE FROM ".TB_PREF."resp_wage_types WHERE id = " . db_escape($selected_id);
    error_log(sprintf(_("YIS::responsibility_wagetype_db.inc::delete_resp_wagetype()::SQL:: %s "), $sql));
    db_query($sql, "responsibility wage type could not be deleted");
}

function get_order($wage_type_id)
{
    $sql = "SELECT type_order FROM ".TB_PREF."resp_wage_types WHERE 1=1";
    $sql .= " AND wage_type_id = " . db_escape($wage_type_id);
    
    $result = db_query($sql,"responsibility wage type order could not be retreived");
    if (db_num_rows($result) >= 0)
    {
        $row = db_fetch($result);
        return $row["type_order"];
    } else 
    {
        return 0;
    }
}

//YIS::Modified::16022017::Ticket#178
function find_basic($emp_type_id, $resp_id)
{
    $sql = "SELECT wage_type_id FROM ".TB_PREF."resp_wage_types WHERE 1=1";
    $sql .= " AND emp_type_id = " . db_escape($emp_type_id) . " AND resp_id = " . db_escape($resp_id) . " AND is_basic = 1";
    error_log(sprintf(_("YIS::responsibility_wagetype_db.inc::find_basic()::SQL:: %s "), $sql));
    $basic = 0;
    $result = db_query($sql,"basic for responsibility could not be retreived");
    if (db_num_rows($result) > 0)
    {
        $row = db_fetch($result);
        $basic = $row["wage_type_id"];
    }
    return $basic;
}

function is_duplicate_order($order_no)
{
    $sql = "SELECT * FROM ".TB_PREF."resp_wage_types WHERE 1=1";
    $sql .= " AND type_order = " . db_escape($order_no);
    error_log(sprintf(_("YIS::responsibility_wagetype_db.inc::is_duplicate_order()::SQL:: %s "), $sql));
    $result = db_query($sql,"wage type could not be retreived");
    if (db_num_rows($result) > 0)
    {
        return true;
    } else 
        return false;
}