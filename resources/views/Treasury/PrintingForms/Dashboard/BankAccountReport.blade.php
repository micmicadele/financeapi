<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    @include('Treasury.components.page-css')

    <style>
        @page {
            margin: 80px 20px 20px;
        }

        header {
            position: fixed;
            top: -70px;
            left: 0px;
            right: 0px;
            height: 20px;
        }

        footer {
            position: fixed;
            bottom: -20px;
            left: 0px;
            right: 0px;
            height: 20px;
        }

        .page-number:before {
            content: "Page: " counter(page);
        }

        /* Totals row styling - Light highlight */
        tr.totals-row {
            background-color: #FFFACD !important;
            font-weight: bold;
        }

        tr.totals-row td {
            background-color: #FFFACD !important;
            font-weight: bold;
            padding: 8px 4px;
        }

        /* Prevent text wrapping in numeric cells */
        td.text-right {
            white-space: nowrap;
            overflow: hidden;
            text-overflow: clip;
        }

        /* Prevent text wrapping in center aligned cells */
        td.text-center {
            white-space: nowrap;
            overflow: hidden;
            text-overflow: clip;
        }
    </style>
</head>

<body>
    @include('Treasury.components.page-footer')

    @php
        function formatPrice($num)
        {
            return $num == 0 || $num == null || $num == '' ? '0.00' : number_format($num, 2, '.', ',');
        }
    @endphp

    <header>
        <table class="w-full border-bottom" style="font-size: 14px">
            <tr>
                <td style="width: 50%;">
                    <div class="font-bold uppercase">{{ $head->title }}</div>
                    <div class="uppercase">{{ $head->branch_details->BrLoc }}</div>
                    <div style="font-style: italic;">Printed Date: {{ now()->format('F d, Y') }}</div>
                </td>
                <td style="width: 50%; text-align: right; vertical-align: top;">
                    @if(isset($head->dateRange) && $head->dateRange)
                        <div style="margin-top: 0px; font-size: 12px;">
                            @php
                                $dateFrom = is_array($head->dateRange) ? ($head->dateRange['from'] ?? 'N/A') : ($head->dateRange->from ?? 'N/A');
                                $dateTo = is_array($head->dateRange) ? ($head->dateRange['to'] ?? 'N/A') : ($head->dateRange->to ?? 'N/A');
                            @endphp
                            <span style="font-weight: 500;">Date From:</span> {{ $dateFrom }} <br>
                            <span style="font-weight: 500;">Date To:</span> {{ $dateTo }}
                        </div>
                    @endif
                </td>
            </tr>
        </table>
    </header>

    <table class="w-full border-spacing-none text-xs">
        <thead>
            <tr>
                <th class="border pa-xs">Account Name</th>
                <th class="border pa-xs">Account Number</th>
                <th class="border pa-xs">Account Code</th>
                <th class="border pa-xs">Actual Beginning Balance</th>
                <th class="border pa-xs">Daily Collections</th>
                <th class="border pa-xs">Fund Transfer Receipts</th>
                <th class="border pa-xs">Disbursements</th>
                <th class="border pa-xs">Bank Balance</th>
                <th class="border pa-xs">Fund Transfer in Transit</th>
                <th class="border pa-xs">Scheduled Release Check</th>
                <th class="border pa-xs">Release Check</th>
                <th class="border pa-xs">Adjusted Bank Balance</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($body as $info)
                @if ($info->BranchName === 'TOTALS')
                    <tr class="totals-row">
                        <td class="pa-xs" style="font-weight: bold; background-color: #FFFACD; white-space: nowrap;"><strong>TOTAL:</strong> {{ $info->BankName }}</td>
                        <td class="pa-xs text-center" style="font-weight: bold; background-color: #FFFACD; white-space: nowrap;">{{ $info->AcctNum }}</td>
                        <td class="pa-xs text-center" style="font-weight: bold; background-color: #FFFACD; white-space: nowrap;">{{ $info->AcctCode }}</td>
                        <td class="pa-xs text-right" style="font-weight: bold; background-color: #FFFACD; white-space: nowrap;">{{ formatPrice($info->BegBal) }}</td>
                        <td class="pa-xs text-right" style="font-weight: bold; background-color: #FFFACD; white-space: nowrap;">{{ formatPrice($info->Daily) }}</td>
                        <td class="pa-xs text-right" style="font-weight: bold; background-color: #FFFACD; white-space: nowrap;">{{ formatPrice($info->TotalIntransitReceivedFunds) }}</td>
                        <td class="pa-xs text-right" style="font-weight: bold; background-color: #FFFACD; white-space: nowrap;">{{ formatPrice($info->TotalDV) }}</td>
                        <td class="pa-xs text-right" style="font-weight: bold; background-color: #FFFACD; white-space: nowrap;">{{ formatPrice($info->BankBalance) }}</td>
                        <td class="pa-xs text-right" style="font-weight: bold; background-color: #FFFACD; white-space: nowrap;">{{ formatPrice($info->TotalIntransitFunds) }}</td>
                        <td class="pa-xs text-right" style="font-weight: bold; background-color: #FFFACD; white-space: nowrap;">{{ formatPrice($info->TotalForReleaseCheck) }}</td>
                        <td class="pa-xs text-right" style="font-weight: bold; background-color: #FFFACD; white-space: nowrap;">{{ formatPrice($info->TotalReleasedCheck) }}</td>
                        <td class="pa-xs text-right" style="font-weight: bold; background-color: #FFFACD; white-space: nowrap;">{{ formatPrice($info->AdjustedBalance) }}</td>
                    </tr>
                @else
                    <tr>
                        <td class="pa-xs">{{ $info->BankName }}</td>
                        <td class="pa-xs text-center" style="white-space: nowrap;">{{ $info->AcctNum }}</td>
                        <td class="pa-xs text-center" style="white-space: nowrap;">{{ $info->AcctCode }}</td>
                        <td class="pa-xs text-right" style="white-space: nowrap;">{{ formatPrice($info->BegBal) }}</td>
                        <td class="pa-xs text-right" style="white-space: nowrap;">{{ formatPrice($info->Daily) }}</td>
                        <td class="pa-xs text-right" style="white-space: nowrap;">{{ formatPrice($info->TotalIntransitReceivedFunds) }}</td>
                        <td class="pa-xs text-right" style="white-space: nowrap;">{{ formatPrice($info->TotalDV) }}</td>
                        <td class="pa-xs text-right" style="white-space: nowrap;">{{ formatPrice($info->BankBalance) }}</td>
                        <td class="pa-xs text-right" style="white-space: nowrap;">{{ formatPrice($info->TotalIntransitFunds) }}</td>
                        <td class="pa-xs text-right" style="white-space: nowrap;">{{ formatPrice($info->TotalForReleaseCheck) }}</td>
                        <td class="pa-xs text-right" style="white-space: nowrap;">{{ formatPrice($info->TotalReleasedCheck) }}</td>
                        <td class="pa-xs text-right" style="white-space: nowrap;">{{ formatPrice($info->AdjustedBalance) }}</td>
                    </tr>
                @endif
            @endforeach
        </tbody>
    </table>
</body>

</html>
