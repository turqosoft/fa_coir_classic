<?php
/**********************************************************************
    Copyright (C) YIS
    08042016::Added::2.1	RTGS form after purchase payment
    23032017::Modified for Indian Overseas Bank
***********************************************************************/

/**
	Document blueprint use following parameters set in doctext.inc:

	$Addr1,	$Addr2 - address info
	$Payment_Terms - payment terms line
	$Footer - footer texts
	$this->company - company info
	$this->title - report title
	$this->formData - some other info
***/


		//$this->row = $this->pageHeight - $this->topMargin;//original
		$this->row = $this->pageHeight - $this->topMargin-10;

		$upper = $this->row - 2 * $this->lineHeight;
		$lower = $this->bottomMargin + 8 * $this->lineHeight;
		//$iline1 = $upper - 7.5 * $this->lineHeight;//Original
		$iline1 = $upper - 5 * $this->lineHeight;
		
		
		$iline2 = $iline1 - 8 * $this->lineHeight;
		
		$iline2_1 = $upper - 9 * $this->lineHeight;
		
		$iline3 = $iline2 - 1.5 * $this->lineHeight;
		$iline4 = $iline3 - 1.5 * $this->lineHeight;
		
		$iline4_1 = $iline3 - 5 * $this->lineHeight;
		
		$iline5 = $iline4 - 16 * $this->lineHeight;
		$iline6 = $iline5 - 1.5 * $this->lineHeight;
		/*
		 * YIS::Added::For printing Aux info for national sales
		 */
		$iline6_1 = $lower + 5.5 * $this->lineHeight;
		
		$iline7 = $lower;
		$right = $this->pageWidth - $this->rightMargin;
		$width = ($right - $this->leftMargin) / 5;
		$icol = $this->pageWidth / 2;
		$ccol = $this->cols[0] + 4;
		$c2col = $ccol + 60;
		$ccol2 = $icol / 2;
		$mcol = $icol + 8;
		$mcol2 = $this->pageWidth - $ccol2;
		$cols = count($this->cols);
		
		/*
		 * TOP box
		 */
		
		$this->Line($iline2_1);//First box top horizontal line
		$this->LineTo($this->leftMargin, $iline2_1 ,$this->leftMargin, $iline4_1);//First box left vertical line
		$this->LineTo($right, $iline2_1 ,$right, $iline4_1);//First box right vertical line
		//$this->LineTo($this->leftMargin+10, $iline1 ,$this->leftMargin+10, $iline4);//First box center vertical line
		$this->LineTo($mcol, $iline2_1 ,$mcol, $iline4_1);//First box center vertical line
		$this->Line($iline4_1);//First box bottom horizontal line
		

		/*
		 * Bottom box
		 */
 		$this->Line($iline5);
 		$this->LineTo($this->leftMargin, $iline5 ,$this->leftMargin, $iline6_1);//Second box left vertical line
 		$this->LineTo($this->leftMargin+225, $iline5 ,$this->leftMargin+225, $iline6_1);//Second box 2nd vertical line
 		$this->LineTo($mcol+127, $iline5 ,$mcol+127, $iline6_1);//Second box 3rd vertical line
 		$this->LineTo($right, $iline5 ,$right, $iline6_1);//Second box right vertical line
 		$this->Line($iline6_1);
 		
		//$document_date = sql2date($this->formData['document_date']);
		$document_date = Today();
		$docdate = Today();
		
		$remittance_amount = "Rs." . formatInIndianStyle(abs($this->formData['ov_amount']));
		$remittance_amount_words = "RUPEES " . strtoupper(convert_number_to_words(abs($this->formData['ov_amount']))) . " ONLY";
		//$remittance_amount_words = "RUPEES ONE LAKH NINETY FIVE THOUSAND ONLY";
		
		$supp_info_row = get_supplier($this->formData['supplier_id']);
		$supp_contacts = get_supplier_contacts($this->formData['supplier_id']);
		
		
		//$supp_name = $Addr1['name'];
		$supp_name =$supp_info_row["supp_name"];
		//$supp_address = $Addr1['address'];
		$supp_address = $supp_info_row["address"];
		
		$supp_bank_info = $supp_info_row["bank_account"];
		$suppBankArray = explode(',', $supp_bank_info);
		$supp_bank_name = $suppBankArray[0];
		$supp_bank_branch = $suppBankArray[1];
		$supp_bank_city = $suppBankArray[2];
		$supp_bank_account_no = $suppBankArray[3];
		$supp_bank_ifsc = $suppBankArray[4];
		//$supp_tel_no = $supp_info_row["contact"];

		for ($i = 0; $i < count($supp_contacts); ++$i) {
			//error_log(sprintf(_("@@@@@YIS::purchase_remittence_rtgs_header2.inc::main()::contacts:: %s "), $supp_contacts[$i]["name"]));
			//print $supp_contacts[$i];
			$supp_tel_no = $supp_contacts[$i]["phone"];
		}
		
		$trans_bank = $this->formData['bank_act'];
		$bank_row = get_bank_account($trans_bank);
		
		//Get the default bank address
// 		$myrow = get_default_bank_account("INR");
// 		$comp_bank_name = $myrow["bank_name"];
// 		$comp_bank_address = $myrow["bank_address"];
// 		$comp_bank_account_no = $myrow["bank_account_number"];
		
		/*
		 * Show bank details associated with the supplier payment and not the default bank details
		 */
		$comp_bank_name = $bank_row["bank_name"];
		$comp_bank_address = $bank_row["bank_address"];
		$comp_bank_account_no = $bank_row["bank_account_number"];
		
		$company_name = $this->company['coy_name'];
		$company_address = $this->company['postal_address'];
		$comp_tel_no = get_company_pref("phone");
		$comp_pan = get_company_pref("coy_no");
		$comp_email = get_company_pref("email");
		
		
		// Document title
		$this->SetTextColor(190, 190, 190);
		$this->fontSize += 2;
		$this->Font('bold');
		//$this->TextWrap($ccol+10, $this->row	, $this->pageWidth - $this->rightMargin, $title, 'center');
		//$this->TextWrap($ccol+40, $this->row	, $this->pageWidth - $this->rightMargin - $mcol - 20, $title, 'right');
		//$this->TextWrapLines($ccol+110, $icol, $title);
		$this->Text($ccol+110, "APPLICATION FOR FUND TRANSFER UNDER RTGS");
		$this->Text($ccol+110, "_____________________________________________");
		$this->NewLine();
		
		$this->Font();
		$this->fontSize -= 2;
		$this->NewLine();
		$this->SetTextColor(0, 0, 0);
		
		$adrline = $this->row;//saving address row to pring document number and date
		
		
		$this->TextWrapLines($ccol, $icol, "The Branch Manager");
		$this->TextWrapLines($ccol, $icol, $comp_bank_name);
		$this->TextWrapLines($ccol, $icol, $comp_bank_address);

		$this->Font();
		$this->row = $adrline;
		$this->Text($mcol + 100, _("Date"));
		$this->Text($mcol + 180, $document_date);

		$this->NewLine(3);
		$this->Text($mcol, "Receiving Branch IFSC: ");
		$this->Text($mcol + 150, $supp_bank_ifsc);
		
		$this->NewLine(3);
		
		$this->TextWrapLines($ccol, $right, "Dear Sir / Madam,");
		$this->TextWrapLines($ccol, $right-$ccol-40, "Please remit through RTGS a sum of Rs." . $remittance_amount . " (" . $remittance_amount_words . ") only against Cheque/Debit to my/our account with you/your " . $comp_bank_name . " Branch");
		
		$this->NewLine();
		
		$this->Font('bold');
		$this->Text($ccol+30, _("DETAILS OF APPLICANT(REMITTER)"));
		$this->Text($ccol+320, _("DETAILS OF BENEFICIARY"));
		$this->Font();
		
		$this->NewLine(2);
		$this->Text($ccol, _("Amount to be Remitted   Rs.")); $this->Text($ccol+125, _($remittance_amount));
		$this->Text($ccol+260, _("Centre")); $this->Text($ccol+375, _($supp_bank_city));
		$this->NewLine();
		
		$this->Text($ccol, _("Charges/Commission  Rs."));$this->Text($ccol+125, _(""));
		$this->Text($ccol+260, _("Bank : "));$this->Text($ccol+375, _($supp_bank_name));
		$this->NewLine();
		
		$this->Text($ccol, _("Services Tax  Rs."));$this->Text($ccol+125, "");
		$this->Text($ccol+260, _("Branch : "));$this->Text($ccol+375, _($supp_bank_branch));
		$this->NewLine();
		
		$this->Text($ccol, _("Total Amount to be debited  Rs."));$this->Text($ccol+125, "");
		$this->Text($ccol+260, _("IFSC : "));$this->Text($ccol+375, _(""));
		$this->NewLine();
		
		$this->Text($ccol+260, _("Beneficiary's Name : "));$this->Text($ccol+375, _($supp_name));
		$this->NewLine();
		
		$this->Text($ccol, _("Type of Account:"));$this->Text($ccol+125, _("SB / CA / CC"));
		$this->Text($ccol+260, _("Address : "));$this->Text($ccol+375, _(""));
		$this->NewLine();
		
		$this->Text($ccol, _("Account No.(15 Digit)"));$this->Text($ccol+125, _($comp_bank_account_no));
		$this->Text($ccol+260, _("Type of Account: "));$this->Text($ccol+375, _("SB / CA / CC"));
		$this->NewLine();
		
		$this->Text($ccol, _("Cheque Number:"));$this->Text($ccol+125, _(""));
		$this->Text($ccol+260, _("Account No. : "));$this->Text($ccol+375, _($supp_bank_account_no));
		$this->NewLine();
		
		$this->Text($ccol, _("Cheque Date:"));$this->Text($ccol+125, _(""));
		$this->Text($ccol+260, _("Telephone/Mobile No. : "));$this->Text($ccol+375, _(""));
		$this->NewLine();
		
		$this->Text($ccol, _("Remitter's Name:"));$this->Text($ccol+65, _($company_name));
		$this->NewLine();
		
		$this->Text($ccol, _("Address:"));$this->Text($ccol+40, _($company_address));
		//$this->Text($ccol, _("Address:"));//$this->TextWrapLines($ccol+65, $right-$ccol, _($company_address));//$this->Text($ccol+65, _($company_address));
		$this->Text($ccol+300, _("Sender to Receiver Message(Brief) : "));
		$this->NewLine();
		$this->Text($ccol, _("Mobile No.:"));$this->Text($ccol+125, _($comp_tel_no));
		$this->NewLine();
		$this->Text($ccol, _("E-Mail ID:"));$this->Text($ccol+125, _($comp_email));
		
		
		$this->NewLine(2);
		$this->TextWrapLines($ccol, $right-$ccol, "I/We agree and abide by the Rules, that under the normal circumstances, the Beneficiary account would be credited by Destination Bank/Barnch on the same day at the Destination centre subject to Terms and Conditions mentioned below and RTGS Rules/Regulations enumerated by RBI.");
		
		$this->NewLine();

		$this->Text($ccol, _("Date"));
		$this->Text($ccol+300, _("Applicant's Signature"));
		
		
		$this->NewLine(1.5);
		
		$this->Font('bold');
		$this->Text($ccol+200, _("FOR BANK'S USE ONLY"));
		$this->Font();
		
		$this->NewLine(2);
		$current_row = $this->row;
		$this->TextWrapLines($ccol, $ccol+200, _("Transactions entered as per details of Beneficiary as given above."));
		$this->row = $current_row;
		$this->TextWrapLines($ccol+250, $right-300, _("Applicant's Signature Verified. Transation Authorized & Funds Remitted through RTGS as per the details of Beneficiary given above."));
		$this->NewLine();
		
		$this->Text($ccol, _("UTR No."));
		$this->NewLine();
		
		$this->Text($ccol, _("Txn No."));
		$this->NewLine();
		$this->Text($ccol, _("IFSC Code:"));
		$this->NewLine();
		$this->Text($ccol, _("Time:"));
		$this->NewLine(2);
		
		$this->Text($ccol, _("Authorised Official (Maker)"));
		$this->Text($ccol+250, _("Authorised Official                Date                   Time"));
		
		$this->NewLine(2);
		$this->Text($ccol+30, _("TERMS & CONDITIONS FOR ACCEPTING THE REQUEST FOR FUNDS TRANSFER(FT) THROUGH RTGS"));
		$this->NewLine();
		$this->TextWrapLines($ccol, $right-$ccol-10, "* Funds Transfer shall be effected only when the Destination Bank/Branch is participating in RTGS.");
		$this->TextWrapLines($ccol, $right-$ccol-10, "* Sufficient clear funds in the remitter's account must be available.");
		$this->TextWrapLines($ccol, $right-$ccol-10, "* The RTGS Customer/Applicant should verify the statement of account and confirm the correctness of remittance made. In case of any discrepancy the customer/applicant should intimate the bank immediately.");
		$this->TextWrapLines($ccol, $right-$ccol-10, "* In case of holidays at the destination branch the credit will be afforded on next working day.");
		$this->TextWrapLines($ccol, $right-$ccol-10, "* Once the account is debited and funds are remitted/RTGS transfer effected, the remitter cannot revoke the given mandate.");
		$this->TextWrapLines($ccol, $right-$ccol-10, "* The Remitting Branch/Bank shall not be liable for delay/non-payments to the beneficiary if :-");
		$this->TextWrapLines($ccol, $right-$ccol-10, "a) Incorrect and insufficient details of beneficiary are provided by the Applicant/Remitter. ");
		$this->TextWrapLines($ccol, $right-$ccol-10, "b) Dislocation of work due to the circumstances beyond the control of Remitting/Destination Banks like non-functioning of Computer system, disruption of work due to natural calamities, strike, riot declared/undeclared holiays, etc. or internal problems or other causes beyond the control of the Branch/Bank resulting in disruption of communication. ");
		$this->TextWrapLines($ccol, $right-$ccol-10, "c) All payment instructions should be checked carefully by the remitter. Bank shall not be liable for crediting remittance amount to wrong beneficiary on account of incorrect information furnished by the customer in the application form.");
		
?>
