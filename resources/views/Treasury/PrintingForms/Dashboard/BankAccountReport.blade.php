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
            <td>
                <div class="font-bold uppercase">{{ $head->title }}</div>
                <div class="uppercase">{{ $head->branch_details->BrLoc }}</div>
                <div style="font-style: italic;">Printed Date: {{ now()->format('F d, Y') }}</div>
            </td>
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
                <tr>
                    <td class="pa-xs">{{ $info->BankName }}</td>
                    <td class="pa-xs text-center">{{ $info->AcctNum }}</td>
                    <td class="pa-xs text-center">{{ $info->AcctCode }}</td>
                    <td class="pa-xs text-right">{{ formatPrice($info->BegBal) }}</td>
                    <td class="pa-xs text-right">{{ formatPrice($info->Daily) }}</td>
                    <td class="pa-xs text-right">{{ formatPrice($info->TotalIntransitReceivedFunds) }}</td>
                    <td class="pa-xs text-right">{{ formatPrice($info->TotalDV) }}</td>
                    <td class="pa-xs text-right">{{ formatPrice($info->BankBalance) }}</td>
                    <td class="pa-xs text-right">{{ formatPrice($info->TotalIntransitFunds) }}</td>
                    <td class="pa-xs text-right">{{ formatPrice($info->TotalForReleaseCheck) }}</td>
                    <td class="pa-xs text-right">{{ formatPrice($info->TotalReleasedCheck) }}</td>
                    <td class="pa-xs text-right">{{ formatPrice($info->AdjustedBalance) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>

</html>
