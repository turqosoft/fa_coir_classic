<?php
/**********************************************************************
    Copyright (C) FrontAccounting, LLC.
	Released under the terms of the GNU General Public License, GPL,
	as published by the Free Software Foundation, either version 3
	of the License, or (at your option) any later version.
    This program is distributed in the hope that it will be useful,
    but WITHOUT ANY WARRANTY; without even the implied warranty of
    MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
    See the License here <http://www.gnu.org/licenses/gpl-3.0.html>.
***********************************************************************/
//07042017::Ticket#244-Club Supplier and Customer transactions notes into single table.
//--------------------------------------------------------------------------------------------------

function get_comments($type, $type_no)
{
	$sql = "SELECT * FROM ".TB_PREF."comments WHERE type="
		.db_escape($type)." AND id=".db_escape($type_no);
	//display_warning(sprintf(_("Yukti::comments_db.inc::get_comments()::Query %s "), $sql));
		
	return db_query($sql, "could not query comments transaction table");
}

//--------------------------------------------------------------------------------------------------

//Comment::Rosh::Modified::02082014::Added "misc"
//Comment::Rosh::Modified::17052014::Fixed bug when "misc" field is not passed
function add_comments($type, $type_no, $date_, $memo_, $misc_=null)
{
// 	if ($memo_ != null && $memo_ != "")
// 	{
    	$date = date2sql($date_);
    	$sql = "INSERT INTO ".TB_PREF."comments (type, id, date_, memo_, misc_)
    		VALUES (".db_escape($type).", ".db_escape($type_no)
			.", '$date', ".db_escape($memo_).", ".db_escape($misc_).")";

    	db_query($sql, "could not add comments transaction entry");
// 	}
}

//--------------------------------------------------------------------------------------------------

//Comment::Rosh::Modified::02082014::Added "misc"
function update_comments($type, $id, $date_, $memo_, $misc_=null)
{
	
		//display_warning(sprintf(_("Yukti::comments_db.inc::update_comments()::type- %s , id- %s"), $type, $id));

// 	if ($date_ == null)
// 	{
    	delete_comments($type, $id);
    	add_comments($type, $id, Today(), $memo_, $misc_);
// 	}
// 	else
// 	{
// 		$date = date2sql($date_);
//     	$sql = "UPDATE ".TB_PREF."comments SET memo_=".db_escape($memo_) ." misc_=".db_escape($misc_)
// 			." WHERE type=".db_escape($type)." AND id=".db_escape($id)
// 			." AND date_='$date'";
			
// 			//display_warning(sprintf(_("Yukti::comments_db.inc::update_comments()::date - %s"), $date));
//     	db_query($sql, "could not update comments");
// 	}
}

//--------------------------------------------------------------------------------------------------

function delete_comments($type, $type_no)
{
	$sql = "DELETE FROM ".TB_PREF."comments WHERE type=".db_escape($type)
		." AND id=".db_escape($type_no);

	db_query($sql, "could not delete from comments transaction table");
}

//--------------------------------------------------------------------------------------------------
//07042017::Ticket#244-Club Supplier and Customer transactions notes into single table.
function get_trans_notes($trans_no, $trans_type) {
    $sql = "SELECT tn.*, u.real_name FROM " .TB_PREF."trans_notes tn, " .TB_PREF."users u WHERE trans_type = " . $trans_type . "
            AND trans_no = " . $trans_no . " AND u.id = tn.created_user_id";
    $result = db_query($sql, "could not get customer transaction notes");
    return $result;
}
//07042017::Ticket#244-Club Supplier and Customer transactions notes into single table.
function add_trans_notes($trans_no, $trans_type, $notes) {
    $current_user = $_SESSION["wa_current_user"]->user;
    $sql = "INSERT INTO " .TB_PREF."trans_notes (trans_type, trans_no, notes_date, created_user_id, notes) VALUES ( $trans_type , $trans_no, now(), $current_user," . db_escape($notes) . ")";
    $status = db_query($sql, "Could not update customer transaction notes");
    return $status;
}
//--------------------------------------------------------------------------------------------------

?>