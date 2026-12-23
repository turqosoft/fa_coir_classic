<?php
function add_emailer($trans_no, $trans_type, $action)
{
    $date = date2sql($date_);
    
    $sql = "INSERT INTO " . TB_PREF . "emailer (trans_no, type, action, user, stamp)
			VALUES (" .
			db_escape($trans_no) . ", " . db_escape($trans_type) . ", " .
			db_escape($action) . ", " .$_SESSION["wa_current_user"]->user . "," . "now())";
        
    error_log(sprintf(_("YIS::emailer_db.inc::add_emailer()::SQL:: %s "), $sql));
    db_query($sql, "E-Mailer could not be inserted.");
    return db_insert_id();
}