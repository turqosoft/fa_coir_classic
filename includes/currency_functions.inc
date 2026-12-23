<?php
/*
 * Created on Sep 9, 2013
 *
 * To change the template for this generated file go to
 * Window - Preferences - PHPeclipse - PHP - Code Templates
 * Author : Rosh R Nair
 */

 function convert_number_to_words($number) {

    $hyphen      = '-';
    $conjunction = ' and ';
    $separator   = ', ';
    $negative    = 'negative ';
    //$decimal     = ' point ';
    $decimal     = ' and paise ';
    $dictionary  = array(
        0                   => 'zero',
        1                   => 'one',
        2                   => 'two',
        3                   => 'three',
        4                   => 'four',
        5                   => 'five',
        6                   => 'six',
        7                   => 'seven',
        8                   => 'eight',
        9                   => 'nine',
        10                  => 'ten',
        11                  => 'eleven',
        12                  => 'twelve',
        13                  => 'thirteen',
        14                  => 'fourteen',
        15                  => 'fifteen',
        16                  => 'sixteen',
        17                  => 'seventeen',
        18                  => 'eighteen',
        19                  => 'nineteen',
        20                  => 'twenty',
        30                  => 'thirty',
        40                  => 'fourty',
        50                  => 'fifty',
        60                  => 'sixty',
        70                  => 'seventy',
        80                  => 'eighty',
        90                  => 'ninety',
        100                 => 'hundred',
        1000                => 'thousand',
        10000                => 'ten thousand',
        100000               => 'lac',
        1000000             => 'ten lac',
        1000000000          => 'billion',
        1000000000000       => 'trillion',
        1000000000000000    => 'quadrillion',
        1000000000000000000 => 'quintillion'
    );

    if (!is_numeric($number)) {
        return false;
    }

    if (($number >= 0 && (int) $number < 0) || (int) $number < 0 - PHP_INT_MAX) {
        // overflow
        trigger_error(
            'convert_number_to_words only accepts numbers between -' . PHP_INT_MAX . ' and ' . PHP_INT_MAX,
            E_USER_WARNING
        );
        return false;
    }

    if ($number < 0) {
        return $negative . convert_number_to_words(abs($number));
    }

    $string = $fraction = null;

    if (strpos($number, '.') !== false) {
        list($number, $fraction) = explode('.', $number);
    }

    switch (true) {
        case $number < 21:
            $string = $dictionary[$number];
            break;
        case $number < 100:
            $tens   = ((int) ($number / 10)) * 10;
            $units  = $number % 10;
            $string = $dictionary[$tens];
            if ($units) {
                $string .= $hyphen . $dictionary[$units];
            }
            break;
        case $number < 1000:
            $hundreds  = $number / 100;
            $remainder = $number % 100;
            $string = $dictionary[$hundreds] . ' ' . $dictionary[100];
            if ($remainder) {
                $string .= $conjunction . convert_number_to_words($remainder);
            }
            break;
        default:
            $baseUnit = pow(1000, floor(log($number, 1000)));
            $numBaseUnits = (int) ($number / $baseUnit);
            $remainder = $number % $baseUnit;
            $string = convert_number_to_words($numBaseUnits) . ' ' . $dictionary[$baseUnit];
            if ($remainder) {
                $string .= $remainder < 100 ? $conjunction : $separator;
                $string .= convert_number_to_words($remainder);
            }
            break;
    }

    if (null !== $fraction && is_numeric($fraction)) {
        $string .= $decimal;
        $words = array();
        foreach (str_split((string) $fraction) as $number) {
            $words[] = $dictionary[$number];
        }
        $string .= implode(' ', $words);
    }

    return $string;
}

	function no_to_words($no)
	{
	 $words = array('0'=> '' ,'1'=> 'one' ,'2'=> 'two' ,'3' => 'three','4' => 'four','5' => 'five','6' => 'six','7' => 'seven','8' => 'eight','9' => 'nine','10' => 'ten','11' => 'eleven','12' => 'twelve','13' => 'thirteen','14' => 'fouteen','15' => 'fifteen','16' => 'sixteen','17' => 'seventeen','18' => 'eighteen','19' => 'nineteen','20' => 'twenty','30' => 'thirty','40' => 'fourty','50' => 'fifty','60' => 'sixty','70' => 'seventy','80' => 'eighty','90' => 'ninty','100' => 'hundred &','1000' => 'thousand','100000' => 'lakh','10000000' => 'crore');
	    if($no == 0)
	        return ' ';
	    else {
		$novalue='';
		$highno=$no;
		$remainno=0;
		$value=100;
		$value1=1000;
	            while($no>=100)    {
	                if(($value <= $no) &&($no  < $value1))    {
	                $novalue=$words["$value"];
	                $highno = (int)($no/$value);
	                $remainno = $no % $value;
	                break;
	                }
	                $value= $value1;
	                $value1 = $value * 100;
	            }
	          if(array_key_exists("$highno",$words))
	              return $words["$highno"]." ".$novalue." ".no_to_words($remainno);
	          else {
	             $unit=$highno%10;
	             $ten =(int)($highno/10)*10;
	             return $words["$ten"]." ".$words["$unit"]." ".$novalue." ".no_to_words($remainno);
	           }
	    }
	}

	function makecomma($input)
	{
	    // This function is written by some anonymous person - I got it from Google
	    if(strlen($input)<=2)
	    { return $input; }
	    $length=substr($input,0,strlen($input)-2);
	    $formatted_input = makecomma($length).",".substr($input,-2);
	    return $formatted_input;
	}

	function formatInIndianStyle($num){
	    // This is my function
	    $pos = strpos((string)$num, ".");
	    if ($pos === false) { $decimalpart="00";}
	    else { $decimalpart= substr($num, $pos+1, 2); $num = substr($num,0,$pos); }
	    
	    if (strlen($decimalpart) == 1)  $decimalpart .= "0";

	    if(strlen($num)>3 & strlen($num) <= 12){
	                $last3digits = substr($num, -3 );
	                $numexceptlastdigits = substr($num, 0, -3 );
	                $formatted = makecomma($numexceptlastdigits);
	                $stringtoreturn = $formatted.",".$last3digits.".".$decimalpart ;
	    }elseif(strlen($num)<=3){
	                $stringtoreturn = $num.".".$decimalpart ;
	    }elseif(strlen($num)>12){
	                $stringtoreturn = number_format($num, 2);
	    }

	    if(substr($stringtoreturn,0,2)=="-,"){$stringtoreturn = "-".substr($stringtoreturn,2 );}

	    return $stringtoreturn;
	}
	
	//Added by Rosh on 13/04/2014
	function numberFormatIndian($num) {
		if(!is_numeric($num)) return false;
		setlocale(LC_MONETARY, 'en_IN');
		$amount = money_format('%!i', $total);
		return $amount;
	}
	
/*
 * Usage example
 * formatcurrency(39174.00000000001);             //1,000,045.25 (USD)    //default is USD so no need to pass argument    

    formatcurrency(1000045.25, "CHF");        //1'000'045.25
    formatcurrency(1000045.25, "EUR");      //1.000.045,25
    formatcurrency(1000045, "JPY");         //1,000,045
    formatcurrency(1000045, "LBP");         //1 000 045
    formatcurrency(1000045.25, "INR");      //10,00,045.25
    
 */	
	
	function formatcurrency($floatcurr, $curr = "USD"){
	        $currencies['ARS'] = array(2,',','.');          //  Argentine Peso
	        $currencies['AMD'] = array(2,'.',',');          //  Armenian Dram
	        $currencies['AWG'] = array(2,'.',',');          //  Aruban Guilder
	        $currencies['AUD'] = array(2,'.',' ');          //  Australian Dollar
	        $currencies['BSD'] = array(2,'.',',');          //  Bahamian Dollar
	        $currencies['BHD'] = array(3,'.',',');          //  Bahraini Dinar
	        $currencies['BDT'] = array(2,'.',',');          //  Bangladesh, Taka
	        $currencies['BZD'] = array(2,'.',',');          //  Belize Dollar
	        $currencies['BMD'] = array(2,'.',',');          //  Bermudian Dollar
	        $currencies['BOB'] = array(2,'.',',');          //  Bolivia, Boliviano
	        $currencies['BAM'] = array(2,'.',',');          //  Bosnia and Herzegovina, Convertible Marks
	        $currencies['BWP'] = array(2,'.',',');          //  Botswana, Pula
	        $currencies['BRL'] = array(2,',','.');          //  Brazilian Real
	        $currencies['BND'] = array(2,'.',',');          //  Brunei Dollar
	        $currencies['CAD'] = array(2,'.',',');          //  Canadian Dollar
	        $currencies['KYD'] = array(2,'.',',');          //  Cayman Islands Dollar
	        $currencies['CLP'] = array(0,'','.');           //  Chilean Peso
	        $currencies['CNY'] = array(2,'.',',');          //  China Yuan Renminbi
	        $currencies['COP'] = array(2,',','.');          //  Colombian Peso
	        $currencies['CRC'] = array(2,',','.');          //  Costa Rican Colon
	        $currencies['HRK'] = array(2,',','.');          //  Croatian Kuna
	        $currencies['CUC'] = array(2,'.',',');          //  Cuban Convertible Peso
	        $currencies['CUP'] = array(2,'.',',');          //  Cuban Peso
	        $currencies['CYP'] = array(2,'.',',');          //  Cyprus Pound
	        $currencies['CZK'] = array(2,'.',',');          //  Czech Koruna
	        $currencies['DKK'] = array(2,',','.');          //  Danish Krone
	        $currencies['DOP'] = array(2,'.',',');          //  Dominican Peso
	        $currencies['XCD'] = array(2,'.',',');          //  East Caribbean Dollar
	        $currencies['EGP'] = array(2,'.',',');          //  Egyptian Pound
	        $currencies['SVC'] = array(2,'.',',');          //  El Salvador Colon
	        $currencies['ATS'] = array(2,',','.');          //  Euro
	        $currencies['BEF'] = array(2,',','.');          //  Euro
	        $currencies['DEM'] = array(2,',','.');          //  Euro
	        $currencies['EEK'] = array(2,',','.');          //  Euro
	        $currencies['ESP'] = array(2,',','.');          //  Euro
	        $currencies['EUR'] = array(2,',','.');          //  Euro
	        $currencies['FIM'] = array(2,',','.');          //  Euro
	        $currencies['FRF'] = array(2,',','.');          //  Euro
	        $currencies['GRD'] = array(2,',','.');          //  Euro
	        $currencies['IEP'] = array(2,',','.');          //  Euro
	        $currencies['ITL'] = array(2,',','.');          //  Euro
	        $currencies['LUF'] = array(2,',','.');          //  Euro
	        $currencies['NLG'] = array(2,',','.');          //  Euro
	        $currencies['PTE'] = array(2,',','.');          //  Euro
	        $currencies['GHC'] = array(2,'.',',');          //  Ghana, Cedi
	        $currencies['GIP'] = array(2,'.',',');          //  Gibraltar Pound
	        $currencies['GTQ'] = array(2,'.',',');          //  Guatemala, Quetzal
	        $currencies['HNL'] = array(2,'.',',');          //  Honduras, Lempira
	        $currencies['HKD'] = array(2,'.',',');          //  Hong Kong Dollar
	        $currencies['HUF'] = array(0,'','.');           //  Hungary, Forint
	        $currencies['ISK'] = array(0,'','.');           //  Iceland Krona
	        $currencies['INR'] = array(2,'.',',');          //  Indian Rupee
	        $currencies['IDR'] = array(2,',','.');          //  Indonesia, Rupiah
	        $currencies['IRR'] = array(2,'.',',');          //  Iranian Rial
	        $currencies['JMD'] = array(2,'.',',');          //  Jamaican Dollar
	        $currencies['JPY'] = array(0,'',',');           //  Japan, Yen
	        $currencies['JOD'] = array(3,'.',',');          //  Jordanian Dinar
	        $currencies['KES'] = array(2,'.',',');          //  Kenyan Shilling
	        $currencies['KWD'] = array(3,'.',',');          //  Kuwaiti Dinar
	        $currencies['LVL'] = array(2,'.',',');          //  Latvian Lats
	        $currencies['LBP'] = array(0,'',' ');           //  Lebanese Pound
	        $currencies['LTL'] = array(2,',',' ');          //  Lithuanian Litas
	        $currencies['MKD'] = array(2,'.',',');          //  Macedonia, Denar
	        $currencies['MYR'] = array(2,'.',',');          //  Malaysian Ringgit
	        $currencies['MTL'] = array(2,'.',',');          //  Maltese Lira
	        $currencies['MUR'] = array(0,'',',');           //  Mauritius Rupee
	        $currencies['MXN'] = array(2,'.',',');          //  Mexican Peso
	        $currencies['MZM'] = array(2,',','.');          //  Mozambique Metical
	        $currencies['NPR'] = array(2,'.',',');          //  Nepalese Rupee
	        $currencies['ANG'] = array(2,'.',',');          //  Netherlands Antillian Guilder
	        $currencies['ILS'] = array(2,'.',',');          //  New Israeli Shekel
	        $currencies['TRY'] = array(2,'.',',');          //  New Turkish Lira
	        $currencies['NZD'] = array(2,'.',',');          //  New Zealand Dollar
	        $currencies['NOK'] = array(2,',','.');          //  Norwegian Krone
	        $currencies['PKR'] = array(2,'.',',');          //  Pakistan Rupee
	        $currencies['PEN'] = array(2,'.',',');          //  Peru, Nuevo Sol
	        $currencies['UYU'] = array(2,',','.');          //  Peso Uruguayo
	        $currencies['PHP'] = array(2,'.',',');          //  Philippine Peso
	        $currencies['PLN'] = array(2,'.',' ');          //  Poland, Zloty
	        $currencies['GBP'] = array(2,'.',',');          //  Pound Sterling
	        $currencies['OMR'] = array(3,'.',',');          //  Rial Omani
	        $currencies['RON'] = array(2,',','.');          //  Romania, New Leu
	        $currencies['ROL'] = array(2,',','.');          //  Romania, Old Leu
	        $currencies['RUB'] = array(2,',','.');          //  Russian Ruble
	        $currencies['SAR'] = array(2,'.',',');          //  Saudi Riyal
	        $currencies['SGD'] = array(2,'.',',');          //  Singapore Dollar
	        $currencies['SKK'] = array(2,',',' ');          //  Slovak Koruna
	        $currencies['SIT'] = array(2,',','.');          //  Slovenia, Tolar
	        $currencies['ZAR'] = array(2,'.',' ');          //  South Africa, Rand
	        $currencies['KRW'] = array(0,'',',');           //  South Korea, Won
	        $currencies['SZL'] = array(2,'.',', ');         //  Swaziland, Lilangeni
	        $currencies['SEK'] = array(2,',','.');          //  Swedish Krona
	        $currencies['CHF'] = array(2,'.','\'');         //  Swiss Franc 
	        $currencies['TZS'] = array(2,'.',',');          //  Tanzanian Shilling
	        $currencies['THB'] = array(2,'.',',');          //  Thailand, Baht
	        $currencies['TOP'] = array(2,'.',',');          //  Tonga, Paanga
	        $currencies['AED'] = array(2,'.',',');          //  UAE Dirham
	        $currencies['UAH'] = array(2,',',' ');          //  Ukraine, Hryvnia
	        $currencies['USD'] = array(2,'.',',');          //  US Dollar
	        $currencies['VUV'] = array(0,'',',');           //  Vanuatu, Vatu
	        $currencies['VEF'] = array(2,',','.');          //  Venezuela Bolivares Fuertes
	        $currencies['VEB'] = array(2,',','.');          //  Venezuela, Bolivar
	        $currencies['VND'] = array(0,'','.');           //  Viet Nam, Dong
	        $currencies['ZWD'] = array(2,'.',' ');          //  Zimbabwe Dollar

      function formatinr($input){
            //CUSTOM FUNCTION TO GENERATE ##,##,###.##
            $dec = "";
            $pos = strpos($input, ".");
            if ($pos === false){
                //no decimals   
            } else {
                //decimals
                $dec = substr(round(substr($input,$pos),2),1);
                $input = substr($input,0,$pos);
            }
            $num = substr($input,-3); //get the last 3 digits
            $input = substr($input,0, -3); //omit the last 3 digits already stored in $num
            while(strlen($input) > 0) //loop the process - further get digits 2 by 2
            {
                $num = substr($input,-2).",".$num;
                $input = substr($input,0,-2);
            }
            return $num . $dec;
        }
        
        if ($curr == "INR"){    
            return formatinr($floatcurr);
        } else {
            return number_format($floatcurr,$currencies[$curr][0],$currencies[$curr][1],$currencies[$curr][2]);
        }
	}
        
?>
