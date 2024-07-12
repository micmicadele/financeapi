<!-- Define header and footer blocks before your content -->
<header>
    <div
        style="position:absolute; width:15mm; height:8mm; left:0mm; top:0mm; border:solid 0px #A7A7A7; background:#A7A7A7; ">
    </div>

    <div
        style="left:4mm; text-align:left; position:absolute; width:250mm; height:8mm; left:16mm; top:0mm; border:solid 0px
        #E3E3E3; background:#E3E3E3; font-size:20px;">
        <b>GENERAL LEDGER</b>
    </div>

    <div style='position:absolute; width:80mm; height:12mm; left:2mm; top:8mm;'>
        <img src="eg_logo.png" width=250 height=70 />
    </div>

    <div align="right" style='position:absolute; width:100mm; height:5mm; right:0mm; top:18mm; font-size:12px;'>
        Period From
        {{ date('F j, Y', strtotime($header->date_from)) }} To {{ date('F j, Y', strtotime($header->date_to)) }}
    </div>

    <div style="position:absolute; width:260mm; height:7mm; left:0mm; top:24mm;">

        <table border='1' style='font-size:12px; border-top-style:none'>
            <tr>
                <th width='100' height='25' valign='middle' align='center' bgcolor='#C0C0C0'>Reference#</th>
                <th width='100' height='25' valign='middle' align='center' bgcolor='#C0C0C0'>Ref. Date</th>
                <th width='668' height='25' valign='middle' align='center' bgcolor='#C0C0C0'>Particulars</th>
                <th width='100' height='25' valign='middle' align='center' bgcolor='#C0C0C0'>Debit</th>
                <th width='100' height='25' valign='middle' align='center' bgcolor='#C0C0C0'>Credit</th>
                <th width='100' height='25' valign='middle' align='center' bgcolor='#C0C0C0'>Balance</th>
            </tr>
        </table>

    </div>
</header>
