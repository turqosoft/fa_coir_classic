<?php
/**********************************************************************
 19022019::Ticket#948: Payroll Implementation - NEW
 ***********************************************************************/

function get_all_slabs($all=false)
{
    $sql = "SELECT ".TB_PREF."slabs.*
		FROM ".TB_PREF."slabs
		WHERE 1=1";
    
    if (!$all) $sql .= " AND !".TB_PREF."slabs.inactive";
    return db_query($sql, "could not get all slabs");
}

function get_slab($selected_id)
{
    $sql = "SELECT ".TB_PREF."slabs.*
		FROM ".TB_PREF."slabs
		WHERE 1=1 AND slab_id = " . db_escape($selected_id);
    $result = db_query($sql, "could not get slab");
    if (db_num_rows($result) > 0)
    {
        $row = db_fetch($result);
        return $row;
    } else {
        return null;
    }
}

function delete_slab($selected_id)
{
    $sql = "DELETE FROM ".TB_PREF."slabs
		WHERE 1=1 AND slab_id = " . db_escape($selected_id);
    db_query($sql, "could not delete slab");
}

function add_slab($slab_from, $slab_to, $based_on, $rate=0, $fixed_amount=0)
{
    $sql = "INSERT INTO ".TB_PREF."slabs (slab_from, slab_to, based_on, rate, fixed_amount)
		VALUES (".db_escape($slab_from).", ".db_escape($slab_to)
		.", ".db_escape($based_on).", $rate , $fixed_amount )";
		
    db_query($sql, "could not add slab");
}

function update_slab($slab_id, $slab_from, $slab_to, $based_on, $rate=0, $fixed_amount=0)
{
    $sql = "UPDATE ".TB_PREF."slabs SET slab_from=".db_escape($slab_from).",
		slab_to=".db_escape($slab_to).",
		based_on=".db_escape($based_on).",
		rate=$rate, fixed_amount=$fixed_amount
		WHERE slab_id=".db_escape($slab_id);
    
    db_query($sql, "could not update slab");
}

function db_has_slabs()
{
    return check_empty_result("SELECT COUNT(*) FROM ".TB_PREF."slabs");
}

function get_all_slab_groups($all=false)
{
    $sql = "SELECT * FROM ".TB_PREF."slab_groups";
    if (!$all) $sql .= " WHERE !inactive";
    
    return db_query($sql, "could not get all slab groups");
}
function get_slab_group($type_id)
{
    $sql = "SELECT * FROM ".TB_PREF."slab_groups WHERE id=".db_escape($type_id);
    $result = db_query($sql, "could not get slab group");
    return db_fetch($result);
}

function get_slab_group_rates($group_id=null)
{
    global $suppress_tax_rates;
    $sql = "SELECT t.slab_id, t.slab_from, t.slab_to, t.based_on, t.rate as calc_rate, t.fixed_amount, t.inactive,
            IF(g.slab_id, t.slab_from, NULL) as rate
		FROM " . TB_PREF . "slabs t
		  LEFT JOIN " . TB_PREF . "slab_group_items g ON t.slab_id=g.slab_id";
    if ($group_id != null)
    {
        $sql .= " AND g.slab_group_id=" . $group_id;
    }
    $sql .= " WHERE !t.inactive";
	error_log("SQL:: " . $sql);		
    return db_query($sql, "cannot get tax types as array");
}

// function get_tax_group_rates($group_id=null)
// {
//     global $suppress_tax_rates;
    
//     $sql =
//     "SELECT t.id as tax_type_id,"
//             .(isset($suppress_tax_rates) && $suppress_tax_rates == 1
//                     ? "t.name as tax_type_name,"
//                     : "CONCAT(t.name, ' (', t.rate, '%)') as tax_type_name,")
//                     ."t.sales_gl_code,
// 		  t.purchasing_gl_code,
// 		  IF(g.tax_type_id, t.rate, NULL) as rate
// 		FROM ".TB_PREF."tax_types t
// 		  LEFT JOIN ".TB_PREF."tax_group_items g ON t.id=g.tax_type_id
// 			AND g.tax_group_id=". ($group_id ? db_escape($group_id) : "(SELECT id FROM ".TB_PREF."tax_groups WHERE tax_shipping=1)")
// 			." WHERE !t.inactive";
			
// 			return db_query($sql, "cannot get tax types as array");
// }

function update_slab_group($id, $name, $frequency, $weeks, $slabs)
{
    begin_transaction();
    
    $sql = "UPDATE ".TB_PREF."slab_groups SET name=".db_escape($name).", pay_frequency=".db_escape($frequency).", pay_period=".db_escape($weeks)." WHERE id=".db_escape($id);
    error_log("SQL::: " . $sql);
    db_query($sql, "could not update slab group");
        
        delete_slab_group_items($id);
        add_slab_group_items($id, $slabs);
        
        commit_transaction();
}
function add_slab_group($name, $frequency, $weeks, $slabs)
{
    begin_transaction();
    
    $sql = "INSERT INTO ".TB_PREF."slab_groups (name, pay_frequency, pay_period) VALUES (".db_escape($name). "," . db_escape($frequency). "," . db_escape($weeks). ")";
        db_query($sql, "could not add slab group");
        
        $id = db_insert_id();
        
        add_slab_group_items($id, $slabs);
        
        commit_transaction();
}

function add_slab_group_items($id, $items)
{
    for ($i=0; $i < count($items); $i++)
    {
        $sql = "INSERT INTO ".TB_PREF."slab_group_items (slab_group_id, slab_id)
			VALUES (".db_escape($id).",  ".db_escape($items[$i]) .")";
        db_query($sql, "could not add slab group item");
    }
}

function delete_slab_group($id)
{
    begin_transaction();
    
    $sql = "DELETE FROM ".TB_PREF."slab_groups WHERE id=".db_escape($id);
    
    db_query($sql, "could not delete slab group");
    
    delete_slab_group_items($id);
    
    commit_transaction();
}

function delete_slab_group_items($id)
{
    $sql = "DELETE FROM ".TB_PREF."slab_group_items WHERE slab_group_id=".db_escape($id);
    
    db_query($sql, "could not delete slab group items");
}

function slabs_is_payable($pay_frequency, $pay_period, $todate)
{
    $week_no = get_week_no ( $todate );
    $month_no = get_month_no ( $todate );
    $year_no = get_year ( $todate );
    
    $payable = false;
    //For Monthly pay frequencey
    if ($pay_frequency == PAY_FREQ_WEEK)
    {
        //Split the pay_period into weeks
        $weeks = explode(",", $pay_period);
        //Check if the current week is there in the $weeks array
        if (in_array($week_no, $weeks))
        {
            $payable = true;
        }
    } else if ($pay_frequency == PAY_FREQ_MONTH) {
        //Split the pay_period into months
        $months = explode(",", $pay_period);
        if (in_array($month_no, $months))
        {
            $payable = true;
        }
    }
    return $payable;
}
