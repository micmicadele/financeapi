<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Advances Liquidation</title>

    @include('Treasury.components.page-css')

    <style>
        @page {
            margin: 130px 25px 140px;
        }

        header {
            position: fixed;
            top: -110px;
            left: 0px;
            right: 0px;
        }

        footer {
            position: fixed;
            bottom: -130px;
            left: 0px;
            right: 0px;
            height: 10px;
        }

        body {
            font-size: 11px;
        }
    </style>
</head>

<body>
    @php
        $tdebit = $tcredit = 0;
        switch (trim($branch->Company)) {
            case 'VENTURES':
                $logo = 'batven.png';
                break;
            case 'CREMATORY':
                $logo = 'ecc.png';
                break;
            case 'MORTUARY':
                $logo = 'chapels.png';
                break;
            case 'KIA':
                $logo = 'plmi.png';
                break;
            case 'GARDEN PAWS':
                $logo = 'pet.png';
                break;
            default:
                $logo = 'eg.png';
                break;
        }

        function formatDate($date)
        {
            return date_format(date_create($date), 'd-M Y');
        }

        function formatCurrency($str)
        {
            return $str == 0 ? '' : number_format($str, 2, '.', ',');
        }
    @endphp
    @include('Treasury.PrintingForms.AccountsPayable.components.page-header', [
        'title' => 'Advances Liquidation',
        'branch' => $branch,
        'logo' => $logo,
        'num' => $head->jvnum,
    ])

    <table class="w-full">
        <tr>
            <td class="align-top" width="15%">Book Entry Date</td>
            <td class="align-top" width="45%">: {{ formatDate($head->jvdate) }}</td>
            <td class="align-top" width="15%">RFV No.</td>
            <td class="align-top" width="25%">: {{ $head->rfvnum }}</td>
        </tr>
        <tr>
            <td class="align-top">Date Prepared</td>
            <td class="align-top">: {{ date('d-M Y') }}</td>
            <td class="align-top">Check Number</td>
            <td class="align-top">: {{ $head->chknumber }}</td>
        </tr>
        <tr>
            <td class="align-top">Description</td>
            <td class="align-top">: {{ $head->particular }}</td>
            <td class="align-top">Check Date</td>
            <td class="align-top">: {{ formatDate($head->rfvdate) }}</td>
        </tr>
    </table>

    <table class="w-full border-spacing-none">
        <thead class="border">
            <tr>
                <th class="pa-xs" width="15%">Account Code</th>
                <th class="pa-xs" width="45%">Account Name</th>
                <th class="pa-xs" width="20%">Debit</th>
                <th class="pa-xs" width="20%">Credit</th>
            </tr>
        </thead>
        <tbody class="border">
            @foreach ($body as $account)
                @php
                    $tdebit += $account['debit'];
                    $tcredit += $account['credit'];
                @endphp
                <tr>
                    <td class="pa-xs text-center">{{ $account['acctcode'] }}</td>
                    <td class="pa-xs">{{ $account['acctname'] }}</td>
                    <td class="pa-xs text-right">{{ formatCurrency($account['debit']) }}</td>
                    <td class="pa-xs text-right">{{ formatCurrency($account['credit']) }}</td>
                </tr>
            @endforeach
            <tr>
                <td colspan="4"></td>
            </tr>
            <tr>
                <td colspan="2" class="pa-xs text-right font-bold">TOTAL AMOUNT DEBITED/CREDITED</td>
                <td class="pa-xs text-right font-bold">{{ formatCurrency($tdebit) }}</td>
                <td class="pa-xs text-right font-bold">{{ formatCurrency($tcredit) }}</td>
            </tr>
            @php
                $amountdue = $head->rfvamount - $tcredit;
            @endphp
            <tr>
                <td colspan="3" class="pa-xs text-right">CA AMOUNT</td>
                <td class="pa-xs text-right font-bold">
                    {{ $head->rfvamount == 0 ? '0.00' : formatCurrency($head->rfvamount) }}
                </td>
            </tr>
            <tr>
                <td colspan="3" class="pa-xs text-right font-bold">DUE TO/FROM EMPLOYEE</td>
                <td class="pa-xs text-right font-bold">{{ $amountdue == 0 ? '0.00' : formatCurrency(abs($amountdue)) }}
                </td>
            </tr>
        </tbody>
    </table>
</body>

</html>
