<?php
/**********************************************************************
    17042017::Ticket#254-Project checklist
***********************************************************************/
function add_checklist_master($name, $description)
{
	global $Refs;

	begin_transaction();

	$date = date2sql($date_);
	$sql = "INSERT INTO ".TB_PREF."checklist_master (checklist_item, checklist_description, created_by, created_at)
		VALUES (".db_escape($name).", ".db_escape($description).", ".$_SESSION["wa_current_user"]->user
		.", now())";
	
		error_log(sprintf(_("YIS::checklist_db.inc::add_checklist_master()::SQL:: %s "), $sql));
	db_query($sql, "could not add checklist_master");
	$id = db_insert_id();

	commit_transaction();

	return $id;
}

function update_checklist_master($id, $name, $description)
{
	begin_transaction();

	$sql = "UPDATE ".TB_PREF."checklist_master SET checklist_item=".db_escape($name).",
		checklist_description = ".db_escape($description).",
		updated_by= " . $_SESSION["wa_current_user"]->user . ",
		updated_at=now()
		WHERE id = ".db_escape($id);

	db_query($sql, "could not update checklist_master");

	commit_transaction();

	return $id;
}

function delete_checklist_master($id)
{
	begin_transaction();

	// delete the actual checklist_master
	$sql="DELETE FROM ".TB_PREF."checklist_master WHERE id=".db_escape($id);
	db_query($sql,"The checklist_master could not be deleted");

	commit_transaction();
}

//--------------------------------------------------------------------------------------

function get_checklist_master($id, $allow_null=false)
{
    $sql = "SELECT * FROM ".TB_PREF."checklist_master	WHERE id=".db_escape($id);

	$result = db_query($sql, "The checklist_master could not be retrieved");

	if (!$allow_null && db_num_rows($result) == 0)
		display_db_error("Could not find checklist_master $id", $sql);

	return db_fetch($result);
}

//--------------------------------------------------------------------------------------

function get_checklist_masters()
{
	$sql = "SELECT * FROM ".TB_PREF."checklist_master ORDER BY date_";

	return db_query($sql, "The checklist_master could not be retrieved");
}

//--------------------------------------------------------------------------------------

function get_all_checklist_master($all=false)
{
	$sql = "SELECT * FROM ".TB_PREF."checklist_master";
	if (!$all) $sql .= " WHERE !inactive";
	error_log(sprintf(_("YIS::checklist_db.inc::get_all_checklist_master()::SQL:: %s "), $sql));
	return db_query($sql, "could not get all checklist masters");
}

function get_dimension_checklists($dimension_id=0) {
    $sql = "SELECT dimc.*, dim.name as dimension, clm.checklist_item as checklist, u.real_name, cs.status_item
            FROM ".TB_PREF."dim_checklist dimc, ".TB_PREF."dimensions dim, ".TB_PREF."checklist_master clm, ".TB_PREF."users u, ".TB_PREF."checklist_status cs WHERE 1=1";
    $sql .= " AND dim.id = dimc.dimension_id AND clm.id = dimc.checklist_id AND u.id = dimc.checklist_owner
            AND cs.id = dimc.checklist_status_id";
    if ($dimension_id > 0) $sql .= " AND dimension_id = " . db_escape($dimension_id);
    error_log(sprintf(_("YIS::checklist_db.inc::get_dimension_checklists()::SQL:: %s "), $sql));
    return db_query($sql, "could not get all checklists associated to dimension " . $dimension_id);
}

function add_dim_checklist($dimension_id, $checklist_id, $user_id, $start_date, $due_date, $checklist_status_id, $memo)
{
    $sql = "INSERT INTO ".TB_PREF."dim_checklist (dimension_id, checklist_id, checklist_status_id,  
            checklist_memo, checklist_owner, start_date, due_date, created_by, created_at)
		VALUES (".db_escape($dimension_id).",".db_escape($checklist_id).",".db_escape($checklist_status_id)
    .",".db_escape($memo).",".db_escape($user_id).",".db_escape(date2sql($start_date)).",".db_escape(date2sql($due_date))
    .",".db_escape($_SESSION["wa_current_user"]->user).", now())";
    error_log(sprintf(_("YIS::checklist_db.inc::add_dim_checklist()::SQL:: %s "), $sql));
    db_query($sql, "could not add dimension checklist");
}

function update_dim_checklist($selected_id, $dimension_id, $checklist_id, $user_id, $start_date, $due_date, $checklist_status_id, $memo)
{
    $sql = "UPDATE ".TB_PREF."dim_checklist SET 
            dimension_id = " .db_escape($dimension_id) . ", 
                    checklist_id = ".db_escape($checklist_id).", checklist_status_id = ".db_escape($checklist_status_id).", 
                            checklist_memo = ".db_escape($memo).", 
                                    checklist_owner = ".db_escape($user_id).", start_date = ".db_escape(date2sql($start_date)).", due_date = ".db_escape(date2sql($due_date)).", 
                                            updated_by = ".db_escape($_SESSION["wa_current_user"]->user).", updated_at=now() WHERE 
                                                    id = ". db_escape($selected_id);
    error_log(sprintf(_("YIS::checklist_db.inc::update_dim_checklist()::SQL:: %s "), $sql));
    db_query($sql, "could not update dimension checklist");
}

function delete_dim_checklist($selected_id) {
    $sql = "DELETE FROM ".TB_PREF."dim_checklist WHERE id = ". db_escape($selected_id);
    error_log(sprintf(_("YIS::checklist_db.inc::delete_dim_checklist()::SQL:: %s "), $sql));
    db_query($sql, "could not delete dimension checklist");
}

function get_dim_checklist($id) {
    $sql = "SELECT * FROM ".TB_PREF."dim_checklist	WHERE id=".db_escape($id);
    
    $result = db_query($sql, "The dimension checklist could not be retrieved");
    
    if (!$allow_null && db_num_rows($result) == 0)
        display_db_error("Could not find dimension checklist $id", $sql);
    
    return db_fetch($result);
}


