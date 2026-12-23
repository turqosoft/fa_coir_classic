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
/*
 * 07092019::Feature#111::Supplier GRN Report
 */
$page_security = 'SA_SUPPLIERANALYTIC';
$path_to_root="..";

include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/data_checks.inc");
include_once($path_to_root . "/gl/includes/gl_db.inc");

//----------------------------------------------------------------------------------------------------

print_outstanding_GRN();

function getTransactions($fromsupp,$start_date, $end_date)
{
    $sql = "SELECT pod.*,po.*,".TB_PREF."suppliers.supp_name
		FROM ".TB_PREF."purch_orders po,
			".TB_PREF."purch_order_details pod , ".TB_PREF."stock_master sm ,
			".TB_PREF."suppliers
		WHERE po.supplier_id = ".TB_PREF."suppliers.supplier_id
		AND po.order_no = pod.order_no
        AND sm.stock_id = pod.item_code
        AND sm.mb_flag <>  'D' ";
// 		AND quantity_received-quantity_ordered <>0 ";
    
    if ($fromsupp != ALL_TEXT){
        $sql .= "AND po.supplier_id =".db_escape($fromsupp)." ";
    }
    $data_after = date2sql($start_date);
    $date_before = date2sql($end_date);
    
//     $sql .= " AND pod.delivery_date >= '$data_after'";
//     $sql .= " AND pod.delivery_date <= '$date_before'";
    $sql .= " AND po.ord_date >= '$data_after'";
    $sql .= " AND po.ord_date <= '$date_before'";
    
    $sql .= "ORDER BY po.supplier_id";
    
    return db_query($sql, "No transactions were returned");
}
//----------------------------------------------------------------------------------------------------

function print_outstanding_GRN()
{
    global $path_to_root;

    $start_date = $_POST['PARAM_0'];
    $end_date = $_POST['PARAM_1'];
    $fromsupp = $_POST['PARAM_2'];
    $comments = $_POST['PARAM_3'];
	$orientation = $_POST['PARAM_4'];
	$destination = $_POST['PARAM_5'];
	
	if ($destination)
		include_once($path_to_root . "/reporting/includes/excel_report.inc");
	else
		include_once($path_to_root . "/reporting/includes/pdf_report.inc");

	$orientation = ($orientation ? 'L' : 'P');
	if ($fromsupp == ALL_TEXT)
		$from = _('All');
	else
		$from = get_supplier_name($fromsupp);
    $dec = user_price_dec();

//     $cols = array(0, 25, 75,105, 280,325,360, 400, 440,485,518,550,600);
    $cols = array(0, 60, 105,135, 280,325,360, 390, 420,450,480,510,550,600);
    //po#,podate,itemdes,descr,oty.orded,weight,unit,qty_recv,receive_wt,Rate,Balance,Amount
	$headers = array(_('PO#'),
	    _('PO.Date'),
	    _('ItemCode'),
	    _('Description'),
	    _('Qty.Ord'),
	    _('Unit'),
	    _('QtyRecd.'),
	    _('Bal.Qty'),
	    _(' '),
	    _('Rate'),
	    _(' '),
	   
	    
	    _('Amount'));

	$aligns = array('left','left','right',	'left',	'right', 'left', 'left', 'left', 'left', 'left'
	    , 'right', 'right', 'left'
	);
	
	
	$params = array(
	    0 => $comments,
	    1 => array(
	        'text' => _('Duration'),
	        'from' => $start_date,
	        'to' => $end_date
	    ),
	    2 => array(
	        'text' => _('Supplier'),
	        'from' => $from,
	        'to' => ''
	    )
	);

    $rep = new FrontReport(_('PO Detailed Report'), "GRNDetailed", user_pagesize(), 9, $orientation);
    if ($orientation == 'L')
    	recalculate_cols($cols);

    $rep->Font();
    $rep->Info($params, $cols, $headers, $aligns);
    $rep->NewPage();

	$Tot_Val=0;
	$Supplier = '';
	$SuppTot_Val=0;
	$res = getTransactions($fromsupp,$start_date, $end_date);

	While ($porder = db_fetch($res))
	{
	    $dec2 = get_qty_dec($porder['item_code']);
	    if ($Supplier != $porder['supplier_id'])
		{
			if ($Supplier != '')
			{
				$rep->NewLine(2);
				$rep->TextCol(0, 7, _('Total'));
				$rep->AmountCol(7, 8, $SuppTot_Val, $dec);
				$rep->Line($rep->row - 2);
				$rep->NewLine(3);
				$SuppTot_Val = 0;
			}
			$rep->TextCol(0, 6, $porder['supp_name']);
			$Supplier = $porder['supplier_id'];
		}
		$rep->NewLine();
		//po#,podate,itemdes,descr,oty.orded,weight,unit,qty_recv,receive_wt,Rate,Balance,Amount
		$rep->TextCol(0, 1, $porder['reference']);
		//$rep->TextCol(1, 2, sql2date($porder['delivery_date']));
		$rep->TextCol(1, 2, sql2date($porder['ord_date']));
		$rep->TextCol(2, 3, $porder['item_code'] );
		$rep->TextCol(3, 4, $porder['description']);
		$item = get_item($porder['item_code']);
		$rep->AmountCol(4, 5, $porder['quantity_ordered'], $dec2);
		//$rep->AmountCol(5, 6, $porder['unit_weight_ordered'], $dec2);
		$rep->TextCol(5, 6,  $item['units'], - 2);
		$rep->AmountCol(6, 7, $porder['quantity_received'], $dec);
		//$rep->AmountCol(8, 9, $porder['unit_weight_received'], $dec);
		$QtyOstg = $porder['quantity_ordered'] - $porder['quantity_received'] ;
		
		$rep->AmountCol(7, 8, $QtyOstg, $dec);
		
		$rep->AmountCol( 9, 10,$porder['unit_price'], $dec);
		
		$Value = ($porder['quantity_ordered']  * $porder['unit_price']);
		$rep->AmountCol(11, 12, $Value, $dec);
		$Tot_Val += $Value;
		$SuppTot_Val += $Value;

		$rep->NewLine(0, 1);
	}
	if ($Supplier != '')
	{
		$rep->NewLine();
		$rep->TextCol(0, 10, _('Total'));
		$rep->AmountCol(11, 12, $SuppTot_Val, $dec);
		$rep->Line($rep->row - 2);
		$rep->NewLine(3);
		$SuppTot_Val = 0;
	}
	$rep->NewLine(2);
	$rep->TextCol(0, 10, _('Grand Total'));
	$rep->AmountCol(11,12, $Tot_Val, $dec);
	$rep->Line($rep->row - 2);
	$rep->NewLine();
    $rep->End();
}

?>
