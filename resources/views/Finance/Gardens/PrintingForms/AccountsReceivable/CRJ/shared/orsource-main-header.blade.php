<header>
    <table style="font-size: 14px; border-bottom: solid 1px black; width: 100%;">
        <td>
            <div style="font-weight: bold; text-transform: uppercase;">{{ $header['title'] ?? 'CASH RECEIPT JOURNAL' }}
            </div>
            <div style="text-transform: uppercase;">{{ $header['branch_details'] }}</div>
            <div style="font-style: italic;">{{ $header['period_covered'] ?? ($header['covered_period'] ?? '') }}</div>
        </td>
    </table>

    <div style="position:absolute; width:100%; height:7mm; left:0mm; margin-top:4mm;">
        <table width="100%">
            <tr>
                <td align='left'><b style='font-size:10px;'>ORIGINAL LOTS</b></td>
                <td align='right'>
                    <b style='font-size:10px;'>OR SOURCE: {{ $or_brname }} [{{ $or_brcode }}]</b>
                </td>
            </tr>
        </table>

        <table style='width:100%; font-size:11px; color:#222;'>
            @include('Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.shared.col-orsource')
        </table>
    </div>

</header>
