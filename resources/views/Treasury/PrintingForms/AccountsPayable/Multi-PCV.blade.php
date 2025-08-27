<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>PCV</title>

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
    $counter = 1;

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

    // Accepts 3-character length string amount and convert it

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
@endphp

<body>
    <page backtop="35mm" backbottom="5mm" backleft="1mm" backright="1mm">

        @foreach ($pcv_datas as $item)
            @php

                $logo = 'eg.png';

                if (trim($item->branch->Company) == 'VENTURES') {
                    $logo = 'batven.png';
                } elseif (trim($item->branch->Company) == 'CREMATORY') {
                    $logo = 'ecc.png';
                } elseif (trim($item->branch->Company) == 'MORTUARY') {
                    $logo = 'chapels.png';
                } elseif (trim($item->branch->Company) == 'KIA') {
                    $logo = 'plmi.png';
                } elseif (trim($item->branch->Company) == 'GARDEN PAWS') {
                    $logo = 'pet.png';
                }

            @endphp

            <div style="position:absolute; width:200mm; height:3mm; left:0mm; top:0mm;">

                {{-- Header --}}
                @include('Treasury.PrintingForms.AccountsPayable.components.multi-pcv-table-header', [
                    'header' => $item,
                ])

                {{-- Cutting Line for Scissors --}}
                <div style="border-top: 1px dashed black; margin: 10mm 0;"></div>
                {{-- Cutting Line for Scissors --}}

                @include('Treasury.PrintingForms.AccountsPayable.components.multi-pcv-table-header', [
                    'header' => $item,
                ])

            </div>

            @if (count($pcv_datas) != $counter)
                <div style="page-break-after: always;"></div>
                @php
                    $counter++;
                @endphp
            @endif
        @endforeach



    </page>
</body>

</html>
