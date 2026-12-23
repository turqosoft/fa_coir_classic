<?php
/**********************************************************************
    Copyright (C) FrontAccounting, LLC.
	Released under the terms of the GNU General Public License, GPL,
	as published by the Free Software Foundation, either version 3
	of the License, or (at your option) any later version.
    This program is distributed in the hope that it will be useful,
    but WITHOUT ANY WARRANTY; without even the implied warranty of
    MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
    See the License here <http://www.gnu.org/licenses/gpl-3.0.html>.
***********************************************************************/
//06042017::Ticket#239: Item drop down changes - Show size
//21042017::Ticket#254 - Project checklist
//26052017::Ticket#281-Associate Service order to Workflow approval
//26052017::Ticket#280: Export to Excel - Supplier transaction inquiry results
//10062017::Ticket#296: Dimension dropdown - Order by id on all screens - Modified dimensions_list(..)
//18062017::Ticket#303-Work order in inbox for approval
//14082017::Ticket#354 - Auto calculation of raw materials to meet a sales order - New: datasheet_types_list,datasheet_types_list_cells,datasheet_types_list_row
//03102017::Ticket#433: Show service tax details in Service Order - NEW service_item_list(..)
//06102017::Ticket#439: Modify Item Data Sheet configuration to use % by weight or size - New drop downs
//03112017::Ticket#462: Enhance product configuration to use any unit for length/width and auto calculate size from it - New drop down list units having conversion mapping to m_unit
//19022019::Ticket#948: Payroll Implementation
//12082019::Feature#99:V3 Enhancement - Material Tracking
//02092019::Feature#100::Inventory Transfer
//16092019::Feature#101::v3 Enhancement - Packing & Stuffing
//12102019::Feature#57::v3 Enhancement - Generate outpass on returning items received against purchase order. - Rejection
//12052020::Feature #259 - [13]Item select drop down: Sort by name, Show item code in select box[2]
//31052020::Feature #266 - Show printer button for out pass only after approval for Service order delivery

include_once($path_to_root . "/includes/banking.inc");
include_once($path_to_root . "/includes/types.inc");
include_once($path_to_root . "/includes/current_user.inc");

$_search_button = "<input %s type='submit' class='combo_submit' style='border:0;background:url($path_to_root/themes/"
	."%s/images/locate.png) no-repeat;%s' aspect='fallback' name='%s' value=' ' title='"._("Set filter")."'> ";

$_select_button = "<input %s type='submit' class='combo_select' style='border:0;background:url($path_to_root/themes/"
	."%s/images/button_ok.png) no-repeat;%s' aspect='fallback' name='%s' value=' ' title='"._("Select")."'> ";

$all_items = ALL_TEXT;

//----------------------------------------------------------------------------
//	Universal sql combo generator
//	$sql must return selector values and selector texts in columns 0 & 1
//	Options are merged with defaults.

function combo_input($name, $selected_id, $sql, $valfield, $namefield,
	$options=null)
{
global $Ajax;

$opts = array(		// default options
	'where'=> array(),		// additional constraints
	'order' => $namefield,	// list sort order
		// special option parameters
	'spec_option'=>false, 	// option text or false
	'spec_id' => 0,		// option id
		// submit on select parameters
	'default' => '', // default value when $_POST is not set
	'multi' => false,	// multiple select
	'select_submit' => false, //submit on select: true/false
	'async' => true,	// select update via ajax (true) vs _page_body reload
		// search box parameters
	'sel_hint' => null,
	'search_box' => false, 	// name or true/false
	'type' => 0,	// type of extended selector:
		// 0 - with (optional) visible search box, search by fragment inside id
		// 1 - with hidden search box, search by option text
		// 2 - with (optional) visible search box, search by fragment at the start of id
		// 3 - TODO reverse: box with hidden selector available via enter; this
		// would be convenient for optional ad hoc adding of new item
	'search_submit' => true, //search submit button: true/false
	'size' => 8,	// size and max of box tag
	'max' => 50,
	'height' => false,	// number of lines in select box
	'cells' => false,	// combo displayed as 2 <td></td> cells
	'search' => array(), // sql field names to search
	'format' => null, 	 // format functions for regular options
	'disabled' => false,
	'box_hint' => null, // box/selectors hints; null = std see below
	'category' => false, // category column name or false
	'show_inactive' => false, // show inactive records.
	'editable' => false // false, or length of editable entry field
);
// ------ merge options with defaults ----------
	if($options != null)
		$opts = array_merge($opts, $options);
	if (!is_array($opts['where']))  $opts['where'] = array($opts['where']);

	$search_box = $opts['search_box']===true ? '_'.$name.'_edit' : $opts['search_box'];
	// select content filtered by search field:
	$search_submit = $opts['search_submit']===true ? '_'.$name.'_button' : $opts['search_submit'];
	// select set by select content field
	$search_button = $opts['editable'] ? '_'.$name.'_button' : ($search_box ? $search_submit : false);

	$select_submit =  $opts['select_submit'];
	$spec_id = $opts['spec_id'];
	$spec_option = $opts['spec_option'];
	if ($opts['type'] == 0) {
		$by_id = true;
		$class = 'combo';
	} elseif($opts['type'] == 1) {
		$by_id = false;
		$class = 'combo2';
	} else {
		$by_id = true;
		$class = 'combo3';
	}

	$disabled = $opts['disabled'] ? "disabled" : '';
	$multi = $opts['multi'];

	if(!count($opts['search'])) {
		$opts['search'] = array($by_id ? $valfield : $namefield);
	}
	if ($opts['sel_hint'] === null)
		$opts['sel_hint'] = $by_id || $search_box==false ?
			'' : _('Press Space tab for search pattern entry');

	if ($opts['box_hint'] === null)
		$opts['box_hint'] = $search_box && $search_submit != false ?
			($by_id ? _('Enter code fragment to search or * for all')
			: _('Enter description fragment to search or * for all')) :'';

	if ($selected_id == null) {
		$selected_id = get_post($name, (string)$opts['default']);
	}
	if(!is_array($selected_id))
		$selected_id = array((string)$selected_id); // code is generalized for multiple selection support

	$txt = get_post($search_box);
	$rel = '';
	$limit = '';
	if (isset($_POST['_'.$name.'_update'])) { // select list or search box change
		if ($by_id) $txt = $_POST[$name];

		if (!$opts['async'])
			$Ajax->activate('_page_body');
		else
			$Ajax->activate($name);
	}
	if (isset($_POST[$search_button])) {
		if (!$opts['async'])
			$Ajax->activate('_page_body');
		else
			$Ajax->activate($name);
	}
	if ($search_box) {
		// search related sql modifications

		$rel = "rel='$search_box'"; // set relation to list
		if ($opts['search_submit']) {
			if (isset($_POST[$search_button])) {
				$selected_id = array(); // ignore selected_id while search
				if (!$opts['async'])
					$Ajax->activate('_page_body');
				else
					$Ajax->activate($name);
			}
			if ($txt == '') {
				if ($spec_option === false && $selected_id == array())
					$limit = ' LIMIT 1';
				else
					$opts['where'][] = $valfield . "=". db_escape(get_post($name, $spec_id));
			}
			else
				if ($txt != '*') {

					foreach($opts['search'] as $i=> $s)
						$opts['search'][$i] = $s . " LIKE "
							.db_escape(($class=='combo3' ? '' : '%').$txt.'%');
					$opts['where'][] = '('. implode($opts['search'], ' OR ') . ')';
				}
		}
	}

	// sql completion
	if (count($opts['where'])) {
		$where = strpos($sql, 'WHERE')==false ? ' WHERE ':' AND ';
		$where .= '('. implode($opts['where'], ' AND ') . ')';
		$group_pos = strpos($sql, 'GROUP BY');
		if ($group_pos) {
			$group = substr($sql, $group_pos);
			$sql = substr($sql, 0, $group_pos) . $where.' '.$group;
		} else {
			$sql .= $where;
		}
	}
	if ($opts['order'] != false) {
		if (!is_array($opts['order']))
			$opts['order'] = array($opts['order']);
		$sql .= ' ORDER BY '.implode(',',$opts['order']);
	}

	$sql .= $limit;
	// ------ make selector ----------
	$selector = $first_opt = '';
	$first_id = false;
	$found = false;
	$lastcat = null;
	$edit = false;
//if($name=='stock_id')	display_notification('<pre>'.print_r($_POST, true).'</pre>');
//if($name=='curr_default') display_notification($opts['search_submit']);
	if($result = db_query($sql)) {
		while ($contact_row = db_fetch($result)) {
			$value = $contact_row[0];
			$descr = $opts['format']==null ?  $contact_row[1] :
				call_user_func($opts['format'], $contact_row);
			$sel = '';
 		 	if (get_post($search_button) && ($txt == $value)) {
 		 		$selected_id[] = $value;
 		 	}

 		 	if (in_array((string)$value, $selected_id, true)) {
				$sel = 'selected';
				$found = $value;
				$edit = $opts['editable'] && $contact_row['editable']
					&& (@$_POST[$search_box] == $value)
					? $contact_row[1] : false; // get non-formatted description
				if ($edit)
					break;	// selected field is editable - abandon list construction
			}
			// show selected option even if inactive
			if (!$opts['show_inactive'] && @$contact_row['inactive'] && $sel==='') {
				continue;
			} else
				$optclass = @$contact_row['inactive'] ? "class='inactive'" : '';

			if ($first_id === false) {
				$first_id = $value;
				$first_opt = $descr;
			}
			$cat = $contact_row[$opts['category']];
			if ($opts['category'] !== false && $cat != $lastcat){
				$selector .= "<optgroup label='".$cat."'>\n";
				$lastcat = $cat;
			}
			$selector .= "<option $sel $optclass value='$value'>$descr</option>\n";
		}
		db_free_result($result);
	}

	// Prepend special option.
	if ($spec_option !== false) { // if special option used - add it
		$first_id = $spec_id;
		$first_opt = $spec_option;
//	}
//	if($first_id !== false) {
		$sel = $found===false ? 'selected' : '';
		$optclass = @$contact_row['inactive'] ? "class='inactive'" : '';
		$selector = "<option $sel value='$first_id'>$first_opt</option>\n"
			. $selector;
	}

	if ($found===false) {
		$selected_id = array($first_id);
	}

	$_POST[$name] = $multi ? $selected_id : $selected_id[0];

	$selector = "<select autocomplete='off' ".($multi ? "multiple" : '')
		. ($opts['height']!==false ? ' size="'.$opts['height'].'"' : '')
		. "$disabled name='$name".($multi ? '[]':'')."' class='$class' title='"
		. $opts['sel_hint']."' $rel>".$selector."</select>\n";

	if ($by_id && ($search_box != false || $opts['editable']) ) {
		// on first display show selector list
		if (isset($_POST[$search_box]) && $opts['editable'] && $edit) {
			$selector = "<input type='hidden' name='$name' value='".$_POST[$name]."'>"
			."<input type='text' $disabled name='{$name}_text' id='{$name}_text' size='".
				$opts['editable']."' maxlength='".$opts['max']."' $rel value='$edit'>\n";
				set_focus($name.'_text'); // prevent lost focus
		} else if (get_post($search_submit ? $search_submit : "_{$name}_button"))
			set_focus($name); // prevent lost focus
		if (!$opts['editable'])
	 		$txt = $found;
		$Ajax->addUpdate($name, $search_box, $txt ? $txt : '');
	}

	$Ajax->addUpdate($name, "_{$name}_sel", $selector);

	// span for select list/input field update
	$selector = "<span id='_{$name}_sel'>".$selector."</span>\n";

	 // if selectable or editable list is used - add select button
	if ($select_submit != false || $search_button) {
		global $_select_button;
	// button class selects form reload/ajax selector update
		$selector .= sprintf($_select_button, $disabled, user_theme(),
			(fallback_mode() ? '' : 'display:none;'),
			 '_'.$name.'_update')."\n";
	}
// ------ make combo ----------
	$edit_entry = '';
	if ($search_box != false) {
		$edit_entry = "<input $disabled type='text' name='$search_box' id='$search_box' size='".
			$opts['size']."' maxlength='".$opts['max'].
			"' value='$txt' class='$class' rel='$name' autocomplete='off' title='"
			.$opts['box_hint']."'"
			.(!fallback_mode() && !$by_id ? " style=display:none;":'')
			.">\n";
		if ($search_submit != false || $opts['editable']) {
			global $_search_button;
			$edit_entry .= sprintf($_search_button, $disabled, user_theme(),
				(fallback_mode() ? '' : 'display:none;'),
				$search_submit ? $search_submit : "_{$name}_button")."\n";
		}
	}
	default_focus(($search_box && $by_id) ? $search_box : $name);

	if ($search_box && $opts['cells'])
		$str = ($edit_entry!='' ? "<td>$edit_entry</td>" : '')."<td>$selector</td>";
	else
		$str = $edit_entry.$selector;
	return $str;
}

/*
	Helper function.
	Returns true if selector $name is subject to update.
*/
function list_updated($name)
{
	return isset($_POST['_'.$name.'_update']) || isset($_POST['_'.$name.'_button']);
}
//----------------------------------------------------------------------------------------------
//	Universal array combo generator
//	$items is array of options 'value' => 'description'
//	Options is reduced set of combo_selector options and is merged with defaults.

function array_selector($name, $selected_id, $items, $options=null)
{
	global $Ajax;

$opts = array(		// default options
	'spec_option'=>false, 	// option text or false
	'spec_id' => 0,		// option id
	'select_submit' => false, //submit on select: true/false
	'async' => true,	// select update via ajax (true) vs _page_body reload
	'default' => '', // default value when $_POST is not set
	'multi'=>false,	// multiple select
		// search box parameters
	'height' => false,	// number of lines in select box
	'sel_hint' => null,
	'disabled' => false
);
// ------ merge options with defaults ----------
	if($options != null)
		$opts = array_merge($opts, $options);
	$select_submit =  $opts['select_submit'];
	$spec_id = $opts['spec_id'];
	$spec_option = $opts['spec_option'];
	$disabled = $opts['disabled'] ? "disabled" : '';
	$multi = $opts['multi'];

	if ($selected_id == null) {
		$selected_id = get_post($name, $opts['default']);
	}
	if(!is_array($selected_id))
		$selected_id = array((string)$selected_id); // code is generalized for multiple selection support

	if (isset($_POST[ '_'.$name.'_update'])) {
		if (!$opts['async'])
			$Ajax->activate('_page_body');
		else
			$Ajax->activate($name);
	}

	// ------ make selector ----------
	$selector = $first_opt = '';
	$first_id = false;
	$found = false;
//if($name=='SelectStockFromList') display_error($sql);
		foreach($items as $value=>$descr) {
			$sel = '';
			if (in_array((string)$value, $selected_id, true)) {
				$sel = 'selected';
				$found = $value;
			}
			if ($first_id === false) {
				$first_id = $value;
				$first_opt = $descr;
			}
			$selector .= "<option $sel value='$value'>$descr</option>\n";
		}

	if ($first_id!==false) {
		$sel = ($found===$first_id) || ($found===false && ($spec_option===false)) ? "selected='selected'" : '';
		$selector = sprintf($first_opt, $sel).$selector;
	}
	// Prepend special option.
	if ($spec_option !== false) { // if special option used - add it
		$first_id = $spec_id;
		$first_opt = $spec_option;
		$sel = $found===false ? 'selected' : '';
		$selector = "<option $sel value='$spec_id'>$spec_option</option>\n"
			. $selector;
	}

	if ($found===false) {
		$selected_id = array($first_id);
	}
	$_POST[$name] = $multi ? $selected_id : $selected_id[0];

	$selector = "<select autocomplete='off' ".($multi  ? "multiple" : '')
		. ($opts['height']!==false ? ' size="'.$opts['height'].'"' : '')
		. "$disabled name='$name".($multi ? '[]' : '')."' class='combo' title='"
		. $opts['sel_hint']."'>".$selector."</select>\n";

	$Ajax->addUpdate($name, "_{$name}_sel", $selector);

	$selector = "<span id='_{$name}_sel'>".$selector."</span>\n";

	if ($select_submit != false) { // if submit on change is used - add select button
		global $_select_button;
		$selector .= sprintf($_select_button, $disabled, user_theme(),
			(fallback_mode() ? '' : 'display:none;'),
			 '_'.$name.'_update')."\n";
	}
	default_focus($name);

	return $selector;
}
//----------------------------------------------------------------------------------------------

function _format_add_curr($row)
{
	static $company_currency;

	if ($company_currency == null)
	{
		$company_currency = get_company_currency();
	}
	return $row[1] . ($row[2] == $company_currency ?
		'' : ("&nbsp;-&nbsp;" . $row[2]));
}

function add_edit_combo($type)
{
	global $path_to_root, $popup_editors, $use_icon_for_editkey;

	if (!isset($use_icon_for_editkey) || $use_icon_for_editkey==0)
		return "";
	// Derive theme path
	$theme_path = $path_to_root . '/themes/' . user_theme();

	$key = $popup_editors[$type][1];
	$onclick = "onclick=\"javascript:callEditor($key); return false;\"";
	$img = "<img width='12' height='12' border='0' alt='Add/Edit' title='Add/Edit' src='$theme_path/images/".ICON_EDIT."'>";
	return "<a target = '_blank' href='#' $onclick tabindex='-1'>$img</a>";
}

function supplier_list($name, $selected_id=null, $spec_option=false, $submit_on_change=false,
	$all=false, $editkey = false)
{
	global $all_items;

	//$sql = "SELECT supplier_id, supp_ref, curr_code, inactive FROM ".TB_PREF."suppliers ";
	//Comment::Rosh::Modified::02022014::Changed supp_ref to supp_name
	$sql = "SELECT supplier_id, supp_name, curr_code, inactive FROM ".TB_PREF."suppliers ";

	$mode = get_company_pref('no_supplier_list');

	if ($editkey)
		set_editor('supplier', $name, $editkey);

	$ret = combo_input($name, $selected_id, $sql, 'supplier_id', 'supp_name',
	array(
		'format' => '_format_add_curr',
	    'order' => array('supp_ref'),
		'search_box' => $mode!=0,
		'type' => 1,
		'spec_option' => $spec_option === true ? _("All Suppliers") : $spec_option,
		'spec_id' => $all_items,
		'select_submit'=> $submit_on_change,
		'async' => false,
		'sel_hint' => $mode ? _('Press Space tab to filter by name fragment') :
		_('Select supplier'),
		'show_inactive'=>$all
		));
	if ($editkey)
		$ret .= add_edit_combo('supplier');
	return $ret;
}

function supplier_list_cells($label, $name, $selected_id=null, $all_option=false,
	$submit_on_change=false, $all=false, $editkey = false)
{
	if ($label != null)
		echo "<td>$label</td><td>\n";
		echo supplier_list($name, $selected_id, $all_option, $submit_on_change,
		$all, $editkey);
		echo "</td>\n";
}

function supplier_list_row($label, $name, $selected_id=null, $all_option = false,
	$submit_on_change=false, $all=false, $editkey = false)
{
	echo "<tr><td class='label'>$label</td><td>";
	echo supplier_list($name, $selected_id, $all_option, $submit_on_change,
		$all, $editkey);
	echo "</td></tr>\n";
}
//----------------------------------------------------------------------------------------------
//YIS::Added::06062016::List all members from the supplier list
function member_list($name, $selected_id=null, $spec_option=false, $submit_on_change=false,
		$all=false, $editkey = false)
{
	global $all_items;

	//$sql = "SELECT supplier_id, supp_ref, curr_code, inactive FROM ".TB_PREF."suppliers ";
	//Comment::Rosh::Modified::02022014::Changed supp_ref to supp_name
	$sql = "SELECT supplier_id, supp_name, curr_code, inactive FROM ".TB_PREF."suppliers WHERE supp_member_number != ''";

	$mode = get_company_pref('no_supplier_list');

	if ($editkey)
		set_editor('supplier', $name, $editkey);

		$ret = combo_input($name, $selected_id, $sql, 'supplier_id', 'supp_name',
				array(
						'format' => '_format_add_curr',
						'order' => array('supp_ref'),
						'search_box' => $mode!=0,
						'type' => 1,
						'spec_option' => $spec_option === true ? _("All Suppliers") : $spec_option,
						'spec_id' => $all_items,
						'select_submit'=> $submit_on_change,
						'async' => false,
						'sel_hint' => $mode ? _('Press Space tab to filter by name fragment') :
						_('Select supplier'),
						'show_inactive'=>$all
				));
		if ($editkey)
			$ret .= add_edit_combo('supplier');
			return $ret;
}

//YIS::Added::06062016::List all members from the supplier list
function member_list_cells($label, $name, $selected_id=null, $all_option=false,
		$submit_on_change=false, $all=false, $editkey = false)
{
	if ($label != null)
		echo "<td>$label</td><td>\n";
		echo member_list($name, $selected_id, $all_option, $submit_on_change,
				$all, $editkey);
		echo "</td>\n";
}

//YIS::Added::06062016::List all members from the supplier list
function member_list_row($label, $name, $selected_id=null, $all_option = false,
		$submit_on_change=false, $all=false, $editkey = false)
{
	echo "<tr><td class='label'>$label</td><td>";
	echo member_list($name, $selected_id, $all_option, $submit_on_change,
			$all, $editkey);
	echo "</td></tr>\n";
}
//----------------------------------------------------------------------------------------------

function customer_list($name, $selected_id=null, $spec_option=false, $submit_on_change=false,
	$show_inactive=false, $editkey = false)
{
	global $all_items;

	$sql = "SELECT debtor_no, debtor_ref, curr_code, inactive FROM ".TB_PREF."debtors_master ";

	$mode = get_company_pref('no_customer_list');

	if ($editkey)
		set_editor('customer', $name, $editkey);

	$ret = combo_input($name, $selected_id, $sql, 'debtor_no', 'debtor_ref',
	array(
	    'format' => '_format_add_curr',
	    'order' => array('debtor_ref'),
		'search_box' => $mode!=0,
		'type' => 1,
		'size' => 20,
		'spec_option' => $spec_option === true ? _("All Customers") : $spec_option,
		'spec_id' => $all_items,
		'select_submit'=> $submit_on_change,
		'async' => false,
		'sel_hint' => $mode ? _('Press Space tab to filter by name fragment; F2 - entry new customer') :
		_('Select customer'),
		'show_inactive' => $show_inactive
	) );
	if ($editkey)
		$ret .= add_edit_combo('customer');
	return $ret;
}

function customer_list_cells($label, $name, $selected_id=null, $all_option=false,
	$submit_on_change=false, $show_inactive=false, $editkey = false)
{
	if ($label != null)
		echo "<td>$label</td>\n";
	echo "<td nowrap>";
	echo customer_list($name, $selected_id, $all_option, $submit_on_change,
		$show_inactive, $editkey);
	echo "</td>\n";
}

function customer_list_row($label, $name, $selected_id=null, $all_option = false,
	$submit_on_change=false, $show_inactive=false, $editkey = false)
{
	global $path_to_root;

	echo "<tr><td class='label'>$label</td><td nowrap>";
	echo customer_list($name, $selected_id, $all_option, $submit_on_change,
		$show_inactive, $editkey);
	echo "</td>\n</tr>\n";
}

//------------------------------------------------------------------------------------------------

function customer_branches_list($customer_id, $name, $selected_id=null,
	$spec_option = true, $enabled=true, $submit_on_change=false, $editkey = false)
{
	global $all_items;

	//$sql = "SELECT branch_code, branch_ref FROM ".TB_PREF."cust_branch
	$sql = "SELECT branch_code, br_name FROM ".TB_PREF."cust_branch" . //Comment::Rosh::Modified::25012014::Changed branch_ref to br_name
			"
		WHERE debtor_no=" . db_escape($customer_id)." ";

	if ($editkey)
		set_editor('branch', $name, $editkey);

	$where = $enabled ? array("disable_trans = 0") : array();
	$ret = combo_input($name, $selected_id, $sql, 'branch_code', 'branch_ref',
	array(
		'where' => $where,
		'order' => array('branch_ref'),
		'spec_option' => $spec_option === true ? _('All branches') : $spec_option,
		'spec_id' => $all_items,
		'select_submit'=> $submit_on_change,
		'sel_hint' => _('Select customer branch')
	) );
	if ($editkey)
	{
		$ret .= add_edit_combo('branch');
	}
	return $ret;
}
//------------------------------------------------------------------------------------------------

function customer_branches_list_cells($label,$customer_id, $name, $selected_id=null,
	$all_option = true, $enabled=true, $submit_on_change=false, $editkey = false)
{
	if ($label != null)
		echo "<td>$label</td>\n";
	echo "<td>";
	echo customer_branches_list($customer_id, $name, $selected_id, $all_option, $enabled,
		$submit_on_change, $editkey);
	echo "</td>\n";
}

function customer_branches_list_row($label, $customer_id, $name, $selected_id=null,
	$all_option = true, $enabled=true, $submit_on_change=false, $editkey = false)
{
	echo "<tr><td class='label'>$label</td>";
	customer_branches_list_cells(null, $customer_id, $name, $selected_id,
		$all_option, $enabled, $submit_on_change, $editkey);
	echo "</tr>";
}

//------------------------------------------------------------------------------------------------

function locations_list($name, $selected_id=null, $all_option=false, $submit_on_change=false)
{
	global $all_items;

	$sql = "SELECT loc_code, location_name, inactive FROM ".TB_PREF."locations";

return combo_input($name, $selected_id, $sql, 'loc_code', 'location_name',
	array(
		'spec_option' => $all_option === true ? _("All Locations") : $all_option,
		'spec_id' => $all_items,
		'select_submit'=> $submit_on_change
	) );
}

function locations_list_cells($label, $name, $selected_id=null, $all_option=false, $submit_on_change=false)
{
	if ($label != null)
		echo "<td>$label</td>\n";
	echo "<td>";
	echo locations_list($name, $selected_id, $all_option, $submit_on_change);
	echo "</td>\n";
}

function locations_list_row($label, $name, $selected_id=null, $all_option=false, $submit_on_change=false)
{
	echo "<tr><td class='label'>$label</td>";
	locations_list_cells(null, $name, $selected_id, $all_option, $submit_on_change);
	echo "</tr>\n";
}

//------------------------------------------------------------------------------------------------
//12082019::Feature#2::Material Tracking
function supp_locations_list($supplier_id,$name, $selected_id=null, $all_option=false, $submit_on_change=false)
{
    global $all_items;
    $sql = "SELECT s.supp_loc,l.location_name FROM ".TB_PREF."suppliers as s ,".TB_PREF."locations as l
    where supplier_id = " . db_escape($supplier_id)." AND s.supp_loc =l.loc_code";
    
    return combo_input($name, $selected_id, $sql, 'supp_loc', 'location_name',
        array(
            'spec_option' => $all_option === true ? _("All Locations") : $all_option,
            'spec_id' => $all_items,
            'select_submit'=> $submit_on_change
        ) );
}
function supp_locations_list_cells($label,$supplier_id, $name, $selected_id=null, $all_option=false, $submit_on_change=false)
{
    if ($label != null)
        echo "<td>$label</td>\n";
        echo "<td>";
        echo supp_locations_list($supplier_id,$name, $selected_id, $all_option, $submit_on_change);
        echo "</td>\n";
}
function supp_locations_list_row($label,$supplier_id, $name, $selected_id=null, $all_option=false, $submit_on_change=false)
{
    echo "<tr><td class='label'>$label</td>";
    supp_locations_list_cells(null,$supplier_id, $name, $selected_id, $all_option, $submit_on_change);
    echo "</tr>\n";
}
//---------------------------------------------------------------------------------------------------------------
//12082019::Feature#2::Material Tracking

function thirdparty_locations_list($name, $selected_id=null, $all_option=false, $submit_on_change=false)
{
    global $all_items;
    
    $sql = "SELECT loc_code, location_name, inactive FROM ".TB_PREF."locations where third_party_loc = 1";
    
    return combo_input($name, $selected_id, $sql, 'loc_code', 'location_name',
        array(
            'spec_option' => $all_option === true ? _("All Locations") : $all_option,
            'spec_id' => $all_items,
            'select_submit'=> $submit_on_change
        ) );
}

function thirdparty_locations_list_cells($label, $name, $selected_id=null, $all_option=false, $submit_on_change=false)
{
    if ($label != null)
        echo "<td>$label</td>\n";
        echo "<td>";
        echo thirdparty_locations_list($name, $selected_id, $all_option, $submit_on_change);
        echo "</td>\n";
}

function thirdparty_locations_list_row($label, $name, $selected_id=null, $all_option=false, $submit_on_change=false)
{
    echo "<tr><td class='label'>$label</td>";
    thirdparty_locations_list_cells(null, $name, $selected_id, $all_option, $submit_on_change);
    echo "</tr>\n";
}

//------------------------------------------------------------------------------------------------
//21042017::Ticket#254 - Project checklist
function checklist_list($name, $selected_id=null, $all_option=false, $submit_on_change=false)
{
    global $all_items;

    $sql = "SELECT id, checklist_item, inactive FROM ".TB_PREF."checklist_master";

    return combo_input($name, $selected_id, $sql, 'id', 'checklist_item',
            array(
                    'spec_option' => $all_option === true ? _("All Checklists") : $all_option,
                    'spec_id' => $all_items,
                    'select_submit'=> $submit_on_change
            ) );
}

function checklist_list_cells($label, $name, $selected_id=null, $all_option=false, $submit_on_change=false)
{
    if ($label != null)
        echo "<td>$label</td>\n";
        echo "<td>";
        echo checklist_list($name, $selected_id, $all_option, $submit_on_change);
        echo "</td>\n";
}

function checklist_list_row($label, $name, $selected_id=null, $all_option=false, $submit_on_change=false)
{
    echo "<tr><td class='label'>$label</td>";
    checklist_list_cells(null, $name, $selected_id, $all_option, $submit_on_change);
    echo "</tr>\n";
}

//-----------------------------------------------------------------------------------------------
//21042017::Ticket#254 - Project checklist
function checklist_status_list($name, $selected_id=null, $all_option=false, $submit_on_change=false)
{
    global $all_items;

    $sql = "SELECT id, status_item, inactive FROM ".TB_PREF."checklist_status";

    return combo_input($name, $selected_id, $sql, 'id', 'status_item',
            array(
                    'spec_option' => $all_option === true ? _("All Status") : $all_option,
                    'spec_id' => $all_items,
                    'select_submit'=> $submit_on_change
            ) );
}

function checklist_status_list_cells($label, $name, $selected_id=null, $all_option=false, $submit_on_change=false)
{
    if ($label != null)
        echo "<td>$label</td>\n";
        echo "<td>";
        echo checklist_status_list($name, $selected_id, $all_option, $submit_on_change);
        echo "</td>\n";
}

function checklist_status_list_row($label, $name, $selected_id=null, $all_option=false, $submit_on_change=false)
{
    echo "<tr><td class='label'>$label</td>";
    checklist_status_list_cells(null, $name, $selected_id, $all_option, $submit_on_change);
    echo "</tr>\n";
}

//-----------------------------------------------------------------------------------------------
//21042017::Ticket#254 - Project checklist
function security_users_list($name, $selected_id=null, $all_option=false, $submit_on_change=false)
{
    global $all_items;

    $sql = "SELECT id, real_name, inactive FROM ".TB_PREF."users";

    return combo_input($name, $selected_id, $sql, 'id', 'real_name',
            array(
                    'spec_option' => $all_option === true ? _("All Users") : $all_option,
                    'spec_id' => $all_items,
                    'select_submit'=> $submit_on_change
            ) );
}

function security_users_list_cells($label, $name, $selected_id=null, $all_option=false, $submit_on_change=false)
{
    if ($label != null)
        echo "<td>$label</td>\n";
        echo "<td>";
        echo security_users_list($name, $selected_id, $all_option, $submit_on_change);
        echo "</td>\n";
}

function security_users_list_row($label, $name, $selected_id=null, $all_option=false, $submit_on_change=false)
{
    echo "<tr><td class='label'>$label</td>";
    security_users_list_cells(null, $name, $selected_id, $all_option, $submit_on_change);
    echo "</tr>\n";
}

//-----------------------------------------------------------------------------------------------

function currencies_list($name, $selected_id=null, $submit_on_change=false)
{
	$sql = "SELECT curr_abrev, currency, inactive FROM ".TB_PREF."currencies";

// default to the company currency
return combo_input($name, $selected_id, $sql, 'curr_abrev', 'currency',
	array(
		'select_submit'=> $submit_on_change,
		'default' => get_company_currency(),
		'async' => false
	) );
}

function currencies_list_cells($label, $name, $selected_id=null, $submit_on_change=false)
{
	if ($label != null)
		echo "<td>$label</td>\n";
	echo "<td>";
	echo currencies_list($name, $selected_id, $submit_on_change);
	echo "</td>\n";
}

function currencies_list_row($label, $name, $selected_id=null, $submit_on_change=false)
{
	echo "<tr><td class='label'>$label</td>";
	currencies_list_cells(null, $name, $selected_id, $submit_on_change);
	echo "</tr>\n";
}

//---------------------------------------------------------------------------------------------------

function fiscalyears_list($name, $selected_id=null, $submit_on_change=false)
{

	$sql = "SELECT * FROM ".TB_PREF."fiscal_year";

// default to the company current fiscal year

return combo_input($name, $selected_id, $sql, 'id', '',
	array(
		'order' => 'begin',
		'default' => get_company_pref('f_year'),
		'format' => '_format_fiscalyears',
		'select_submit'=> $submit_on_change,
		'async' => false
	) );
}

function _format_fiscalyears($row)
{
	return sql2date($row[1]) . "&nbsp;-&nbsp;" . sql2date($row[2])
	. "&nbsp;&nbsp;" . ($row[3] ? _('Closed') : _('Active')) . "</option>\n";
}

function fiscalyears_list_cells($label, $name, $selected_id=null)
{
	if ($label != null)
		echo "<td>$label</td>\n";
	echo "<td>";
	echo fiscalyears_list($name, $selected_id);
	echo "</td>\n";
}

function fiscalyears_list_row($label, $name, $selected_id=null)
{
	echo "<tr><td class='label'>$label</td>";
	fiscalyears_list_cells(null, $name, $selected_id);
	echo "</tr>\n";
}
//------------------------------------------------------------------------------------
//10062017::Ticket#296: Dimension dropdown - Order by id on all screens
function dimensions_list($name, $selected_id=null, $no_option=false, $showname=' ',
	$submit_on_change=false, $showclosed=false, $showtype=1)
{
$sql = "SELECT id, CONCAT(id,'  ',name) as ref FROM ".TB_PREF."dimensions";

$options = array(
	'order' => 'id',
	'spec_option'=>$no_option ? $showname : false,
	'spec_id' => 0,
	'select_submit'=> $submit_on_change,
	'async' => false,
	);

	if (!$showclosed)
		$options['where'][] = "closed=0";
	if($showtype)
		$options['where'][] = "type_=".db_escape($showtype);

	return combo_input($name, $selected_id, $sql, 'id', 'ref', $options);
}

function dimensions_list_cells($label, $name, $selected_id=null, $no_option=false, $showname=null,
	$showclosed=false, $showtype=0, $submit_on_change=false)
{
	if ($label != null)
		echo "<td>$label</td>\n";
	echo "<td>";
	echo dimensions_list($name, $selected_id, $no_option, $showname, $submit_on_change, $showclosed, $showtype);
	echo "</td>\n";
}

function dimensions_list_row($label, $name, $selected_id=null, $no_option=false, $showname=null,
	$showclosed=false, $showtype=0, $submit_on_change=false)
{
	echo "<tr><td class='label'>$label</td>";
	dimensions_list_cells(null, $name, $selected_id, $no_option, $showname,
		$showclosed, $showtype, $submit_on_change);
	echo "</tr>\n";
}

//---------------------------------------------------------------------------------------------------
//06042017::Ticket#239: Item drop down changes - Show size
//12052020::Feature #259 - [13]Item select drop down: Sort by name, Show item code in select box[2]
function stock_items_list($name, $selected_id=null, $all_option=false,
	$submit_on_change=false, $opts=array(), $editkey = false)
{
	global $all_items;

	$sql = "SELECT stock_id, s.description, c.description, s.item_size, s.inactive, s.editable
			FROM ".TB_PREF."stock_master s,".TB_PREF."stock_category c WHERE s.category_id=c.category_id";
	if ($editkey)
		set_editor('item', $name, $editkey);

	$ret = combo_input($name, $selected_id, $sql, 'stock_id', 's.description',
	array_merge(
	  array(
		'format' => '_format_stock_items',
		'spec_option' => $all_option===true ?  _("All Items") : $all_option,
		'spec_id' => $all_items,
		'search_box' => true,
		'search' => array("stock_id", "c.description","s.description"),
		'search_submit' => get_company_pref('no_item_list')!=0,
		'size'=>10,
		'select_submit'=> $submit_on_change,
		'category' => 2,
		'order' => array('c.description','s.description')
	  ), $opts) );
	if ($editkey)
		$ret .= add_edit_combo('item');
	return $ret;

}

function _format_stock_items($row)
{
	return (user_show_codes() ?  ($row[0] . "&nbsp;-&nbsp;") : "") . $row[1] . "-" . $row[3];
}

function stock_items_list_cells($label, $name, $selected_id=null, $all_option=false,
	$submit_on_change=false, $all=false, $editkey = false)
{
	if ($label != null)
		echo "<td>$label</td>\n";
	echo stock_items_list($name, $selected_id, $all_option, $submit_on_change,
		array('cells'=>true, 'show_inactive'=>$all), $editkey);
}
/*
function stock_items_list_row($label, $name, $selected_id=null, $all_option=false, $submit_on_change=false)
{
	echo "<tr>\n";
	stock_items_list_cells($label, $name, $selected_id, $all_option, $submit_on_change);
	echo "</tr>\n";
}
*/
//---------------------------------------------------------------------------------------------------
//
// Select item via foreign code.
//06042017::Ticket#239: Item drop down changes - Show size
function sales_items_list($name, $selected_id=null, $all_option=false,
	$submit_on_change=false, $type='', $opts=array())
{
	global $all_items;
	// all sales codes
	$sql = "SELECT i.item_code, i.description, c.description, s.item_size, count(*)>1 as kit,
			 i.inactive, if(count(*)>1, '0', s.editable) as editable
			FROM
			".TB_PREF."stock_master s,
			".TB_PREF."item_codes i
			LEFT JOIN
			".TB_PREF."stock_category c
			ON i.category_id=c.category_id
			WHERE i.stock_id=s.stock_id";


	if ($type == 'local')	{ // exclude foreign codes
		$sql .=	" AND !i.is_foreign";
	} elseif ($type == 'kits') { // sales kits
		$sql .=	" AND !i.is_foreign AND i.item_code!=i.stock_id";
	}
	$sql .= " AND !i.inactive AND !s.inactive AND !s.no_sale";
	$sql .= " GROUP BY i.item_code";

	return combo_input($name, $selected_id, $sql, 'i.item_code', 'c.description',
	array_merge(
	  array(
		'format' => '_format_stock_items',
		'spec_option' => $all_option===true ?  _("All Items") : $all_option,
		'spec_id' => $all_items,
		'search_box' => true,
		'search' => array("i.item_code", "c.description", "i.description"),
		'search_submit' => get_company_pref('no_item_list')!=0,
		'size'=>15,
		'select_submit'=> $submit_on_change,
		'category' => 2,
		'order' => array('c.description','i.item_code'),
		'editable' => 30,
		'max' => 255
	  ), $opts) );
}

function sales_items_list_cells($label, $name, $selected_id=null, $all_option=false, $submit_on_change=false)
{
	if ($label != null)
		echo "<td>$label</td>\n";
	echo sales_items_list($name, $selected_id, $all_option, $submit_on_change,
		'', array('cells'=>true));
}

function sales_kits_list($name, $selected_id=null, $all_option=false, $submit_on_change=false)
{
	return sales_items_list($name, $selected_id, $all_option, $submit_on_change,
		'kits', array('cells'=>false, 'editable' => false));
}

function sales_local_items_list_row($label, $name, $selected_id=null, $all_option=false, $submit_on_change=false)
{
	echo "<tr>";
	if ($label != null)
		echo "<td class='label'>$label</td>\n";
	echo "<td>";
	echo sales_items_list($name, $selected_id, $all_option, $submit_on_change,
		'local', array('cells'=>false, 'editable' => false));
	echo "</td></tr>";
}
//------------------------------------------------------------------------------------

function stock_manufactured_items_list($name, $selected_id=null,
	$all_option=false, $submit_on_change=false)
{
	return stock_items_list($name, $selected_id, $all_option, $submit_on_change,
		array('where'=>array("mb_flag= 'M'")));
}

function stock_manufactured_items_list_cells($label, $name, $selected_id=null,
				$all_option=false, $submit_on_change=false)
{
	if ($label != null)
		echo "<td>$label</td>\n";
	echo "<td>";
	echo stock_manufactured_items_list($name, $selected_id, $all_option, $submit_on_change);
	echo "</td>\n";
}

function stock_manufactured_items_list_row($label, $name, $selected_id=null,
		$all_option=false, $submit_on_change=false)
{
	echo "<tr><td class='label'>$label</td>";
	stock_manufactured_items_list_cells(null, $name, $selected_id, $all_option, $submit_on_change);
	echo "</tr>\n";
}
//------------------------------------------------------------------------------------

function stock_component_items_list($name, $parent_stock_id, $selected_id=null,
	$all_option=false, $submit_on_change=false, $editkey = false)
{
	return stock_items_list($name, $selected_id, $all_option, $submit_on_change,
		array('where'=>array("stock_id != ".db_escape($parent_stock_id))), $editkey);
}

function stock_component_items_list_cells($label, $name, $parent_stock_id,
	$selected_id=null, $all_option=false, $submit_on_change=false, $editkey = false)
{
	if ($label != null)
		echo "<td>$label</td>\n";
	echo stock_items_list($name, $selected_id, $all_option, $submit_on_change,
		array('where'=>array("stock_id != ".db_escape($parent_stock_id)), 'cells'=>true),
		$editkey);
}

//------------------------------------------------------------------------------------
//03102017::Ticket#433: Show service tax details in Service Order
function service_items_list($name, $selected_id=null)
{
    $sql ="SELECT stock_id, CONCAT('(', stock_id, ')',description) as description FROM ".TB_PREF."stock_master WHERE mb_flag='D'";
    return combo_input($name, $selected_id, $sql, 'stock_id', 'desc', array('order' => 'stock_id') );
}

function service_items_list_cells($label, $name, $selected_id=null)
{
    if ($label != null)
        echo "<td>$label</td>\n";
        echo "<td>";
        echo service_items_list($name, $selected_id);
        echo "</td>\n";
}

function service_items_list_row($label, $name, $selected_id=null)
{
    echo "<tr><td class='label'>$label</td>";
    service_items_list_cells(null, $name, $selected_id);
    echo "</tr>\n";
}

//------------------------------------------------------------------------------------

function stock_costable_items_list($name, $selected_id=null,
	$all_option=false, $submit_on_change=false)
{
	return stock_items_list($name, $selected_id, $all_option, $submit_on_change,
		array('where'=>array("mb_flag!='D'")));
}

function stock_costable_items_list_cells($label, $name, $selected_id=null,
	$all_option=false, $submit_on_change=false)
{
	if ($label != null)
		echo "<td>$label</td>\n";
	echo stock_items_list($name, $selected_id, $all_option, $submit_on_change,
		array('where'=>array("mb_flag!='D'"), 'cells'=>true));
}

//------------------------------------------------------------------------------------
//YIS::Modified::01032017::Removed the filter for Manufactured items not to appear in purchase list
function stock_purchasable_items_list($name, $selected_id=null,
	$all_option=false, $submit_on_change=false, $all=false, $editkey=false)
{
	return stock_items_list($name, $selected_id, $all_option, $submit_on_change,
// 		array('where'=>array("mb_flag!= 'M'"),
// 			'show_inactive'=>$all), $editkey);
		array('show_inactive'=>$all), $editkey);
		}
//
//	This helper is used in PO/GRN/PI entry and supports editable descriptions.
//
//YIS::Modified::01032017::Removed the filter for Manufactured items not to appear in purchase list
function stock_purchasable_items_list_cells($label, $name, $selected_id=null,
			$all_option=false, $submit_on_change=false, $editkey=false)
{
	if ($label != null)
		echo "<td>$label</td>\n";
	echo stock_items_list($name, $selected_id, $all_option, $submit_on_change,
// 		array('where'=>array("mb_flag!= 'M'"),
// 			 'editable' => 30,
// 			 'cells'=>true), $editkey);
		array('editable' => 50,
		        'cells'=>true), $editkey);
}
/*
function stock_purchasable_items_list_row($label, $name, $selected_id=null,
			$all_option=false, $submit_on_change=false, $editkey=false)
{
	echo "<tr><td class='label'>$label</td>";
	stock_purchasable_items_list_cells(null, $name, $selected_id=null,
		$all_option, $submit_on_change, $editkey);
	echo "</tr>\n";
}
*/
//------------------------------------------------------------------------------------
//------------------------------------------------------------------------------------
//New:30052018::Ticket#737: Packing management
function sales_order_item_list($name, $selected_id=null, $no_option=false, $showname=' ',
        $submit_on_change=false, $order_no=0)
{
    $sql = "SELECT stk_code, CONCAT(stk_code,'  ',description) as item FROM ".TB_PREF."sales_order_details";
    
    $options = array(
            'order' => 'stk_code',
            'spec_option'=>$no_option ? $showname : false,
            'spec_id' => 0,
            'select_submit'=> $submit_on_change,
            'async' => false,
            //'size' => 20,
    );
    
    if($order_no)
        $options['where'][] = "order_no=".db_escape($order_no);
        
        return combo_input($name, $selected_id, $sql, 'stk_code', 'item', $options);
}

function sales_order_item_list_cells($label, $name, $selected_id=null, $no_option=false, $showname=null,
        $order_no=0, $submit_on_change=false)
{
    if ($label != null)
        echo "<td>$label</td>\n";
        echo "<td>";
        echo sales_order_item_list($name, $selected_id, $no_option, $showname, $submit_on_change, $order_no);
        echo "</td>\n";
}

function sales_order_item_list_row($label, $name, $selected_id=null, $no_option=false, $showname=null,
        $order_no=0, $submit_on_change=false)
{
    echo "<tr><td class='label'>$label</td>";
    sales_order_item_list_cells(null, $name, $selected_id, $no_option, $showname,
            $order_no, $submit_on_change);
    echo "</tr>\n";
}


//New:09072018::Ticket#737: Packing management
//Packing material list associated with sales order items
function packing_materials_list($name, $selected_id=null, $no_option=false, $showname=' ',
        $submit_on_change=false, $order_no=0)
{
    //$sql = "SELECT stk_code, CONCAT(stock_id,'  ',description) as item FROM ".TB_PREF."stock_master";
    $sql = "SELECT DISTINCT(ids.component) as stock_id,
    ".TB_PREF."stock_master.description
    FROM ".TB_PREF."item_datasheet ids
        INNER JOIN ".TB_PREF."stock_master ON ids.component = ".TB_PREF."stock_master.stock_id AND ".TB_PREF."stock_master.item_class='P'
        INNER JOIN ".TB_PREF."stock_category ON ".TB_PREF."stock_master.category_id = ".TB_PREF."stock_category.category_id";
    
    
    $options = array(
            'order' => 'stock_id',
            'spec_option'=>$no_option ? $showname : false,
            'spec_id' => 0,
            'select_submit'=> $submit_on_change,
            'async' => false,
            //'size' => 20,
    );
    
    //$options['where'][] = "item_class='P";
    $options['where'][] = "ids.parent in (SELECT stk_code FROM 0_sales_order_details WHERE order_no=".db_escape($order_no).")";
    
    //         error_log("ui_lists.inc::packing_materials_list()::SQL = " . $sql);
    //         error_log("ui_lists.inc::packing_materials_list()::order_no = " . $order_no);
    
    return combo_input($name, $selected_id, $sql, 'stock_id', 'description', $options);
}

function packing_materials_list_cells($label, $name, $selected_id=null, $no_option=false, $showname=null,
        $order_no=0, $submit_on_change=false)
{
    if ($label != null)
        echo "<td>$label</td>\n";
        echo "<td>";
        echo packing_materials_list($name, $selected_id, $no_option, $showname, $submit_on_change, $order_no);
        echo "</td>\n";
}

function packing_materials_list_row($label, $name, $selected_id=null, $no_option=false, $showname=null,
        $order_no=0, $submit_on_change=false)
{
    echo "<tr><td class='label'>$label</td>";
    packing_materials_list_cells(null, $name, $selected_id, $no_option, $showname,
            $order_no, $submit_on_change);
    echo "</tr>\n";
}

//------------------------------------------------------------------------------------
//New:01062018::Ticket#737: Packing management
function pack_order_item_list($name, $selected_id=null, $no_option=false, $showname=' ',
        $submit_on_change=false, $order_no=0)
{
    $sql = "SELECT stock_id, CONCAT(stock_id,'  ',description) as item FROM ".TB_PREF."packing_order_details";
    
    $options = array(
            'order' => 'stock_id',
            'spec_option'=>$no_option ? $showname : false,
            'spec_id' => 0,
            'select_submit'=> $submit_on_change,
            'async' => false,
            //'size' => 20,
    );
    
    if($order_no)
        $options['where'][] = "pk_order_no=".db_escape($order_no);
        
        return combo_input($name, $selected_id, $sql, 'stock_id', 'item', $options);
}

function pack_order_item_list_cells($label, $name, $selected_id=null, $no_option=false, $showname=null,
        $order_no=0, $submit_on_change=false)
{
    if ($label != null)
        echo "<td>$label</td>\n";
        echo "<td>";
        echo pack_order_item_list($name, $selected_id, $no_option, $showname, $submit_on_change, $order_no);
        echo "</td>\n";
}

function pack_order_item_list_row($label, $name, $selected_id=null, $no_option=false, $showname=null,
        $order_no=0, $submit_on_change=false)
{
    echo "<tr><td class='label'>$label</td>";
    pack_order_item_list_cells(null, $name, $selected_id, $no_option, $showname,
            $order_no, $submit_on_change);
    echo "</tr>\n";
}
//---------------------------------------------------------------------------------------------------

function stock_item_types_list_row($label, $name, $selected_id=null, $enabled=true)
{
	global $stock_types;

	echo "<tr>";
	if ($label != null)
		echo "<td class='label'>$label</td>\n";
	echo "<td>";

	echo array_selector($name, $selected_id, $stock_types,
		array(
			'select_submit'=> true,
			'disabled' => !$enabled) );
	echo "</td></tr>\n";
}

//Added by Rosh - 20072013
function stock_packages_list_row($label, $name, $value=null, $enabled=true)
{
	$result = get_all_item_units();
	echo "<tr>";
	if ($label != null)
		echo "<td class='label'>$label</td>\n";
	echo "<td>";

	while($package = db_fetch($result))
		$packages[$package['abbr']] = $package['name'];

	echo array_selector($name, $value, $packages, array( 'disabled' => !$enabled) );

	echo "</td></tr>\n";
}

function stock_units_list_row($label, $name, $value=null, $enabled=true)
{
	$result = get_all_item_units();
	echo "<tr>";
	if ($label != null)
		echo "<td class='label'>$label</td>\n";
	echo "<td>";

	while($unit = db_fetch($result))
		$units[$unit['abbr']] = $unit['name'];

	echo array_selector($name, $value, $units, array( 'disabled' => !$enabled) );

	echo "</td></tr>\n";
}

//------------------------------------------------------------------------------------
//03112017::Ticket#462: Enhance product configuration to use any unit for length/width and auto calculate size from it
//13022019::Ticket#948: Payroll Implementation - Added to_uom_filter
function m_uom_list($name, $selected_id=null, $none_option=false, $submit_on_change=false, $to_uom_filter=null)
{
    $sql = "SELECT DISTINCT from_uom as abbr, from_uom as name FROM ".TB_PREF."uomconverter";
    if ($to_uom_filter != null)
        $sql .= " WHERE to_uom = " . db_escape($to_uom_filter);
    
    return combo_input($name, $selected_id, $sql, 'abbr', 'name',
            array(
                    'spec_option' => $none_option,
                    'spec_id' => ALL_NUMERIC,
                    'select_submit'=> $submit_on_change,
                    'async' => false,
            ) );
}
//03112017::Ticket#462: Enhance product configuration to use any unit for length/width and auto calculate size from it
//13022019::Ticket#948: Payroll Implementation - Added to_uom_filter
function m_uom_list_cells($label, $name, $selected_id=null, $none_option=false,
        $submit_on_change=false, $to_uom_filter=null)
{
    if ($label != null)
        echo "<td>$label</td>\n";
        echo "<td>";
        echo m_uom_list($name, $selected_id, $none_option, $submit_on_change, $to_uom_filter);
        echo "</td>\n";
}
//03112017::Ticket#462: Enhance product configuration to use any unit for length/width and auto calculate size from it
//13022019::Ticket#948: Payroll Implementation - Added to_uom_filter
function m_uom_list_row($label, $name, $selected_id=null, $none_option=false,
        $submit_on_change=false, $to_uom_filter=null)
{
    echo "<tr><td class='label'>$label</td>";
    m_uom_list_cells(null, $name, $selected_id, $none_option, $submit_on_change, $to_uom_filter);
    echo "</tr>\n";
}
//------------------------------------------------------------------------------------
//03112017::Ticket#462: Enhance product configuration to use any unit for length/width and auto calculate size from it
function m_to_uom_list_row($label, $name, $selected_id=null, $spec_opt=false, $submit_on_change=true)
{
    $sql = "SELECT DISTINCT to_uom as abbr FROM " . TB_PREF . "uomconverter";
    $result = db_query($sql, 'cannot get all uom names');
    $mtouoms = array();
    while ($myrow = db_fetch($result)) {
        $mtouoms[$myrow['abbr']] = $myrow['abbr'];
    }
    
    echo "<tr>";
    if ($label != null)
        echo "<td class='label'>$label</td>\n";
    echo "<td>";
    
    echo array_selector($name, $selected_id, $mtouoms, 
            array(
                    'select_submit' => $submit_on_change,
                    'spec_option' => $spec_opt,
                    'spec_id' => ''
            ));
    
    echo "</td></tr>\n";
}

function m_to_uom_list($name, $selected_id=null, $none_option=false, $submit_on_change=false)
{
    $sql = "SELECT DISTINCT to_uom as abbr, to_uom as name FROM " . TB_PREF . "uomconverter";
    
    return combo_input($name, $selected_id, $sql, 'abbr', 'name',
            array(
                    'spec_option' => $none_option,
                    'spec_id' => ALL_TEXT,
                    'select_submit'=> $submit_on_change,
                    'async' => false,
    ) );
}

function m_to_uom_list_cells($label, $name, $selected_id=null, $none_option=false, $submit_on_change=true)
{
    if ($label != null)
        echo "<td>$label</td>\n";
    echo "<td>";
    echo m_to_uom_list($name, $selected_id, $none_option, $submit_on_change);
    echo "</td>\n";
}

//---------------------------
//13022019::Ticket#948: Payroll Implementation - Added to_uom_filter
function map_from_uom_list($name, $selected_id=null, $none_option=false, $submit_on_change=false, $from_uom_filter=null)
{
    $sql = "SELECT DISTINCT from_uom as abbr, from_uom as name FROM ".TB_PREF."uom_map";
    if ($from_uom_filter != null)
        $sql .= " WHERE to_uom = " . db_escape($from_uom_filter);
        
        return combo_input($name, $selected_id, $sql, 'abbr', 'name',
                array(
                        'spec_option' => $none_option,
                        'spec_id' => ALL_TEXT,
                        'select_submit'=> $submit_on_change,
                        'async' => false,
                ) );
}
//13022019::Ticket#948: Payroll Implementation - Added to_uom_filter
function map_from_uom_list_cells($label, $name, $selected_id=null, $none_option=false,
        $submit_on_change=false, $from_uom_filter=null)
{
    if ($label != null)
        echo "<td>$label</td>\n";
        echo "<td>";
        echo map_from_uom_list($name, $selected_id, $none_option, $submit_on_change, $from_uom_filter);
        echo "</td>\n";
}
//13022019::Ticket#948: Payroll Implementation - Added to_uom_filter
function map_from_uom_list_row($label, $name, $selected_id=null, $none_option=false,
        $submit_on_change=false, $from_uom_filter=null)
{
    echo "<tr><td class='label'>$label</td>";
    map_from_uom_list_cells(null, $name, $selected_id, $none_option, $submit_on_change, $from_uom_filter);
    echo "</tr>\n";
}
//13022019::Ticket#948: Payroll Implementation - Added to_uom_filter
function map_to_uom_list($name, $selected_id=null, $none_option=false, $submit_on_change=false, $to_uom_filter=null)
{
    $sql = "SELECT DISTINCT to_uom as abbr, to_uom as name FROM ".TB_PREF."uom_map";
    if ($to_uom_filter != null)
        $sql .= " WHERE from_uom = " . db_escape($to_uom_filter);
        
        return combo_input($name, $selected_id, $sql, 'abbr', 'name',
                array(
                        'spec_option' => $none_option,
                        'spec_id' => ALL_TEXT,
                        'select_submit'=> $submit_on_change,
                        'async' => false,
                ) );
}
//13022019::Ticket#948: Payroll Implementation - Added to_uom_filter
function map_to_uom_list_cells($label, $name, $selected_id=null, $none_option=false,
        $submit_on_change=false, $to_uom_filter=null)
{
    if ($label != null)
        echo "<td>$label</td>\n";
        echo "<td>";
        echo map_to_uom_list($name, $selected_id, $none_option, $submit_on_change, $to_uom_filter);
        echo "</td>\n";
}
//13022019::Ticket#948: Payroll Implementation - Added to_uom_filter
function map_to_uom_list_row($label, $name, $selected_id=null, $none_option=false,
        $submit_on_change=false, $to_uom_filter=null)
{
    echo "<tr><td class='label'>$label</td>";
    map_to_uom_list_cells(null, $name, $selected_id, $none_option, $submit_on_change, $to_uom_filter);
    echo "</tr>\n";
}
//---------------------------

//------------------------------------------------------------------------------------
//25032017-Ticket#207:Ability to select package in sales transactions
function uom_list($name, $selected_id=null, $none_option=false, $submit_on_change=false)
{
    $sql = "SELECT abbr, name FROM ".TB_PREF."item_units";

    return combo_input($name, $selected_id, $sql, 'abbr', 'name',
            array(
                    'spec_option' => $none_option,
                    'spec_id' => ALL_NUMERIC,
                    'select_submit'=> $submit_on_change,
                    'async' => false,
            ) );
}

function uom_list_cells($label, $name, $selected_id=null, $none_option=false,
        $submit_on_change=false)
{
    if ($label != null)
        echo "<td>$label</td>\n";
        echo "<td>";
        echo uom_list($name, $selected_id, $none_option, $submit_on_change);
        echo "</td>\n";
}

function uom_list_row($label, $name, $selected_id=null, $none_option=false,
        $submit_on_change=false)
{
    echo "<tr><td class='label'>$label</td>";
    uom_list_cells(null, $name, $selected_id, $none_option, $submit_on_change);
    echo "</tr>\n";
}

//------------------------------------------------------------------------------------

function tax_types_list($name, $selected_id=null, $none_option=false, $submit_on_change=false)
{
	$sql = "SELECT id, CONCAT(name, ' (',rate,'%)') as name FROM ".TB_PREF."tax_types";

	return combo_input($name, $selected_id, $sql, 'id', 'name',
	array(
		'spec_option' => $none_option,
		'spec_id' => ALL_NUMERIC,
		'select_submit'=> $submit_on_change,
		'async' => false,
	) );
}

function tax_types_list_cells($label, $name, $selected_id=null, $none_option=false,
	$submit_on_change=false)
{
	if ($label != null)
		echo "<td>$label</td>\n";
	echo "<td>";
	echo tax_types_list($name, $selected_id, $none_option, $submit_on_change);
	echo "</td>\n";
}

function tax_types_list_row($label, $name, $selected_id=null, $none_option=false,
	$submit_on_change=false)
{
	echo "<tr><td class='label'>$label</td>";
	tax_types_list_cells(null, $name, $selected_id, $none_option, $submit_on_change);
	echo "</tr>\n";
}

//------------------------------------------------------------------------------------

function tax_groups_list($name, $selected_id=null,
	$none_option=false, $submit_on_change=false)
{
	$sql = "SELECT id, name FROM ".TB_PREF."tax_groups";

	return combo_input($name, $selected_id, $sql, 'id', 'name',
	array(
		'order' => 'id',
		'spec_option' => $none_option,
		'spec_id' => ALL_NUMERIC,
		'select_submit'=> $submit_on_change,
		'async' => false,
	) );
}

function tax_groups_list_cells($label, $name, $selected_id=null, $none_option=false, $submit_on_change=false)
{
	if ($label != null)
		echo "<td>$label</td>\n";
	echo "<td>";
	echo tax_groups_list($name, $selected_id, $none_option, $submit_on_change);
	echo "</td>\n";
}

function tax_groups_list_row($label, $name, $selected_id=null, $none_option=false, $submit_on_change=false)
{
	echo "<tr><td class='label'>$label</td>";
	tax_groups_list_cells(null, $name, $selected_id, $none_option, $submit_on_change);
	echo "</tr>\n";
}

//------------------------------------------------------------------------------------

function item_tax_types_list($name, $selected_id=null)
{
	$sql ="SELECT id, name FROM ".TB_PREF."item_tax_types";
	return combo_input($name, $selected_id, $sql, 'id', 'name', array('order' => 'id') );
}

function item_tax_types_list_cells($label, $name, $selected_id=null)
{
	if ($label != null)
		echo "<td>$label</td>\n";
	echo "<td>";
	echo item_tax_types_list($name, $selected_id);
	echo "</td>\n";
}

function item_tax_types_list_row($label, $name, $selected_id=null)
{
	echo "<tr><td class='label'>$label</td>";
	item_tax_types_list_cells(null, $name, $selected_id);
	echo "</tr>\n";
}

//------------------------------------------------------------------------------------

function shippers_list($name, $selected_id=null)
{
	$sql = "SELECT shipper_id, shipper_name, inactive FROM ".TB_PREF."shippers";
	return combo_input($name, $selected_id, $sql, 'shipper_id', 'shipper_name',
		array('order'=>array('shipper_name')));
}

function shippers_list_cells($label, $name, $selected_id=null)
{
	if ($label != null)
		echo "<td>$label</td>\n";
	echo "<td>";
	echo shippers_list($name, $selected_id);
	echo "</td>\n";
}

function shippers_list_row($label, $name, $selected_id=null)
{
	echo "<tr><td class='label'>$label</td>";
	shippers_list_cells(null, $name, $selected_id);
	echo "</tr>\n";
}

//-------------------------------------------------------------------------------------

function sales_persons_list($name, $selected_id=null, $spec_opt=false)
{
	$sql = "SELECT salesman_code, salesman_name, inactive FROM ".TB_PREF."salesman";
	return combo_input($name, $selected_id, $sql, 'salesman_code', 'salesman_name',
		array('order'=>array('salesman_name'),
			'spec_option' => $spec_opt,
			'spec_id' => ALL_NUMERIC));
}

function sales_persons_list_cells($label, $name, $selected_id=null, $spec_opt=false)
{
	if ($label != null)
		echo "<td>$label</td>\n";
	echo "<td>\n";
	echo sales_persons_list($name, $selected_id, $spec_opt);
	echo "</td>\n";
}

function sales_persons_list_row($label, $name, $selected_id=null, $spec_opt=false)
{
	echo "<tr><td class='label'>$label</td>";
	sales_persons_list_cells(null, $name, $selected_id, $spec_opt);
	echo "</tr>\n";
}

//------------------------------------------------------------------------------------

function sales_areas_list($name, $selected_id=null)
{
	$sql = "SELECT area_code, description, inactive FROM ".TB_PREF."areas";
	return combo_input($name, $selected_id, $sql, 'area_code', 'description', array());
}

function sales_areas_list_cells($label, $name, $selected_id=null)
{
	if ($label != null)
		echo "<td>$label</td>\n";
	echo "<td>";
	echo sales_areas_list($name, $selected_id);
	echo "</td>\n";
}

function sales_areas_list_row($label, $name, $selected_id=null)
{
	echo "<tr><td class='label'>$label</td>";
	sales_areas_list_cells(null, $name, $selected_id);
	echo "</tr>\n";
}

//------------------------------------------------------------------------------------

function sales_groups_list($name, $selected_id=null, $special_option=false)
{
	$sql = "SELECT id, description, inactive FROM ".TB_PREF."groups";
	return combo_input($name, $selected_id, $sql, 'id', 'description', array(
		'spec_option' => $special_option===true ? ' ' : $special_option,
		'order' => 'description', 'spec_id' => 0,
	));
}

function sales_groups_list_cells($label, $name, $selected_id=null, $special_option=false)
{
	if ($label != null)
		echo "<td>$label</td>\n";
	echo "<td>";
	echo sales_groups_list($name, $selected_id, $special_option);
	echo "</td>\n";
}

function sales_groups_list_row($label, $name, $selected_id=null, $special_option=false)
{
	echo "<tr><td class='label'>$label</td>";
	sales_groups_list_cells(null, $name, $selected_id, $special_option);
	echo "</tr>\n";
}

//------------------------------------------------------------------------------------

function _format_template_items($row)
{
	return ($row[0] . "&nbsp;- &nbsp;" . _("Amount") . "&nbsp;".$row[1]);
}

function templates_list($name, $selected_id=null, $special_option=false)
{
	$sql = "SELECT sorder.order_no,	Sum(line.unit_price*line.quantity*(1-line.discount_percent)) AS OrderValue
		FROM ".TB_PREF."sales_orders as sorder, ".TB_PREF."sales_order_details as line
		WHERE sorder.order_no = line.order_no AND sorder.type = 1 GROUP BY line.order_no";
	return combo_input($name, $selected_id, $sql, 'order_no', 'OrderValue', array(
		'format' => '_format_template_items',
		'spec_option' => $special_option===true ? ' ' : $special_option,
		'order' => 'order_no', 'spec_id' => 0,
	));
}

function templates_list_cells($label, $name, $selected_id=null, $special_option=false)
{
	if ($label != null)
		echo "<td>$label</td>\n";
	echo "<td>";
	echo templates_list($name, $selected_id, $special_option);
	echo "</td>\n";
}

function templates_list_row($label, $name, $selected_id=null, $special_option=false)
{
	echo "<tr><td class='label'>$label</td>";
	templates_list_cells(null, $name, $selected_id, $special_option);
	echo "</tr>\n";
}

//------------------------------------------------------------------------------------

function workorders_list($name, $selected_id=null)
{
	$sql = "SELECT id, wo_ref FROM ".TB_PREF."workorders WHERE closed=0";
	return combo_input($name, $selected_id, $sql, 'id', 'wo_ref', array());
}

function workorders_list_cells($label, $name, $selected_id=null)
{
	if ($label != null)
		echo "<td>$label</td>\n";
	echo "<td>";
	echo workorders_list($name, $selected_id);
	echo "</td>\n";
}

function workorders_list_row($label, $name, $selected_id=null)
{
	echo "<tr><td class='label'>$label</td>";
	workorders_list_cells(null, $name, $selected_id);
	echo "</tr>\n";
}

//------------------------------------------------------------------------------------


function po_items_list($name, $order_no, $selected_id=null)
{
    $sql = "SELECT po_detail_item, concat('(', item_code, ')', description) as item FROM ".TB_PREF."purch_order_details WHERE order_no=". $order_no;
    return combo_input($name, $selected_id, $sql, 'po_detail_item', 'item', array());
}

function po_items_list_cells($label, $name, $order_no, $selected_id=null)
{
    if ($label != null)
        echo "<td>$label</td>\n";
        echo "<td>";
        echo po_items_list($name, $order_no, $selected_id);
        echo "</td>\n";
}

function po_items_list_row($label, $name, $order_no, $selected_id=null)
{
    echo "<tr><td class='label'>$label</td>";
    po_items_list_cells(null, $name, $order_no, $selected_id);
    echo "</tr>\n";
}

//------------------------------------------------------------------------------------

function payment_terms_list($name, $selected_id=null)
{
	$sql = "SELECT terms_indicator, terms, inactive FROM ".TB_PREF."payment_terms";
	return combo_input($name, $selected_id, $sql, 'terms_indicator', 'terms', array());
}

function payment_terms_list_cells($label, $name, $selected_id=null)
{
	if ($label != null)
		echo "<td>$label</td>\n";
	echo "<td>";
	echo payment_terms_list($name, $selected_id);
	echo "</td>\n";
}

function payment_terms_list_row($label, $name, $selected_id=null)
{
	echo "<tr><td class='label'>$label</td>";
	payment_terms_list_cells(null, $name, $selected_id);
	echo "</tr>\n";
}

//------------------------------------------------------------------------------------

function credit_status_list($name, $selected_id=null)
{
	$sql ="SELECT id, reason_description, inactive FROM ".TB_PREF."credit_status";
	return combo_input($name, $selected_id, $sql, 'id', 'reason_description', array());
}

function credit_status_list_cells($label, $name, $selected_id=null)
{
	if ($label != null)
		echo "<td>$label</td>\n";
	echo "<td>";
	echo credit_status_list($name, $selected_id);
	echo "</td>\n";
}

function credit_status_list_row($label, $name, $selected_id=null)
{
	echo "<tr><td class='label'>$label</td>";
	credit_status_list_cells(null, $name, $selected_id);
	echo "</tr>\n";
}

//-----------------------------------------------------------------------------------------------

function sales_types_list($name, $selected_id=null, $submit_on_change=false, $special_option=false)
{
	$sql = "SELECT id, sales_type, inactive FROM ".TB_PREF."sales_types";

	return combo_input($name, $selected_id, $sql, 'id', 'sales_type',
	array(
		'spec_option' => $special_option===true ? _("All Sales Types") : $special_option,
		'spec_id' => 0,
		'select_submit'=> $submit_on_change,
	//	  'async' => false,
	) );
}

function sales_types_list_cells($label, $name, $selected_id=null, $submit_on_change=false, $special_option=false)
{
	if ($label != null)
		echo "<td>$label</td>\n";
	echo "<td>";
	echo sales_types_list($name, $selected_id, $submit_on_change, $special_option);
	echo "</td>\n";
}

function sales_types_list_row($label, $name, $selected_id=null, $submit_on_change=false, $special_option=false)
{
	echo "<tr><td class='label'>$label</td>";
	sales_types_list_cells(null, $name, $selected_id, $submit_on_change, $special_option);
	echo "</tr>\n";
}

//-----------------------------------------------------------------------------------------------

function movement_types_list($name, $selected_id=null)
{
	$sql = "SELECT id, name FROM ".TB_PREF."movement_types";
	return combo_input($name, $selected_id, $sql, 'id', 'name', array());
}

function movement_types_list_cells($label, $name, $selected_id=null)
{
	if ($label != null)
		echo "<td>$label</td>\n";
	echo "<td>";
	echo movement_types_list($name, $selected_id);
	echo "</td>\n";
}

function movement_types_list_row($label, $name, $selected_id=null)
{
	echo "<tr><td class='label'>$label</td>";
	movement_types_list_cells(null, $name, $selected_id);
	echo "</tr>\n";
}

//-----------------------------------------------------------------------------------------------
function _format_date($row)
{
	return sql2date($row['reconciled']);
}

function bank_reconciliation_list($account, $name, $selected_id=null, $submit_on_change=false, $special_option=false)
{
	$sql = "SELECT reconciled, reconciled FROM ".TB_PREF."bank_trans
		WHERE bank_act=".db_escape($account)." AND reconciled IS NOT NULL
		GROUP BY reconciled";
	return combo_input($name, $selected_id, $sql, 'id', 'reconciled',
	array(
		'spec_option' => $special_option,
		'format' => '_format_date',
		'spec_id' => '',
		'select_submit'=> $submit_on_change
	) );
}

function bank_reconciliation_list_cells($label,$account, $name, $selected_id=null, $submit_on_change=false, $special_option=false)
{
	if ($label != null)
		echo "<td>$label</td>\n";
	echo "<td>";
	echo bank_reconciliation_list($account, $name, $selected_id, $submit_on_change, $special_option);
	echo "</td>\n";
}
/*
function bank_reconciliation_list_row($label, $account, $name, $selected_id=null, $submit_on_change=false, $special_option=false)
{
	echo "<tr>\n";
	bank_reconciliation_list_cells($label, $account, $name, $selected_id, $submit_on_change, $special_option);
	echo "</tr>\n";
}
*/
//-----------------------------------------------------------------------------------------------

function workcenter_list($name, $selected_id=null, $all_option=false)
{
	global $all_items;

	$sql = "SELECT id, name, inactive FROM ".TB_PREF."workcentres";

	return combo_input($name, $selected_id, $sql, 'id', 'name',
	array(
		'spec_option' =>$all_option===true ? _("All Suppliers") : $all_option,
		'spec_id' => $all_items,
	) );
}

function workcenter_list_cells($label, $name, $selected_id=null, $all_option=false)
{
	default_focus($name);
	if ($label != null)
		echo "<td>$label</td>\n";
	echo "<td>";
	echo workcenter_list($name, $selected_id, $all_option);
	echo "</td>\n";
}

function workcenter_list_row($label, $name, $selected_id=null, $all_option=false)
{
	echo "<tr><td class='label'>$label</td>";
	workcenter_list_cells(null, $name, $selected_id, $all_option);
	echo "</tr>\n";
}

//-----------------------------------------------------------------------------------------------

function bank_accounts_list($name, $selected_id=null, $submit_on_change=false, $spec_option=false)
{
	$sql = "SELECT ".TB_PREF."bank_accounts.id, bank_account_name, bank_curr_code, inactive
		FROM ".TB_PREF."bank_accounts";

	return combo_input($name, $selected_id, $sql, 'id', 'bank_account_name',
	array(
		'format' => '_format_add_curr',
		'select_submit'=> $submit_on_change,
		'spec_option' => $spec_option,
		'spec_id' => '',
		'async' => false
	) );
}

function bank_accounts_list_cells($label, $name, $selected_id=null, $submit_on_change=false)
{
	if ($label != null)
		echo "<td>$label</td>\n";
	echo "<td>";
	echo bank_accounts_list($name, $selected_id, $submit_on_change);
	echo "</td>\n";
}

function bank_accounts_list_row($label, $name, $selected_id=null, $submit_on_change=false)
{
	echo "<tr><td class='label'>$label</td>";
	bank_accounts_list_cells(null, $name, $selected_id, $submit_on_change);
	echo "</tr>\n";
}
//-----------------------------------------------------------------------------------------------

function cash_accounts_list_row($label, $name, $selected_id=null, $submit_on_change=false)
{
	$sql = "SELECT ".TB_PREF."bank_accounts.id, bank_account_name, bank_curr_code, inactive
		FROM ".TB_PREF."bank_accounts
		WHERE ".TB_PREF."bank_accounts.account_type=".BT_CASH;

	if ($label != null)
		echo "<tr><td class='label'>$label</td>\n";
	echo "<td>";
	echo combo_input($name, $selected_id, $sql, 'id', 'bank_account_name',
	array(
		'format' => '_format_add_curr',
		'select_submit'=> $submit_on_change,
		'async' => true
	) );
	echo "</td></tr>\n";
}
//-----------------------------------------------------------------------------------------------

function pos_list_row($label, $name, $selected_id=null, $spec_option=false, $submit_on_change=false)
{
	$sql = "SELECT id, pos_name, inactive FROM ".TB_PREF."sales_pos";

	default_focus($name);
	echo '<tr>';
	if ($label != null)
		echo "<td class='label'>$label</td>\n";
	echo "<td>";

	echo combo_input($name, $selected_id, $sql, 'id', 'pos_name',
	array(
		'select_submit'=> $submit_on_change,
		'async' => true,
		'spec_option' =>$spec_option,
		'spec_id' => -1,
		'order'=> array('pos_name')
	) );
	echo "</td></tr>\n";

}
//-----------------------------------------------------------------------------------------------
// Payment type selector for current user.
//
function sale_payment_list($name, $category, $selected_id=null, $submit_on_change=true)
{
	$sql = "SELECT terms_indicator, terms, inactive FROM ".TB_PREF."payment_terms";

	if ($category == PM_CASH) // only cash
			$sql .= " WHERE days_before_due=0 AND day_in_following_month=0";
	if ($category == PM_CREDIT) // only delayed payments
			$sql .= " WHERE days_before_due!=0 OR day_in_following_month!=0";

	return combo_input($name, $selected_id, $sql, 'terms_indicator', 'terms',
	array(
		'select_submit'=> $submit_on_change,
		'async' => true
	) );

}

function sale_payment_list_cells($label, $name, $category, $selected_id=null, $submit_on_change=true)
{
	if ($label != null)
		echo "<td class='label'>$label</td>\n";
	echo "<td>";

	echo sale_payment_list($name, $category, $selected_id, $submit_on_change);

	echo "</td>\n";
}
//-----------------------------------------------------------------------------------------------

function class_list($name, $selected_id=null, $submit_on_change=false)
{
	$sql = "SELECT cid, class_name FROM ".TB_PREF."chart_class";

	return combo_input($name, $selected_id, $sql, 'cid', 'class_name',
	array(
		'select_submit'=> $submit_on_change,
		'async' => false
	) );

}

function class_list_cells($label, $name, $selected_id=null, $submit_on_change=false)
{
	if ($label != null)
		echo "<td>$label</td>\n";
	echo "<td>";
	echo class_list($name, $selected_id, $submit_on_change);
	echo "</td>\n";
}

function class_list_row($label, $name, $selected_id=null, $submit_on_change=false)
{
	echo "<tr><td class='label'>$label</td>";
	class_list_cells(null, $name, $selected_id, $submit_on_change);
	echo "</tr>\n";
}

//-----------------------------------------------------------------------------------------------
function stock_categories_list($name, $selected_id=null, $spec_opt=false, $submit_on_change=false)
{
	$sql = "SELECT category_id, description, inactive FROM ".TB_PREF."stock_category";
	return combo_input($name, $selected_id, $sql, 'category_id', 'description',
 	array('order'=>'description',//Comment::Rosh::Modify::18012014::Changed from category_id
// 		'spec_option' => $spec_opt,
 			'spec_option' => $spec_opt=== true ? _("All Product") : $spec_opt,
		'spec_id' => -1,
 		'select_submit'=> $submit_on_change,
 		'async' => true
 	));
}

function stock_categories_list_cells($label, $name, $selected_id=null, $spec_opt=false, $submit_on_change=false)
{
	if ($label != null)
		echo "<td>$label</td>\n";
	echo "<td>";
	echo stock_categories_list($name, $selected_id, $spec_opt, $submit_on_change);
	echo "</td>\n";
}

function stock_categories_list_row($label, $name, $selected_id=null, $spec_opt=false, $submit_on_change=false)
{
	echo "<tr><td class='label'>$label</td>";
	stock_categories_list_cells(null, $name, $selected_id, $spec_opt, $submit_on_change);
	echo "</tr>\n";
}

//-----------------------------------------------------------------------------------------------

function gl_account_types_list($name, $selected_id=null, $all_option=false, $all=true)
{
	global $all_items;

	$sql = "SELECT id, name FROM ".TB_PREF."chart_types";

	return combo_input($name, $selected_id, $sql, 'id', 'name',
	array(
		'format' => '_format_account',
		'order' => array('class_id', 'id', 'parent'),
		'spec_option' =>$all_option,
		'spec_id' => $all_items
	) );
}

function gl_account_types_list_cells($label, $name, $selected_id=null, $all_option=false, $all=false)
{
	if ($label != null)
		echo "<td>$label</td>\n";
	echo "<td>";
	echo gl_account_types_list($name, $selected_id, $all_option, $all);
	echo "</td>\n";
}

function gl_account_types_list_row($label, $name, $selected_id=null, $all_option=false,	$all=false)
{
	echo "<tr><td class='label'>$label</td>";
	gl_account_types_list_cells(null, $name, $selected_id, $all_option,
		$all);
	echo "</tr>\n";
}

//-----------------------------------------------------------------------------------------------
function gl_all_accounts_list($name, $selected_id=null, $skip_bank_accounts=false,
	$cells=false, $all_option=false, $submit_on_change=false, $all=false)
{
	if ($skip_bank_accounts)
		$sql = "SELECT chart.account_code, chart.account_name, type.name, chart.inactive, type.id
			FROM (".TB_PREF."chart_master chart,".TB_PREF."chart_types type) "
			."LEFT JOIN ".TB_PREF."bank_accounts acc "
			."ON chart.account_code=acc.account_code
				WHERE acc.account_code  IS NULL
			AND chart.account_type=type.id";
	else
		$sql = "SELECT chart.account_code, chart.account_name, type.name, chart.inactive, type.id
			FROM ".TB_PREF."chart_master chart,".TB_PREF."chart_types type
			WHERE chart.account_type=type.id";

	return combo_input($name, $selected_id, $sql, 'chart.account_code', 'chart.account_name',
	array(
		'format' => '_format_account',
		'spec_option' => $all_option===true ?  _("Use Item Sales Accounts") : $all_option,
		'spec_id' => '',
		'type' => 2,
		'order' => array('type.class_id','type.id','account_code'),
		'search_box' => $cells,
			'search_submit' => false,
			'size' => 12,
			'max' => 10,
			'cells' => true,
		'select_submit'=> $submit_on_change,
		'async' => false,
		'category' => 2,
		'show_inactive' => $all
	) );

}

function _format_account($row)
{
		return $row[0] .  "&nbsp;&nbsp;&nbsp;&nbsp;" . $row[1];
}

function gl_all_accounts_list_cells($label, $name, $selected_id=null,
	$skip_bank_accounts=false, $cells=false, $all_option=false,
	$submit_on_change=false, $all=false)
{
	if ($label != null)
		echo "<td>$label</td>\n";
	echo "<td>";
	echo gl_all_accounts_list($name, $selected_id,
		$skip_bank_accounts, $cells, $all_option, $submit_on_change, $all);
	echo "</td>\n";
}

function gl_all_accounts_list_row($label, $name, $selected_id=null,
	$skip_bank_accounts=false, $cells=false, $all_option=false)
{
	echo "<tr><td class='label'>$label</td>";
	gl_all_accounts_list_cells(null, $name, $selected_id,
		$skip_bank_accounts, $cells, $all_option);
	echo "</tr>\n";
}

function yesno_list($name, $selected_id=null, $name_yes="", $name_no="", $submit_on_change=false)
{
	$items = array();
	$items['0'] = strlen($name_no) ? $name_no : _("No");
	$items['1'] = strlen($name_yes) ? $name_yes : _("Yes");

	return array_selector($name, $selected_id, $items,
		array(
			'select_submit'=> $submit_on_change,
			'async' => false ) ); // FIX?
}

//26052017::280: Export to Excel - Supplier transaction inquiry results
function supp_transactions_list($name, $selected_id=null, $name_yes="", $name_no="", $submit_on_change=false)
{
    $supp_transactions_list= array(
            $all_items=>_("All Types"),
            '6'=>_("GRNs"),
            '1'=> _("Invoices"),
            '2'=> _("Overdue Invoices"),
            '3' => _("Payments"),
            '4' => _("Credit Notes"),
            '5' => _("Overdue Credit Notes")
    );
    
    return array_selector($name, $selected_id, $supp_transactions_list,
            array(
                    'select_submit'=> $submit_on_change,
                    'async' => false ) ); // FIX?
}


function yesno_list_cells($label, $name, $selected_id=null, $name_yes="", $name_no="", $submit_on_change=false)
{
	if ($label != null)
		echo "<td>$label</td>\n";
	echo "<td>";
	echo yesno_list($name, $selected_id, $name_yes, $name_no, $submit_on_change);
	echo "</td>\n";
}

function yesno_list_row($label, $name, $selected_id=null, $name_yes="", $name_no="", $submit_on_change=false)
{
	echo "<tr><td class='label'>$label</td>";
	yesno_list_cells(null, $name, $selected_id, $name_yes, $name_no, $submit_on_change);
	echo "</tr>\n";
}

//------------------------------------------------------------------------------------------------

function languages_list($name, $selected_id=null, $all_option=false)
{
	global $installed_languages;

	$items = array();
	if ($all_option)
		$items[''] = $all_option;
	foreach ($installed_languages as $lang)
			$items[$lang['code']] = $lang['name'];
	return array_selector($name, $selected_id, $items);
}

function languages_list_cells($label, $name, $selected_id=null, $all_option=false)
{
	if ($label != null)
		echo "<td>$label</td>\n";
	echo "<td>";
	echo languages_list($name, $selected_id, $all_option);
	echo "</td>\n";
}

function languages_list_row($label, $name, $selected_id=null, $all_option=false)
{
	echo "<tr><td class='label'>$label</td>";
	languages_list_cells(null, $name, $selected_id, $all_option);
	echo "</tr>\n";
}

//------------------------------------------------------------------------------------------------

function bank_account_types_list($name, $selected_id=null)
{
	global $bank_account_types;

	return array_selector($name, $selected_id, $bank_account_types);
}

function bank_account_types_list_cells($label, $name, $selected_id=null)
{
	if ($label != null)
		echo "<td>$label</td>\n";
	echo "<td>";
	echo bank_account_types_list($name, $selected_id);
	echo "</td>\n";
}

function bank_account_types_list_row($label, $name, $selected_id=null)
{
	echo "<tr><td class='label'>$label</td>";
	bank_account_types_list_cells(null, $name, $selected_id);
	echo "</tr>\n";
}

//------------------------------------------------------------------------------------------------
function payment_person_types_list($name, $selected_id=null, $submit_on_change=false)
{
	global $payment_person_types;

	$items = array();
	foreach ($payment_person_types as $key=>$type)
	{
		if ($key != PT_WORKORDER)
			$items[$key] = $type;
	}
	return array_selector($name, $selected_id, $items,
		array( 'select_submit'=> $submit_on_change ) );
}

function payment_person_types_list_cells($label, $name, $selected_id=null, $related=null)
{
	if ($label != null)
		echo "<td>$label</td>\n";
	echo "<td>";
	echo payment_person_types_list($name, $selected_id, $related);
	echo "</td>\n";
}

function payment_person_types_list_row($label, $name, $selected_id=null, $related=null)
{
	echo "<tr><td class='label'>$label</td>";
	payment_person_types_list_cells(null, $name, $selected_id, $related);
	echo "</tr>\n";
}

//------------------------------------------------------------------------------------------------

function wo_types_list($name, $selected_id=null)
{
	global $wo_types_array;

	return array_selector($name, $selected_id, $wo_types_array,
		array( 'select_submit'=> true, 'async' => true ) );
}

function wo_types_list_row($label, $name, $selected_id=null)
{
	echo "<tr><td class='label'>$label</td><td>\n";
	echo wo_types_list($name, $selected_id);
	echo "</td></tr>\n";
}

//------------------------------------------------------------------------------------------------

function dateformats_list_row($label, $name, $value=null)
{
	global $dateformats;

	echo "<tr><td class='label'>$label</td>\n<td>";
	echo array_selector( $name, $value, $dateformats );
	echo "</td></tr>\n";
}

function dateseps_list_row($label, $name, $value=null)
{
	global $dateseps;

	echo "<tr><td class='label'>$label</td>\n<td>";
	echo array_selector( $name, $value, $dateseps );
	echo "</td></tr>\n";
}

function thoseps_list_row($label, $name, $value=null)
{
	global $thoseps;

	echo "<tr><td class='label'>$label</td>\n<td>";
	echo array_selector( $name, $value, $thoseps );
	echo "</td></tr>\n";
}

function decseps_list_row($label, $name, $value=null)
{
	global $decseps;

	echo "<tr><td class='label'>$label</td>\n<td>";
	echo array_selector( $name, $value, $decseps );
	echo "</td></tr>\n";
}

function themes_list_row($label, $name, $value=null)
{
	global $path_to_root;

	$path = $path_to_root.'/themes/';
	$themes = array();
	$themedir = opendir($path);
	while(false !== ($fname = readdir($themedir)))
	{
		if($fname!='.' && $fname!='..' && $fname!='CVS' && is_dir($path.$fname))
		{
			$themes[$fname] =  $fname;
		}
	}
	ksort($themes);

	echo "<tr><td class='label'>$label</td>\n<td>";
	echo array_selector( $name, $value, $themes );
	echo "</td></tr>\n";
}

function pagesizes_list_row($label, $name, $value=null)
{
	global $pagesizes;

	$items = array();
	foreach ($pagesizes as $pz)
		$items[$pz] = $pz;

	echo "<tr><td class='label'>$label</td>\n<td>";
	echo array_selector( $name, $value, $items );
	echo "</td></tr>\n";
}

//14082017::Ticket#354 - Auto calculation of raw materials to meet a sales order
function datasheet_types_list($name, $value=null, $spec_opt=false, $submit_on_change=false, $exclude=array())
{
    global $datasheet_types;
    
    // remove items if needed
    $datasheettypes = array_diff_key($datasheet_types, array_flip($exclude));
    return array_selector($name, $value, $datasheettypes,
            array(
                    'spec_option'=> $spec_opt,
                    'spec_id' => ALL_NUMERIC,
                    'select_submit'=> $submit_on_change,
                    'async' => false,
            )
            );
}
//14082017::Ticket#354 - Auto calculation of raw materials to meet a sales order
function datasheet_types_list_cells($label, $name, $value=null, $submit_on_change=false, $exclude=array())
{
    if ($label != null)
        echo "<td>$label</td>\n";
        echo "<td>";
        echo datasheet_types_list($name, $value, false, $submit_on_change, $exclude);
        echo "</td>\n";
}
//14082017::Ticket#354 - Auto calculation of raw materials to meet a sales order
function datasheet_types_list_row($label, $name, $value=null, $submit_on_change=false, $exclude=array())
{
    echo "<tr><td class='label'>$label</td>";
    datasheet_types_list_cells(null, $name, $value, $submit_on_change, $exclude);
    echo "</tr>\n";
}

//06102017::Ticket#439: Modify Item Data Sheet configuration to use % by weight or size
function datasheet_criteria_list($name, $value=null, $spec_opt=false, $submit_on_change=false, $exclude=array())
{
    global $finishing_types;
    global $datasheet_criteria;
    
    // remove items if needed
    $datasheetcriteria= array_diff_key($datasheet_criteria, array_flip($exclude));
    return array_selector($name, $value, $datasheetcriteria,
            array(
                    'spec_option'=> $spec_opt,
                    'spec_id' => ALL_NUMERIC,
                    'select_submit'=> $submit_on_change,
                    'async' => false,
            )
            );
}
//06102017::Ticket#439: Modify Item Data Sheet configuration to use % by weight or size
function datasheet_criteria_list_cells($label, $name, $value=null, $submit_on_change=false, $exclude=array())
{
    if ($label != null)
        echo "<td>$label</td>\n";
        echo "<td>";
        echo datasheet_criteria_list($name, $value, false, $submit_on_change, $exclude);
        echo "</td>\n";
}
//06102017::Ticket#439: Modify Item Data Sheet configuration to use % by weight or size
function datasheet_criteria_list_row($label, $name, $value=null, $submit_on_change=false, $exclude=array())
{
    echo "<tr><td class='label'>$label</td>";
    datasheet_criteria_list_cells(null, $name, $value, $submit_on_change, $exclude);
    echo "</tr>\n";
}

//20082017::Ticket#354 - Auto calculation of raw materials to meet a sales order
function finishing_types_list($name, $value=null, $spec_opt=false, $submit_on_change=false, $exclude=array())
{
    global $finishing_types;
    
    // remove items if needed
    $finishingtypes = array_diff_key($finishing_types, array_flip($exclude));
    return array_selector($name, $value, $finishing_types,
            array(
                    'spec_option'=> $spec_opt,
                    'spec_id' => ALL_NUMERIC,
                    'select_submit'=> $submit_on_change,
                    'async' => false,
            )
            );
}
//19082017::Ticket#354 - Auto calculation of raw materials to meet a sales order
function finishing_types_list_cells($label, $name, $value=null, $submit_on_change=false, $exclude=array())
{
    if ($label != null)
        echo "<td>$label</td>\n";
        echo "<td>";
        echo finishing_types_list($name, $value, false, $submit_on_change, $exclude);
        echo "</td>\n";
}
//19082017::Ticket#354 - Auto calculation of raw materials to meet a sales order
function finishing_types_list_row($label, $name, $value=null, $submit_on_change=false, $exclude=array())
{
    echo "<tr><td class='label'>$label</td>";
    finishing_types_list_cells(null, $name, $value, $submit_on_change, $exclude);
    echo "</tr>\n";
}



function systypes_list($name, $value=null, $spec_opt=false, $submit_on_change=false, $exclude=array())
{
	global $systypes_array;

	// emove non-voidable transactions if needed
	$systypes = array_diff_key($systypes_array, array_flip($exclude));
	return array_selector($name, $value, $systypes,
		array(
			'spec_option'=> $spec_opt,
			'spec_id' => ALL_NUMERIC,
			'select_submit'=> $submit_on_change,
			'async' => false,
			)
	);
}

function systypes_list_cells($label, $name, $value=null, $submit_on_change=false, $exclude=array())
{
	if ($label != null)
		echo "<td>$label</td>\n";
	echo "<td>";
	echo systypes_list($name, $value, false, $submit_on_change, $exclude);
	echo "</td>\n";
}

function systypes_list_row($label, $name, $value=null, $submit_on_change=false, $exclude=array())
{
	echo "<tr><td class='label'>$label</td>";
	systypes_list_cells(null, $name, $value, $submit_on_change, $exclude);
	echo "</tr>\n";
}

function journal_types_list_cells($label, $name, $value=null, $submit_on_change=false)
{
	global $systypes_array;

	if ($label != null)
		echo "<td>$label</td>\n";
	echo "<td>";

	$items = $systypes_array;

	// exclude quotes, orders and dimensions
	foreach (array(ST_PURCHORDER, ST_SALESORDER, ST_DIMENSION, ST_SALESQUOTE, ST_LOCTRANSFER) as $excl)
			unset($items[$excl]);

	echo array_selector($name, $value, $items,
		array(
			'spec_option'=> _("All"),
			'spec_id' => -1,
			'select_submit'=> $submit_on_change,
			'async' => false
			)
	);
	echo "</td>\n";
}

function cust_allocations_list_cells($label, $name, $selected=null)
{
	global $all_items;

	if ($label != null)
		label_cell($label);
	echo "<td>\n";
	$allocs = array(
		$all_items=>_("All Types"),
		'1'=> _("Sales Invoices"),
		'2'=> _("Overdue Invoices"),
		'3' => _("Payments"),
		'4' => _("Credit Notes"),
		'5' => _("Delivery Notes")
	);
	echo array_selector($name, $selected, $allocs);
	echo "</td>\n";
}

function supp_allocations_list_cell($name, $selected=null)
{
	global $all_items;

	echo "<td>\n";
	$allocs = array(
		$all_items=>_("All Types"),
		'1'=> _("Invoices"),
		'2'=> _("Overdue Invoices"),
		'3' => _("Payments"),
		'4' => _("Credit Notes"),
		'5' => _("Overdue Credit Notes")
	);
	echo array_selector($name, $selected, $allocs);
	echo "</td>\n";
}

//12102019::Feature#57::v3 Enhancement - Generate outpass on returning items received against purchase order. - Rejection
function supp_transactions_list_cell($name, $selected=null)
{
	global $all_items;

	echo "<td>\n";
	$allocs = array(
		$all_items=>_("All Types"),
		'6'=> _("GRNs"),
	    '7'=> _("GRN Returns"),
	    '8'=> _("GRN Replacement"),
		'1'=> _("Invoices"),
		'2'=> _("Overdue Invoices"),
		'3' => _("Payments"),
		'4' => _("Credit Notes"),
		'5' => _("Overdue Credit Notes")
	);

	echo array_selector($name, $selected, $allocs);
	echo "</td>\n";
}

//YIS::Added::27032017-Ticket#222-Workflow implementation
//26052017::Ticket#281-Associate Service order to Workflow approval
//18062017::Ticket#303-Work order in inbox for approval
//21092017::Ticket#417-Ability to validate and approve/reject a service order issue.
//28082019::Feature#2::Material Tracking
//02092019::Feature#100::Inventory Transfer
//16092019::Feature#101::v3 Enhancement - Packing & Stuffing
//15102019::Feature#57: Purchase Return & Rejection Return
//31052020::Feature #266 - Show printer button for out pass only after approval for Service order delivery
function wf_transactions_list_cells($label, $name, $selected=null)
{
    global $all_items;

    if ($label != null)
        label_cell($label);

        echo "<td>\n";
        $allocs = array(
                $all_items=>_("All Types"),
                '32'=>_("Sales Quotation"),
                '30'=>_("Sales Orders"),
                '10'=> _("Sales Invoices"),
                '13'=> _("Customer Deliveries"),
                '11' => _("Customer Credit Notes"),
                '18' => _("Purchase Orders"),
                '25' => _("Purchase Deliveries"),
                '20' => _("Purchase Invoices"),
                '22' => _("Supplier Payments"),
                '21' => _("Supplier Debit Notes"),
                '26' => _("Work Order"),
                '47' => _("Service Order"),
                '48' => _("Service Order Receipt"),
                '49' => _("Service Order Issue"),
            '62' => _("Service Order Delivery"),
            '14' => _("Issue Material "),
            '19' => _("Send Location Transfer "),
            '44' => _("Stuffing Order"),
            '69' => _("GRN Returns"),
            '70' => _("GRN Replace")
        );

        echo array_selector($name, $selected, $allocs);
        echo "</td>\n";
}

//YIS::Added::27032017::Ticket#222-Workflow implementation
function wf_transactions_status_cells($label, $name, $selected=null)
{
    global $all_items;

    if ($label != null)
        label_cell($label);

        echo "<td>\n";
        $allocs = array(
                ST_WF_OPEN=>_("Open"),
                ST_WF_CLOSE=> _("Close"),
                ST_WF_REJECT=> _("Reject"),
                ST_WF_APPROVE => _("Approve"),
                ST_WF_RETURN => _("Return")
        );
        
        echo array_selector($name, $selected, $allocs);
        echo "</td>\n";
}


function policy_list_cells($label, $name, $selected=null)
{
	if ($label != null)
		label_cell($label);
	echo "<td>\n";
	echo array_selector($name, $selected,
				array( '' => _("Automatically put balance on back order"),
			 		'CAN' => _("Cancel any quantites not delivered")) );
	echo "</td>\n";
}

function policy_list_row($label, $name, $selected=null)
{
	echo "<tr><td class='label'>$label</td>";
	policy_list_cells(null, $name, $selected);
	echo "</tr>\n";
}

function credit_type_list_cells($label, $name, $selected=null, $submit_on_change=false)
{
	if ($label != null)
		label_cell($label);
	echo "<td>\n";
	echo array_selector($name, $selected,
				array( 'Return' => _("Items Returned to Inventory Location"),
			 		'WriteOff' => _("Items Written Off")),
				array( 'select_submit'=> $submit_on_change ) );
	echo "</td>\n";
}

function credit_type_list_row($label, $name, $selected=null, $submit_on_change=false)
{
	echo "<tr><td class='label'>$label</td>";
	credit_type_list_cells(null, $name, $selected, $submit_on_change);
	echo "</tr>\n";
}

function number_list($name, $selected, $from, $to, $no_option=false)
{
	$items = array();
	for ($i = $from; $i <= $to; $i++)
		$items[$i] = "$i";

	return array_selector($name, $selected, $items,
				array(	'spec_option' => $no_option,
						'spec_id' => ALL_NUMERIC) );
}

function number_list_cells($label, $name, $selected, $from, $to, $no_option=false)
{
	if ($label != null)
		label_cell($label);
	echo "<td>\n";
	echo number_list($name, $selected, $from, $to, $no_option);
	echo "</td>\n";
}

function number_list_row($label, $name, $selected, $from, $to, $no_option=false)
{
	echo "<tr><td class='label'>$label</td>";
	echo number_list_cells(null, $name, $selected, $from, $to, $no_option);
	echo "</tr>\n";
}

function print_profiles_list_row($label, $name, $selected_id=null, $spec_opt=false,
	$submit_on_change=true)
{
	$sql = "SELECT profile FROM ".TB_PREF."print_profiles"
		." GROUP BY profile";
	$result = db_query($sql, 'cannot get all profile names');
	$profiles = array();
	while($myrow=db_fetch($result)) {
		$profiles[$myrow['profile']] = $myrow['profile'];
	}

	echo "<tr>";
	if ($label != null)
		echo "<td class='label'>$label</td>\n";
	echo "<td>";

	echo array_selector($name, $selected_id, $profiles,
		array( 'select_submit'=> $submit_on_change,
			'spec_option'=>$spec_opt,
			'spec_id' => ''
		 ));

	echo "</td></tr>\n";
}

function printers_list($name, $selected_id=null, $spec_opt=false, $submit_on_change=false)
{
	static $printers; // query only once for page display

	if (!$printers) {
		$sql = "SELECT id, name, description FROM ".TB_PREF."printers";
		$result = db_query($sql, 'cannot get all printers');
		$printers = array();
		while($myrow=db_fetch($result)) {
			$printers[$myrow['id']] = $myrow['name'].'&nbsp;-&nbsp;'.$myrow['description'];
		}
	}
	return array_selector($name, $selected_id, $printers,
		array( 'select_submit'=> $submit_on_change,
			'spec_option'=>$spec_opt,
			'spec_id' => ''
		 ));
}

//------------------------------------------------------------------------------------------------

function quick_entries_list($name, $selected_id=null, $type=null, $submit_on_change=false)
{
	$where = false;
	$sql = "SELECT id, description FROM ".TB_PREF."quick_entries";
	if ($type != null)
		$sql .= " WHERE type=$type";

	return combo_input($name, $selected_id, $sql, 'id', 'description',
		array(
			'spec_id' => '',
			'order' => 'description',
			'select_submit'=> $submit_on_change,
			'async' => false
		) );

}

function quick_entries_list_cells($label, $name, $selected_id=null, $type, $submit_on_change=false)
{
	if ($label != null)
		echo "<td>$label</td>\n";
	echo "<td>";
	echo quick_entries_list($name, $selected_id, $type, $submit_on_change);
	echo "</td>";
}

function quick_entries_list_row($label, $name, $selected_id=null, $type, $submit_on_change=false)
{
	echo "<tr><td class='label'>$label</td>";
	quick_entries_list_cells(null, $name, $selected_id, $type, $submit_on_change);
	echo "</tr>\n";
}


function quick_actions_list_row($label, $name, $selected_id=null, $submit_on_change=false)
{
	global $quick_actions;

	echo "<tr><td class='label'>$label</td><td>";
	echo array_selector($name, $selected_id, $quick_actions,
		array(
			'select_submit'=> $submit_on_change
		) );
	echo "</td></tr>\n";
}

function quick_entry_types_list_row($label, $name, $selected_id=null, $submit_on_change=false)
{
	global $quick_entry_types;

	echo "<tr><td class='label'>$label</td><td>";
	echo array_selector($name, $selected_id, $quick_entry_types,
		array(
			'select_submit'=> $submit_on_change
			) );
	echo "</td></tr>\n";
}

function record_status_list_row($label, $name) {
	return yesno_list_row($label, $name, null, 	_('Inactive'), _('Active'));
}

//12082019::Feature#99:V3 Enhancement - Material Tracking
function return_status_list_cells($label, $name, $selected_id=null,$all_option=false, $submit_on_change=false){
    return yesno_list_cells($label, $name, null, 	_('Yes'), _('No'));
}
//12082019::Feature#2::Material Tracking
function third_party_loc_list_cells($label, $name, $selected_id=null,$all_option=false, $submit_on_change=false){
    return yesno_list_cells($label, $name, null, 	_('Yes'), _('No'));
}

function class_types_list_row($label, $name, $selected_id=null, $submit_on_change=false)
{
	global $class_types;

	echo "<tr><td class='label'>$label</td><td>";
	echo array_selector($name, $selected_id, $class_types,
		array(
			'select_submit'=> $submit_on_change
		) );
	echo "</td></tr>\n";
}

//------------------------------------------------------------------------------------------------

function security_roles_list($name, $selected_id=null, $new_item=false, $submit_on_change=false,
	$show_inactive = false)
{
	global $all_items;

	$sql = "SELECT id, role, inactive FROM ".TB_PREF."security_roles";

return combo_input($name, $selected_id, $sql, 'id', 'description',
	array(
		'spec_option'=>$new_item ? _("New role") : false,
		'spec_id' => '',
		'select_submit'=> $submit_on_change,
		'show_inactive' => $show_inactive
	) );
}

function security_roles_list_cells($label, $name, $selected_id=null, $new_item=false, $submit_on_change=false,
	$show_inactive = false)
{
	if ($label != null)
		echo "<td>$label</td>\n";
	echo "<td>";
	echo security_roles_list($name, $selected_id, $new_item, $submit_on_change, $show_inactive);
	echo "</td>\n";
}

function security_roles_list_row($label, $name, $selected_id=null, $new_item=false, $submit_on_change=false,
	$show_inactive = false)
{
	echo "<tr><td class='label'>$label</td>";
	security_roles_list_cells(null, $name, $selected_id, $new_item, $submit_on_change, $show_inactive);
	echo "</tr>\n";
}

function tab_list_row($label, $name, $selected_id=null)
{
	global $installed_extensions;

	$tabs = array();
	foreach ($_SESSION['App']->applications as $app) {
		$tabs[$app->id] = access_string($app->name, true);
	}
	echo "<tr>\n";
	echo "<td class='label'>$label</td><td>\n";
	echo array_selector($name, $selected_id, $tabs);
	echo "</td></tr>\n";
}

//-----------------------------------------------------------------------------------------------

function tag_list($name, $height, $type, $multi=false, $all=false, $spec_opt = false)
{
	// Get tags
	global $path_to_root;
	include_once($path_to_root . "/admin/db/tags_db.inc");
	$results = get_tags($type, $all);

	while ($tag = db_fetch($results))
		$tags[$tag['id']] = $tag['name'];

	if (!isset($tags)) {
		$tags[''] = $all ? _("No tags defined.") : _("No active tags defined.");
		$spec_opt = false;
	}
	return array_selector($name, null, $tags,
		array(
			'multi' => $multi,
			'height' => $height,
			'spec_option'=> $spec_opt,
			'spec_id' => -1,
		) );
}

function tag_list_cells($label, $name, $height, $type, $mult=false, $all=false, $spec_opt = false)
{
	if ($label != null)
		echo "<td>$label</td>\n";
	echo "<td>\n";
	echo tag_list($name, $height, $type, $mult, $all, $spec_opt);
	echo "</td>\n";

}

function tag_list_row($label, $name, $height, $type, $mult=false, $all=false, $spec_opt = false)
{
	echo "<tr><td class='label'>$label</td>";
	tag_list_cells(null, $name, $height, $type, $mult, $all, $spec_opt);
	echo "</tr>\n";
}

//---------------------------------------------------------------------------------------------
//	List of sets of active extensions
//
function extset_list($name, $value=null, $submit_on_change=false)
{
	global $db_connections;

	$items = array();
	foreach ($db_connections as $comp)
		$items[] = sprintf(_("Activated for '%s'"), $comp['name']);
	return array_selector( $name, $value, $items,
		array(
			'spec_option'=> _("Available and/or installed"),
			'spec_id' => -1,
			'select_submit'=> $submit_on_change,
			'async' => true
		));
}

function crm_category_types_list($name, $selected_id=null, $filter=array(), $submit_on_change=true)
{

	$sql = "SELECT id, name, type, inactive FROM ".TB_PREF."crm_categories";

	$multi = false;
	$groups = false;
	$where = array();
	if (@$filter['class']) {
		$where[] = 'type='.db_escape($filter['class']);
	} else
		$groups = 'type';
	if (@$filter['subclass']) $where[] = 'action='.db_escape($filter['subclass']);
	if (@$filter['entity']) $where[] = 'entity_id='.db_escape($filter['entity']);
	if (@$filter['multi']) { // contact category selector for person
		$multi = true;
	}

	return combo_input($name, $selected_id, $sql, 'id', 'name',
	 	array(
	 		'multi' => $multi,
	 		'height' => $multi ? 5:1,
			'category' => $groups,
	 		'select_submit'=> $submit_on_change,
 			'async' => true,
 			'where' => $where
	 	));
}

function crm_category_types_list_row($label, $name, $selected_id=null, $filter=array(), $submit_on_change=true)
{
	echo "<tr><td class='label'>$label</td><td>";
	echo crm_category_types_list($name, $selected_id, $filter, $submit_on_change);
	echo "</td></tr>\n";
}

function payment_type_list_row($label, $name, $selected_id=null, $submit_on_change=false)
{
	global $pterm_types;

	echo "<tr><td class='label'>$label</td><td>";
	echo array_selector($name, $selected_id, $pterm_types,
		array(
			'select_submit'=> $submit_on_change
		) );
	echo "</td></tr>\n";
}

function coa_list_row($label, $name, $value=null)
{
	global $path_to_root, $installed_extensions;

	$path = $path_to_root.'/sql/';
	$coas = array();
	$sqldir = opendir($path);
	while (false !== ($fname = readdir($sqldir)))
	{
		if (is_file($path.$fname) && substr($fname,-4)=='.sql' && @($fname[2] == '_'))
		{
			$ext = array_search_value($fname, $installed_extensions, 'sql');
			if ($ext!=null) {
				$descr = $ext['name'];
			} elseif ($fname == 'en_US-new.sql') { // two standard COAs
				$descr = _("Standard new company American COA (4 digit)");
			} elseif ($fname == 'en_US-demo.sql') {
				$descr = _("Standard American COA (4 digit) with demo data");
			} else
				$descr = $fname;

			$coas[$fname] =  $descr;
		}
	}
	ksort($coas);

	echo "<tr><td class='label'>$label</td>\n<td>";
	echo array_selector( $name, $value, $coas );
	echo "</td></tr>\n";
}

function payment_services($name)
{
	global $payment_services;

	$services = array_combine(array_keys($payment_services), array_keys($payment_services));

	return array_selector($name, null, $services, array(
			'spec_option'=> _("No payment Link"),
			'spec_id' => '',
		));
}

/*
 * HRM specific module starts here
 */

//---------------------------------------------------------------------------------------------------
function hrm_department_list($name, $selected_id=null, $all_option=false, $submit_on_change=false,
		$show_inactive = false)
{
	global $all_items;

	$sql = "SELECT id, description, inactive FROM ".TB_PREF."hrm_department";

	return combo_input($name, $selected_id, $sql, 'id', 'description',
			array(
					'spec_option' => $all_option===true ?  _("All Items") : $all_option,
					'spec_id' => '',
					'select_submit'=> $submit_on_change,
					'show_inactive' => $show_inactive
			) );
}
function hrm_department_list_cells($label, $name, $selected_id=null, $all_option=false, $submit_on_change=false,
		$show_inactive = false)
{
	if ($label != null)
		echo "<td>$label</td>\n";
	echo "<td>";
	echo hrm_department_list($name, $selected_id, $all_option, $submit_on_change, $show_inactive);
	echo "</td>\n";
}
function hrm_department_list_row($label, $name, $selected_id=null, $all_option=false, $submit_on_change=false,
		$show_inactive = false)
{
	echo "<tr><td class='label'>$label</td>";
	hrm_department_list_cells(null, $name, $selected_id, $all_option, $submit_on_change, $show_inactive);
	echo "</tr>\n";
}

//---------------------------------------------------------------------------------------------------
function hrm_designation_list($name, $selected_id=null, $all_option=false, $submit_on_change=false,
		$show_inactive = false)
{
	global $all_items;

	$sql = "SELECT id, description, inactive FROM ".TB_PREF."emp_designation";

	return combo_input($name, $selected_id, $sql, 'id', 'description',
			array(
					'spec_option' => $all_option===true ?  _("All Items") : $all_option,
					'spec_id' => '',
					'select_submit'=> $submit_on_change,
					'show_inactive' => $show_inactive
			) );
}
function hrm_designation_list_cells($label, $name, $selected_id=null, $all_option=false, $submit_on_change=false,
		$show_inactive = false)
{
	if ($label != null)
		echo "<td>$label</td>\n";
	echo "<td>";
	echo hrm_designation_list($name, $selected_id, $all_option, $submit_on_change, $show_inactive);
	echo "</td>\n";
}
function hrm_designation_list_row($label, $name, $selected_id=null, $all_option=false, $submit_on_change=false,
		$show_inactive = false)
{
	echo "<tr><td class='label'>$label</td>";
	hrm_designation_list_cells(null, $name, $selected_id, $all_option, $submit_on_change, $show_inactive);
	echo "</tr>\n";
}

//---------------------------------------------------------------------------------------------------
//YIS::Added::18022016::Select grade
function hrm_grade_list($name, $selected_id=null, $all_option=false, $submit_on_change=false,
		$show_inactive = false)
{
	global $all_items;

	$sql = "SELECT id, grade_description, inactive FROM ".TB_PREF."hrm_grade";

	return combo_input($name, $selected_id, $sql, 'id', 'grade_description',
			array(
					'spec_option' => $all_option===true ?  _("All Items") : $all_option,
					'spec_id' => '',
					'select_submit'=> $submit_on_change,
					'show_inactive' => $show_inactive
			) );
}
//YIS::Added::08022016::Select grade
function hrm_grade_list_cells($label, $name, $selected_id=null, $all_option=false, $submit_on_change=false,
		$show_inactive = false)
{
	if ($label != null)
		echo "<td>$label</td>\n";
	echo "<td>";
	echo hrm_grade_list($name, $selected_id, $all_option, $submit_on_change, $show_inactive);
	echo "</td>\n";
}
//YIS::Added::08022016::Select grade
function hrm_grade_list_row($label, $name, $selected_id=null, $all_option=false, $submit_on_change=false,
		$show_inactive = false)
{
	echo "<tr><td class='label'>$label</td>";
	hrm_grade_list_cells(null, $name, $selected_id, $all_option, $submit_on_change, $show_inactive);
	echo "</tr>\n";
}

/*
 * YIS::Added::07012015
 * Employee lookup
 */

function employee_list($name, $selected_id=null, $all_option=false, $submit_on_change=false,
		$show_inactive = false)
{
	global $all_items;
	
	$sql = $sql = "SELECT empl_id, concat('(', empl_code, ') ', empl_name) FROM ".TB_PREF."employee";
	return combo_input($name, $selected_id, $sql, 'empl_id', 'empl_name',
			array(
					'format' => '_format_empl',
					'spec_option' => $all_option===true ?  _("All Items") : $all_option,
					'spec_id' => '',
					'select_submit'=> $submit_on_change,
					'show_inactive' => $show_inactive
			) );
}

function _format_empl($row){
	return ( $row[0] . "&nbsp;-&nbsp;" ) . $row[1];
}

function employee_list_cells($label, $name, $selected_id=null, $all_option=false, $submit_on_change=false, $all=false, $editkey = false){
	if ($label != null)
		echo "<td>$label</td>\n";
	echo "<td nowrap>";
	echo employee_list($name, $selected_id, $all_option, $submit_on_change,	array('cells'=>true, 'show_inactive'=>$all), $editkey);
	echo "</td>\n";
}

function employee_list_row($label, $name, $selected_id=null, $all_option = false,
		$submit_on_change=false, $all=false, $editkey = false)
{
	echo "<tr><td class='label'>$label</td><td>";
	echo employee_list($name, $selected_id, $all_option, $submit_on_change,
			$all, $editkey);
	echo "</td></tr>\n";
}

//----------------------------------------------------------------------------------------------
global $hrm_months_list, $hrm_year_list;

$hrm_months_list = array(
		1 => _('January'),
		2 => _('February'),
		3 => _('March '),
		4 => _('April'),
		5 => _('May'),
		6 => _('June'),
		7 => _('July'),
		8 => _('August'),
		9 => _('September'),
		10 => _('October'),
		11 => _('November'),
		12 => _('December')
);

function  hrm_months_list($label, $name, $selected_id=null, $submit_on_change=false, $disabled=false) {
	global $hrm_months_list;

	echo "<td class='label'>$label</td><td>";
	$options = array(
			'select_submit'=> $submit_on_change,
			'disabled' => $disabled
	);
	echo array_selector($name, $selected_id, $hrm_months_list, $options);
	echo "</td>\n";
}



$hrm_year_list = array(
		2015 => _('2015'),
		2016 => _('2016'),
		2017 => _('2017'),
		2018 => _('2018'),
		2019 => _('2019'),
		2020 => _('2020'),
		2021 => _('2021'),
		2022 => _('2022'),
		2023 => _('2023'),
		2024 => _('2024'),
		2025 => _('2025'),
		2026 => _('2026'),
		2027 => _('2027'),
		2028 => _('2028'),
		2029 => _('2029'),
		2030 => _('2030'),
);

function  hrm_year_list($label, $name, $selected_id=null, $submit_on_change=false, $disabled=false) {
	global $hrm_year_list;

	echo "<td class='label'>$label</td><td>";
	$options = array(
			'select_submit'=> $submit_on_change,
			'disabled' => $disabled
	);
	echo array_selector($name, $selected_id, $hrm_year_list, $options);
	echo "</td>\n";
}

//YIS Additions
function users_id_list_cells($label, $name, $selected_id=null, $submit_on_change=false, $spec_opt=true)
{
    $where = false;
    $sql = " SELECT id, real_name FROM ".TB_PREF."users";
    
    if ($label != null)
        echo "<td>$label</td>\n";
        echo "<td>";
        
        echo combo_input($name, $selected_id, $sql, 'id', 'real_name',
                array(
                        'spec_option' => $spec_opt===true ?_("All users") : $spec_opt,
                        'spec_id' => '',
                        'order' => 'real_name',
                        'select_submit'=> $submit_on_change,
                        'async' => false
                ) );
        echo "</td>";
}

function audittrail_action_list($name, $value=null, $submit_on_change = false)
{
    global $audit_actions_array;
    
    return array_selector($name, $value, $audit_actions_array,
            array(
                    'spec_option'=> 'ALL',
                    'spec_id' => ALL_NUMERIC,
                    'select_submit'=> $submit_on_change,
                    'async' => true,
            )
            );
}

function audittrail_action_list_cells($label, $name, $value=null, $submit_on_change=false)
{
    if ($label != null)
        echo "<td>$label</td>\n";
        echo "<td>";
        echo audittrail_action_list($name, $value, $submit_on_change);
        echo "</td>\n";
}
//------------------------------------------------------------------------------------------------
//24012018:Ticket#562: Save Return Reason & Print Service Order Returns
function return_types_list($name, $selected_id=null, $submit_on_change = false)
{
    global $return_reasons_array;
    
    return array_selector($name, $selected_id, $return_reasons_array,
            array( 'select_submit'=> $submit_on_change, 'async' => true ) );
}

function return_types_list_row($label, $name, $selected_id=null)
{
    echo "<tr><td class='label'>$label</td><td>\n";
    echo return_types_list($name, $selected_id);
    echo "</td></tr>\n";
}

function return_types_list_cells($label, $name, $value=null, $submit_on_change=false)
{
    if ($label != null)
        echo "<td>$label</td>\n";
        echo "<td>";
        echo return_types_list($name, $value, $submit_on_change);
        echo "</td>\n";
}

//########################################### adding payroll section    ##############################


function stock_all_items_list_row($label, $name, $selected_id=null,
		$all_option=false, $submit_on_change=false)
{
	echo "<tr><td class='label'>$label</td>";
	stock_all_items_list_cells(null, $name, $selected_id, $all_option, $submit_on_change);
	echo "</tr>\n";
}
function stock_all_items_list_cells($label, $name, $selected_id=null,
		$all_option=false, $submit_on_change=false)
{
	if ($label != null)
		echo "<td>$label</td>\n";
		echo "<td>";
		echo stock_all_items_list($name, $selected_id, $all_option, $submit_on_change);
		echo "</td>\n";
}
function stock_all_items_list($name, $selected_id=null,
		$all_option=false, $submit_on_change=false)
{
	return stock_items_list($name, $selected_id, $all_option, $submit_on_change);
}
// function stock_all_items_list($name, $selected_id=null,
// 		$all_option=false, $submit_on_change=false)
// {
// 	return stock_items_list($name, $selected_id, $all_option, $submit_on_change);
// }
function responsibility_list_row($label, $name, $selected_id=null, $all_option=false, $submit_on_change=false,
		$show_inactive = false)
{
	echo "<tr><td class='label'>$label</td>";
	responsibility_list_cells(null, $name, $selected_id, $all_option, $submit_on_change, $show_inactive);
	echo "</tr>\n";
}
function responsibility_list_cells($label, $name, $selected_id=null, $all_option=false, $submit_on_change=false,
		$show_inactive = false)
{
	if ($label != null)
		echo "<td>$label</td>\n";
		echo "<td>";
		echo responsibility_list($name, $selected_id, $all_option, $submit_on_change, $show_inactive);
		echo "</td>\n";
}
function responsibility_list($name, $selected_id=null, $all_option=false, $submit_on_change=false,
		$show_inactive = false)
{
	global $all_items;
	
	$sql = "SELECT id, description, inactive FROM ".TB_PREF."job_responsibilities";
	return combo_input($name, $selected_id, $sql, 'id', 'description',
			array(
					'spec_option' => $all_option===true ?  _("All Items") : $all_option,
					'spec_id' => '',
					'select_submit'=> $submit_on_change,
					'show_inactive' => $show_inactive
			) );
}
function responsibility_type_list_cells($label, $name, $selected_id=null, $all_option=false, $submit_on_change=false,
		$show_inactive = false)
{
	if ($label != null)
		echo "<td>$label</td>\n";
		echo "<td>";
		echo responsibility_type_list($name, $selected_id, $all_option, $submit_on_change, $show_inactive);
		echo "</td>\n";
}
function responsibility_type_list($name, $selected_id=null, $all_option=false, $submit_on_change=false,
		$show_inactive = false)
{
	global $all_items;
	
	$sql = "SELECT id, description, inactive FROM ".TB_PREF."responsibility_types";
	return combo_input($name, $selected_id, $sql, 'id', 'description',
			array(
					'spec_option' => $all_option===true ?  _("All Items") : $all_option,
					'spec_id' => '',
					'select_submit'=> $submit_on_change,
					'show_inactive' => $show_inactive
			) );
}

function wagetype_list($name, $selected_id=null, $all_option=false, $submit_on_change=false,
		$show_inactive = false)
{
	global $all_items;
	
	$sql = "SELECT id, description, inactive FROM ".TB_PREF."wage_types";
	return combo_input($name, $selected_id, $sql, 'id', 'description',
			array(
					'spec_option' => $all_option===true ?  _("All Items") : $all_option,
					'spec_id' => '',
					'select_submit'=> $submit_on_change,
					'show_inactive' => $show_inactive
			) );
}
//YIS::Added::29122016::Ticket#137::HCM&Payroll Enhancements
function wagetype_list_cells($label, $name, $selected_id=null, $all_option=false, $submit_on_change=false,
		$show_inactive = false)
{
	if ($label != null)
		echo "<td>$label</td>\n";
		echo "<td>";
		echo wagetype_list($name, $selected_id, $all_option, $submit_on_change, $show_inactive);
		echo "</td>\n";
}
//YIS::Added::29122016::Ticket#137::HCM&Payroll Enhancements
function wagetype_list_row($label, $name, $selected_id=null, $all_option=false, $submit_on_change=false,
		$show_inactive = false)
{
	echo "<tr><td class='label'>$label</td>";
	wagetype_list_cells(null, $name, $selected_id, $all_option, $submit_on_change, $show_inactive);
	echo "</tr>\n";
}

function advance_payment_list($name, $selected_id=null, $all_option=false, $submit_on_change=false,
		$show_inactive = false)
{
	global $all_items;
	
	$sql = "SELECT id, description, inactive FROM ".TB_PREF."advance_payment_types";
	return combo_input($name, $selected_id, $sql, 'id', 'description',
			array(
					'spec_option' => $all_option===true ?  _("All Items") : $all_option,
					'spec_id' => '',
					'select_submit'=> $submit_on_change,
					'show_inactive' => $show_inactive
			) );
}
//YIS::Added::17012017::Ticket#137::HCM&Payroll Enhancements
function advance_payment_list_cells($label, $name, $selected_id=null, $all_option=false, $submit_on_change=false,
		$show_inactive = false)
{
	if ($label != null)
		echo "<td>$label</td>\n";
		echo "<td>";
		echo advance_payment_list($name, $selected_id, $all_option, $submit_on_change, $show_inactive);
		echo "</td>\n";
}
//YIS::Added::17012017::Ticket#137::HCM&Payroll Enhancements
function advance_payment_list_row($label, $name, $selected_id=null, $all_option=false, $submit_on_change=false,
		$show_inactive = false)
{
	echo "<tr><td class='label'>$label</td>";
	advance_payment_list_cells(null, $name, $selected_id, $all_option, $submit_on_change, $show_inactive);
	echo "</tr>\n";
}
global $weeks_list, $months_list, $year_list;

$weeks_list = array(
		1 => _('Week 1'),
		2 => _('Week 2'),
		3 => _('Week 3'),
		4 => _('Week 4'),
		5 => _('Week 5'),
		6 => _('Week 6'),
		7 => _('Week 7'),
		8 => _('Week 8'),
		9 => _('Week 9'),
		10 => _('Week 10'),
		11 => _('Week 11'),
		12 => _('Week 12'),
		13 => _('Week 13'),
		14 => _('Week 14'),
		15 => _('Week 15'),
		16 => _('Week 16'),
		17 => _('Week 17'),
		18 => _('Week 18'),
		19 => _('Week 19'),
		20 => _('Week 20'),
		21 => _('Week 21'),
		22 => _('Week 22'),
		23 => _('Week 23'),
		24 => _('Week 24'),
		25 => _('Week 25'),
		26 => _('Week 26'),
		27 => _('Week 27'),
		28 => _('Week 28'),
		29 => _('Week 29'),
		30 => _('Week 30'),
		31 => _('Week 31'),
		32 => _('Week 32'),
		33 => _('Week 33'),
		34 => _('Week 34'),
		35 => _('Week 35'),
		36 => _('Week 36'),
		37 => _('Week 37'),
		38 => _('Week 38'),
		39 => _('Week 39'),
		40 => _('Week 40'),
		41 => _('Week 41'),
		42 => _('Week 42'),
		43 => _('Week 43'),
		44 => _('Week 44'),
		45 => _('Week 45'),
		46 => _('Week 46'),
		47 => _('Week 47'),
		48 => _('Week 48'),
		49 => _('Week 49'),
		50 => _('Week 50'),
		51 => _('Week 51'),
		52 => _('Week 52'),
		53 => _('Week 53'),
		54 => _('Week 54')
);

$months_list = array(
		1 => _('January'),
		2 => _('February'),
		3 => _('March '),
		4 => _('April'),
		5 => _('May'),
		6 => _('June'),
		7 => _('July'),
		8 => _('August'),
		9 => _('September'),
		10 => _('October'),
		11 => _('November'),
		12 => _('December')
);

$year_list = array(
		2015 => _('2015'),
		2016 => _('2016'),
		2017 => _('2017'),
		2018 => _('2018'),
		2019 => _('2019'),
		2020 => _('2020'),
		2021 => _('2021'),
		2022 => _('2022'),
		2023 => _('2023'),
		2024 => _('2024'),
		2025 => _('2025'),
		2026 => _('2026'),
		2027 => _('2027'),
		2028 => _('2028'),
		2029 => _('2029'),
		2030 => _('2030'),
);

function  weeks_list($label, $name, $selected_id=null, $submit_on_change=false, $disabled=false) {
	global $weeks_list;
	
	echo "<td class='label'>$label</td><td>";
	$options = array(
			'select_submit'=> $submit_on_change,
			'disabled' => $disabled
	);
	echo array_selector($name, $selected_id, $weeks_list, $options);
	echo "</td>\n";
}

function  months_list($label, $name, $selected_id=null, $submit_on_change=false, $disabled=false) {
	global $months_list;
	
	echo "<td class='label'>$label</td><td>";
	$options = array(
			'select_submit'=> $submit_on_change,
			'disabled' => $disabled
	);
	echo array_selector($name, $selected_id, $months_list, $options);
	echo "</td>\n";
}

function  year_list($label, $name, $selected_id=null, $submit_on_change=false, $disabled=false) {
	global $year_list;
	
	echo "<td class='label'>$label</td><td>";
	$options = array(
			'select_submit'=> $submit_on_change,
			'disabled' => $disabled
	);
	echo array_selector($name, $selected_id, $year_list, $options);
	echo "</td>\n";
}
function employee_type_list_row($label, $name, $selected_id=null, $all_option=false, $submit_on_change=false,
		$show_inactive = false)
{
	echo "<tr><td class='label'>$label</td>";
	employee_type_list_cells(null, $name, $selected_id, $all_option, $submit_on_change, $show_inactive);
	echo "</tr>\n";
}
function employee_type_list_cells($label, $name, $selected_id=null, $all_option=false, $submit_on_change=false,
		$show_inactive = false)
{
	if ($label != null)
		echo "<td>$label</td>\n";
		echo "<td>";
		echo employee_type_list($name, $selected_id, $all_option, $submit_on_change, $show_inactive);
		echo "</td>\n";
}
function employee_type_list($name, $selected_id=null, $all_option=false, $submit_on_change=false,
		$show_inactive = false)
{
	global $all_items;
	
	$sql = "SELECT id, description, inactive FROM ".TB_PREF."emp_types";
	
	return combo_input($name, $selected_id, $sql, 'id', 'description',
			array(
					'spec_option' => $all_option===true ?  _("All Items") : $all_option,
					'spec_id' => '',
					'select_submit'=> $submit_on_change,
					'show_inactive' => $show_inactive
			) );
}
function responsibility_type_list_row($label, $name, $selected_id=null, $all_option=false, $submit_on_change=false,
		$show_inactive = false)
{
	echo "<tr><td class='label'>$label</td>";
	responsibility_type_list_cells(null, $name, $selected_id, $all_option, $submit_on_change, $show_inactive);
	echo "</tr>\n";
}

function add_deduct_list_row($label, $name) {
	return yesno_list_row($label, $name, null, 	_('Add'), _('Deduct'));
}

function contribution_list_row($label, $name,$submit_on_change) {
	return yesno_list_row($label, $name, null, 	_('Employer'), _('Employee'),$submit_on_change);
}

function job_list($name, $selected_id=null, $spec_opt=false, $submit_on_change=false)
{
	$sql = "SELECT id, description, inactive FROM ".TB_PREF."job_responsibilities";
	return combo_input($name, $selected_id, $sql, 'id', 'description',
			array(
					'spec_option' => $spec_opt===true ?  _("All jobs") : $spec_opt,
					'spec_id' => '',
					'select_submit'=> $submit_on_change,
					'show_inactive' => $show_inactive
			) );
}

function job_list_cells($label, $name, $selected_id=null, $spec_opt=false, $submit_on_change=false)
{
	if ($label != null)
		echo "<td>$label</td>\n";
		echo "<td>";
		echo job_list($name, $selected_id, $spec_opt, $submit_on_change);
		echo "</td>\n";
}

function job_list_row($label, $name, $selected_id=null, $spec_opt=false, $submit_on_change=false)
{
	echo "<tr><td class='label'>$label</td>";
	job_list_cells(null, $name, $selected_id, $spec_opt, $submit_on_change);
	echo "</tr>\n";
}
//==========================
function payment_mode_list($name, $selected_id=null)
{
	global $pr_types_array;
	
	return array_selector($name, $selected_id, $pr_types_array);
}

function payment_mode_list_cells($label, $name, $selected_id=null)
{
	if ($label != null)
		echo "<td>$label</td>\n";
		echo "<td>";
		echo payment_mode_list($name, $selected_id);
		echo "</td>\n";
}

function payment_mode_list_row($label, $name, $selected_id=null)
{
	echo "<tr><td class='label'>$label</td>";
	payment_mode_list_cells(null, $name, $selected_id);
	echo "</tr>\n";
}

//-------------------------- units-----------
function units_list($name, $selected_id=null)
{
	global $ts_units_array;
	
	return array_selector($name, $selected_id, $ts_units_array);
}

function units_list_cells($label, $name, $selected_id=null)
{
	if ($label != null)
		echo "<td>$label</td>\n";
		echo "<td>";
		echo units_list($name, $selected_id);
		echo "</td>\n";
}

function units_list_row($label, $name, $selected_id=null)
{
	echo "<tr><td class='label'>$label</td>";
	units_list_cells(null, $name, $selected_id);
	echo "</tr>\n";
}

function month_list($name, $selected_id=null)
{
    global $ea_month_array;
    
    return array_selector($name, $selected_id, $ea_month_array);
}

function month_list_cells($label, $name, $selected_id=null)
{
    if ($label != null)
        echo "<td>$label</td>\n";
        echo "<td>";
        echo month_list($name, $selected_id);
        echo "</td>\n";
}

function month_list_row($label, $name, $selected_id=null)
{
    echo "<tr><td class='label'>$label</td>";
    month_list_cells(null, $name, $selected_id);
    echo "</tr>\n";
}

//19022019::Ticket#948: Payroll Implementation
function payout_frequency_list($name, $selected_id=null, $spec_opt=false, $submit_on_change=false)
{
    global $payout_frequency;
    
    return array_selector($name, $selected_id, $payout_frequency,
            array(
                    'spec_option'=> $spec_opt,
                    'spec_id' => ALL_NUMERIC,
                    'select_submit'=> $submit_on_change,
                    'async' => false,
            )
    );
}

function payout_frequency_list_cells($label, $name, $selected_id=null, $spec_opt=false, $submit_on_change=false)
{
    if ($label != null)
        echo "<td>$label</td>\n";
        echo "<td>";
        echo payout_frequency_list($name, $selected_id, $spec_opt, $submit_on_change);
        echo "</td>\n";
}

function payout_frequency_list_row($label, $name, $selected_id=null, $spec_opt=false, $submit_on_change=false)
{
    echo "<tr><td class='label'>$label</td>";
    payout_frequency_list_cells(null, $name, $selected_id, $spec_opt, $submit_on_change);
    echo "</tr>\n";
}

//19022019::Ticket#948: Payroll Implementation
function payout_calculation_type_list($name, $selected_id=null, $spec_opt=false, $submit_on_change=false)
{
    global $calculation_type;
    
    return array_selector($name, $selected_id, $calculation_type,
            array(
                    'spec_option'=> $spec_opt,
                    'spec_id' => ALL_NUMERIC,
                    'select_submit'=> $submit_on_change,
                    'async' => false,
            )
            );
}

function payout_calculation_type_list_cells($label, $name, $selected_id=null, $spec_opt=false, $submit_on_change=false)
{
    if ($label != null)
        echo "<td>$label</td>\n";
        echo "<td>";
        echo payout_calculation_type_list($name, $selected_id, $spec_opt, $submit_on_change);
        echo "</td>\n";
}

function payout_calculation_type_list_row($label, $name, $selected_id=null, $spec_opt=false, $submit_on_change=false)
{
    echo "<tr><td class='label'>$label</td>";
    payout_calculation_type_list_cells(null, $name, $selected_id, $spec_opt, $submit_on_change);
    echo "</tr>\n";
}

function slab_groups_list($name, $selected_id=null, $submit_on_change=false)
{
    $where = false;
    $sql = "SELECT id, name FROM ".TB_PREF."slab_groups";
        
        return combo_input($name, $selected_id, $sql, 'id', 'name',
                array(
                        'select_submit'=> $submit_on_change,
                        'async' => false
                ) );
        
}

function slab_groups_list_cells($label, $name, $selected_id=null, $submit_on_change=false)
{
    if ($label != null)
        echo "<td>$label</td>\n";
        echo "<td>";
        echo slab_groups_list($name, $selected_id, $submit_on_change);
        echo "</td>";
}

function slab_groups_list_row($label, $name, $selected_id=null, $submit_on_change=false)
{
    echo "<tr><td class='label'>$label</td>";
    slab_groups_list_cells(null, $name, $selected_id, $submit_on_change);
    echo "</tr>\n";
}

//02092019::Feature#100::Inventory Transfer - NEW
function loc_transfer_list_cells($label, $name, $selected=null)
{
    global $all_items;
    
    if ($label != null)
        label_cell($label);
        echo "<td>\n";
        $allocs = array(
            $all_items=>_("All Types"),
            '1'=> _("Send To Location"),
            '2'=> _("Receive At Location")
        );
        echo array_selector($name, $selected, $allocs);
        echo "</td>\n";
}

?>
