<!-- Define header and footer blocks before your content -->
<header>
    <div style='position:absolute; width:500mm; height:5mm; left:24mm; top:0mm; font-size:18px;'>
        <b>{{ $header->branch_location }}</b>
    </div>
    <div
        style='position:absolute; width:300mm; height:6mm; left:0mm; top:6mm; border:solid 0px #A7A7A7; background:#A7A7A7; font-size:20px;'>
    </div>
    <div
        style='position:absolute; width:317mm; height:6mm; left:18mm; top:6mm; vertical-align:middle; background:#E3E3E3; font-size:16px; padding-left:30px;'>
        <b>CONTRACT RECEIVABLE MONITORING - LOT</b>
    </div>
    <div style='position:absolute; width:100mm; height:5mm; right:0mm; top:7mm; font-size:12px;'>
        Period From
        {{ date('F j, Y', strtotime($header->date_from)) }} To {{ date('F j, Y', strtotime($header->date_to)) }}
    </div>

    <div style='position:absolute; width:20mm; height:6mm; left:4mm; top:0mm;'>
        <img src="eg_icon.png" width=70 height=70 />
    </div>

    <div style='position:absolute; width:100mm; height:5mm; left:313mm; top:16mm; font-size:16px; color:red;'>
        {{ $header->draft }}
    </div>

    <div style="position:absolute; width:100%; height:7mm; left:0mm; top:24mm;">

        <table style='font-size:11px; color:#222;'>
            <tr>
                <th rowspan='2' width='24mm' height='16' style='text-align:center; ' bgcolor='#f2f2f2'>
                    Contract<br />Number
                </th>
                <th rowspan='2' width='24mm' height='16' style='text-align:center; ' bgcolor='#f2f2f2'>
                    Contract<br />Date
                </th>
                <th colspan='7' height='16' style='text-align:center; ' bgcolor='#f2f2f2'>
                    Beginning Balance
                </th>
                <th colspan='4' height='16' style='text-align:center; ' bgcolor='#f2f2f2'>
                    Cash Receipt Journal
                </th>
                <th rowspan='2' width='24mm' height='16' style='text-align:center; ' bgcolor='#f2f2f2'>
                    Adjustment Entry
                </th>
                <th rowspan='2' width='24mm' height='16' style='text-align:center; ' bgcolor='#f2f2f2'>
                    Cancelled Amount
                </th>
                <th rowspan='2' width='24mm' height='16' style='text-align:center; ' bgcolor='#f2f2f2'>
                    Ending Balance
                </th>
                <th rowspan='2' width='24mm' height='16' style='text-align:center; ' bgcolor='#f2f2f2'>
                    Remarks
                </th>
            </tr>
            <tr>
                <th width='17.6mm' height='16' style='text-align:center;' bgcolor='#f2f2f2'>Forward</th>
                <th width='17.6mm' height='16' style='text-align:center;' bgcolor='#f2f2f2'>Recall</th>
                <th width='17.6mm' height='16' style='text-align:center;' bgcolor='#f2f2f2'>Restruc</th>
                <th width='17.6mm' height='16' style='text-align:center;' bgcolor='#f2f2f2'>Transfer</th>
                <th width='17.6mm' height='16' style='text-align:center;' bgcolor='#f2f2f2'>Upgrd</th>
                <th width='17.6mm' height='16' style='text-align:center;' bgcolor='#f2f2f2'>Downgrd</th>
                <th width='17.6mm' height='16' style='text-align:center;' bgcolor='#f2f2f2'>SJ</th>
                <th width='17.6mm' height='16' style='text-align:center;' bgcolor='#f2f2f2'>Cash</th>
                <th width='17.6mm' height='16' style='text-align:center;' bgcolor='#f2f2f2'>FP</th>
                <th width='17.6mm' height='16' style='text-align:center;' bgcolor='#f2f2f2'>DP</th>
                <th width='17.6mm' height='16' style='text-align:center;' bgcolor='#f2f2f2'>Inst
                </th>
            </tr>
        </table>
    </div>
</header>
