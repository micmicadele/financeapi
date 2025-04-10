<?php

$total_balance = 0;
$total_rows = 0;

?>
<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>OUTSTANDING ADVANCES REPORT</title>

<head>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css">

    <style>
        /** Define the margins of your page **/
        @page {
            margin: 70px 25px;
        }

        header {
            position: fixed;
            top: -60px;
            left: 0px;
            right: 0px;
            height: 50px;
        }

        footer {
            position: fixed;
            bottom: -60px;
            left: 0px;
            right: 0px;
            height: 50px;
        }

        .page-number:before {
            content: "Page: " counter(page);
        }
    </style>
</head>

<body>
    <page backtop='35mm' backbottom='5mm' backleft='1mm' backright='1mm'>

        <header>
            <div
                style='position:absolute; width:15mm; height:9mm; left:0mm; top:0mm; border:solid 0px #A7A7A7; background:#A7A7A7; font-size:20px;'>
            </div>
            <div
                style='text-align:left;position:absolute; width:250mm; height:9mm; left:16mm; top:0mm; border:solid 0px #E3E3E3; background:#E3E3E3; font-size:22px;'>
                &nbsp;&nbsp;&nbsp;<b>OUTSTANDING BALANCE REPORT</b></div>
            <div style='position:absolute; width:100mm; height:12mm; left:2mm; top:6mm;'>
                <img src="eg_logo.png" width=250 height=70 />
            </div>
            </div>
            <br />
            <div style='position:absolute; text-align:left; width:100mm; right:0mm; top:11mm; font-size:10px;'>
                <b>{{ strtoupper($header->branch_location) }}</b>
            </div>
            <div style='position:absolute; text-align:left; width:100mm; right:0mm; top:14mm; font-size:8px;'>
                {{ strtoupper($header->branch_address) }}
            </div>

            <div style='position:absolute; left:5mm; top:26mm; font-size:11px'>
                NAME : <b>{{ $header->name }}</b>
            </div>
            <div style='position:absolute; left:5mm; top:31mm; font-size:11px'>
                TYPE : <b>{{ $header->account_name }}</b>
            </div>
            <div style='position:absolute; right:0mm; top:26mm; font-size:11px'>
                As of {{ $header->cutoff }}
            </div>

            <div style='position:absolute; width:260mm; height:8mm; left:0mm; top:38mm;'>

                <table cellspacing='0' cellpadding='0' border='1'
                    style='font-size:11px;border-style: solid; border-width: thin; border-color: black;'>
                    <tr>
                        <th width='25mm' style="text-align:center" bgcolor='#C0C0C0'>
                            Reference
                        </th>
                        <th width='30mm' style="padding-left:2mm; text-align:center" bgcolor='#C0C0C0'>
                            Transaction Date
                        </th>
                        <th width='155mm' style="padding-right:2mm; text-align:center" bgcolor='#C0C0C0'>
                            Particular(s)
                        </th>
                        <th width='50mm' style="padding-right:2mm; text-align:center" bgcolor='#C0C0C0'>
                            Balance
                        </th>
                    </tr>
                </table>
            </div>
        </header>

        <footer>
            <table class='page_footer' style='width: 100%; border-top: solid 1px #000;'>
                <tr>
                    <td style='text-align: left; width: 95%; font-size:9px;'><b> Finance V2 | Run
                            date:<?php echo date('j-F Y h:i a'); ?> | Outstanding Balance (Detailed) ({{ $header->branch_location }}) -
                            {{ date('F Y', strtotime($header->cutoff)) }}</b></td>
                    <td style='text-align: right; width: 5%; font-size:9px;'><strong class="page-number"></strong>
                    </td>
                </tr>

            </table>
        </footer>


        <table cellspacing='0' cellpadding='0'
            style='font-size:11px;  top:27mm; left:0mm; position:relative; width:260mm; height:8mm; '>
            @foreach ($body as $value)
                <tr>
                    <td width='25mm' align="left">
                        {{ trim($value['refno']) }}
                    </td>
                    <td width='30mm' align="center" style="padding-left:2mm;">
                        {{ date('Y-m-d', strtotime($value['refdate'])) }}
                    </td>
                    <td width='155mm' align="left" style="padding-right:2mm;">
                        {{ trim($value['particulars']) }}
                    </td>
                    <td width='50mm' align="right" style="padding-right:2mm;">
                        {{ number_format($value['balance'], 2) }}
                    </td>
                </tr>
                @php
                    $total_balance += $value['balance'];
                    $total_rows += 1;
                @endphp
                @if ($total_rows > 20)
                @endif
            @endforeach
            @if (count($body) > 0)
                <tr>
                    <td width='250mm' colspan="4">
                        <hr
                            style=" position: relative;
                        border: none;
                        height: 3px;
                        background: black;" />
                    </td>
                </tr>
                <tr style="page-break-after: never;">
                    <td width='55mm' colspan="2" align="right">&nbsp;</td>
                    <td width='155mm' align="right"><b>TOTAL:</b></td>
                    <td align="right"><b>@php echo number_format($total_balance,2) @endphp</b></td>
                </tr>
            @endif
        </table>



    </page>
</body>

</html>
