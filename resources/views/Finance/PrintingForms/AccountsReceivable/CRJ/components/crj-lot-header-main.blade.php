    <header>
        <div
            style='position:absolute; width:15mm; height:7mm; left:0mm; top:0mm; border:solid 0px #A7A7A7; background:#A7A7A7; font-size:20px;'>
        </div>
        <div
            style='position:absolute; width:252mm; height:7mm; left:16mm; top:0mm; border:solid 0px #E3E3E3; background:#E3E3E3; font-size:22px;'>
            <b>CASH RECEIPTS JOURNAL</b>
        </div>
        <div style='position:absolute; width:80mm; height:12mm; left:2mm; top:5mm;'>
            <img src='../../images/eglogo.png' width=250 height=70 />
        </div>
        <br />
        <div style='position:absolute; width:80mm; height:5mm; left:200mm; top:11mm; font-size:11px;'>
            <b>{{ $brname }}</b>
        </div>
        <div style='position:absolute; width:60mm; height:5mm; left:200mm; top:14mm; font-size:8px;'>
            {{ $braddr }}
        </div>

        <div style='position:absolute; width:100mm; height:5mm; left:200mm; top:23mm; font-size:12px;'>
            For the period
            {{ date('m/d/Y', strtotime($date1)) }} to {{ date('m/d/Y', strtotime($date2)) }}</div>
        <div style='position:absolute; top:30mm; text-align:right;'>
            <table>
                <tr>
                    <td width=617 align='left'><b style='font-size:10px;'>ORIGINAL LOTS</b></td>
                    <td width=350 align='right'><b style='font-size:10px;'>OR SOURCE: $dis_srcname [ $dis_source ]</b>
                    </td>
                </tr>
            </table>
            <table border=0 cellspacing=0 cellpadding=0 style='font-size:12px; font-weight:600;'>
                <tr style='background-color:#00f; color:#fff; font-size:15px; font-weight:800; text-align:center;'>
                    <td width=60>OR Date</td>
                    <td width=60>OR No.</td>
                    <td width=85>Contract No.</td>
                    <td width=165>Payee</td>
                    <td width=90>Pay For</td>
                    <td width=80>Principal</td>
                    <td width=80>Interest</td>
                    <td width=10>&nbsp;</td>
                    <td width=90>Acct Code</td>
                    <td width=80>Debit</td>
                    <td width=80>Credit</td>
                    <td width=60>EVAT</td>
                </tr>
            </table>
        </div>
    </header>
