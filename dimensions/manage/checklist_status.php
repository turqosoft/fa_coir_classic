<?php
/**********************************************************************
 * 17042017::Ticket#254-Checklist
***********************************************************************/
$page_security = 'SA_DIMENSION';
$path_to_root = "../..";
include($path_to_root . "/includes/session.inc");

page(_($help_context = "Checklist Status"));
error_log(sprintf(_("YIS::checklist_status.php::main():::: %s "), "a"));
include($path_to_root . "/dimensions/includes/checklist_status_db.inc");
error_log(sprintf(_("YIS::checklist_status.php::main():::: %s "), "b"));

include($path_to_root . "/includes/ui.inc");

simple_page_mode(true);
error_log(sprintf(_("YIS::checklist_status.php::main():::: %s "), "c"));
//-----------------------------------------------------------------------------------

if ($Mode=='ADD_ITEM' || $Mode=='UPDATE_ITEM') 
{

	//initialise no input errors assumed initially before we test
	$input_error = 0;

	if (strlen($_POST['status_item']) == 0) 
	{
		$input_error = 1;
		display_error(_("The checklist status cannot be empty."));
		set_focus('status_item');
	}

	if ($input_error != 1) 
	{
		
    	if ($selected_id != -1) 
    	{
    	    update_checklist_status($selected_id, $_POST['status_item'], $_POST['status_item_description']);
			display_notification(_('Selected checklist status has been updated'));
    	} 
    	else 
    	{
    	    add_checklist_status($_POST['status_item'], $_POST['status_item_description']);
			display_notification(_('New checklist status has been added'));
    	}
		$Mode = 'RESET';
	}
} 

//-----------------------------------------------------------------------------------

function can_delete($selected_id)
{
	if (key_in_foreign_table($selected_id, 'dim_checklist', 'checklist_status_id'))
	{
		display_error(_("Cannot delete this checklist status because Check Lists have been created referring to it."));
		return false;
	}
	
	return true;
}


//-----------------------------------------------------------------------------------

if ($Mode == 'Delete')
{

	if (can_delete($selected_id))
	{
	    delete_checklist_status($selected_id);
		display_notification(_('Selected checklist status has been deleted'));
	}
	$Mode = 'RESET';
}

if ($Mode == 'RESET')
{
	$selected_id = -1;
	$sav = get_post('show_inactive');
	unset($_POST);
	$_POST['show_inactive'] = $sav;
}
//-----------------------------------------------------------------------------------
error_log(sprintf(_("YIS::checklist_status.php::main():::: %s "), "1"));
$result = get_all_checklist_status(check_value('show_inactive'));
error_log(sprintf(_("YIS::checklist_status.php::main():::: %s "), "2"));

start_form();
start_table(TABLESTYLE, "width=50%");
$th = array(_("Name"), _("Description"), "", "");
inactive_control_column($th);
table_header($th);

$k = 0;
while ($myrow = db_fetch($result)) 
{
	
	alt_table_row_color($k);	

	label_cell($myrow["status_item"]);
	label_cell($myrow["status_item_description"]);
	inactive_control_cell($myrow["id"], $myrow["inactive"], 'checklist_status', 'id');
 	edit_button_cell("Edit".$myrow['id'], _("Edit"));
 	delete_button_cell("Delete".$myrow['id'], _("Delete"));
	end_row();
}

inactive_control_row($th);
end_table(1);
//-----------------------------------------------------------------------------------

start_table(TABLESTYLE2);

if ($selected_id != -1) 
{
 	if ($Mode == 'Edit') {
		$myrow = get_checklist_status($selected_id);
		
		$_POST['status_item']  = $myrow["status_item"];
		$_POST['status_item_description']  = $myrow["status_item_description"];
	}
	hidden('selected_id', $selected_id);
} 

text_row_ex(_("Name:"), 'status_item', 40);
text_row_ex(_("Description:"), 'status_item_description', 50);

end_table(1);

submit_add_or_update_center($selected_id == -1, '', 'both');

end_form();

//------------------------------------------------------------------------------------

end_page();

?>
