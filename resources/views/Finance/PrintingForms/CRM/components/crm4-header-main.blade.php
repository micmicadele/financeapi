<!-- Define header and footer blocks before your content -->
<header>
    <div
        style="position:absolute; width:15mm; height:8mm; left:0mm; top:0mm; border:solid 0px #A7A7A7; background:#A7A7A7; ">
    </div>

    <div
        style="left:4mm; text-align:left; position:absolute; width:300mm; height:8mm; left:16mm; top:0mm; border:solid 0px
    #E3E3E3; background:#E3E3E3; font-size:20px;">
        <b>CONTRACT RECEIVABLE MONITORING - BALANCE CHECKER</b>
    </div>

    <div style='position:absolute; width:80mm; height:12mm; left:2mm; top:8mm;'>
        <img src="eg_logo.png" width=250 height=70 />
    </div>

    <br />

    <div style="position:absolute; width:150mm; height:5mm; text-align:right; right:5mm; top:11mm; font-size:12px;">
        <b>{{ strtoupper($header['branch_details']->BrLoc) }}</b> <br />
        <p style="font-size:8px!important;">{{ strtoupper($header['branch_details']->BrAddress) }}</p>
    </div>

    <div style="position:absolute; width:80mm; height:5mm; text-align:right; right:5mm; top:20mm; font-size:12px;">
        <b>{{ $header['period_covered'] }}</b>
    </div>

    <div style="position:absolute; width:100%; height:7mm; left:0mm; top:28mm;">

        <table border='1' style='font-size:12px; color:#222;'>
            <tr>
                <th rowspan='2' width='80mm' height='20' style='text-align:center;' bgcolor='#f2f2f2'>
                    CONTRACT NUMBER
                </th>
                <th colspan='2' height='20' style='text-align:center;' bgcolor='#f2f2f2'>
                    SL
                </th>
                <th colspan='2' height='20' style='text-align:center;' bgcolor='#f2f2f2'>
                    CRM
                </th>
                <th colspan='2' height='20' style='text-align:center;' bgcolor='#f2f2f2'>
                    DIFFERENCE
                </th>
            </tr>
            <tr>
                <th width='30mm' height='16' style='text-align:center;' bgcolor='#f2f2f2'>
                    LOT / EPI
                </th>
                <th width='30mm' height='16' style='text-align:center;' bgcolor='#f2f2f2'>
                    PLAN
                </th>
                <th width='30mm' height='16' style='text-align:center;' bgcolor='#f2f2f2'>
                    LOT / EPI
                </th>
                <th width='30mm' height='16' style='text-align:center;' bgcolor='#f2f2f2'>
                    PLAN</th>
                <th width='30mm' height='16' style='text-align:center;' bgcolor='#f2f2f2'>
                    LOT / EPI
                </th>
                <th width='30mm' height='16' style='text-align:center;' bgcolor='#f2f2f2'>
                    PLAN
                </th>
            </tr>
        </table>

    </div>
</header>
