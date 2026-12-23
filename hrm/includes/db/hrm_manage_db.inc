<?php
/**********************************************************************
 * YIS::Added::27122016::Ticket#137::HCM&Payroll Enhancements
 ***********************************************************************/

function get_all_designations($all=false)
{
    $sql = "SELECT * FROM ".TB_PREF."emp_designation";
    if (!$all)
        $sql .= " WHERE !inactive";
    
        error_log(sprintf(_("YIS::manage_db.inc::get_all_designations()::SQL:: %s "), $sql));

        return db_query($sql, "could not get all employee designations");
}
function add_designation($description)
{
    $sql = "INSERT INTO ".TB_PREF."emp_designation (description) VALUES (".db_escape($description) . ")";
   	db_query($sql,"The designation could not be added");
}

function update_designation($selected_id, $description)
{
    $sql = "UPDATE ".TB_PREF."emp_designation SET description=".db_escape($description)." WHERE id = ".db_escape($selected_id);
   	db_query($sql,"The designation could not be updated");
}


function get_all_employee_types($all=false)
{
    $sql = "SELECT * FROM ".TB_PREF."emp_types";
    if (!$all)
        $sql .= " WHERE !inactive";

        return db_query($sql, "could not get all employee types");
}

function get_all_responsibility_types($all=false)
{
    $sql = "SELECT * FROM ".TB_PREF."responsibility_type";
    if (!$all)
        $sql .= " WHERE !inactive";

        return db_query($sql, "could not get all responsibility types");
}

function get_all_job_responsibilities($all=false)
{
    $sql = "SELECT * FROM ".TB_PREF."job_responsibilities";
    if (!$all)
        $sql .= " WHERE !inactive";

        return db_query($sql, "could not get all job responsibilities");
}

function get_all_item_category_basic($all=false)
{
    $sql = "SELECT * FROM ".TB_PREF."item_category_basic";
    if (!$all)
        $sql .= " WHERE !inactive";

        return db_query($sql, "could not get all basic rates");
}

function get_all_emp_payment_heads($all=false)
{
    $sql = "SELECT * FROM ".TB_PREF."emp_payment_heads";
    if (!$all)
        $sql .= " WHERE !inactive";

        return db_query($sql, "could not get all employee payment heads");
}

function get_all_emp_benefits($all=false)
{
    $sql = "SELECT * FROM ".TB_PREF."emp_benefits";
    if (!$all)
        $sql .= " WHERE !inactive";

        return db_query($sql, "could not get all employee benefits");
}




function get_designations($id){
    $sql = "SELECT desig_description FROM ".TB_PREF."hrm_designation WHERE id=".db_escape($id);
    $result = db_query($sql, "could not get designation description");
    $myrow = db_fetch($result);
    return $myrow[0];
}
function get_department($id){
    $sql = "SELECT dept_description FROM ".TB_PREF."hrm_department WHERE id=".db_escape($id);
    $result = db_query($sql, "could not get department description");
    $myrow = db_fetch($result);
    return $myrow[0];
}
function get_grade($id){
    $sql = "SELECT grade_description FROM ".TB_PREF."hrm_grade WHERE id=".db_escape($id);
    $result = db_query($sql, "could not get grade description");
    $myrow = db_fetch($result);
    return $myrow[0];
}


function add_sales_type($name, $tax_included, $factor)
{
    $sql = "INSERT INTO ".TB_PREF."sales_types (sales_type,tax_included,factor) VALUES (".db_escape($name).","
            .db_escape($tax_included).",".db_escape($factor).")";
            db_query($sql, "could not add sales type");
}

function update_sales_type($id, $name, $tax_included, $factor)
{

    $sql = "UPDATE ".TB_PREF."sales_types SET sales_type = ".db_escape($name).",
	tax_included =".db_escape($tax_included).", factor=".db_escape($factor)." WHERE id = ".db_escape($id);

    db_query($sql, "could not update sales type");
}

function get_all_sales_types($all=false)
{
    $sql = "SELECT * FROM ".TB_PREF."sales_types";
    if (!$all)
        $sql .= " WHERE !inactive";

        return db_query($sql, "could not get all sales types");
}

function get_sales_type($id)
{
    $sql = "SELECT * FROM ".TB_PREF."sales_types WHERE id=".db_escape($id);

    $result = db_query($sql, "could not get sales type");

    return db_fetch($result);
}

function get_sales_type_name($id)
{
    $sql = "SELECT sales_type FROM ".TB_PREF."sales_types WHERE id=".db_escape($id);

    $result = db_query($sql, "could not get sales type");

    $row = db_fetch_row($result);
    return $row[0];
}

function delete_sales_type($id)
{
    $sql="DELETE FROM ".TB_PREF."sales_types WHERE id=".db_escape($id);
    db_query($sql,"The Sales type record could not be deleted");

    $sql ="DELETE FROM ".TB_PREF."prices WHERE sales_type_id=".db_escape($id);
    db_query($sql,"The Sales type prices could not be deleted");
}

//Comment::Rosh::Add::26012014
function get_sales_type_next_reference($sales_type)
{
    $sql = "SELECT next_ref FROM ".TB_PREF."sales_types WHERE id=".db_escape($sales_type);

    $result = db_query($sql, "could not get next referenc");

    $row = db_fetch_row($result);
    return $row[0];
}

//Comment::Rosh::Add::26012014
function save_sales_type_next_reference($sales_type)
{
    $sql = "UPDATE ".TB_PREF."sales_types SET next_ref = next_ref + 1 WHERE id=".db_escape($sales_type);

    db_query($sql, "could not update next referenc");
}

//Comment::Rosh::Add::07032014
function get_sales_type_del_next_reference($sales_type)
{
    $sql = "SELECT delivery_next_ref FROM ".TB_PREF."sales_types WHERE id=".db_escape($sales_type);

    $result = db_query($sql, "could not get delivery next referenc");

    $row = db_fetch_row($result);
    return $row[0];
}

//Comment::Rosh::Add::07032014
function save_sales_type_del_next_reference($sales_type)
{
    $sql = "UPDATE ".TB_PREF."sales_types SET delivery_next_ref = delivery_next_ref + 1 WHERE id=".db_escape($sales_type);

    db_query($sql, "could not update delivery next referenc");
}

?>