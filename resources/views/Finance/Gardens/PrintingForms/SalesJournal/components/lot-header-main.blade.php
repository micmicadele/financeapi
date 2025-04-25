<!-- Define header and footer blocks before your content -->
<header>
    @if ($areacount == 0)
        @if ($child_key != 'INSTALLMENT')
            <div style="position:relative; width:100%; left:0mm;  height:7mm; font-size:14px; font-weight: bold;">
                <table width="100%" cellspacing='0' style=' border-top-style:none;'>
                    <div style="font-weight: bold; text-transform: uppercase;">{{ $header['title'] }}</div>
                </table>
            </div>
        @endif
        <div style="position:relative; width:100%; left:0mm; height:7mm; font-size:11px;">
            @if ($child_key == 'INSTALLMENT')
                <table width="100%" cellspacing=' 0' style=' border-top-style:none;'>
                    <div style="font-weight: bold; text-transform: uppercase; font-size: 14;">{{ $header['title'] }}</div>
                    <div style="text-transform: uppercase;">{{ $header['branch_details']->BrLoc }}</div>
                    <div style="font-style: italic;">{{ $header['period_covered'] }}</div>
                </table>
            @endif

            <table width="100%" cellspacing='0' border='1' bordercolor='#333333'
                style='border-top-style:none; position: relative;'>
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
                </tabl>
        </div>
    @endif
</header>
