<?php
/**********************************************************************
    Copyright (C) YIS
    YIS::Added::15042018::Ticket#663: Text Message Management interface
***********************************************************************/
$page_security = 'SA_TEXT_MESSAGING';
$path_to_root = '..';
include($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/includes/db_pager.inc");

include_once($path_to_root . "/includes/db/crm_contacts_db.inc");
include_once($path_to_root . "/admin/db/messaging_management_db.inc");

page(_($help_context = "Text Message Management"));

include($path_to_root . "/includes/ui.inc");

simple_page_mode(true);

function msg_mgmt_id($row)
{
    return $row['msg_mgmt_id'];
}
function mobile($row)
{
    return $row['mobile'];
}

function select_link($row)
{
    return button('Edit'.$row["msg_mgmt_id"], _("Select"), _("Select"), ICON_EDIT);
}
function delete_link($row)
{
    return button('Delete'.$row["msg_mgmt_id"], _("Select"), _("Select"), ICON_DELETE);
}

function trans_type($row)
{
    global $systypes_array;
    
    return $systypes_array[$row["trans_type"]];
}

function action($row)
{
    global $audit_actions_array;
    return $audit_actions_array[$row["action"]];
}


if ($Mode=='ADD_ITEM' || $Mode=='UPDATE_ITEM') 
{

	$input_error = 0;
	
	if (get_post('trans_type') == -1)
	{
	    $input_error = 1;
	    display_error(_("Please select a transaction type."));
	    set_focus('trans_type');
	} else if (get_post('audit_action') == -1)
	{
	    $input_error = 1;
	    display_error(_("Please select an action."));
	    set_focus('audit_action');
	} else if (strlen(get_post('mobile')) == 0) 
	{
		$input_error = 1;
		display_error(_("Mobile cannot be empty."));
		set_focus('mobile');
	}
	
	//If addition, check for duplicate
	if ($Mode == 'ADD_ITEM')
	{
	    $result = check_message_management_info(get_post('trans_type'), get_post('audit_action'));
	    if (db_num_rows($result) > 0)
	    {
	        $input_error = 1;
	        display_error(_("Duplicate criteria."));
	        set_focus('trans_type');
	    }
	}

	if ($input_error != 1)
	{
        	if ($selected_id != -1) 
        	{
        	    update_message_management_info($selected_id, get_post('mobile'));
        	    $note = _('Selected message notification entry has been updated');
        	} 
        	else 
        	{
        	    add_message_management_info(get_post('trans_type'), get_post('audit_action'), get_post('mobile'));
        	    $note = _('New message notification entry has been added');
        	}
    
    		display_notification($note);
    		$Mode = 'RESET';
	}
} 

if ($Mode == 'Delete')
{
    delete_message_management_info($selected_id);
    
    display_notification(_('Message notification has been deleted'));
    $Mode = 'RESET';
}

if ($Mode == 'RESET')
{
    $selected_id = -1;
    unset($_POST);
}

//-------------------------------------------------------------------------------------------------
$sql = get_sql_for_text_message_management();
//$result = db_query($sql, "Could not get message management info");

//$result = get_crm_categories(check_value('show_inactive'));

start_form();
$sql = get_sql_for_text_message_management();

$cols = array(
        //_("#") => array('fun'=>'msg_mgmt_id'),
        _("Transaction Type") => array('fun'=>'trans_type'),
        _("Action") => array('fun'=>'action'),
        _("Mobile#") => array('fun'=>'mobile'),
        _("Edit") => array('insert'=>true, 'fun'=>'select_link', align=>'center'),
        _("Delete") => array('insert'=>true, 'fun'=>'delete_link', align=>'center')
);
$table =& new_db_pager('orders_tbl', $sql, $cols);
$table->width = "80%";
display_db_pager($table);

echo '<br>';

//-------------------------------------------------------------------------------------------------
start_table(TABLESTYLE2);

if ($selected_id != -1) 
{
 	if ($Mode == 'Edit') {
 	    $myrow = get_message_management_info($selected_id);
 	    
 	    $_POST['trans_type'] = $systypes_array[$myrow["trans_type"]];
 	    $_POST['audit_action'] = $audit_actions_array[$myrow["action"]];
 	    $_POST['mobile'] = $myrow["mobile"];
	}
	hidden("selected_id", $selected_id);
} 

if ($Mode == 'Edit') {
    //label_row(_("ID #:"), ($selected_id==-1?'':$selected_id));
    label_row(_("Transaction Type:"), $_POST['trans_type']);
    label_row(_("Action:"), $_POST['audit_action']);
} else {
    start_row();
    wf_transactions_list_cells("Transaction Type:", 'trans_type');
    end_row();
    start_row();
    audittrail_action_list_cells(_("Action:"), 'audit_action', null, false);
    end_row();
}

text_row_ex(_("Mobile:"), 'mobile', 60, 100); 

end_table(1);

submit_add_or_update_center($selected_id == -1, '', 'both');

end_form();

end_page();
?>
