<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>Official Receipt</title>

<head>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css">

    <style>
        /** Define the margins of your page **/
        @page {
            margin: 15px 25px;
        }
    </style>
</head>

@php

    function padAMT($amt)
    {
        $BAD = "INVALID AMOUNT:'$amt'";
        $amt = rtrim($amt);

        if (strrpos($amt, ' ') or strrpos($amt, ',')) {
            echo "Invalid amount: '$amt'<br>";
            exit();
        }

        $rm_len = strlen($amt);
        if ($rm_len == 0) {
            return '0.00';
        }

        // Check for invalid characters in $amt
        $dot = 0;
        for ($i = 0; $i < $rm_len; $i++) {
            if (!(strrpos($amt, '-') == 0 or $amt[$i] == '.' or $amt[$i] >= 0 and $amt[$i] <= 9)) {
                return $BAD;
            }
            if ($amt[$i] == '.') {
                $dot++;
            }
        }

        if ($dot > 1) {
            return $BAD;
        }

        // Pad with zeros as necessary: .1 => 0.10 etc..
        $copy = $amt;
        $left = strtok($copy, '.');
        $right = strtok('.');

        // Handle inputs like ".10" and "10."
        if (($pos = strrpos($copy, '.')) and !$pos) {
            if (!$right) {
                $right = $left;
            }
            if (!$left) {
                $left = $right;
            }
        }

        // d( "left + right : $left + $right<br>");
        $lenr = strlen($right);
        $lenl = strlen($left);

        if ($lenr > 2) {
            return $BAD;
        }
        if ($lenl == 0) {
            $left = '0';
        }
        if ($lenr == 0) {
            $right = '00';
        }
        if ($lenr == 1) {
            $right .= '0';
        }
        if ($amt[0] == '.') {
            $amt = '0' . $amt;
        } else {
            $amt = $left . '.' . $right;
        }
        $pos_dot = strrpos($amt, '.');

        // if $amt = 34201.00:
        $dotdd = substr($amt, $pos_dot); // .00 and
        $no_commas = substr($amt, 0, $pos_dot); // 34201
        $with_commas = '';
        $pos = strlen($no_commas);
        $cdigit = 0; // count digit

        if ($pos > 3) {
            while ($pos > 0) {
                $pos--;
                $cdigit++;
                if ($cdigit == 3 and $pos) {
                    $cdigit = 0;
                    $with_commas = ',' . substr($no_commas, $pos, 3) . $with_commas;
                }
            }
            $with_commas = $with_commas . $dotdd;
            if ($cdigit) {
                $with_commas = substr($amt, 0, $cdigit) . $with_commas;
            }
        } else {
            $with_commas = $no_commas . $dotdd;
        }
        return $with_commas;
    }

    // Accepts 3-character length string amount and convert it
    function words($amount, $order = '', $and = '')
    {
        $word = '';
        $N1 = (array) ['', 'ONE', 'TWO', 'THREE', 'FOUR', 'FIVE', 'SIX', 'SEVEN', 'EIGHT', 'NINE'];
        $N2 = (array) ['', '', 'TWENTY', 'THIRTY', 'FORTY', 'FIFTY', 'SIXTY', 'SEVENTY', 'EIGHTY', 'NINETY'];
        $Nt = (array) [
            'TEN',
            'ELEVEN',
            'TWELVE',
            'THIRTEEN',
            'FOURTEEN',
            'FIFTEEN',
            'SIXTEEN',
            'SEVENTEEN',
            'EIGHTEEN',
            'NINETEEN',
        ];

        if (strlen($amount) != 3) {
            $amount = str_pad($amount, 3, '0', STR_PAD_LEFT);
        }
        $a = $amount[0];
        $b = $amount[1];
        $c = $amount[2];

        if ($a != 0) {
            $word .= $N1[$a] . ' HUNDRED';
        }

        if ($and and ($b or $c)) {
            $word .= $word ? ' ' : '';
            $word .= 'AND';
        }

        if ($b > 1) {
            $word .= ($word ? ' ' : '') . $N2[$b];
            $word .= ($word ? ' ' : '') . $N1[$c];
        } elseif ($b == 1) {
            $word .= ($word ? ' ' : '') . $Nt[$c];
        } elseif ($b == 0) {
            if ($c != 0) {
                $word .= ($word ? ' ' : '') . $N1[$c];
            }
        }
        return $word . ($word ? $order : '');
    }

    function toWORDS($amount)
    {
        $part = '';
        $CENTS = '';

        $POWER = (array) ['', 'THOUSAND', 'MILLION', 'BILLION'];

        // $amount should be the amount, with no commas
        $withcomma = padAMT($amount);

        // $withcomma must look like 3,204.00, padAMT() must ensure this.
        $len = strlen($withcomma);
        assert($len);

        // 999,999,999,999.00 max: BILLION (18)
        // 999,999,999.00 max: MILLION (14)

        if ($len > 18) {
            return $withcomma;
        }

        $c = 0;
        for ($i = 0; $i < $len; $i++) {
            if ($withcomma[$i] == ',' or $withcomma[$i] == '.') {
                $c++;
            }
        }

        $triples_count = $c - 1;
        $comma = strtok($withcomma, '.');
        $cent = strtok('.');
        $triples = strtok($comma, ',');

        while ($triples) {
            $c--;
            if ($c == 0 and $cent == '00' and $len > 5) {
                // len > strlen('23.00')
                $part = $part . words($triples, ' ' . $POWER[$c] . '', 'AND');
            } else {
                $part = $part . words($triples, ' ' . $POWER[$c] . ' ');
            }
            $triples = strtok(',');
        }

        $part = rtrim($part);
        $part = ucwords(strtolower($part));
        if ($CENTS = words($cent)) {
            return $part .= ($part ? ' Pesos and ' : '') . number_format($cent) . '/100';
        } else {
            return $part .= $part ? ' Pesos' : '';
        }
    }

    $OrDate = date('m/d/Y', strtotime($head->OrDate));
    $OrNumber = $head->OrNumber;
    $BrCode = $head->BrCode;

    $total = round(floatval($head->TotalCredit - $head->ParticularsAmount), 2);

@endphp

<body>
    <page backtop="35mm" backbottom="5mm" backleft="1mm" backright="1mm">
        <div style="position:absolute; left:26mm; top:32mm; width:100mm; ">
            <div>
                <div style="font-weight:bold; font-size: 18px;">
                    &#X2014;&#X2014;&#X2014;&#X2014;&#X2014;&#X2014;&#X2014;&nbsp;&nbsp;
                    <b>INVOICE</b>
                </div>
            </div>
            <div style='position:absolute; width:100mm; height:5mm; top:15mm; font-size:12px; text-align: left;'>
                {{ $head->RecFromName }}
            </div>
            <div style='position:absolute; width:100mm; height:5mm; top:15mm; font-size:12px; text-align: right;'>
                {{ $OrDate }}
            </div>
            <div style='position:absolute; width:100mm; height:5mm; text-align:left; top:45mm; font-size:12px;'>
                {{ number_format($total, 2) }} &nbsp; &nbsp; <span style="font-size:10px;">{{ toWORDS($total) }}</span>
            </div>

            {{-- entry --}}
            @php
                $top = 60;
            @endphp
            @foreach ($body as $detail)
                @php
                    $top += 4;
                @endphp
                <div
                    style='position:absolute; width:100mm; height:5mm; top:{{ $top }}mm; font-size:11px; text-align: left;'>
                    {{ trim($detail->GLName) }}
                </div>
                <div
                    style='position:absolute; width:100mm; height:5mm; top:{{ $top }}mm; font-size:11px; text-align: right;'>
                    {{ number_format($detail->Credit, 2) }}
                </div>
            @endforeach

            @if ($head->ParticularsAmount != 0)
                @php
                    $top += 4;
                @endphp
                <div
                    style='position:absolute; width:100mm; height:5mm; top:{{ $top }}mm; font-size:11px; text-align: left;'>
                    {{ trim($head->GLNameParticulars) }}
                </div>
                <div
                    style='position:absolute; width:100mm; height:5mm; top:{{ $top }}mm; font-size:11px; text-align: right;'>
                    {{ number_format($head->ParticularsAmount, 2) }}
                </div>
            @endif

            {{-- right side entries --}}
            {{-- VAT START --}}
            @php
                $lessVat = ($total / 1.12) * 0.12;
                $amountLessVat = $total - $lessVat;
            @endphp
            @if (floatval($head->VAT) != 0)
                <div style='position:absolute; width:100mm; height:5mm; top:100mm; font-size:11px; text-align: right;'>
                    {{ number_format($total, 2) }}
                </div>
                <div style='position:absolute; width:100mm; height:5mm; top:104mm; font-size:11px; text-align: right;'>
                    {{ number_format($lessVat, 2) }}
                </div>
                <div style='position:absolute; width:100mm; height:5mm; top:108mm; font-size:11px; text-align: right;'>
                    {{ number_format($amountLessVat, 2) }}
                </div>
            @else
                <div style='position:absolute; width:100mm; height:5mm; top:100mm; font-size:11px; text-align: right;'>
                    {{ number_format($total, 2) }}
                </div>
                <div style='position:absolute; width:100mm; height:5mm; top:104mm; font-size:11px; text-align: right;'>
                    -&nbsp;
                </div>
                <div style='position:absolute; width:100mm; height:5mm; top:108mm; font-size:11px; text-align: right;'>
                    {{ number_format($total, 2) }}
                </div>
            @endif
            {{-- EnD VAT --}}

            {{-- Start SRPWD --}}
            @if (floatval($head->SRPWD) != 0)
                @php
                    $lessDiscount = $amountLessVat * 0.2;
                    $totalDisc = $amountLessVat - $lessDiscount;

                @endphp
                <div style='position:absolute; width:100mm; height:5mm; top:112mm; font-size:11px; text-align: right;'>
                    {{ number_format($head->SRPWD, 2) }}
                </div>
                <div style='position:absolute; width:100mm; height:5mm; top:116mm; font-size:11px; text-align: right;'>
                    {{ number_format($totalDisc, 2) }}
                </div>
            @else
                <div style='position:absolute; width:100mm; height:5mm; top:112mm; font-size:11px; text-align: right;'>
                    -&nbsp;
                </div>
                <div style='position:absolute; width:100mm; height:5mm; top:116mm; font-size:11px; text-align: right;'>
                    -&nbsp;
                </div>
                <div
                    style='position:absolute; width:100mm; height:5mm; top:119.5mm; font-size:11px; text-align: right;'>
                    -&nbsp;
                </div>
            @endif

            {{-- total --}}
            <div style='position:absolute; width:100mm; height:5mm; top:124.5mm; font-size:11px; text-align: right;'>
                {{ number_format($total, 2) }}
            </div>

            {{-- check amount --}}
            @if (floatval($head->Amount) != 0)
                <div style='position:absolute; width:100mm; height:5mm; top:135mm; font-size:11px; text-align: right;'>
                    {{ number_format($total, 2) }}
                </div>
            @else
                <div style='position:absolute; width:100mm; height:5mm; top:135mm; font-size:11px; text-align: right;'>
                    -&nbsp;
                </div>
            @endif

            {{-- check check amount --}}
            @if (floatval($head->ChkAmount) != 0)
                <div style='position:absolute; width:100mm; height:5mm; top:138mm; font-size:11px; text-align: right;'>
                    {{ number_format($head->ChkAmount, 2) }}
                </div>
                <div style='position:absolute; width:100mm; height:5mm; top:145mm; font-size:8px; text-align: right;'>
                    CHK# {{ trim($head->BankName) }} / {{ trim($head->CheckNumber) }}
                </div>
            @else
                <div style='position:absolute; width:100mm; height:5mm; top:138mm; font-size:11px; text-align: right;'>
                    -&nbsp;
                </div>
            @endif

            {{-- Footer --}}
            <div style='position:absolute; width:50mm; height:5mm; top:145mm; font-size:10px; text-align: left;'>
                {{ $employee?->FullName ? $employee->FullName : '' }}
            </div>
            <div style='position:absolute; width:50mm; height:5mm; top:145mm; font-size:9px; text-align: right;'>
                OR# {{ $OrNumber }}
            </div>
            <div style='position:absolute; width:100mm; height:5mm; top:150mm; font-size:11px; text-align: right;'>
                {{ number_format($total, 2) }}
            </div>
        </div>
    </page>
</body>

</html>
