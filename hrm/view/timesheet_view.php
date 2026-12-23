<?php
/**********************************************************************
 Copyright (C) YIS
 YIS::Modified::04022017::Use contribution from wage_type
 YIS::Modified::10022017::Show advance wage type description
 ***********************************************************************/
$page_security = 'SA_HCMANALYTIC';
$path_to_root = "../..";

include ($path_to_root . "/includes/session.inc");

include_once ($path_to_root . "/includes/date_functions.inc");
include_once ($path_to_root . "/includes/ui.inc");
include_once ($path_to_root . "/hrm/timesheet_db.inc");
include_once ($path_to_root . "/hrm/employee_db.inc");

$js = "";
if ($SysPrefs->use_popup_windows)
	$js .= get_js_open_window(200,200);

	page(_($help_context = "Job Details View in Timesheet"), true, false, "", $js);

if (isset($_GET["ts_id"])) {
	$ts_id = $_GET["ts_id"];
}
	display_heading(_("Job Details") . " #$ts_id");
	
	echo "<br>";
	
	$from_master = get_timesheet($ts_id);
	
	
	start_table(TABLESTYLE, "width='60%'");
	start_row();
	label_cells(_("Rate"), $from_master['job_rate'], "class='tableheader2'");
	label_cells(_("Category"), $from_master['description'], "class='tableheader2'");
	label_cells(_("Date"), sql2date($from_master['job_date']), "class='tableheader2'");
	end_row();
	start_row();
	label_cells(_("Quantity"),$from_master['quantity'], "class='tableheader2'");
	label_cells(_("Item Description"),$from_master['item_description'], "class='tableheader2'");
	$job = get_job_responsibility($from_master['job_id']);
	$job_name = $job['description'];
	label_cells(_("Job"), $job_name, "class='tableheader2'");
	end_row();
	end_table();
	echo "<br>";
	$from_details = get_timesheet_details($ts_id);
	$k = 0;
	start_table(TABLESTYLE, "width='50%'");
	
	$th = array(_("Employee"), _("Contribution"));
	table_header($th);
	
	while ($request = db_fetch($from_details))
	{
		alt_table_row_color($k);
		$employe = get_employee($request['empl_id']);
		label_cell("(".$request['empl_id'].")".$employe['empl_name']);
		qty_cell($request['contribution']);
		end_row();
	}
	end_table();
	end_page(true, false, false, SA_TIMESHEETAPPROVE, $job_id);
	?>