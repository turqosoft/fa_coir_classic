<?php
/**********************************************************************
    19022019::Ticket#948: Payroll Implementation - NEW
***********************************************************************/
$page_security = 'SA_SLABS';
$path_to_root = "..";

include($path_to_root . "/includes/session.inc");
page(_($help_context = "Payroll Slabs"));


include_once($path_to_root . "/includes/ui.inc");
include_once ($path_to_root . "/hrm/slabs_db.inc");

include_once ($path_to_root . "/hrm/manage/wage_types_db.inc");

simple_page_mode(true);
//-----------------------------------------------------------------------------------
function can_process()
{
	global $selected_id;
	
    if (!check_num('slab_from', 0))
	{
		display_error( _("The default from slab must be numeric and not less than zero."));
		set_focus('slab_from');
		return false;
	}
	if (!check_num('slab_to', 0))
	{
	    display_error( _("The default to slab must be numeric and not less than zero."));
	    set_focus('slab_to');
	    return false;
	}
	if (!check_num('rate', 0))
	{
	    display_error( _("The default rate must be numeric and not less than zero."));
	    set_focus('rate');
	    return false;
	}
	if (!check_num('fixed_amount', 0))
	{
	    display_error( _("The fixed amount must be numeric and not less than zero."));
	    set_focus('rate');
	    return false;
	}
	//Should not provide fixed amount and rate together
	if (input_num('rate') > 0 && input_num('fixed_amount') > 0)
	{
	    display_error( _("Both Rate and Fixed amount cannot be greater than zero."));
	    set_focus('rate');
	    return false;
	}
	//If based on is selected, rate should be greater than zero
	if ($_POST['wage_type_id'] && input_num('rate') == 0)
	{
	    display_error( _("Rate required if based on is selected."));
	    set_focus('rate');
	    return false;
	}
	return true;
}

//-----------------------------------------------------------------------------------
if ($Mode=='ADD_ITEM' && can_process())
{

    add_slab(input_num('slab_from'), input_num('slab_to'),
            $_POST['wage_type_id'], input_num('rate', 0), input_num('fixed_amount'));
	
	display_notification(_('New slab has been added'));
	$Mode = 'RESET';
}

//-----------------------------------------------------------------------------------
if ($Mode=='UPDATE_ITEM' && can_process())
{

    update_slab($selected_id, input_num('slab_from'), input_num('slab_to'), 
            $_POST['wage_type_id'], input_num('rate'), input_num('fixed_amount'));
	display_notification(_('Selected slab has been updated'));
	$Mode = 'RESET';
}

//-----------------------------------------------------------------------------------
function can_delete($selected_id)
{
	if (key_in_foreign_table($selected_id, 'slab_group_items', 'slab_group_id'))
	{
		display_error(_("Cannot delete this Slab because slab groups been created referring to it."));

		return false;
	}

	return true;
}


//-----------------------------------------------------------------------------------
if ($Mode == 'Delete')
{

	if (can_delete($selected_id))
	{
		delete_slab($selected_id);
		display_notification(_('Selected slab has been deleted'));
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
$result = get_all_slabs(check_value('show_inactive'));

start_form();

start_table(TABLESTYLE);

$th = array(_("Slab ID"), _("From"),
        _("To"), _("Rate"), _("Fixed"), "", "");
inactive_control_column($th);
table_header($th);

$k = 0;
while ($myrow = db_fetch($result))
{

	alt_table_row_color($k);

	label_cell($myrow["slab_id"]);
	label_cell($myrow["slab_from"], "align=right");
	label_cell($myrow["slab_to"], "align=right");
	
	if ($myrow["based_on"] > 0)
	{
	    $wage_type = get_wage_type($myrow["based_on"]);
	    label_cell($myrow["rate"] . "% of " . $wage_type["description"]);
	}
	   else if ($myrow["rate"] && $myrow["rate"] > 0) {
	       label_cell($myrow["rate"] . "% of Gross");
    } else {
        label_cell("Fixed");
    }
	        
	
	//label_cell($myrow["rate"], "align=right");
	
	amount_cell($myrow["fixed_amount"]);

	inactive_control_cell($myrow["slab_id"], $myrow["inactive"], 'slabs', 'slab_id');
 	edit_button_cell("Edit".$myrow["slab_id"], _("Edit"));
 	delete_button_cell("Delete".$myrow["slab_id"], _("Delete"));

	end_row();
}

inactive_control_row($th);
end_table(1);
//-----------------------------------------------------------------------------------

start_table(TABLESTYLE2);

if ($selected_id != -1) 
{
 	if ($Mode == 'Edit') {
		//editing an existing slab

		$myrow = get_slab($selected_id);

		$_POST['wage_type_id']  = $myrow["based_on"];
		$_POST['slab_from']  = $myrow["slab_from"];
		$_POST['slab_to']  = $myrow["slab_to"];
		$_POST['rate']  = percent_format($myrow["rate"]);
		$_POST['fixed_amount']  = $myrow["fixed_amount"];
	}
	hidden('selected_id', $selected_id);
}


wagetype_list_row(_("Based On:"), 'wage_type_id', null, _("Select One"));
small_amount_row(_("From:"), 'slab_from', '', "", null, user_percent_dec());
small_amount_row(_("To:"), 'slab_to', '', "", null, user_percent_dec());
small_amount_row(_("Default Rate:"), 'rate', '', "", "%", user_percent_dec());
amount_row(_("Fixed Amount:"), 'fixed_amount', 0);
end_table(1);

submit_add_or_update_center($selected_id == -1, '', 'both');

end_form();

end_page();

?>
