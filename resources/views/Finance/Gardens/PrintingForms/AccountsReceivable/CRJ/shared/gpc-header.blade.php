<header>
    <table style="font-size: 14px; border-bottom: solid 1px black; width: 100%;">
        <td>
            <div style="font-weight: bold; text-transform: uppercase;">{{ $header['title'] ?? 'CASH RECEIPT JOURNAL' }}
            </div>
            <div style="text-transform: uppercase;">{{ $header['branch_details'] }}</div>
            <div style="font-style: italic;">{{ $header['period_covered'] ?? ($header['covered_period'] ?? '') }}</div>
        </td>
    </table>

    <div style="position:absolute; width:100%; height:7mm; left:0mm; top:10mm;">
        <table width="100%">
            <tr>
                <td align='left'><b style='font-size:12px;'>
                        @if (($gpc_key ?? 'lots') === 'plan')
                            GROSS PROFIT COMPUTATION - PLAN (TRIVANTAGE)
                        @elseif (($gpc_key ?? 'lots') === 'plus')
                            GROSS PROFIT COMPUTATION - PLAN (TRIVANTAGE PLUS)
                        @elseif (($gpc_key ?? 'lots') === 'disc')
                            GROSS PROFIT COMPUTATION - DISCOUNT
                        @else
                            GROSS PROFIT COMPUTATION - LOT
                        @endif
                    </b></td>
                <td align='right'>
                    <b style='font-size:10px;'>OR SOURCE: {{ $or_brname }} [{{ $or_brcode }}]</b>
                </td>
            </tr>
        </table>

        <table style='width:100%; font-size:9px; color:#222;'>
            @include('Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.shared.col-gpc')
        </table>
    </div>

</header>
