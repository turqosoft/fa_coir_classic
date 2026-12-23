<?php
/*
 * YIS::Added::15042018::Ticket#663: Text Message Management interface
 */

function get_sql_for_text_message_management()
{
    $sql = "SELECT * FROM ".TB_PREF."text_message_management";
    
    if (isset($_POST['transtypes']) && $_POST['transtypes'] != ALL_TEXT && $_POST['transtypes'] != -1)
    {
        $sql .= " AND trans_type = " . db_escape($_POST['transypes']);
    }
    
    error_log("messaging_management_db.inc::get_sql_for_text_message_management()::SQL::" . $sql);
    return $sql;
}

function get_message_management_info($msg_mgmt_id)
{
    $sql = "SELECT * FROM ".TB_PREF."text_message_management";
    $sql .= " WHERE msg_mgmt_id = " . db_escape($msg_mgmt_id);
    error_log("messaging_management_db.inc::get_message_management_info()::SQL::" . $sql);
    $result = db_query($sql, "Could not query message management info");
    return db_fetch($result);
}

function check_message_management_info($trans_type, $action)
{
    $sql = "SELECT * FROM ".TB_PREF."text_message_management";
    $sql .= " WHERE trans_type = " . db_escape($trans_type) . " AND action = " . db_escape($action);
    error_log("messaging_management_db.inc::check_message_management_info()::SQL::" . $sql);
    $result = db_query($sql, "Could not query message management info");
    return $result;
}

function add_message_management_info($trans_type, $action, $mobile)
{
    $sql = "INSERT INTO ".TB_PREF."text_message_management(trans_type, action, mobile) VALUES (";
    $sql .= db_escape($trans_type) . "," . db_escape($action) . "," . db_escape($mobile) . ")";
    error_log("messaging_management_db.inc::add_message_management_info()::SQL::" . $sql);
    db_query($sql, "Could not add message management info");
}

function update_message_management_info($msg_mgmt_id, $mobile)
{
//     $sql = "UPDATE ".TB_PREF."text_message_management SET trans_type = " . db_escape($trans_type) . "," .
//             "action = " . db_escape($action) . ",mobile = " . db_escape($mobile) . 
//             " WHERE msg_mgmt_id =" . db_escape($msg_mgmt_id);
    $sql = "UPDATE ".TB_PREF."text_message_management SET mobile = " . db_escape($mobile) .
            " WHERE msg_mgmt_id =" . db_escape($msg_mgmt_id);
    error_log("messaging_management_db.inc::update_message_management_info()::SQL::" . $sql);
    db_query($sql, "Could not update message management info");
}

function delete_message_management_info($msg_mgmt_id)
{
    $sql = "DELETE FROM ".TB_PREF."text_message_management";
    $sql .= " WHERE msg_mgmt_id = " . db_escape($msg_mgmt_id);
    error_log("messaging_management_db.inc::delete_message_management_info()::SQL::" . $sql);
    db_query($sql, "Could not delete message management info");
}


/*
 * E-Mail management starts here
 */

function get_sql_for_email_management()
{
    $sql = "SELECT * FROM ".TB_PREF."email_management";
    
    if (isset($_POST['transtypes']) && $_POST['transtypes'] != ALL_TEXT && $_POST['transtypes'] != -1)
    {
        $sql .= " AND trans_type = " . db_escape($_POST['transypes']);
    }
    
    error_log("messaging_management_db.inc::get_sql_for_email_management()::SQL::" . $sql);
    return $sql;
}

function get_email_management_info($msg_mgmt_id)
{
    $sql = "SELECT * FROM ".TB_PREF."email_management";
    $sql .= " WHERE email_mgmt_id = " . db_escape($msg_mgmt_id);
    error_log("messaging_management_db.inc::get_email_management_info()::SQL::" . $sql);
    $result = db_query($sql, "Could not query email management info");
    return db_fetch($result);
}

function check_email_management_info($trans_type, $action)
{
    $sql = "SELECT * FROM ".TB_PREF."email_management";
    $sql .= " WHERE trans_type = " . db_escape($trans_type) . " AND action = " . db_escape($action);
    error_log("messaging_management_db.inc::check_email_management_info()::SQL::" . $sql);
    $result = db_query($sql, "Could not query email management info");
    return $result;
}

function add_email_management_info($trans_type, $action, $email)
{
    $sql = "INSERT INTO ".TB_PREF."email_management(trans_type, action, email) VALUES (";
    $sql .= db_escape($trans_type) . "," . db_escape($action) . "," . db_escape($email) . ")";
    error_log("messaging_management_db.inc::add_email_management_info()::SQL::" . $sql);
    db_query($sql, "Could not add email management info");
}

function update_email_management_info($msg_mgmt_id, $email)
{
    //     $sql = "UPDATE ".TB_PREF."text_message_management SET trans_type = " . db_escape($trans_type) . "," .
    //             "action = " . db_escape($action) . ",mobile = " . db_escape($mobile) .
    //             " WHERE msg_mgmt_id =" . db_escape($msg_mgmt_id);
    $sql = "UPDATE ".TB_PREF."email_management SET email = " . db_escape($email) .
    " WHERE email_mgmt_id =" . db_escape($msg_mgmt_id);
    error_log("messaging_management_db.inc::update_email_management_info()::SQL::" . $sql);
    db_query($sql, "Could not update email management info");
}

function delete_email_management_info($email_mgmt_id)
{
    $sql = "DELETE FROM ".TB_PREF."email_management";
    $sql .= " WHERE email_mgmt_id = " . db_escape($email_mgmt_id);
    error_log("messaging_management_db.inc::delete_email_management_info()::SQL::" . $sql);
    db_query($sql, "Could not delete email management info");
}

