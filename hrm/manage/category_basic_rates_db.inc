<?php
function get_basic_rates($category_id)
{
    $sql = "SELECT ".TB_PREF."stock_category.description as category, ".TB_PREF."job_responsibilities.description as responsibility, ".TB_PREF."item_category_basic_rate.*
		FROM ".TB_PREF."item_category_basic_rate, ".TB_PREF."stock_category, ".TB_PREF."job_responsibilities
		WHERE ".TB_PREF."item_category_basic_rate.category_id = ".TB_PREF."stock_category.category_id
		AND ".TB_PREF."item_category_basic_rate.resp_id = ".TB_PREF."job_responsibilities.id
		AND ".TB_PREF."item_category_basic_rate.category_id=".db_escape($category_id)
		." ORDER BY category_id";
    error_log(sprintf(_("YIS::category_basic_rates_db.inc::get_basic_rates()::SQL:: %s "), $sql));
	return db_query($sql,"item category basic rates could not be retreived");
}

function get_basic_rate($selected_id)
{
    $sql = "SELECT ".TB_PREF."stock_category.description as category, ".TB_PREF."job_responsibilities.description as responsibility, ".TB_PREF."item_category_basic_rate.*
		FROM ".TB_PREF."item_category_basic_rate, ".TB_PREF."stock_category, ".TB_PREF."job_responsibilities
		WHERE ".TB_PREF."item_category_basic_rate.category_id = ".TB_PREF."stock_category.category_id
		AND ".TB_PREF."item_category_basic_rate.resp_id = ".TB_PREF."job_responsibilities.id
		AND ".TB_PREF."item_category_basic_rate.id=".db_escape($selected_id);
    
		error_log(sprintf(_("YIS::category_basic_rates_db.inc::get_basic_rate()::SQL:: %s "), $sql));
		$result = db_query($sql,"item category basic rate could not be retreived");
		return db_fetch($result);
}

function get_basic_rate_resp($category_id, $resp_id)
{
    $sql = "SELECT ".TB_PREF."stock_category.description as category, ".TB_PREF."job_responsibilities.description as responsibility, ".TB_PREF."item_category_basic_rate.*
		FROM ".TB_PREF."item_category_basic_rate, ".TB_PREF."stock_category, ".TB_PREF."job_responsibilities
		WHERE ".TB_PREF."item_category_basic_rate.category_id = ".TB_PREF."stock_category.category_id
		AND ".TB_PREF."item_category_basic_rate.resp_id = ".TB_PREF."job_responsibilities.id
		AND ".TB_PREF."item_category_basic_rate.category_id=".db_escape($category_id) .
        " AND ".TB_PREF."item_category_basic_rate.resp_id=".db_escape($resp_id);

    error_log(sprintf(_("YIS::category_basic_rates_db.inc::get_basic_rate()::SQL:: %s "), $sql));
    $result = db_query($sql,"item category basic rate could not be retreived");
    return db_fetch($result);
}


function add_basic_rate($category_id, $resp_id, $basic_factor)
{
    $sql = "INSERT INTO ".TB_PREF."item_category_basic_rate (category_id, resp_id, basic_factor) 
            VALUES (" . db_escape($category_id) . "," . db_escape($resp_id) . "," . db_escape($basic_factor) . ")";
    error_log(sprintf(_("YIS::category_basic_rates_db.inc::add_basic_rate()::SQL:: %s "), $sql));
    db_query($sql,"new item category basic rate could not be added");
}
function update_basic_rate($selected_id, $basic_factor)
{
    $sql = "UPDATE ".TB_PREF."item_category_basic_rate SET basic_factor = " . db_escape($basic_factor) . " WHERE id = " . db_escape($selected_id);
    error_log(sprintf(_("YIS::category_basic_rates_db.inc::update_basic_rate()::SQL:: %s "), $sql));
    db_query($sql,"item category basic rate could not be updated");
}
function delete_basic_rate($selected_id)
{
    $sql = "DELETE FROM ".TB_PREF."item_category_basic_rate WHERE id = " . db_escape($selected_id);
    error_log(sprintf(_("YIS::category_basic_rates_db.inc::delete_basic_rate()::SQL:: %s "), $sql));
    db_query($sql,"item category basic rate could not be deleted");
}

