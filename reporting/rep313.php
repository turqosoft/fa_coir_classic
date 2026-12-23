<?php
/**********************************************************************
 Copyright (C) YIS.
 12082019::Feature#2::Material Tracking - NEW
 18112019::Bug #128 - Material return saving each line item as different transaction with same reference but with different trans no.
 ***********************************************************************/
$page_security = $_POST['PARAM_0'] == $_POST['PARAM_1'] ? 'SA_SUPPTRANSVIEW' : 'SA_SUPPBULKREP';
// ----------------------------------------------------------------
// Title: In pass
// ----------------------------------------------------------------
$path_to_root = "..";

include_once ($path_to_root . "/includes/session.inc");
include_once ($path_to_root . "/includes/date_functions.inc");
include_once ($path_to_root . "/includes/data_checks.inc");
include_once ($path_to_root . "/includes/db/crm_contacts_db.inc");
include_once ($path_to_root . "/taxes/tax_calc.inc");

include_once ($path_to_root . "/includes/db/inventory_db.inc");

// ----------------------------------------------------------------------------------------------------
print_inpass();

// ----------------------------------------------------------------------------------------------------
function get_transfer_header($trans_no)
{
    $sql = "SELECT im.*, im.loc_from as fromloc, im.loc_to as toloc
    FROM
    " . TB_PREF . "return_issued_materials im
        
    WHERE 1=1 AND im.type= " . ST_ISSUEMATERIAL_RETURN . " AND im.trans_no=" . $trans_no . " LIMIT 1";

//     error_log(sprintf(_("YIS::rep313.php::get_transfer_header()::SQL::: %s"), $sql));
    $result = db_query($sql, "could not get delivery header");
    return db_fetch($result);
}

function get_transfer_details($trans_no)
{
    $sql = "SELECT im.*
    FROM
    " . TB_PREF . "return_issued_materials im
    WHERE 1=1 AND im.return_qty > 0 AND im.type= " . ST_ISSUEMATERIAL_RETURN . " AND im.trans_no=" . $trans_no;

//     error_log(sprintf(_("YIS::rep313.php::get_transfer_details()::SQL::: %s"), $sql));
    return db_query($sql, "could not get delivery details");
}

function print_inpass()
{
    global $path_to_root, $show_po_item_codes;

    include_once ($path_to_root . "/reporting/includes/pdf_report.inc");

    $from = $_POST['PARAM_0'];
    $to = $_POST['PARAM_1'];
    $currency = $_POST['PARAM_2'];
    $comments = $_POST['PARAM_3'];
    $orientation = $_POST['PARAM_5'];
    
    $fno = explode("-", $from);
    $tno = explode("-", $to);
    $from = min($fno[0], $tno[0]);
    $to = max($fno[0], $tno[0]);

    if (! $from || ! $to)
        return;

    $orientation = ($orientation ? 'L' : 'P');
    $dec = user_price_dec();

    // $cols = array(2, 280, 420, 520);
    // $aligns = array('left','right', 'right');
    $cols = array(
        2,
        260,
        350,
        400,
        460
    );
    // (_("Item"), _("Units"), _("Qty"));
    $aligns = array(
        'left',
        'left',
        'right',
        'right',
        'right'
    );

    $params = array(
        'comments' => $comments
    );
    $cur = get_company_Pref('curr_default');
    if ($email == 0)
        $rep = new FrontReport(_('In Pass'), "InvMovement", user_pagesize(), 9, $orientation);
    if ($orientation == 'L')
        recalculate_cols($cols);

    for ($i = $from; $i <= $to; $i ++) {
        $myrow = get_transfer_header($i);

        if ($email == 1) {
            $rep = new FrontReport("", "", user_pagesize(), 9, $orientation);
            $rep->title = _('In Pass');
            $rep->filename = "Inpass" . $i . ".pdf";
        }
        $rep->SetHeaderType('Header3_InPass');
        $rep->currency = $cur;
        $rep->Font();
        $rep->Info($params, $cols, null, $aligns);

        $contacts = get_supplier_contacts($myrow['supplier_id'], 'order');
        $rep->SetCommonData($myrow, null, null, null, ST_ISSUEMATERIAL_RETURN, $contacts);
        $rep->NewPage();
        $rep->row = 800;
        $supplier = get_supplier_name($myrow['supplier_id']);
        $rep->row = 785;
        $rep->TextCol(1, 3, $supplier, 5);
        $rep->row = 670;
        $category_name = '';
        // $slno = 0;

        $currentrow = 0;

        $transfer_items = get_transfer_details($i);
        while ($myrow_items = db_fetch($transfer_items)) {
            $slno ++;
            $item = get_item($myrow_items['stock_id']);
            $rep->Font();

            $currentrow = $rep->row;
            $rep->TextColLines(0, 2, $slno . ". (" . $myrow_items['stock_id'] . ") " . strtoupper(htmlspecialchars_decode($item['description'])), - 2);

            $rep->row = $currentrow;
            $DisplayQty = number_format2(abs($myrow_items['return_qty']), 2);
            $rep->TextCol(2, 3, $DisplayQty . " " . $item['units'], - 2);
            $currentrow = $rep->row;
            $rep->NewLine(1.5);
        }

        /*
         * Print duplicate copy
         */
        $rep->row = 375;
        $rep->TextCol(1, 2, $supplier, - 2);

        $rep->row = 260;
        $slno = 0;
        $transfer_items = get_transfer_details($i);
        while ($myrow_items = db_fetch($transfer_items)) {
            $slno ++;
            $item = get_item($myrow_items['stock_id']);
            $rep->Font();

            $currentrow = $rep->row;
            $rep->TextColLines(0, 2, $slno . ". (" . $myrow_items['stock_id'] . ") " . strtoupper(htmlspecialchars_decode($item['description'])), - 2);
            
            $rep->row = $currentrow;
            $DisplayQty = number_format2(abs($myrow_items['return_qty']), 2);
            $rep->TextCol(2, 3, $DisplayQty . " " . $item['units'], - 2);
            $currentrow = $rep->row;
            $rep->NewLine(1.5);
        }

        if ($email == 1) {
            $myrow['DebtorName'] = $myrow['supp_name'];

            if ($myrow['reference'] == "")
                $myrow['reference'] = $myrow['order_no'];
            $rep->End($email);
        }
    }

    if ($email == 0)
        $rep->End();
}

?>