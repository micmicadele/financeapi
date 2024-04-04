<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>SALES JOURNAL - EXPANSION</title>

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
                style="text-align:center;position:absolute; width:328mm; height:7mm; left:16mm; top:0mm; border:solid 0px #E3E3E3; background:#E3E3E3; font-size:22px;">
                &nbsp;&nbsp;&nbsp;<b>SALES JOURNAL - EXPANSION</b>
            </div>
            <div style="position:absolute; width:80mm; height:12mm; left:2mm; top:4mm;">
                <img src="eg_logo.png" width=250 height=70 />
            </div>
            </div>
            <br />
            <div
                style="position:absolute; width:80mm; height:5mm; text-align:right; right:0mm; top:11mm; font-size:12px;">
                <b>{{ $header->branch_location }}</b>
            </div>
            <div
                style="position:absolute; width:80mm; height:5mm; text-align:right; right:0mm; top:14mm; font-size:11px;">
                {{ $header->branch_address }}
            </div>

            <div style="position:absolute; left:5mm; top:26mm; font-size:11px">
                <b>{{ $header->acctcode }} - {{ $header->account_name }}</b>
            </div>
            <div style="position:absolute; left:5mm; top:30mm; font-size:11px">
                <b>As of {{ $header->cutoff }}</b>
            </div>

            <div style="position:absolute; width:328mm; height:7mm; left:0mm; top:36mm;">
                {{-- header1 --}}
                <table border="1" style="font-size:11px;">
                    <tr>
                        <th width='80' rowspan=2 align='center' bgcolor='#C0C0C0'>Date</th>
                        <th width='100' rowspan=2 align='center' bgcolor='#C0C0C0'>Contract No.</th>
                        <th width='230' rowspan=2 align='center' bgcolor='#C0C0C0'>Buyer's Name</th>
                        <th width='50' rowspan=2 align='center' bgcolor='#C0C0C0'># of<br>Lots</th>
                        <th width='200' colspan=2 align='center' bgcolor='#C0C0C0'>Contract
                            Receivable</th>
                        <th width='90' rowspan=2 align='center' bgcolor='#C0C0C0'>PCF</th>
                        <th width='120' rowspan=2 align='center' bgcolor='#C0C0C0'>Sales</th>
                        <th width='120' rowspan=2 align='center' bgcolor='#C0C0C0'>Remarks</th>
                    </tr>
                    <tr>
                        <th width='120' align='center' bgcolor='#C0C0C0'>Lot Price</th>
                        <th width='80' align='center' bgcolor='#C0C0C0'>Doc Fee</th>
                    </tr>
                </table>
            </div>
        </header>

        <table style="font-size:9px; position:relative; width:328mm; height:7mm; left:0mm; top:38mm;">

        </table>

        {{-- header2 --}}
        <table border='1' bordercolor='#333333' style='border-top-style:none'>
            <tr>
                <th width='80' align='center' bgcolor='#C0C0C0'>Date</th>
                <th width='100' align='center' bgcolor='#C0C0C0'>Contract No.</th>
                <th width='280' align='center' bgcolor='#C0C0C0'>Buyer's Name</th>
                <th width='120' align='center' bgcolor='#C0C0C0'>Contract<br>Receivables</th>
                <th width='120' align='center' bgcolor='#C0C0C0'>Sales</th>
                <th width='120' align='center' bgcolor='#C0C0C0'>Remarks</th>
            </tr>
        </table>

        {{-- header3 --}}
        <table border='1' bordercolor='#333333' style='border-top-style:none'>
            <tr>
                <th width='100' align='center' bgcolor='#C0C0C0'>Account<br>Code</th>
                <th width='500' align='center' bgcolor='#C0C0C0'>Account Name</th>
                <th width='150' align='center' bgcolor='#C0C0C0'>Debit</th>
                <th width='150' align='center' bgcolor='#C0C0C0'>Credit</th>
            </tr>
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
