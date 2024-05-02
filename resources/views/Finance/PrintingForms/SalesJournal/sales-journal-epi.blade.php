<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>SALES JOURNAL - EPI</title>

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
    <page backtop="35mm" backbottom="5mm" backleft="1mm" backright="1mm">


        <!-- Define header and footer blocks before your content -->
        <header>
            <div
                style="position:absolute; width:15mm; height:7mm; left:0mm; top:0mm; border:solid 0px #A7A7A7; background:#A7A7A7; font-size:20px;">
            </div>
            <div
                style="text-align:left; position:absolute; width:188mm; height:7mm; left:15mm; top:0mm; border:solid 0px #E3E3E3; background:#E3E3E3; font-size:22px;">
                &nbsp;&nbsp;&nbsp;<b>SALES JOURNAL - EPI</b>
            </div>
            <div style="position:absolute; width:80mm; height:12mm; left:2mm; top:7mm;">
                <img src="eg_logo.png" width=250 height=70 />
            </div>
            </div>
            <br />
            <div
                style="position:absolute; width:80mm; height:5mm; text-align:right; right:5mm; top:11mm; font-size:12px;">
                <b>{{ $header->branch_location }}</b>
            </div>

            <div
                style="position:absolute; width:80mm; height:5mm; text-align:right; right:5mm; top:15mm; font-size:12px;">
                <b>{{ $header->period }}</b>
            </div>

            <div style="position:absolute; width:188mm; height:7mm; left:0mm; top:30mm;">

                {{-- headder1 --}}
                <table border="1" style="font-size:11px;">
                    <tr>
                        <th width="40" rowspan="2" style="text-align:center" bgcolor="#C0C0C0">
                            Date
                        </th>
                        <th width="60" rowspan="2" style="text-align:center" bgcolor="#C0C0C0">
                            Contract No.
                        </th>
                        <th width="120" rowspan="2" style="text-align:center" bgcolor="#C0C0C0">
                            Buyer's Name
                        </th>
                        <th width="33" rowspan="2" style="text-align:center" bgcolor="#C0C0C0">
                            # of <br />Lots
                        </th>
                        <th colspan="2" style="text-align:center" bgcolor="#C0C0C0">
                            Contract Receivable
                        </th>
                        <th width="60" rowspan="2" style="text-align:center" bgcolor="#C0C0C0">
                            PCF
                        </th>
                        <th width="60" rowspan="2" style="text-align:center" bgcolor="#C0C0C0">
                            Sales
                        </th>
                        <th width="60" rowspan="2" style="text-align:center" bgcolor="#C0C0C0">
                            Remarks
                        </th>
                    </tr>

                    <tr>
                        <th width="60" height="15" style="text-align:center" bgcolor="#C0C0C0">
                            Lot Price
                        </th>
                        <th width="60" height="15" style="text-align:center" bgcolor="#C0C0C0">
                            Doc Fee
                        </th>
                    </tr>
                </table>
            </div>
        </header>


        @php
            // initialize
            $i = 0;
            $arrentry = [];
            $arrnolots = [];
            $arrtrivplan = [];

            $with_data = false;
            $with_data = count($body->installment) > 0 ? true : false;
        @endphp

        @if ($with_data == true)
            @php
                $inst_total_lot = 0;
                $inst_total_contrec = 0;
                $inst_total_docfee = 0;
                $inst_total_pcf = 0;
                $inst_total_sales = 0;
            @endphp
        @endif

        {{-- Installment | Lot // $withdata = yes --}}
        <table style="font-size:9px; position:relative; width:188mm; height:7mm; left:0mm; top:27mm;">
            <tr>
                <td colspan="9" align='center'><b><u>I N S T A L L M E N T</u></b></td>
            </tr>
        </table>

        {{-- Trivantage // $withdata = no --}}
        <table style="font-size:9px; position:relative; width:188mm; height:7mm; left:0mm; top:27mm;">
            <tr>
                <td colspan=6 align='center'><b><u>I N S T A L L M E N T</u></b><br>&nbsp;</td>
            </tr>
        </table>

        {{-- Cash | Lot // $withdata yes --}}
        <table style="font-size:9px; position:relative; width:188mm; height:7mm; left:0mm; top:27mm;">
            <tr>
                <td colspan=11 align='center'><b><u>C A S H</u></b></td>
            </tr>"
        </table>


        {{-- Trivantage // $withdata = yes --}}
        <table style="font-size:9px; position:relative; width:188mm; height:7mm; left:0mm; top:27mm;">
            <tr>
                <td colspan=6 align='center'><b><u>C A S H</u></b><br>&nbsp;</td>
            </tr>
        </table>

        {{-- Trivantage | Cash // $withdata = yes --}}
        <table style="font-size:9px; position:relative; width:188mm; height:7mm; left:0mm; top:27mm;">
            <tr>
                <td colspan=6 align='center'><b><u>C A S H</u></b><br>&nbsp;</td>
            </tr>
        </table>

        {{-- header2 --}}
        <table border='1' bordercolor='#333333' style='border-top-style:none'>
            <tr>
                <th width='70' rowspan=2 align='center' bgcolor='#C0C0C0'>Date</th>
                <th width='90' rowspan=2 align='center' bgcolor='#C0C0C0'>Contract No.</th>
                <th width='230' rowspan=2 align='center' bgcolor='#C0C0C0'>Buyer's Name</th>
                <th width='50' rowspan=2 align='center' bgcolor='#C0C0C0'>Category</th>
                <th width='50' rowspan=2 align='center' bgcolor='#C0C0C0'># of<br>Lots</th>
                <th width='150' colspan=2 align='center' bgcolor='#C0C0C0'>Contract Receivable</th>
                <th width='70' rowspan=2 align='center' bgcolor='#C0C0C0'>PCF</th>
                <th width='70' rowspan=2 align='center' bgcolor='#C0C0C0'>Misc<br>Income</th>
                <th width='70' rowspan=2 align='center' bgcolor='#C0C0C0'>Due to EPI</th>
                <th width='90' rowspan=2 align='center' bgcolor='#C0C0C0'>Remarks</th>
            </tr>
            <tr>
                <th width='90' align='center' bgcolor='#C0C0C0'>Lot Price</th>
                <th width='80' align='center' bgcolor='#C0C0C0'>Doc Fee</th>
            </tr>
        </table>

        {{-- COMPLETE LIST | lot // $withdata = yes --}}
        <table style="font-size:9px; position:relative; width:188mm; height:7mm; left:0mm; top:27mm;">
            <tr>
                <td colspan=11 align='center'><b><u>COMPLETE LIST</u></b></td>
            </tr>
        </table>

        {{-- COMPLETE LIST // $withdata = yes --}}
        <table>
            <tr>
                <td colspan=6 align='center'><b><u>COMPLETE LIST</u></b><br>&nbsp;</td>
            </tr>
        </table>


        {{-- header3 --}}
        <table cellspacing='0' border='1' bordercolor='#333333' style='border-top-style:none'>
            <tr>
                <th width='100' align='center' bgcolor='#C0C0C0'>Account<br>Code</th>
                <th width='500' align='center' bgcolor='#C0C0C0'>Account Name</th>
                <th width='150' align='center' bgcolor='#C0C0C0'>Debit</th>
                <th width='150' align='center' bgcolor='#C0C0C0'>Credit</th>
            </tr>
        </table>



        @if ($i >= 16)
            @php
                $i = 0;
                $one_page = false;
            @endphp
        @endif
        </table>

        <footer>
            <table style="width:340mm; border-top: solid 1px #000;">
                <tr>
                    <td style="text-align: left; width: 50%; font-size:9px;">
                        <b>Run date:<?php echo date('j-F Y h:i a'); ?></b>
                    </td>
                    <td style="text-align: right; width: 50%; font-size:9px;">
                        <strong class="page-number"></strong>
                    </td>
                </tr>
                </tr>
            </table>
        </footer>

    </page>
</body>

</html>
