<?php
/*
 * 21022019::Ticket#948: Payroll Implementation - SLABS
 */
$page_security = 'SA_SLABS';
$path_to_root = "..";

include($path_to_root . "/includes/session.inc");

page(_($help_context = "Slab Groups"));

include_once($path_to_root . "/includes/data_checks.inc");
include_once($path_to_root . "/includes/ui.inc");

include_once($path_to_root . "/hrm/slabs_db.inc");
include_once($path_to_root . "/hrm/manage/wage_types_db.inc");

simple_page_mode(true);

check_db_has_tax_types(_("There are no slabs defined. Define slabs before defining slab groups."));

//-----------------------------------------------------------------------------------
error_log("Mode = " . $Mode);

if ($Mode=='ADD_ITEM' || $Mode=='UPDATE_ITEM')
{
    $input_error = 0;
    
    if (strlen($_POST['name']) == 0)
    {
        $input_error = 1;
        display_error(_("The slab group name cannot be empty."));
        set_focus('name');
    }
    if ($input_error != 1)
    {
        // create an array of the slabs and array of rates
        $slabs = array();
        while (($id = find_submit('slab_id'))!=-1)
        {
            error_log("ID is : " . $id);
            $slabs[] = $id;
            unset($_POST['slab_id' . $id]);
        }
        if ($selected_id != -1)
        {
            update_slab_group($selected_id, $_POST['name'], $_POST['pay_frequency'], $_POST['pay_period'], $slabs);
            display_notification(_('Selected slab group has been updated'));
        }
        else
        {
            add_slab_group($_POST['name'], $_POST['pay_frequency'], $_POST['pay_period'], $slabs);
            display_notification(_('New slab group has been added'));
        }
        
        $Mode = 'RESET';
    }
    
}

function can_delete($selected_id)
{
    if ($selected_id == -1)
        return false;
//     if (key_in_foreign_table($selected_id, 'cust_branch', 'tax_group_id')) {
//         display_error(_("Cannot delete this tax group because customer branches been created referring to it."));
//         return false;
//     }
    
//     if (key_in_foreign_table($selected_id, 'suppliers', 'tax_group_id')) {
//         display_error(_("Cannot delete this tax group because suppliers been created referring to it."));
//         return false;
//     }
    return true;
}

//-----------------------------------------------------------------------------------
if ($Mode == 'Delete')
{
    
    if (can_delete($selected_id))
    {
        delete_tax_group($selected_id);
        display_notification(_('Selected tax group has been deleted'));
    }
    $Mode = 'RESET';
}
if ($Mode == 'RESET')
{
    $selected_id = -1;
    $sav = get_post('show_inactive');
    unset($_POST);
    if($sav)
        $_POST['show_inactive'] = $sav;
}
//-----------------------------------------------------------------------------------
$result = get_all_slab_groups(check_value('show_inactive'));

start_form();

start_table(TABLESTYLE);
$th = array(_("Description"), _("Frequency"), _("Period"), "", "");
inactive_control_column($th);

table_header($th);

global $payout_frequency;

$k = 0;
while ($myrow = db_fetch($result))
{
    
    alt_table_row_color($k);
    
    label_cell($myrow["name"]);
    label_cell($payout_frequency[$myrow["pay_frequency"]]);
    label_cell($myrow["pay_period"]);
    inactive_control_cell($myrow["id"], $myrow["inactive"], 'slab_groups', 'id');
    edit_button_cell("Edit" . $myrow["id"], _("Edit"));
    delete_button_cell("Delete" . $myrow["id"], _("Delete"));
    end_row();
}

inactive_control_row($th);
end_table(1);

//-----------------------------------------------------------------------------------
start_table(TABLESTYLE2);

if ($selected_id != -1)
{
    //editing an existing status code
    if ($Mode == 'Edit') {
        $group = get_slab_group($selected_id);
        
        $_POST['name']  = $group["name"];
        $_POST['pay_frequency']  = $group["pay_frequency"];
        $_POST['pay_period']  = $group["pay_period"];
    }
    hidden('selected_id', $selected_id);
}
text_row_ex(_("Description:"), 'name', 40);
payout_frequency_list_row(_("Payout Frequency:"), 'pay_frequency');
text_row_ex(_("Payout Period(Comma delimited):"), 'pay_period', 50);

end_table();

display_note(_("Select the slabs that are included in this group."), 1, 1);

$items = get_slab_group_rates($selected_id!=-1 ? $selected_id : null);

$th = array(_("Slab ID"), _("From"),
        _("To"), _("Rate"), _("Fixed"), "");


start_table(TABLESTYLE2);
table_header($th);

while($myrow = db_fetch_assoc($items))
{
    alt_table_row_color($k);
    
    label_cell($myrow["slab_id"]);
    label_cell($myrow["slab_from"], "align=right");
    label_cell($myrow["slab_to"], "align=right");
    
    if ($myrow["based_on"] > 0)
    {
        $wage_type = get_wage_type($myrow["based_on"]);
        label_cell($myrow["calc_rate"] . "% of " . $wage_type["description"]);
    }
    else if ($myrow["calc_rate"] && $myrow["calc_rate"] > 0) {
        label_cell($myrow["calc_rate"] . "% of Gross");
    } else {
        label_cell("Fixed");
    }
    
    amount_cell($myrow["fixed_amount"]);
    check_cells(null, 'slab_id' . $myrow['slab_id'], $selected_id!=-1 && isset($myrow['rate']));
    
//     check_row($item['tax_type_name'], 'tax_type_id' . $item['tax_type_id'],
//             $selected_id!=-1 && isset($item['rate']), "align='center'");
}

end_table(1);

submit_add_or_update_center($selected_id == -1, '', 'both');

end_form();

//------------------------------------------------------------------------------------

end_page();