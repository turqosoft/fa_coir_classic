<?php
/**********************************************************************
 * YIS::Added::30122016::Ticket#137::HCM&Payroll Enhancements
 * YIS::Modified::07022017::Ticket#137::Filter by employee
 * 26032019::Ticket#1040: Ability to enter hours worked in Timesheet
 ***********************************************************************/
$page_security = 'SA_TIMESHEET';

if (! @$_GET['popup'])
    $path_to_root = "..";
else
    $path_to_root = "..";

include_once ($path_to_root . "/includes/session.inc");
include_once ($path_to_root . "/includes/ui.inc");
include_once ($path_to_root . "/includes/data_checks.inc");
include_once ($path_to_root . "/hrm/timesheet_db.inc");
include_once ($path_to_root . "/hrm/employee_db.inc");
include_once ($path_to_root . "/includes/data_checks.inc");
include_once ($path_to_root . "/inventory/includes/db/items_category_db.inc");



if (! @$_GET['popup'])
{
    $js = "";
    if ($use_popup_windows)
        $js .= get_js_open_window(900, 500);
    if ($use_date_picker)
        $js .= get_js_date_picker();
    page(_($help_context = "Time Sheet Entry"));
}

// ---------------------------------------------------------------------------------------------------
check_db_has_stock_categories("There are no stock categories defined in the system");

simple_page_mode(true);

if(get_post('RefreshInquiry'))
{
	
	$Ajax->activate('listing_table');
	$Ajax->activate('price_details');
	$Ajax->activate('from_date');
    $Mode = 'RESET';
    
}
$id = find_submit('remove_');
if($id!= -1)
{
	$selected_workers = $_SESSION['selected_workers'];
	if (($key = array_search($id, $selected_workers)) !== false) {
		unset($selected_workers[$key]);
	}
	
	$_SESSION['selected_workers'] = $selected_workers;
	$Ajax->activate('price_details');
}

$input_error = 0;

$action = $_SERVER['PHP_SELF'];
start_form(false, false, $action);

if (! @$_GET['popup']) {
    echo "<center>";
    echo "<table>";
    echo start_row();
    
    echo date_cells(_("Timesheet Date:"), 'from_date', '', null);
    echo submit_cells('RefreshInquiry', _("List Entries"),'',_('List Timesheet Entries'), 'default');
    
    echo end_row();
    echo "</table>";
    echo "<hr></center>";
} else
    br(2);
	
// ----------------------------------------------------------------------------------------------------
    if (isset ( $_POST ['AddWorker'] ) && $_POST['worker_id']) {
// 	if($_POST['worker_id']){
		
	
	
	$selected_workers = $_SESSION ['selected_workers'];
	
	if ($selected_workers != null) {
		if (!in_array($_POST ['worker_id'], $selected_workers )){
			$selected_workers [] = $_POST ['worker_id'];
		}
		else{
			display_error(_("Selected worker alredy exists"));
		}
	} 
else {
		$selected_workers = array ();
		$selected_workers [] = $_POST ['worker_id'];
	}
	$_SESSION ['selected_workers'] = $selected_workers;
	$Ajax->activate('price_details');
}

// ----------------------------------------------------------------------------------------------------
if ($Mode == 'ADD_ITEM' || $Mode == 'UPDATE_ITEM') {
	if (! $_POST['category_id']) {
		$input_error = 1;
		display_error(_("Select a Product Category."));
		set_focus('category_id');
	} 
	else if (! $_POST['job']) {
		$input_error = 1;
		display_error(_("Select a job."));
		set_focus('job');
	}
	else if (! $_POST['rate']) {
		$input_error = 1;
		display_error(_("Set a Rate."));
		set_focus('rate');
	} 
// 	else if ($_POST['rate_measure'] == 0) {
// 	    $input_error = 1;
// 	    display_error(_("Select a Rate Unit."));
// 	    set_focus('rate_measure');
// 	}
	else if (! $_POST['i_description']) {
		$input_error = 1;
		display_error(_("Description is  Needed."));
		set_focus('i_description');
	} else if (input_num('length') == 0 && input_num('width') == 0 && input_num('quantity') == 0) {
		$input_error = 1;
		display_error(_("Quantity Required"));
		set_focus('quantity');
	} else
	
// 	if (input_num('length') > 0 || input_num('width') > 0)
// 	{
// 	    if ($_POST['dim_measure'] == 0)
// 	    {
//     	    $input_error = 1;
//     	    display_error(_("Select a Unit."));
//     	    set_focus('dim_measure');
// 	    }
// 	} else
	if (input_num('length') > 0 && input_num('width') == 0)
	{
	    $input_error = 1;
	    display_error(_("Width is required"));
	    set_focus('width');
	} else
	if (input_num('width') > 0 && input_num('length') == 0)
	{
	    $input_error = 1;
	    display_error(_("Length is required"));
	    set_focus('length');
	} else
	    if (input_num('quantity') > 0 && $_POST['q_value'] == 0)
	    {
	        $input_error = 1;
	        display_error(_("Quanityt unit required"));
	        set_focus('q_value');
	    }
	
	elseif (sizeof($_SESSION['selected_workers']) == 0)
	{
	    $input_error = 1;
	    display_error(_("Add atleast one worker."));
	}
	
	if ($input_error != 1) {
	    //Do the conversion here
	    //If length and width are in ft and rate is given in Sq. Mtr.
	    //Convert length and width to Mtr. and then find the product.
	    
	    //Get the conversion factor for length and width to map to rate quantity
	    $mapped_conversion_factor = get_mapped_conversion_factor($_POST['dim_measure'], $_POST['rate_measure']);
	    //error_log("Conversion Factor : " . $mapped_conversion_factor);
	    //$converted_length = bcdiv($mapped_conversion_factor * input_num('length'), 1, 2);
	    //error_log("Length before bcdiv : " . $mapped_conversion_factor * input_num('length'));
	    //error_log("Length after bcdiv : " . $converted_length);
	    $converted_length = $mapped_conversion_factor * input_num('length');
	    
	    //$converted_width  = bcdiv($mapped_conversion_factor * input_num('width'), 1, 2);
	    //error_log("Width before bcdiv : " . $mapped_conversion_factor * input_num('width'));
	    //error_log("Width after bcdiv : " . $converted_width);
	    $converted_width  = $mapped_conversion_factor * input_num('width');
	    

// Old code
// 	    if(input_num('quantity') == 0 || input_num('quantity') < 0)
// 	    {
// 	        $total_quantity = input_num('length') * input_num('width');
// 	    }
// 	    else if(input_num('length') == 0 || input_num('width') == 0 ){
// 	        $total_quantity = input_num('quantity');
// 	    }
// 	    else if(input_num('length') > 0 && input_num('width') > 0
// 	            && input_num('quantity') > 0){
// 	                $total_quantity = input_num('length') * input_num('width') * input_num('quantity');
// 	    }
	   
//NEW Code
        if(input_num('quantity') == 0 || input_num('quantity') < 0)
        {
            $total_quantity = $converted_length * $converted_width;
        }
        else if(input_num('length') == 0 || input_num('width') == 0 ){
            $total_quantity = input_num('quantity');
        }
        else if(input_num('length') > 0 && input_num('width') > 0
                && input_num('quantity') > 0){
                    $unit_area = bcdiv($converted_length * $converted_width, 1, 2);
                    $total_quantity = $unit_area * input_num('quantity');
        }

	    $totalamount = input_num('rate') * $total_quantity;
	    
		begin_transaction();
		if ($selected_id != - 1) {
		    update_timesheet($selected_id, $_POST['category_id'],$_POST['job'],input_num('rate'),$_POST['rate_measure'],
		            htmlspecialchars_decode($_POST['i_description']),
		            input_num('length'),input_num('width'), $_POST['dim_measure'],input_num('quantity'),
		            $_POST['q_value'],bcdiv($totalamount, 1, 2), $_POST['notes']
		            ,input_num('hours'));
			$msg = _("This timesheet details  has been updated.");
			
			$selected_workers=$_SESSION['selected_workers'];
			$sum = 0;
			foreach($selected_workers as $value)
			{
    			$emp_contribution = $_POST['contrib_'.$value ];
    			$sum = $sum + ($emp_contribution/100) ;
    			$base = $totalamount/$sum;
			}
			
			//First remove timesheet details for this timesheet id
			delete_timesheet_details($selected_id);
			
			foreach($selected_workers as $value)
			{
			    $individual_amt = $base * ($_POST['contrib_'.$value ]/100);
			    $pay_amount = bcdiv($individual_amt, 1, 2);
    			//update_timesheet_details($selected_id,$value,$_POST['contrib_'.$value],$pay_amount);
    			add_timesheet_worker($selected_id,$value,$_POST['contrib_'.$value ],$pay_amount
    			        ,input_num('hours'));
			}
	  } else {
	      $id =add_timesheet($_POST['category_id'],$_POST['job'],input_num('rate'),$_POST['rate_measure'], 
	              htmlspecialchars_decode($_POST['i_description']),
	              input_num('length'),input_num('width'), $_POST['dim_measure'],input_num('quantity'),
	              $_POST['q_value'],bcdiv($totalamount, 1, 2), $_POST['notes'],$_POST['from_date']
	              ,input_num('hours'));
	      
			$selected_workers=$_SESSION['selected_workers'];
			$sum = 0;
			foreach($selected_workers as $value)
			{
    			$emp_contribution = $_POST['contrib_'.$value ];
    			$sum = $sum + ($emp_contribution/100) ;
    			$base = $totalamount/$sum;
			}
			foreach($selected_workers as $value)
			{  
    			//$pay_amount = $base * ($_POST['contrib_'.$value ]/100);
    			//$pay_amount = round($base * ($_POST['contrib_'.$value ]/100), 2);
    			//$pay_amount = floor($base * ($_POST['contrib_'.$value ]/100));
			    $individual_amt = $base * ($_POST['contrib_'.$value ]/100);
			    $pay_amount = bcdiv($individual_amt, 1, 2);
    			add_timesheet_worker($id,$value,$_POST['contrib_'.$value ],$pay_amount
    			        ,input_num('hours'));
			}
			$msg = _("The new timesheet details has been added.");
	}
    	commit_transaction();
    	display_notification($msg);
    	$Mode = 'RESET';
	}
}
// ------------------------------------------------------------------------------------------------------
if ($Mode == 'Delete') {
    /*
     * Check if the timesheet entry is already approved, else allow delete
     */
    $timesheet_record = get_timesheet($selected_id);
    if ($timesheet_record['approved'] == TS_APPROVED) {
        $input_error = 1;
        display_error(_("Cannot Delete. Entry has already been approved."));
    }
    if ($input_error != 1) {
        // the link to delete a selected record was clicked
        delete_timesheet($selected_id);
        delete_timesheet_details($selected_id);
        display_notification(_("The selected timesheet entry has been deleted."));
        $Mode = 'RESET';
    }
}

if ($Mode == 'RESET') {
    $selected_id = - 1;
}

function job_view($row)
{
    $viewer = "hrm/view/timesheet_view.php";
    return viewer_link($row['id'], $viewer."?ts_id=".$row['id']);
}



$timesheet_entries = get_timesheet_list($_POST['from_date']);
div_start('listing_table');
start_table(TABLESTYLE, "width=75%");



$th = array(
		_("#"),
		_("Timesheet ID"),
		_("Product Category"),
		_("Item Description"),
        _("Hours"),
		_("Quantity"),
        _("Length"),
        _("Width"),
        _("Units"),
		_("Job"),
        _("Rate"),
        _("Per Worker"),
        _("Total Amount"),
		"",
		""
);

table_header($th);
$k = 0; // row colour counter
$calculated = false;
$sno = 0;

while ($myrow = db_fetch($timesheet_entries)) {
        alt_table_row_color($k);
        $sno++;
        label_cell($sno);
        //label_cell($myrow["job_id"]);
        label_cell(job_view($myrow));
        $category = get_category_name($myrow["item_category"]);
        label_cell($category);
        label_cell($myrow["item_description"]);
        amount_cell($myrow["work_hours"]);
        label_cell($myrow["quantity"]." ". $ts_units_array[$myrow["units"]]);
        //label_cell($myrow["quantity"]." ". $myrow["units"]);
        
        amount_cell( $myrow["length"]);
        amount_cell( $myrow["width"]);
        //label_cell( $ts_units_array[$myrow["dim_measure"]]);
        label_cell( $myrow["dim_measure"], "align=center");
        
	    $jobid = get_job_responsibility($myrow["job_id"]);
	    $job_name = $jobid['description'];
        label_cell( $job_name);
        //label_cell( $myrow["job_rate"]." /".$ts_units_array[$myrow["rate_measure"]]);
        label_cell( $myrow["job_rate"]." /".$myrow["rate_measure"], "align=right");
        
        $worker_count = get_worker_count($myrow["id"]);
        $individual_amount = bcdiv($myrow["amount"] / $worker_count, 1, 2);
        amount_cell($individual_amount);
        
        amount_cell( $myrow["amount"]);
    edit_button_cell("Edit" . $myrow['id'], _("Edit"));
    
    $approved_count = 0;
    $timesheet_record = get_timesheet_details($myrow['id']);
    while ($approve_row = db_fetch($timesheet_record))
    {
        if ($approve_row['approved'] == 1) $approved_count++;
    }
    
    if ($approved_count == 0)
        delete_button_cell("Delete" . $myrow['id'], _("Delete"));
    end_row();
}
end_table();
if (db_num_rows($timesheet_entries) == 0) {
    display_note(_("There are no timesheet entries for this period."), 1);
}
div_end();
// ------------------------------------------------------------------------------------------------

echo "<br>";

if ($Mode == 'Edit') {
	unset($_SESSION['selected_workers']);
	$Ajax->activate('listing_table');
	$Ajax->activate('price_details');
	
	
    $myresult = get_timesheet($selected_id);
    $_POST['from_date'] = sql2date($myresult["created_on"]);
    $_POST['category_id'] = $myresult["item_category"];
    $_POST['job'] = $myresult["job_id"];
    
    $_POST['rate'] = $myresult["job_rate"];
    $_POST['rate_measure'] = $myresult["rate_measure"];
    
    $_POST['i_description'] = $myresult["item_description"];
    
    $_POST['length'] = $myresult["length"];
    $_POST['width'] = $myresult["width"];
    $_POST['dim_measure'] = $myresult["dim_measure"];
    
    $_POST['quantity'] = $myresult["quantity"];
    $_POST['q_value'] = $myresult["units"];
    $_POST['j_description'] = $myresult["job_description"];
    $_POST['notes'] = $myresult["job_notes"];
    $_POST['hours'] = $myresult["work_hours"];
	    if($selected_id!= -1)
	    {
	    	unset($_SESSION['selected_workers']);
	    	$from_details= get_timesheet_details($selected_id);
	    	$selected_workers = array();
    		while($result = db_fetch($from_details))
    		{
    		  $selected_workers[] = $result['empl_id'];
    		}
    		$_SESSION['selected_workers'] = $selected_workers;
    	}
    $Ajax->activate('listing_table'); 
    $Ajax->activate('price_details');
}

hidden('selected_id', $selected_id);
if (@$_GET['popup']) {
    hidden('_tabs_sel', get_post('_tabs_sel'));
    hidden('popup', @$_GET['popup']);
}
div_start('price_details');
$basic_rate = 0;
start_outer_table(TABLESTYLE2);
table_section(1);
table_section_title(_("workers"));
$th = array(_("Sl#"), _("Employee"),_("Contribution"), "Remove");
table_header($th);
$selected_workers=$_SESSION['selected_workers'];
$slno=0;
$k=0;
if($selected_workers!=NULL && sizeof($selected_workers)>0)
{

foreach($selected_workers as $worker){
	$_POST['contrib_'.$worker] = 0;
	alt_table_row_color($k);
	$slno++;
	label_cell($slno);
	$w_name= get_empl_name($worker);
	label_cell($w_name);
	if($selected_id!= -1)
	{
		
		$contrib = get_contribution($selected_id,$worker);
		if($contrib == null)
		{
			$contrib = 100;
		}
		
	} else if($selected_id == -1){
		
		$contrib = 100;
	}
	$_POST['contrib_'.$worker] = $contrib;
	hidden('contrib_'.$worker);
	label_cell($contrib);
// 	small_qty_cells(_(""),'contrib_'.$worker);
	delete_button_cell("remove_".$worker, _("Delete"));
}
}
echo "<tr><td>\n";
employee_list_cells(_("Select Workers"), 'worker_id', null,	_('Select one'), true, nulll);
submit_cells('AddWorker', _("Add"), "colspan=2",_('Add worker'), true);
echo "</td></tr>";
table_section(2);
table_section_title(_("Job"));
stock_categories_list_row(_("Product Category:"), 'category_id', null, false,true);

$basic_rate = get_basic_product_details($_POST['category_id'], $_POST['job']);

job_list_row(_("Job:"), 'job', null, false,true);
if (list_updated('job') ){
	$Ajax->activate('rate');
	$Ajax->activate('price_details');
	
}

start_row();
amount_cells("Rate*:","rate",$basic_rate, null, null, 3);
//units_list_cells(_("PER*:"), 'rate_measure',null);
//m_to_uom_list_cells(_('PER*:'), 'rate_measure', null, false, true);
map_to_uom_list_cells(_('PER*:'), 'rate_measure', null, false, true);
if (list_updated('rate_measure') ){
    $Ajax->activate('dim_measure');
}
end_row();

text_row("Item Description*:",'i_description',$_POST['i_description'], 50, 100);

start_row();
amount_cells("Length:","length", null, null, null, 3);
amount_cells("Width:","width", null, null, null, 3);
//units_list_cells(_("UOM:"), 'dim_measure',null);
//m_uom_list_cells(_("UOM:"), 'dim_measure',null, false, false, $_POST['rate_measure']);
map_from_uom_list_cells(_("UOM:"), 'dim_measure',null, false, false, $_POST['rate_measure']);
end_row();

start_row();
amount_cells("Quantity","quantity", null, null, null, 3);
units_list_cells(_("UOM:"), 'q_value',null);
end_row();

start_row();
amount_cells("Hours Worked","hours", null, null, null, 2);
end_row();


textarea_row("Notes:", 'notes',$_POST['notes'], 30, 4);
end_outer_table(1);

submit_add_or_update_center($selected_id == - 1, '', 'both');
div_end();

end_form();
if (! @$_GET['popup'])
    end_page(@$_GET['popup'], false, false);
?>
        