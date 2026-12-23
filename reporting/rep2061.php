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
$path_to_root = "..";

include_once ($path_to_root . "/includes/session.inc");
include_once ($path_to_root . "/includes/date_functions.inc");
include_once ($path_to_root . "/includes/data_checks.inc");
include_once ($path_to_root . "/gl/includes/gl_db.inc");

// ----------------------------------------------------------------------------------------------------

print_outstanding_GRN();

function getTransactions($fromsupp, $start_date, $end_date)
{
//     $sql = "SELECT pod.*,po.*," . TB_PREF . "suppliers.supp_name
// 		FROM " . TB_PREF . "purch_orders po,
// 			" . TB_PREF . "purch_order_details pod ,
// 			" . TB_PREF . "suppliers
// 		WHERE po.supplier_id=" . TB_PREF . "suppliers.supplier_id
// 		AND po.order_no= pod.order_no
// 		AND quantity_received > 0 ";
    $sql = "SELECT po.*," . TB_PREF . "suppliers.supp_name
		FROM " . TB_PREF . "purch_orders po,
			" . TB_PREF . "suppliers
		WHERE po.supplier_id=" . TB_PREF . "suppliers.supplier_id";
    
    if ($fromsupp != ALL_TEXT) {
        $sql .= " AND po.supplier_id =" . db_escape($fromsupp) . " ";
    }
    $data_after = date2sql($start_date);
    $date_before = date2sql($end_date);

    $sql .= " AND po.ord_date >= '$data_after'";
    $sql .= " AND po.ord_date <= '$date_before'";

    $sql .= "ORDER BY po.supplier_id, po.order_no";
        error_log("rep2061::::getTransactions()::::SQL:::" . $sql);
error_log("=======================================NEW=====================");
    return db_query($sql, "No transactions were returned");
}
function getGrn_Trans($purch_order_no, $fromsupp, $start_date, $end_date)
{
    $sql = "SELECT gi.* , gb.*, pod.quantity_ordered, pod.quantity_received, pod.unit_price
		FROM " . TB_PREF . "grn_items gi,
			" . TB_PREF . "grn_batch gb,
            " . TB_PREF . "purch_order_details pod,
			" . TB_PREF . "stock_master sm
		WHERE
        gi.grn_batch_id = gb.id AND gi.po_detail_item = pod.po_detail_item AND sm.stock_id = gi.item_code AND sm.mb_flag <> 'D'
		AND gi.qty_recd <> 0 AND gb.purch_order_no =" . db_escape($purch_order_no) . "";
    
    if ($fromsupp != ALL_TEXT) {
        $sql .= "AND gb.supplier_id =" . db_escape($fromsupp) . " ";
    }
    $data_after = date2sql($start_date);
    $date_before = date2sql($end_date);
    
    $sql .= " AND gb.delivery_date >= '$data_after'";
    $sql .= " AND gb.delivery_date <= '$date_before'";
    
    $sql .= "GROUP BY gb.id";
//     $sql .= "ORDER BY gb.supplier_id";
    
        error_log("rep2061::::getGrn_Trans()::222222222222::SQL:::" . $sql);
    return db_query($sql, "No getGrn_Trans were returned");
}

// ----------------------------------------------------------------------------------------------------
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
        include_once ($path_to_root . "/reporting/includes/excel_report.inc");
    else
        include_once ($path_to_root . "/reporting/includes/pdf_report.inc");

    $orientation = ($orientation ? 'L' : 'P');
    if ($fromsupp == ALL_TEXT)
        $from = _('All');
    else
        $from = get_supplier_name($fromsupp);
    $dec = user_price_dec();

    // $cols = array(0, 25, 75,105, 280,325,360, 400, 440,485,518,550,600);
    $cols = array(
        0,
        60,
        100,
        160,
        200,
        240,
        400,
        420,
        450,
        470,
        500,
        550
    );
    // po#,podate,itemdes,descr,oty.orded,weight,unit,qty_recv,receive_wt,Rate,Balance,Amount
//     $headers = array(
//         _('PO#'),
//         _('PO.Date'),
//         _('ItemCode'),
//         _('Description'),
//         _('Qty.Ord'),
//         _('Unit'),
//         _('QtyRecd.'),
//         _('Bal.Qty'),
//         _(' '),
//         _('Rate'),
//         _(' '),
//         _('Amount')
//     );
    $headers = array(
        _('PO#'),
        _('PO.Date'),
        _('GRN#'),
        _('GRN Date'),
        _('ItemCode'),
        _('Description'),
        _('Qty.Ord'),
        _('Unit'),
        _('Landing'),
        _('Rate'),
        _('Amount')
    );
    
    $aligns = array(
        'left',
        'left',
        'left',
        'left',
        'left',
        'left',
        'right',
        'left',
        'right',
        'right',
        'right'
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

    $rep = new FrontReport(_('GRN Detailed Report'), "GRNDetailed", user_pagesize(), 9, $orientation);
    if ($orientation == 'L')
        recalculate_cols($cols);

    $rep->Font();
    $rep->Info($params, $cols, $headers, $aligns);
    $rep->NewPage();

    $Tot_Val = 0;
    $Supplier = '';
    $SuppTot_Val = 0;
    $res = getTransactions($fromsupp, $start_date, $end_date);

    While ($porder = db_fetch($res)) {
        $order_no = $porder['order_no'];
        $result = getGrn_Trans($order_no, $fromsupp, $start_date, $end_date);
            While ($GRNs = db_fetch($result)) {
        $dec2 = get_qty_dec($porder['item_code']);
        if ($Supplier != $porder['supplier_id']) {
            if ($Supplier != '') {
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
        // po#,podate,itemdes,descr,oty.orded,weight,unit,qty_recv,receive_wt,Rate,Balance,Amount
        $rep->TextCol(0, 1, $porder['reference']);
        $rep->TextCol(1, 2, sql2date($porder['ord_date']));
        
        $rep->TextCol(2, 3, $GRNs['reference']);
        $rep->TextCol(3, 4, sql2date($GRNs['delivery_date']));
        
        $rep->TextCol(4, 5, $GRNs['item_code']);
        $rep->TextCol(5, 6, $GRNs['description']);
        $item = get_item($GRNs['item_code']);
        //$rep->AmountCol(4, 5, $porder['quantity_ordered'], $dec2);
        
        $rep->AmountCol(6, 7, $GRNs['quantity_ordered'], $dec);
//         $rep->AmountCol(6, 7, 100, $dec2);
        $rep->TextCol(7, 8, $item['units'], - 2);
        $rep->AmountCol(8, 9, $GRNs['qty_recd'], $dec);
        // $rep->AmountCol(8, 9, $porder['unit_weight_received'], $dec);

//         $rep->AmountCol(9, 10, $porder['unit_price'], $dec);
        $rep->AmountCol(9, 10, $GRNs['quantity_ordered'], $dec);

        $Value = ($GRNs['quantity_ordered'] * $GRNs['unit_price']);
        $rep->AmountCol(10, 11, $Value, $dec);
        $Tot_Val += $Value;
        $SuppTot_Val += $Value;

        $rep->NewLine(0, 1);
    }
}
    if ($Supplier != '') {
        $rep->NewLine();
        $rep->TextCol(0, 10, _('Total'));
        $rep->AmountCol(11, 12, $SuppTot_Val, $dec);
        $rep->Line($rep->row - 2);
        $rep->NewLine(3);
        $SuppTot_Val = 0;
    }
    $rep->NewLine(2);
    $rep->TextCol(0, 10, _('Grand Total'));
    $rep->AmountCol(11, 12, $Tot_Val, $dec);
    $rep->Line($rep->row - 2);
    $rep->NewLine();
    $rep->End();
}

?>