<?php
/**********************************************************************
 * YIS::Added::27122016::Ticket#137::HCM&Payroll Enhancements
 ***********************************************************************/
$page_security = 'SA_EMPLOYEE';
$path_to_root = "../..";
include($path_to_root . "/includes/session.inc");

page(_($help_context = "Department"));

include_once($path_to_root . "/includes/ui.inc");

simple_page_mode(true);

function get_all_departments($all=false)
{
    $sql = "SELECT * FROM ".TB_PREF."hrm_department";
    if (!$all)
        $sql .= " WHERE !inactive";

        return db_query($sql, "could not get all departments");
}
function get_department($selected_id)
{
    $sql = "SELECT description FROM ".TB_PREF."hrm_department WHERE id = ".db_escape($selected_id);
    //error_log(sprintf(_("YIS::designation.php::get_emp_designation()::SQL:: %s "), $sql));
    $result = db_query($sql,"The designation could not be found");
    return db_fetch($result);
}

function add_department($description)
{
    $sql = "INSERT INTO ".TB_PREF."hrm_department (description) VALUES (".db_escape($description) . ")";
   	db_query($sql,"The department could not be added");
}
function update_department($selected_id, $description)
{
    $sql = "UPDATE ".TB_PREF."hrm_department SET description=".db_escape($description)." WHERE id = ".db_escape($selected_id);
   	db_query($sql,"The department could not be updated");
}
function delete_department($selected_id)
{
    $sql = "DELETE FROM ".TB_PREF."hrm_department WHERE id = ".db_escape($selected_id);
   	db_query($sql,"The department could not be deleted");
}


if ($Mode=='ADD_ITEM' || $Mode=='UPDATE_ITEM')
{

    $input_error = 0;

    if (strlen($_POST['description']) == 0)
    {
        $input_error = 1;
        display_error(_("The department description cannot be empty."));
        set_focus('description');
    }

    if ($input_error != 1)
    {
        if ($selected_id != -1)
        {
            update_department($selected_id, $_POST['description']);
            $note = _('Selected department has been updated');
        }
        else
        {
            add_department($_POST['description']);
            $note = _('New department has been added');
        }

        display_notification($note);
        $Mode = 'RESET';
    }
}

if ($Mode == 'Delete')
{

    $cancel_delete = 0;

    // PREVENT DELETES IF DEPENDENT RECORDS IN 'employee'

    if (key_in_foreign_table($selected_id, 'employee', 'department'))
    {
        $cancel_delete = 1;
        display_error(_("Cannot delete this department because employees have been associated with this designation."));
    }
    if ($cancel_delete == 0)
    {
        delete_designation($selected_id);

        display_notification(_('Selected department has been deleted'));
    } //end if Delete designation
    $Mode = 'RESET';
}

if ($Mode == 'RESET')
{
    $selected_id = -1;
    $sav = get_post('show_inactive');
    unset($_POST);
    $_POST['show_inactive'] = $sav;
}

//-------------------------------------------------------------------------------------------------
$result = get_all_departments(check_value('show_inactive'));

start_form();
start_table(TABLESTYLE, "width=30%");

$th = array(_("Departments"), "", "");
inactive_control_column($th);

table_header($th);
$k = 0;

while ($myrow = db_fetch($result))
{

    alt_table_row_color($k);

    label_cell($myrow["description"]);

    inactive_control_cell($myrow["id"], $myrow["inactive"], 'hrm_department', 'id');

    edit_button_cell("Edit".$myrow["id"], _("Edit"));
    delete_button_cell("Delete".$myrow["id"], _("Delete"));
    end_row();
}

inactive_control_row($th);
end_table();
echo '<br>';

//-------------------------------------------------------------------------------------------------

start_table(TABLESTYLE2);

if ($selected_id != -1)
{
    if ($Mode == 'Edit') {
        //editing an existing designation
        $myrow = get_department($selected_id);
        $_POST['description']  = $myrow["description"];
    }
    hidden("selected_id", $selected_id);
}

text_row_ex(_("Department:"), 'description', 30);

end_table(1);

submit_add_or_update_center($selected_id == -1, '', 'both');

end_form();

end_page();
?>