<?php
/**********************************************************************
    Copyright (C) YIS
    YIS::Added::17042017::Ticket#254-Project checklist
***********************************************************************/
$page_security = 'SA_DIMTRANSVIEW';
$path_to_root="..";

include($path_to_root . "/includes/db_pager.inc");
include_once($path_to_root . "/includes/session.inc");

include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/ui.inc");

include_once($path_to_root . "/dimensions/includes/checklist_db.inc");

simple_page_mode(true);

$js = "";
if ($use_popup_windows)
	$js .= get_js_open_window(800, 500);
if ($use_date_picker)
	$js .= get_js_date_picker();

if (isset($_GET['outstanding_only']) && $_GET['outstanding_only'])
{
	$outstanding_only = 1;
	page(_($help_context = "Current Projects"), false, false, "", $js);
}
else
{
	$outstanding_only = 0;
	page(_($help_context = "All Projects"), false, false, "", $js);
}
//-----------------------------------------------------------------------------------
// Ajax updates
//
if (get_post('SearchOrders'))
{
	$Ajax->activate('dim_table');
} elseif (get_post('_OrderNumber_changed'))
{
	$disable = get_post('OrderNumber') !== '';

	$Ajax->addDisable(true, 'FromDate', $disable);
	$Ajax->addDisable(true, 'ToDate', $disable);
	$Ajax->addDisable(true, 'type_', $disable);
	$Ajax->addDisable(true, 'OverdueOnly', $disable);
	$Ajax->addDisable(true, 'OpenOnly', $disable);

	if ($disable) {
//		$Ajax->addFocus(true, 'OrderNumber');
		set_focus('OrderNumber');
	} else
		set_focus('type_');

	$Ajax->activate('dim_table');
}

//--------------------------------------------------------------------------------------

if (isset($_GET["stock_id"]))
	$_POST['SelectedStockItem'] = $_GET["stock_id"];

//--------------------------------------------------------------------------------------

start_form(false, false, $_SERVER['PHP_SELF'] ."?outstanding_only=$outstanding_only");

start_table(TABLESTYLE_NOBORDER);
start_row();

ref_cells(_("Reference:"), 'OrderNumber', '',null, '', true);

number_list_cells(_("Type"), 'type_', null, 1, 2, _("All"));
date_cells(_("From:"), 'FromDate', '', null, 0, 0, -5);
date_cells(_("To:"), 'ToDate');

check_cells( _("Only Overdue:"), 'OverdueOnly', null);

if (!$outstanding_only)
{
   	check_cells( _("Only Open:"), 'OpenOnly', null);
}
else
	$_POST['OpenOnly'] = 1;

submit_cells('SearchOrders', _("Search"), '', '', 'default');

end_row();
end_table();

$dim = get_company_pref('use_dimension');

function view_link($row) 
{
	return get_dimensions_trans_view_str(ST_DIMENSION, $row["id"]);
}

function sum_dimension($row) 
{
	return get_dimension_balance($row['id'], $_POST['FromDate'], $_POST['ToDate']); 
}

function is_closed($row)
{
	return $row['closed'] ? _('Yes') : _('No');
}

function is_overdue($row)
{
	return date_diff2(Today(), sql2date($row["due_date"]), "d") > 0;
}

function edit_link($row)
{
	//return $row["closed"] ?  '' :
	//	pager_link(_("Edit"),
	//		"/dimensions/dimension_entry.php?trans_no=" . $row["id"], ICON_EDIT);
	return pager_link(_("Edit"),
			"/dimensions/dimension_entry.php?trans_no=" . $row["id"], ICON_EDIT);
}

function rec_checkbox ($row)
{
    $name = "rec_" . $row['id'];
    $hidden = 'last[' . $row['id'] . ']';
    // $value = $row['approved'] != 0;
    // $value = $_SESSION['selected_so_detail_item'][$row['so_detail_item']];
    
    if ($row['id'] == $_SESSION['selected_project'])
        $value = 1;
    else
        $value = 0;
        // save also in hidden field for testing during 'Approval'
    return checkbox(null, $name, $value, true, _('Select this project')) .
             hidden($hidden, $value, false);
}
//
// Update the session value if respective checkbox value has changed.
//
function change_tpl_flag ($id)
{
    global $Ajax;
    
    $selected_value = check_value("rec_" . $id);
    error_log(sprintf(_("********YIS::dimensions_management.php::change_tpl_flag()::Selected Valie:: %s "), $selected_value));
    //$_SESSION['selected_project'][$id] = $selected_value;
    if ($selected_value == 1)
        $_SESSION['selected_project'] = $id;
    else
        $_SESSION['selected_project'] = 0;
    
    return true;
}
$selected_line_id = find_submit('_rec_');
if ($selected_line_id != - 1)
{
    change_tpl_flag($selected_line_id);
    $Ajax->activate('_page_body');
}

$sql = get_sql_for_search_dimensions($dim);

$cols = array(
	_("#") => array('fun'=>'view_link'), 
	_("Reference"), 
	_("Name"), 
	_("Type"), 
	_("Date") =>'date',
	_("Due Date") => array('name'=>'due_date', 'type'=>'date', 'ord'=>'asc'), 
	_("Closed") => array('fun'=>'is_closed'),
    _("Select") => array('align' => 'center', 'insert' => true, 'fun' => 'rec_checkbox')
);

$cols[_("Type")] = 'skip';

if ($outstanding_only) {
	$cols[_("Closed")] = 'skip';
}

$table =& new_db_pager('dim_tbl', $sql, $cols);
$table->set_marker('is_overdue', _("Marked dimensions are overdue."));

$table->width = "80%";

display_db_pager($table);

//-----------------------------------------------------------------------------------

if ($Mode=='ADD_ITEM' || $Mode=='UPDATE_ITEM')
{

    //Check if a project has been selected for update or add
    if ($_SESSION['selected_project']) {
    //initialise no input errors assumed initially before we test
    $input_error = 0;

    if ($input_error != 1)
    {

        if ($selected_id != -1)
        {
            update_dim_checklist($selected_id, $_SESSION['selected_project'], $_POST['task'], $_POST['owner'], $_POST['StartDate'], $_POST['DueDate'], $_POST['status'], $_POST['memo']);
            display_notification(_('Selected project checklist has been updated'));
        }
        else
        {
            add_dim_checklist($_SESSION['selected_project'], $_POST['task'], $_POST['owner'], $_POST['StartDate'], $_POST['DueDate'], $_POST['status'], $_POST['memo']);
            display_notification(_('New checklist for project has been added'));
        }
        $Mode = 'RESET';
        $Ajax->activate('current_issue_table');
    }
    } else {
        display_error(_('Please select a project to proceed.'));
    }
}

function can_delete($selected_id) {
    return true;
}
//-----------------------------------------------------------------------------------
if ($Mode == 'Delete')
{

    if (can_delete($selected_id))
    {
        delete_dim_checklist($selected_id);
        display_notification(_('Selected checklist has been deleted'));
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



display_heading(_("Project Checklist"));

div_start('current_issue_table');

start_table(TABLESTYLE, "width=80% colspan=7");
$th = array(_("Project"), _("Task"), _("Owner"), _("Start Date"), _("Due Date"), _("Status"), _("Notes"), _(""), _(""));

table_header($th);
$k = 0;  //row colour counter

if ($_SESSION['selected_project']) {
    $selected_project_id = $_SESSION['selected_project'];
    $dim_checklists_result = get_dimension_checklists($selected_project_id);
    if ($dim_checklists_result && db_num_rows($dim_checklists_result) > 0) {
        while ($dim_checklist = db_fetch($dim_checklists_result)) {
            start_row();
            label_cell($dim_checklist["dimension"]);
            label_cell($dim_checklist["checklist"]);
            label_cell($dim_checklist["real_name"]);
            
            label_cell(sql2date($dim_checklist["start_date"]));
            label_cell(sql2date($dim_checklist["due_date"]));
            
            label_cell($dim_checklist["status_item"]);
            label_cell($dim_checklist["checklist_memo"]);
            edit_button_cell("Edit".$dim_checklist['id'], _("Edit"));
            delete_button_cell("Delete".$dim_checklist['id'], _("Delete"));
            end_row();
        }
    }
}
end_table();
div_end();

//-----------------------------------------------------------------------------------


echo("<br>");

start_table(TABLESTYLE2);

if ($selected_id != -1)
{
    if ($Mode == 'Edit') {
        //editing an existing checklist item
        $myrow = get_dim_checklist($selected_id);

        $_POST['task']  = $myrow["checklist_id"];
        $_POST['owner']  = $myrow["checklist_owner"];
        $_POST['status']  = $myrow["checklist_status_id"];
        $_POST['StartDate']  = sql2date($myrow["start_date"]);
        $_POST['DueDate']  = sql2date($myrow["due_date"]);
        $_POST['memo']  = $myrow["checklist_memo"];
    }
    hidden('selected_id', $selected_id);
}

checklist_list_row(_("Task:"), 'task', null, false);
security_users_list_row(_("Owner:"), 'owner', null, false);
checklist_status_list_row(_("Status:"), 'status', null, false);
date_row(_("Start Date:"), 'StartDate', '', null, 0, 0, -5);
date_row(_("Due Date:"), 'DueDate', '', null, 10, 0, -5);
textarea_row(_("Memo:"), 'memo', '', 25, 4);

end_table(1);

submit_add_or_update_center($selected_id == -1, '', 'both');



end_form();
end_page();

?>
