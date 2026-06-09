</table>

<div style="page-break-after: always;"></div>

<div style="position:relative; width:100%; height:7mm; font-size:9px; top:24mm; ">

    <table width="100%">
        <tr>
            <td align='left'><b style='font-size:10px;'>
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

<table style="font-size:9px; position:relative; width:100%; color:#222;">
