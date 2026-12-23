<?php
function get_advance_payment_type_list()
{
    $sql = "SELECT apt.* 
            FROM ".TB_PREF."advance_payment_types apt";
    
//     $sql = "SELECT rwt.*, jr.description as responsibility, wt.description as wage_type, wt1.description as parent_wage_type
//             FROM ".TB_PREF."resp_wage_types rwt";

//     $sql .= " LEFT JOIN ".TB_PREF."job_responsibilities jr ON rwt.resp_id = jr.id";
//     $sql .= " LEFT JOIN ".TB_PREF."wage_types wt ON rwt.wage_type_id = wt.id";
//     $sql .= " LEFT JOIN ".TB_PREF."wage_types wt1 ON rwt.rate_of_wage_type_id = wt1.id";

    $sql = "SELECT apt.*, wt.description as wage_type, wt1.description as parent_wage_type FROM ".TB_PREF."advance_payment_types apt";
    $sql .= " LEFT JOIN ".TB_PREF."wage_types wt ON apt.wage_type_id = wt.id";
    $sql .= " LEFT JOIN ".TB_PREF."wage_types wt1 ON apt.dflt_rate_of_wage_type_id = wt1.id";
    
    error_log(sprintf(_("YIS::advance_payment_types_db.inc::get_advance_payment_type_list()::SQL:: %s "), $sql));

    return db_query($sql,"advance payment types could not be retreived");
}

function get_advance_payment_type($selected_id)
{
    $sql = "SELECT apt.*
            FROM ".TB_PREF."advance_payment_types apt WHERE id = " . db_escape($selected_id);

    error_log(sprintf(_("YIS::advance_payment_types_db.inc::get_advance_payment_type()::SQL:: %s "), $sql));

    $result = db_query($sql,"advance payment types could not be retreived");
    return db_fetch($result);
}

function add_advance_payment_type($description, $wage_type_id, $dflt_rate, $parent_id, 
                    $deductable, $deductable_rate, 
                    $upper_limit , $lower_limit)
{
    $sql = "INSERT INTO ".TB_PREF."advance_payment_types (description, wage_type_id, dflt_rate, dflt_rate_of_wage_type_id, is_deductable, deductable_rate, 
                    upper_limit, lower_limit) VALUES (". db_escape($description) . "," . db_escape($wage_type_id). "," . db_escape($dflt_rate). "," . db_escape($parent_id). "," . db_escape($deductable). "," . db_escape($deductable_rate). "," . db_escape($upper_limit). "," . db_escape($lower_limit) . ")";
    
    error_log(sprintf(_("YIS::advance_payment_types_db.inc::add_advance_payment_type()::SQL:: %s "), $sql));
    
    db_query($sql,"advance payment types could not be added");
}

function update_advance_payment_type($selected_id, 
        $description, $wage_type_id, $dflt_rate, $parent_id,
        $deductable, $deductable_rate,
        $upper_limit , $lower_limit)
{
    $sql = "UPDATE ".TB_PREF."advance_payment_types SET description = " . db_escape($description) . ", wage_type_id = " . db_escape($wage_type_id) . ", dflt_rate = " . db_escape($dflt_rate) . ", dflt_rate_of_wage_type_id = " . db_escape($parent_id) . ", is_deductable = " . db_escape($deductable) . ", deductable_rate = " . db_escape($deductable_rate) . ", 
                    upper_limit = " . db_escape($upper_limit) . ", lower_limit = " . db_escape($lower_limit) . " WHERE id = ". db_escape($selected_id);
    
    error_log(sprintf(_("YIS::advance_payment_types_db.inc::update_advance_payment_type()::SQL:: %s "), $sql));
    
    db_query($sql,"advance payment types could not be updated");
}

function delete_advance_payment_type($selected_id)
{
    $sql = "DELETE FROM ".TB_PREF."advance_payment_types WHERE id = " . db_escape($selected_id);
    
    error_log(sprintf(_("YIS::advance_payment_types_db.inc::delete_advance_payment_type()::SQL:: %s "), $sql));
    
    db_query($sql,"could not delete advance payment types");
}
