<?php
/**********************************************************************
 * YIS::Added::29122016::Ticket#137::HCM&Payroll Enhancements
 ***********************************************************************/
$page_security = 'SA_BASICRATES';

if (! @$_GET['popup'])
    $path_to_root = "../..";
else
    $path_to_root = "../..";

include_once ($path_to_root . "/includes/session.inc");
include_once ($path_to_root . "/includes/ui.inc");
include_once ($path_to_root . "/includes/data_checks.inc");

include_once($path_to_root . "/hrm/manage/category_basic_rates_db.inc");


if (! @$_GET['popup'])
    page(_($help_context = "Category Basic Rates"));
    
// ---------------------------------------------------------------------------------------------------
check_db_has_stock_categories("There are no stock categories defined in the system");

simple_page_mode(true);
// ---------------------------------------------------------------------------------------------------
$input_error = 0;

if (isset($_GET['category_id']))
{
    $_POST['category_id'] = $_GET['category_id'];
}
if (isset($_GET['Category']))
{
    $_POST['category_id'] = $_GET['Category'];
}

// ---------------------------------------------------------------------------------------------------

$action = $_SERVER['PHP_SELF'];
if (@$_GET['popup'])
    $action .= "?category_id=" . get_post('category_id');
start_form(false, false, $action);

if (! @$_GET['popup']) {
    echo "<center>" . _("Product Category:"). "&nbsp;";
    echo stock_categories_list('category_id', $_POST['category_id'], false, true);
    echo "<hr></center>";
    } else
    br(2);

// ----------------------------------------------------------------------------------------------------

if ($Mode == 'ADD_ITEM' || $Mode == 'UPDATE_ITEM') {
    if (! check_num('basic_factor', 0)) {
        $input_error = 1;
        display_error(_("The basic rate entered must be numeric."));
        set_focus('basic_factor');
    } elseif ($Mode == 'ADD_ITEM' &&
             get_basic_rate_resp($_POST['category_id'], $_POST['resp_id'])) {
        $input_error = 1;
        display_error(_("The basic rate for this category and responsibility has already been added."));
        set_focus('resp_id');
    }
    
    if ($input_error != 1) {
        if ($selected_id != - 1) {
            // editing an existing price
            update_basic_rate($selected_id, $_POST['basic_factor']);
            $msg = _("This rate has been updated.");
        } else {
            add_basic_rate($_POST['category_id'], $_POST['resp_id'], $_POST['basic_factor']);
            $msg = _("The new rate has been added.");
        }
        display_notification($msg);
        $Mode = 'RESET';
    }
}

// ------------------------------------------------------------------------------------------------------

if ($Mode == 'Delete') {
    // the link to delete a selected record was clicked
    delete_basic_rate($selected_id);
    display_notification(_("The selected rate has been deleted."));
    $Mode = 'RESET';
}

if ($Mode == 'RESET') {
    $selected_id = - 1;
}

if (list_updated('category_id')) {
     $Ajax->activate('price_table');
}
if (list_updated('category_id') || isset($_POST['_resp_id_update']) || isset($_POST['_basic_factor_update'])) {
    unset($_POST['basic_factor']);
    $Ajax->activate('price_details');
}

// ---------------------------------------------------------------------------------------------------

$basic_rates = get_basic_rates($_POST['category_id']);

div_start('price_table');
start_table(TABLESTYLE, "width=30%");

$th = array(
        _("Responsibility"),
        _("Rate"),
        "",
        ""
);
table_header($th);
$k = 0; // row colour counter
$calculated = false;
while ($myrow = db_fetch($basic_rates)) {
    
    alt_table_row_color($k);
    
    label_cell($myrow["responsibility"]);
    label_cell($myrow["basic_factor"]);
    edit_button_cell("Edit" . $myrow['id'], _("Edit"));
    delete_button_cell("Delete" . $myrow['id'], _("Delete"));
    end_row();
}
end_table();
if (db_num_rows($basic_rates) == 0) {
    display_note(_("There are no rates set up for this part."), 1);
}
div_end();
// ------------------------------------------------------------------------------------------------

echo "<br>";

if ($Mode == 'Edit') {
    $myrow = get_basic_rate($selected_id);
    $_POST['resp_id'] = $myrow["resp_id"];
    $_POST['basic_factor'] = $myrow["basic_factor"];
}

hidden('selected_id', $selected_id);
if (@$_GET['popup']) {
    hidden('_tabs_sel', get_post('_tabs_sel'));
    hidden('popup', @$_GET['popup']);
}
div_start('price_details');
start_table(TABLESTYLE2);

responsibility_list_row(_("Responsibility:"), 'resp_id', null, false);
text_row_ex(_("Basic Rate:"), 'basic_factor', 30);

end_table(1);

submit_add_or_update_center($selected_id == - 1, '', 'both');
div_end();

end_form();
if (! @$_GET['popup'])
    end_page(@$_GET['popup'], false, false);
?>
        