<?php
/**********************************************************************
 * YIS::Added::02012017::Ticket#137::HCM&Payroll Enhancements
 * YIS::Modified::04022017::Remove contribution dropdown, added it to wage_types
 * YIS::Modified::16022017::Ticket#178::Add Employee Type
 ***********************************************************************/
$page_security = 'SA_JOBWAGES';

if (! @$_GET['popup'])
    $path_to_root = "../..";
else
    $path_to_root = "../..";

include_once ($path_to_root . "/includes/session.inc");
include_once ($path_to_root . "/includes/ui.inc");
include_once ($path_to_root . "/includes/data_checks.inc");

include_once ($path_to_root . "/hrm/manage/category_basic_rates_db.inc");
include_once ($path_to_root . "/hrm/manage/responsibility_wagetype_db.inc");
include_once ($path_to_root . "/hrm/manage/wage_types_db.inc");

include_once ($path_to_root . "/hrm/slabs_db.inc");

if (! @$_GET['popup'])
    page(_($help_context = "Salary Structure"));
    
// ---------------------------------------------------------------------------------------------------
/*
 * Check DB has responsibilities & Wage types created first
 */
check_db_has_job_responsibilities(
        "There are no job responsibilities defined in the system");
check_db_has_wage_types(
        "There are no wage types defined in the system");

simple_page_mode(true);
// ---------------------------------------------------------------------------------------------------
$input_error = 0;

if (isset($_GET['category_id'])) {
    $_POST['category_id'] = $_GET['category_id'];
}
if (isset($_GET['Category'])) {
    $_POST['category_id'] = $_GET['Category'];
}

if(get_post('RefreshInquiry'))
{
    $Ajax->activate('price_table');
    $Ajax->activate('price_details');
    $Mode = 'RESET';
}


// ---------------------------------------------------------------------------------------------------

$action = $_SERVER['PHP_SELF'];
start_form(false, false, $action);

if (! @$_GET['popup']) {
    echo "<center>";
    echo "<table>";
    echo start_row();
    
    echo employee_type_list_cells(_("Employee Type:"), 'filter_emp_type_id', null, true, false);
    echo responsibility_list_cells(_("Job:"), 'filter_resp_id' ,$_POST['filter_resp_id'], true, false);
    echo wagetype_list_cells(_("Wage Type:"), 'filter_wage_type_id' ,$_POST['filter_wage_type_id'], true, false);
    echo submit_cells('RefreshInquiry', _("List Salary Structure"),'',_('List Salary Structure'), 'default');
    
    echo end_row();
    echo "</table>";
    echo "<hr></center>";
    
} else
    br(2);
    
    // ----------------------------------------------------------------------------------------------------

if ($Mode == 'ADD_ITEM' || $Mode == 'UPDATE_ITEM') {
    if (!$_POST['type_order']) {
        $input_error = 1;
        display_error(_("Order# is required."));
        set_focus('type_order');
    } else if (! check_num('rate', 0)) {
        $input_error = 1;
        display_error(_("The % rate entered must be numeric."));
        set_focus('rate');
    } elseif ($Mode == 'ADD_ITEM' && get_resp_wage($_POST['emp_type_id'], $_POST['resp_id'], $_POST['wage_type_id'])) {
        $input_error = 1;
        display_error(_("This mapping has already been added."));
        set_focus('resp_id');
    } else if ($_POST['wage_type_id'] == $_POST['parent_wage_type_id']) {
        $input_error = 1;
        display_error(_("Wage type and Calculation Wage type should be different."));
        set_focus('parent_wage_type_id');
    } else if (!$_POST['type_order']) {
        $input_error = 1;
        display_error(_("Order should be greater than 0."));
        set_focus('type_order');
    } else if (! check_num('type_order', 0)) {
        $input_error = 1;
        display_error(_("Order should be numeric."));
        set_focus('type_order');
    } else if ($_POST['type_order'] <= 0) {
        $input_error = 1;
        display_error(_("Order should be greater than 0."));
        set_focus('type_order');
    } else if (!check_parent_order($_POST['type_order'], $_POST['parent_wage_type_id'])) {
        //Check if the order of parent wage type id is less than the currently assigned one.
        $input_error = 1;
        display_error(_("Order# should be greater than parent order#."));
        set_focus('type_order');
    } else if ($Mode != 'UPDATE_ITEM' && is_basic_set($_POST['emp_type_id'], $_POST['resp_id']) && $_POST['basic'] == 1) {
        //Check if a basic has already been set for the current resp_id
        $input_error = 1;
        display_error(_("Basic already set for another wage type"));
        set_focus('basic');
    } else if ($Mode != 'UPDATE_ITEM' && is_duplicate_order($_POST['type_order'])) {
        $input_error = 1;
        display_error(_("Duplicate order#"));
        set_focus('type_order');
    }
    
    
    if ($input_error != 1) {
        if (!$_POST['parent_wage_type_id'])
            $parent_id = 0;
        else 
            $parent_id = $_POST['parent_wage_type_id'];
        
        if ($selected_id != - 1) {
            // editing an existing price
            update_resp_wagetype($selected_id, $_POST['type_order'] ? $_POST['type_order'] : 0, $_POST['emp_type_id'], $_POST['resp_id'], $_POST['wage_type_id'], input_num('rate'), $parent_id, input_num('fixed_amount'), $_POST['basic'] ? $_POST['basic'] : 0, input_num('upper_limit'), input_num('lower_limit'), $_POST['slab_group_id']);
            $msg = _("This job-wagetype has been updated.");
        } else {
            add_resp_wagetype($_POST['type_order'] ? $_POST['type_order'] : 0, $_POST['emp_type_id'], $_POST['resp_id'], $_POST['wage_type_id'], input_num('rate'), $parent_id, input_num('fixed_amount'), $_POST['basic'] ? $_POST['basic'] : 0, input_num('upper_limit'), input_num('lower_limit'), $_POST['slab_group_id']);
            $msg = _("The new job-wagetype has been added.");
        }
        display_notification($msg);
        $Mode = 'RESET';
    }
}

// ------------------------------------------------------------------------------------------------------
function check_parent_order($type_order, $parent_wage_type_id)
{
    $parent_order = get_order($parent_wage_type_id);
    if ($parent_order >= $type_order)
        return false;
    else 
        return true;
}
//YIS::Modified::16022017::Ticket#178
function is_basic_set($emp_type_id, $resp_id)
{
    $basic = find_basic($emp_type_id, $resp_id);
    if ($basic > 0) return true; else return false;
}
// ------------------------------------------------------------------------------------------------------


if ($Mode == 'Delete') {
    // the link to delete a selected record was clicked
    delete_resp_wagetype($selected_id);
    display_notification(_("The selected job-wagetype has been deleted."));
    $Mode = 'RESET';
}

if ($Mode == 'RESET') {
    $selected_id = - 1;
}

// if (list_updated('category_id')) {
//     $Ajax->activate('price_table');
// }
// if (list_updated('category_id') || isset($_POST['_resp_id_update']) ||
//          isset($_POST['_rate_update'])) {
//     unset($_POST['rate']);
//     $Ajax->activate('price_details');
// }

// ---------------------------------------------------------------------------------------------------

$basic_rates = get_resp_wagetype_list($_POST['filter_emp_type_id'], $_POST['filter_resp_id'], $_POST['filter_wage_type_id']);

div_start('price_table');
start_table(TABLESTYLE, "width=80%");

$th = array(
        _("Order#"),
        _("Employee Type"),
        _("Job"),
        _("Wage Type"),
        _("Calculation"),
        _("Fixed Amount"),
        _("Basic"),
        _("Upper Limit"),
        _("Lower Limit"),
        _("Slab"),
        "",
        ""
);
table_header($th);
$k = 0; // row colour counter
$calculated = false;
while ($myrow = db_fetch($basic_rates)) {
    
    alt_table_row_color($k);
    
    label_cell($myrow["type_order"]);
    label_cell($myrow["employee_type"]);
    label_cell($myrow["responsibility"]);
    
    label_cell($myrow["wage_type"]);
    if ($myrow["parent_wage_type"])
        label_cell($myrow["rate"] . "% of " . $myrow["parent_wage_type"]);
    else if ($myrow["rate"] && $myrow["rate"] > 0)
        label_cell($myrow["rate"] . "% of Gross");
    else
        label_cell("NA");
   // label_cell($myrow["parent_wage_type"]);
   // label_cell($myrow["constant_amount"]);
    if ($myrow["constant_amount"] == 0)
        label_cell("NA");
    else 
        label_cell($myrow["constant_amount"]);
    
    if ($myrow["is_basic"] == 1)
        label_cell("Yes");
    else 
        label_cell("No");
    
    if ($myrow["upper_limit"] == 0)
        label_cell("NA");
    else
        label_cell($myrow["upper_limit"]);
    
    if ($myrow["lower_limit"] == 0)
        label_cell("NA");
    else
        label_cell($myrow["lower_limit"]);
                
    if ($myrow["slab_group_id"] == 0)
    {
        label_cell("NA");
    } else {
        $slab_group = get_slab_group($myrow["slab_group_id"]);
        label_cell($slab_group["name"]);
    }
    edit_button_cell("Edit" . $myrow['id'], _("Edit"));
    delete_button_cell("Delete" . $myrow['id'], _("Delete"));
    end_row();
}
end_table();
if (db_num_rows($basic_rates) == 0) {
    display_note(_("There are no mappings set up for this part."), 1);
}
div_end();
// ------------------------------------------------------------------------------------------------

echo "<br>";

if ($Mode == 'Edit') {
    $myrow = get_resp_wagetype($selected_id);
    $_POST['type_order'] = $myrow["type_order"];
    $_POST['emp_type_id'] = $myrow["emp_type_id"];
    $_POST['resp_id'] = $myrow["resp_id"];
    $_POST['wage_type_id'] = $myrow["wage_type_id"];
    $_POST['rate'] = $myrow["rate"];
    $_POST['parent_wage_type_id'] = $myrow["rate_of_wage_type_id"];
    $_POST['fixed_amount'] = $myrow["constant_amount"];
    $_POST['basic'] = $myrow["is_basic"];
    $_POST['upper_limit'] = $myrow["upper_limit"];
    $_POST['lower_limit'] = $myrow["lower_limit"];
    $_POST['slab_group_id'] = $myrow["slab_group_id"];
}

hidden('selected_id', $selected_id);
if (@$_GET['popup']) {
    hidden('_tabs_sel', get_post('_tabs_sel'));
    hidden('popup', @$_GET['popup']);
}
div_start('price_details');

start_table(TABLESTYLE2);
text_row_ex(_("Order:"), 'type_order', 10);
employee_type_list_row(_("Employee Type:"), 'emp_type_id', null, false);
responsibility_list_row(_("Job:"), 'resp_id', null, false);
wagetype_list_row(_("Wage Type:"), 'wage_type_id', null, false, true);

if(list_updated(wage_type_id)){
    $Ajax->activate('price_details');
}

$wage_type = get_wage_type($_POST['wage_type_id']);
if ($wage_type['calculation'] == 2)
{
    hidden('rate', 0);
    hidden('parent_wage_type_id', $_POST['parent_wage_type_id']);
    amount_row(_("Fixed Amount:"), 'fixed_amount');
    hidden('basic', $_POST['basic']);
    hidden('upper_limit', $_POST['upper_limit']);
    hidden('lower_limit', $_POST['lower_limit']);
    
} else if ($wage_type['calculation'] == 3) {
    slab_groups_list_row(_("Slab:"), 'slab_group_id');
    
    hidden('rate', 0);
    hidden('parent_wage_type_id', $_POST['parent_wage_type_id']);
    hidden('fixed_amount', 0);
    hidden('basic', $_POST['basic']);
    hidden('upper_limit', $_POST['upper_limit']);
    hidden('lower_limit', $_POST['lower_limit']);
} else {
    start_row();
    text_cells_ex(_("Calculation:"), 'rate', 10, 10, null, "Factor", null, ' '. "% of ");
    wagetype_list_cells(_(""), 'parent_wage_type_id', null, "Select One");
    end_row();
    amount_row(_("Fixed Amount:"), 'fixed_amount');
    check_row(_("Basic:"), 'basic');
    
    amount_row(_("Upper Limit:"), 'upper_limit');
    amount_row(_("Lower Limit:"), 'lower_limit');
    
    hidden('slab_group_id', $_POST['slab_group_id']);
}

end_table(1);


submit_add_or_update_center($selected_id == - 1, '', 'both');
div_end();

end_form();
if (! @$_GET['popup'])
    end_page(@$_GET['popup'], false, false);
?>
        