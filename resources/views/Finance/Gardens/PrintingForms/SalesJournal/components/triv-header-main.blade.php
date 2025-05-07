<!-- Define header and footer blocks before your content -->
<!-- <header>
    <div style="font-weight: bold; text-transform: uppercase;">{{ $header['title'] }}</div>
    <div style="text-transform: uppercase;">{{ $header['branch_details']->BrLoc }}</div>
    <div style="font-style: italic;">{{ $header['period_covered'] }}</div>
</header> -->
<!-- Define header and footer blocks before your content -->
<header>
    @if ($areacount == 0)
        <div style="position:relative; width:100%; left:0mm; height:7mm; font-size:11px; top: 7mm;">
            @if ($first)
                <table width="100%" cellspacing=' 0' style=' border-top-style:none;'>
                    <div style="font-weight: bold; text-transform: uppercase; font-size: 14;">{{ $header['title'] }}</div>
                    <div style="text-transform: uppercase;">{{ $header['branch_details']->BrLoc }}</div>
                    <div style="font-style: italic;">{{ $header['period_covered'] }}</div>
                </table>
            @else
                <table width="100%" cellspacing=' 0' style=' border-top-style:none;'>
                    <div style="font-weight: bold; text-transform: uppercase; font-size: 14;">{{ $header['title'] }}</div>
                </table>
            @endif

            <table width="100%" cellspacing='0' border='1' bordercolor='#333333'
                style='border-top-style:none; position: relative;'>
                <tr>
                    <th width="20mm" style="text-align:center">
                        Date
                    </th>
                    <th width="30mm" style="text-align:center">
                        Contract No.
                    </th>
                    <th colspan=2 width="80mm" style="text-align:center">
                        Buyer's Name
                    </th>

                    <th colspan="2" width="50mm" style="text-align:center">
                        Contract Receivable
                    </th>
                    <th colspan=2 width="50mm" style="text-align:center">
                        Sales
                    </th>
                    <th width="30mm" style="text-align:center">
                        Remarks
                    </th>
                </tr>
            </table>
        </div>
    @endif
</header>