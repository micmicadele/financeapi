<!-- Define header and footer blocks before your content -->
<header>

    <div style="font-weight: bold; text-transform: uppercase;">{{ $header['title'] }}</div>
    <div style="text-transform: uppercase;">{{ $header['branch_details']->BrLoc }}</div>
    <div style="font-style: italic;">{{ $header['period_covered'] }}</div>
    <hr>
    <!-- <div style="position:absolute; width:100%; height:5mm; text-align:left; right:5mm; top:21mm; font-size:12px;">
        <b>{{ $header['period_covered'] }}</b>
    </div> -->

    @if ($areacount == 0)
        <div style="position:relative; width:100%; left:0mm; top:0mm; height:7mm; font-size:11px;">

            <table width="100%" cellspacing='0' border='1' bordercolor='#333333' style='border-top-style:none'>
                <tr>
                    <th width="20mm" rowspan="2" style="text-align:center" bgcolor="#df2f2f2">
                        Date
                    </th>
                    <th width="22mm" rowspan="2" style="text-align:center" bgcolor="#df2f2f2">
                        Contract No.
                    </th>
                    <th width="55mm" rowspan="2" style="text-align:center" bgcolor="#df2f2f2">
                        Buyer's Name
                    </th>
                    <th width="10mm" rowspan="2" style="text-align:center" bgcolor="#df2f2f2">
                        # of <br />Lots
                    </th>
                    <th colspan="2" style="text-align:center" bgcolor="#df2f2f2">
                        Contract Receivable
                    </th>
                    <th width="20mm" rowspan="2" style="text-align:center" bgcolor="#df2f2f2">
                        PCF
                    </th>
                    <th width="20mm" rowspan="2" style="text-align:center" bgcolor="#df2f2f2">
                        Sales
                    </th>
                    <th width="10mm" rowspan="2" style="text-align:center" bgcolor="#df2f2f2">
                        Remarks
                    </th>
                </tr>

                <tr>
                    <th width="20mm" height="15" style="text-align:center" bgcolor="#df2f2f2">
                        Lot Price
                    </th>
                    <th width="20mm" height="15" style="text-align:center" bgcolor="#df2f2f2">
                        Doc Fee
                    </th>
                </tr>
            </table>
        </div>
    @endif
</header>