    {{-- Page break --}}
    <tr>
        <td colspan="13">
            <div style="page-break-after: always;"></div>
        </td>
    </tr>
    </table>
    </div>
    <div style="position:absolute; width:340mm; height:7mm; left:0mm; top:0mm;">

        @include('Treasury.PrintingForms.AccountsReceivable.ORDCR.components.ordcr-header')


        <table style="width: 100%; margin-top: 10px; border-collapse: collapse;">
            <tr>
                <th rowspan="2" style="width: 8%; border: 1px solid #000000;">DATE</th>
                <th rowspan="2" style="width: 10%; border: 1px solid #000000;">
                    {{ $head['BrLoc'] == 'All Branches' ? 'BRANCH' : 'CONTRACT NUMBER' }}
                </th>
                <th rowspan="2" style="width: 15%; border: 1px solid #000000;">BUYER / CUSTOMER</th>
                <th rowspan="2" style="width: 6%; border: 1px solid #000000;">O.R NUMBER</th>
                <th rowspan="2" style="width: 6%; border: 1px solid #000000;">CHECK NUMBER</th>
                <th rowspan="2" style="width: 6%; border: 1px solid #000000;">CASH IN BANK</th>
                <th rowspan="2" style="width: 6%; border: 1px solid #000000;">FULL PAYMENT</th>
                <th rowspan="2" style="width: 8%; border: 1px solid #000000;">INSTALLMENT</th>
                <th rowspan="2" style="width: 8%; border: 1px solid #000000;">DOWNPAYMENT</th>
                <th rowspan="2" style="width: 6%; border: 1px solid #000000;">EVAT</th>
                <th colspan="3" style="width: 20%; border: 1px solid #000000;">S U N D R I E S</th>
            </tr>
            <tr>
                <th style="width: 8%; border: 1px solid #000000;">ACCT. CODE</th>
                <th style="width: 6%; border: 1px solid #000000;">DEBIT</th>
                <th style="width: 6%; border: 1px solid #000000;">CREDIT</th>
            </tr>
