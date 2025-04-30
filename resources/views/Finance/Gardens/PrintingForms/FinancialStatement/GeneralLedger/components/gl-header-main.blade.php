<!-- Define header and footer blocks before your content -->
<header>

    <div style="font-weight: bold; text-transform: uppercase;">{{ strtoupper($header['title']) }}</div>
    <div style="text-transform: uppercase;">{{ strtoupper($header['branch_details']->BrLoc) }}</div>
    <div style="font-style: italic;">{{ strtoupper($header['cut_off_date']) }}</div>

    <div style="position:absolute; width:100%; height:7mm; left:0mm; top:28mm;">
        <table border='1' style='font-size:11px; color:#222;'>
            <tr>
                <th width='24mm' height='8' style='text-align:center; ' bgcolor='#f2f2f2'>Account Entry</th>
                <th width='25mm' height='8' style='text-align:center; ' bgcolor='#f2f2f2'>Reference#</th>
                <th width='25mm' height='8' style='text-align:center; ' bgcolor='#f2f2f2'>Ref. Date</th>
                <th width='60mm' height='8' style='text-align:center; ' bgcolor='#f2f2f2'>Particulars</th>
                <th width='21mm' height='8' style='text-align:center; ' bgcolor='#f2f2f2'>Debit</th>
                <th width='21mm' height='8' style='text-align:center; ' bgcolor='#f2f2f2'>Credit</th>
                <th width='21mm' height='8' style='text-align:center; ' bgcolor='#f2f2f2'>Balance</th>
            </tr>
        </table>
    </div>
</header>