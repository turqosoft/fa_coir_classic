<?php
/**********************************************************************
    17042017::Ticket#254-Project checklist
***********************************************************************/
function add_checklist_status($name, $description)
{
	global $Refs;

	begin_transaction();

	$date = date2sql($date_);
	$sql = "INSERT INTO ".TB_PREF."checklist_status (status_item, status_item_description, created_by, created_at)
		VALUES (".db_escape($name).", ".db_escape($description).", ".$_SESSION["wa_current_user"]->user
		.", now())";
	
		error_log(sprintf(_("YIS::checklist_status.inc::add_checklist_status()::SQL:: %s "), $sql));
	db_query($sql, "could not add checklist_status");
	$id = db_insert_id();

	commit_transaction();

	return $id;
}

function update_checklist_status($id, $name, $description)
{
	begin_transaction();

	$sql = "UPDATE ".TB_PREF."checklist_status SET status_item=".db_escape($name).",
		status_item_description = ".db_escape($description).",
		updated_by= " . $_SESSION["wa_current_user"]->user . ",
		updated_at=now()
		WHERE id = ".db_escape($id);

	db_query($sql, "could not update checklist_status");

	commit_transaction();

	return $id;
}

function delete_checklist_status($id)
{
	begin_transaction();

	// delete the actual checklist_status
	$sql="DELETE FROM ".TB_PREF."checklist_status WHERE id=".db_escape($id);
	db_query($sql,"The checklist status could not be deleted");

	commit_transaction();
}

//--------------------------------------------------------------------------------------

function get_checklist_status($id, $allow_null=false)
{
    $sql = "SELECT * FROM ".TB_PREF."checklist_status	WHERE id=".db_escape($id);

	$result = db_query($sql, "The checklist status could not be retrieved");

	if (!$allow_null && db_num_rows($result) == 0)
		display_db_error("Could not find checklist status $id", $sql);

	return db_fetch($result);
}

//--------------------------------------------------------------------------------------

function get_checklist_statuses()
{
	$sql = "SELECT * FROM ".TB_PREF."checklist_status";

	return db_query($sql, "The checklist status could not be retrieved");
}

//--------------------------------------------------------------------------------------

function get_all_checklist_status($all=false)
{
	$sql = "SELECT * FROM ".TB_PREF."checklist_status";
	if (!$all) $sql .= " WHERE !inactive";
	
	error_log(sprintf(_("YIS::checklist_status.inc::get_all_checklist_status()::SQL:: %s "), $sql));
	
	return db_query($sql, "could not get all checklist status");
}

