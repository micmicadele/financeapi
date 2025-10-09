<!-- Define header and footer blocks before your content -->
<header>
    @if ($areacount == 0)
        <div style="position:relative; width:100%; left:0mm; height:7mm; font-size:9px;">
            @if ($first)
                <table width="100%" cellspacing=' 0' style=' border-top-style:none;'>
                    <div style="font-weight: bold; text-transform: uppercase; font-size: 14;">{{ strtoupper($header['title']) }}
                    </div>
                    <div style="text-transform: uppercase;">{{ strtoupper($header['branch_details']->BrLoc) }}</div>
                    <div style="font-style: italic;">{{ strtoupper($header['period_covered']) }}</div>
                </table>
            @else
                <table width="100%" cellspacing=' 0' style=' border-top-style:none;'>
                    <div style="font-weight: bold; text-transform: uppercase; font-size: 14;">{{ $header['title'] }}</div>
                </table>
            @endif

            <table width="100%" cellspacing='0' border='1' bordercolor='#333333'
                style='border-top-style:none; position: relative;'>
                <tr>
                    <th width="18mm" rowspan="2" style="text-align:center" bgcolor="#df2f2f2">
                        Date
                    </th>
                    <th width="18mm" rowspan="2" style="text-align:center" bgcolor="#df2f2f2">
                        Contract No.
                    </th>
                    <th width="40mm" rowspan="2" style="text-align:center" bgcolor="#df2f2f2">
                        Buyer's Name
                    </th>
                    <th width="10mm" rowspan="2" style="text-align:center" bgcolor="#df2f2f2">
                        Category
                    </th>
                    <th width="10mm" rowspan="2" style="text-align:center" bgcolor="#df2f2f2">
                        # of <br />Lots
                    </th>
                    <th colspan="2" style="text-align:center" bgcolor="#df2f2f2">
                        Contract Receivable
                    </th>
                    <th width="16mm" rowspan="2" style="text-align:center" bgcolor="#df2f2f2">
                        PCF
                    </th>
                    <th width="16mm" rowspan="2" style="text-align:center" bgcolor="#df2f2f2">
                        Misc Income
                    </th>
                    <th width="16mm" rowspan="2" style="text-align:center" bgcolor="#df2f2f2">
                        Due to EPI
                    </th>
                    <th width="16mm" rowspan="2" style="text-align:center" bgcolor="#df2f2f2">
                        Remarks
                    </th>
                </tr>

                <tr>
                    <th width="16mm" height="15" style="text-align:center" bgcolor="#df2f2f2">
                        Lot Price
                    </th>
                    <th width="16mm" height="15" style="text-align:center" bgcolor="#df2f2f2">
                        Doc Fee
                    </th>
                </tr>
            </table>
        </div>
    @endif
</header>