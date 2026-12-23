<?php
/**********************************************************************
    Copyright (C) YIS
    17072017::Ticket#336: Ability to generate custom document reference number
***********************************************************************/
$page_security = 'SA_FORMSETUP';
$path_to_root = "..";
include($path_to_root . "/includes/session.inc");

page(_($help_context = "Forms Setup"));

include($path_to_root . "/includes/ui.inc");

//-------------------------------------------------------------------------------------------------

if (isset($_POST['setprefs'])) 
{

	$systypes = get_systypes();

	begin_transaction();

    while ($type = db_fetch($systypes)) 
    {
    	//save_next_reference($type["type_id"], $_POST['id' . $type["type_id"]]);
        update_next_reference($type["type_id"], $_POST['id' . $type["type_id"]], $_POST['prefix' . $type["type_id"]], $_POST['suffix' . $type["type_id"]]);
    }

    commit_transaction();

	display_notification_centered(_("Forms settings have been updated."));
}

start_form();

start_outer_table(TABLESTYLE2);

$systypes = get_systypes();
table_section(1);

$th = array(_("Form"), _("Next Reference"), _("Prefix"), _("Suffix"));
table_header($th);
$i = 0;
while ($type = db_fetch($systypes)) 
{
    start_row();
	if ($i++ == ST_CUSTCREDIT)
	{
		table_section(2);
		table_header($th);
	}	
	ref_cells($systypes_array[$type["type_id"]], 'id' . $type["type_id"], '', $type["next_reference"]);
	//ref_row($systypes_array[$type["type_id"]], 'id' . $type["type_id"], '', $type["next_reference"]);
	text_cells('', 'prefix' . $type["type_id"], $type["prefix"]);
	text_cells('', 'suffix' . $type["type_id"], $type["suffix"]);
	end_row();
}

end_outer_table(1);

submit_center('setprefs', _("Update"), true, '', 'default');

end_form(2);

//-------------------------------------------------------------------------------------------------

end_page();

?>