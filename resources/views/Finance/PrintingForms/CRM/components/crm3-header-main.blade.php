<!-- Define header and footer blocks before your content -->
<header>
    <div
        style="position:absolute; width:15mm; height:8mm; left:0mm; top:0mm; border:solid 0px #A7A7A7; background:#A7A7A7; ">
    </div>

    <div
        style="left:4mm; text-align:left; position:absolute; width:300mm; height:8mm; left:16mm; top:0mm; border:solid 0px
    #E3E3E3; background:#E3E3E3; font-size:20px;">
        <b>CONTRACT RECEIVABLE MONITORING - SUMMARY</b>
    </div>

    <div style='position:absolute; width:80mm; height:12mm; left:2mm; top:8mm;'>
        <img src="eg_logo.png" width=250 height=70 />
    </div>

    <br />

    <div style="position:absolute; width:150mm; height:5mm; text-align:right; right:5mm; top:11mm; font-size:12px;">
        <b>{{ strtoupper($header['branch_details']->BrLoc) }}</b> <br />
        <p style="font-size:8px!important;">{{ strtoupper($header['branch_details']->BrAddress) }}</p>
    </div>

    <div style="position:absolute; width:80mm; height:5mm; text-align:right; right:5mm; top:21mm; font-size:12px;">
        <b>{{ $header['period_covered'] }}</b>
    </div>

    <div
        style='position:absolute; width:50mm; height:7mm; right:5mm; top:1mm; font-size:16px; color:red; text-align:right;'>
        {{ $header['draft'] }}
    </div>

    <table border=1 style="font-size:10px; position:relative; width:100%; height:7mm; left:0mm; top:24mm; color:#222;">
        <tr>
            <th rowspan='2' width='50mm' height='16' style='text-align:center;' bgcolor='#f2f2f2'>
                Contract<br />Group
            </th>
            <th rowspan='2' width='20mm' height='16' style='text-align:center;' bgcolor='#f2f2f2'>
                Contract<br />Type
            </th>
            <th colspan='7' height='16' style='text-align:center;' bgcolor='#f2f2f2'>
                Beginning Balance
            </th>
            <th colspan='4' height='16' style='text-align:center;' bgcolor='#f2f2f2'>
                Cash Receipt Journal
            </th>
            <th rowspan='2' width='20mm' height='16' style='text-align:center;' bgcolor='#f2f2f2'>
                Adjustment Entry
            </th>
            <th rowspan='2' width='20mm' height='16' style='text-align:center;' bgcolor='#f2f2f2'>
                Cancelled Amount
            </th>
            <th rowspan='2' width='20mm' height='16' style='text-align:center;' bgcolor='#f2f2f2'>
                Ending <br /> Balance
            </th>
        </tr>
        <tr>
            <th width='15mm' height='16' style='text-align:center;' bgcolor='#f2f2f2'>
                Forward
            </th>
            <th width='15mm' height='16' style='text-align:center;' bgcolor='#f2f2f2'>
                Recall
            </th>
            <th width='15mm' height='16' style='text-align:center;' bgcolor='#f2f2f2'>
                Restruc
            </th>
            <th width='15mm' height='16' style='text-align:center;' bgcolor='#f2f2f2'>
                Transfer
            </th>
            <th width='15mm' height='16' style='text-align:center;' bgcolor='#f2f2f2'>
                Upgrd
            </th>
            <th width='15mm' height='16' style='text-align:center;' bgcolor='#f2f2f2'>
                Downgrd
            </th>
            <th width='15mm' height='16' style='text-align:center;' bgcolor='#f2f2f2'>
                SJ
            </th>
            <th width='15mm' height='16' style='text-align:center;' bgcolor='#f2f2f2'>Cash</th>
            <th width='15mm' height='16' style='text-align:center;' bgcolor='#f2f2f2'>FP</th>
            <th width='15mm' height='16' style='text-align:center;' bgcolor='#f2f2f2'>DP</th>
            <th width='15mm' height='16' style='text-align:center;' bgcolor='#f2f2f2'>Inst</th>
        </tr>
    </table>
</header>
