<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>Working Paper</title>

<head>

    <style>
        /** Define the margins of your page **/
        @page {
            margin: 100px 25px;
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
    </style>
</head>

<body>
    <page backtop='55mm' backbottom='5mm' backleft='1mm' backright='1mm'>
        <!-- Define header and footer blocks before your content -->
        <header>
            <div style='position:absolute; width:15mm; height:7mm; left:0mm; top:0mm; border:solid 0px #A7A7A7; background:#A7A7A7; font-size:20px;'></div>
            <div style='position:absolute; width:328mm; height:7mm; left:16mm; top:0mm; border:solid 0px #E3E3E3; background:#E3E3E3; font-size:22px;'>&nbsp;&nbsp;&nbsp;<b>WORKING PAPER</b></div>

            <div style='position:absolute; width:80mm; height:12mm; left:2mm; top:5mm;'>
                <img src="{{ asset('eg_logo.png') }}" width=250 height=70 />
            </div>
            </div>
            <br />
            <div style='position:absolute; width:80mm; height:5mm; left:260mm; top:11mm; font-size:11px;'><b>{{ $header->branch_location }}</b></div>
            <div style='position:absolute; width:60mm; height:5mm; left:260mm; top:14mm; font-size:8px;'>{{$header->branch_address}}</div>

            <div style='position:absolute; left:5mm; top:28mm; font-size:11px'><b>{{$header->acctcode}} - {{$header->account_name}}</b></div>
            <div style='position:absolute; left:5mm; top:32mm; font-size:11px'><b>As of {{$header->cutoff}}</b></div>

            <div style='position:absolute; width:100mm; height:7mm; left:0mm; top:38mm;'>
                <table cellspacing='0' cellpadding='0' border='1' style='font-size:11px;'>
                    <tr>
                        <th width='183' rowspan='2' valign='middle' align='center' bgcolor='#C0C0C0'>Name</th>
                        <th width='275' rowspan='2' valign='middle' align='center' bgcolor='#C0C0C0'>Particulars</th>
                        <th width='75' rowspan='2' valign='middle' align='center' bgcolor='#C0C0C0'>Reference<br />Date</th>
                        <th width='75' rowspan='2' valign='middle' align='center' bgcolor='#C0C0C0'>Reference<br />Number</th>
                        <th width='75' height='25' rowspan='2' valign='middle' align='center' bgcolor='#C0C0C0'>Beginning<br />Balance</th>
                        <th height='25' colspan='2' valign='middle' align='center' bgcolor='#C0C0C0'>Voucher Register<br />Book</th>
                        <th width='75' height='25' rowspan='2' valign='middle' align='center' bgcolor='#C0C0C0'>Cash Receipts<br />Journal</th>
                        <th height='25' colspan='2' valign='middle' align='center' bgcolor='#C0C0C0'>Journal Voucher</th>
                        <th height='25' colspan='2' valign='middle' align='center' bgcolor='#C0C0C0'>Total Balance</th>
                        <th width='75' height='25' rowspan='2' valign='middle' align='center' bgcolor='#C0C0C0'>Ending<br />Balance</th>
                    </tr>

                    <tr>
                        <th width='70' height='25' valign='middle' align='center' bgcolor='#C0C0C0'>Debit</th>
                        <th width='70' height='25' valign='middle' align='center' bgcolor='#C0C0C0'>Credit</th>
                        <th width='70' height='25' valign='middle' align='center' bgcolor='#C0C0C0'>Debit</th>
                        <th width='70' height='25' valign='middle' align='center' bgcolor='#C0C0C0'>Credit</th>
                        <th width='70' height='25' valign='middle' align='center' bgcolor='#C0C0C0'>Debit</th>
                        <th width='70' height='25' valign='middle' align='center' bgcolor='#C0C0C0'>Credit</th>
                    </tr>
                </table>
            </div>
        </header>

        <footer>
            <table class='page_footer' style='width: 100%; border-top: solid 1px #000;'>
                <tr>
                    <td style='text-align: left; width: 50%; font-size:9px;'><b>Run date:<?php echo  date('j-F Y h:i a') ?></b></td>
                </tr>
            </table>
        </footer>

        <!-- Wrap the content of your PDF inside a main tag -->
        <main>
            <table cellspacing='0' cellpadding='0' style='font-size:9px;'>
                <?php
                foreach ($body as $row) {
                    //loop again

                    $name = $row['ee_details']["disname"];

                    echo "<tr>";

                    echo "<td width='182' rowspan=" . count($row['merged_details']) . " align='left'>$name</td>";
                    //column
                    foreach ($row['merged_details'] as $col) {
                        echo "<td width='182' align='left'>" . $col['particulars'] . "</td>";
                    }

                    echo "</tr>";
                }


                ?>
            </table>
        </main>
    </page>
</body>

</html>