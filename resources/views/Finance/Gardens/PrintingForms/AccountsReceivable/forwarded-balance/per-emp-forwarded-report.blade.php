<?php

$total_balance = 0;
$total_debit = 0;
$total_credit = 0;

?>
<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>FORWARDED BALANCE REPORT</title>

<head>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css">

    <style>
        /** Define the margins of your page **/
        @page {
            margin: 10px 10px 80px 10px;
            /* top right bottom left */
        }

        footer {
            position: fixed;
            bottom: 0px;
            left: 0px;
            right: 0px;
            height: 70px;
        }

        .page-number:before {
            content: "Page: " counter(page);
        }
    </style>
</head>

<body>
    <page backtop='35mm' backbottom='5mm' backleft='1mm' backright='1mm'>

        {{-- <table border="1" cellspacing='0' cellpadding='0' style='border:1px solid #7e7e7e;' width="100%">
            <thead> --}}

        <header>
            <div
                style='position:absolute; width:15mm; height:9mm; left:0mm; top:0mm; border:solid 0px #A7A7A7; background:#A7A7A7; font-size:20px;'>
            </div>
            <div
                style='text-align:left;position:absolute; width:185mm; height:9mm; left:16mm; top:0mm; border:solid 0px #E3E3E3; background:#E3E3E3; font-size:22px;'>
                &nbsp;&nbsp;&nbsp;<b>FORWARDED BALANCE REPORT</b></div>
            <div style='position:absolute; width:100mm; height:12mm; left:2mm; top:6mm;'>
                <img src="eg_logo.png" width=250 height=70 />
            </div>
            </div>
            <br />
            <div style='position:absolute; text-align:left; width:85mm; right:0mm; top:11mm; font-size:10px;'>
                <b>{{ strtoupper($header->branch_location) }}</b>
            </div>
            <div style='position:absolute; text-align:left; width:85mm; right:0mm; top:14mm; font-size:8px;'>
                {{ strtoupper($header->branch_address) }}
            </div>

            <div style='position:absolute; left:5mm; top:26mm; font-size:11px'>
                NAME : <b>{{ $header->employee_name }}</b>
            </div>

            <div style='position:absolute; right:0mm; top:26mm; font-size:11px'>
                {{ $header->acctcode }} - {{ $header->account_name }}
            </div>

            <div style='position:absolute; width:185mm; height:8mm; left:0mm; top:33mm;'>

                <table cellspacing='0' cellpadding='0' border='1'
                    style='font-size:11px;border-style: solid; border-width: thin; border-color: black;'>
                    <tr>
                        <th width='25mm' style="text-align:center" bgcolor='#C0C0C0'>
                            Reference
                        </th>
                        <th width='25mm' style="padding-left:2mm; text-align:center" bgcolor='#C0C0C0'>
                            Date
                        </th>
                        <th width='80mm' style="padding-right:2mm; text-align:center" bgcolor='#C0C0C0'>
                            Particular(s)
                        </th>
                        <th width='20mm' style="padding-right:2mm; text-align:center" bgcolor='#C0C0C0'>
                            Debit
                        </th>
                        <th width='20mm' style="padding-right:2mm; text-align:center" bgcolor='#C0C0C0'>
                            Credit
                        </th>
                        <th width='20mm' style="padding-right:2mm; text-align:center" bgcolor='#C0C0C0'>
                            Balance
                        </th>
                    </tr>
                </table>
            </div>
        </header>


        <table cellspacing='0' cellpadding='0'
            style='font-size:11px;  top:22mm; left:0mm; position:relative; width:185mm; height:8mm; '>
            @foreach ($body as $value)
                <tr>
                    <td width='25mm' align="left">
                        {{ trim($value['refno']) }}
                    </td>
                    <td width='25mm' align="center" style="padding-left:2mm;">
                        {{ date('Y-m-d', strtotime($value['refdate'])) }}
                    </td>
                    <td width='80mm' align="left" style="padding-right:2mm;">
                        {{ trim($value['particulars']) }}
                    </td>
                    <td width='20mm' align="right" style="padding-right:2mm;">
                        {{ number_format($value['debit'], 2) }}
                    </td>
                    <td width='20mm' align="right" style="padding-right:2mm;">
                        {{ number_format($value['credit'], 2) }}
                    </td>
                    <td width='20mm' align="right" style="padding-right:2mm;">
                        {{ number_format($value['endbal'], 2) }}
                    </td>
                </tr>
                @php
                    $total_debit += $value['debit'];
                    $total_credit += $value['credit'];
                    $total_balance += $value['endbal'];
                    $total_rows += 1;
                @endphp
                @if ($total_rows > 20)
                @endif
            @endforeach
            @if (count($body) > 0)
                <tr>
                    <td width='185mm' colspan="6">
                        <hr
                            style=" position: relative;
                        border: none;
                        height: 3px;
                        background: black;" />
                    </td>
                </tr>
                <tr style="page-break-after: never;">
                    <td width='50mm' colspan="2" align="right">&nbsp;</td>
                    <td width='80mm' align="right"><b>TOTAL:</b></td>
                    <td align="right"><b>@php echo $total_debit > 0 ? number_format($total_debit,2) : '' @endphp</b></td>
                    <td align="right"><b>@php echo $total_credit > 0 ? number_format($total_credit,2) : '' @endphp</b></td>
                    <td align="right"><b>@php echo $total_balance > 0 ? number_format($total_balance,2)  : '' @endphp</b></td>
                </tr>
            @endif
        </table>



        <footer>
            <table class='page_footer' style='width: 100%; border-top: solid 1px #000;'>
                <tr>
                    <td style='text-align: left; width: 50%; font-size:9px;'><b>Run date:<?php echo date('j-F Y h:i a'); ?></b></td>
                    <td style='text-align: right; width: 50%; font-size:9px;'><strong class="page-number"></strong>
                    </td>
                </tr>
                </tr>
            </table>
        </footer>

    </page>
</body>

</html>
