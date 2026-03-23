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
            margin: 15px 25px;
        }

        header {
            position: fixed;
            top: 0px;
            left: 0px;
            right: 0px;
        }

        footer {
            position: fixed;
            bottom: 0px;
            left: 0px;
            right: 0px;
            height: 10px;
        }

        body {
            font-size: 11px;
        }


        .border th,
        .border td {
            border: 1px solid black;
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

    <div style="position:absolute; width:100%; height:7mm; left:0mm; top:35mm;">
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
            <thead>
                <tr class="border">
                    <th class="pa-xs" width="15%">Account Code</th>
                    <th class="pa-xs" width="65%">Account Name</th>
                    <th class="pa-xs" width="10%">Debit</th>
                    <th class="pa-xs" width="10%">Credit</th>
                </tr>
            </thead>
            {{-- add border to outside --}}
            <tbody style="border: 1px solid black; line-height: 1em">
                {{-- loop through body --}}
                @foreach ($body as $account)
                    @php
                        $tdebit += $account['debit'];
                        $tcredit += $account['credit'];
                    @endphp
                    <tr>
                        <td class="pa-xs text-left" style="border-right: 1px solid black">{{ $account['acctcode'] }}
                        </td>
                        <td class="pa-xs text-left" style="border-right: 1px solid black">{{ $account['acctname'] }}
                        </td>
                        <td class="pa-xs text-right" style="border-right: 1px solid black">
                            {{ formatCurrency($account['debit']) }}</td>
                        <td class="pa-xs text-right">{{ formatCurrency($account['credit']) }}</td>
                    </tr>
                @endforeach

                @php
                    $totalRows = 35 - count($body);

                    if ($totalRows < 0) {
                        $totalRows = 0;
                    }
                @endphp

                @for ($i = 0; $i < $totalRows; $i++)
                    <tr>
                        <td class="pa-xs text-left" style="border-right: 1px solid black">&nbsp;</td>
                        <td class="pa-xs text-left" style="border-right: 1px solid black">&nbsp;</td>
                        <td class="pa-xs text-right" style="border-right: 1px solid black">&nbsp;</td>
                        <td class="pa-xs text-right">&nbsp;</td>
                    </tr>
                @endfor

                <tr>
                    <td colspan="2" class="pa-xs text-right font-bold" style="border-top:1px solid black;">TOTAL:
                    </td>
                    <td class="pa-xs text-right font-bold" style="border-top:1px solid black;">
                        {{ formatCurrency($tdebit) }}</td>
                    <td class="pa-xs text-right font-bold" style="border-top:1px solid black;">
                        {{ formatCurrency($tcredit) }}</td>
                </tr>
                @php
                    $amountdue = $head->rfvamount - $tcredit;
                @endphp
                <tr>
                    <td colspan="2" class="pa-xs text-right">CA AMOUNT
                    </td>
                    <td>
                        &nbsp;
                    </td>
                    <td class="pa-xs text-right font-bold">
                        {{ $head->rfvamount == 0 ? '0.00' : formatCurrency($head->rfvamount) }}
                    </td>
                </tr>
                <tr>
                    <td colspan="2" class="pa-xs text-right font-bold">
                        DUE TO/FROM EMPLOYEE</td>
                    <td>
                        &nbsp;
                    </td>
                    <td class="pa-xs text-right font-bold">
                        {{ $amountdue == 0 ? '0.00' : formatCurrency(abs($amountdue)) }}
                    </td>
                </tr>
            </tbody>
        </table>


    </div>


    <footer style="height:auto;">

        <table style="width: 100%; font-size:10px; text-align:center;">
            <tr>
                <th style="width:33%; border: 1px solid black;">
                    PREPARED BY
                </th>

                <th style="width:33%; border: 1px solid black;">
                    CHECKED BY
                </th>

                <th style="width:33%; border: 1px solid black;">
                    APPROVED BY
                </th>
            </tr>
            <tr>

                <td style="width:33%; height:15mm; vertical-align:bottom; border: 1px solid black;">
                    {{ $head->preparedby }} <br />
                    <span style="font-size: 9px; font-weight:bold;">{{ $head->preparedpos }}</span>
                </td>

                <td style="width:33%; height:15mm; vertical-align:bottom; border: 1px solid black;">
                    {{ $head->checkedby }} <br />
                    <span style="font-size: 9px; font-weight:bold;">{{ $head->checkedpos }}</span>
                </td>

                <td style="width:33%; height:15mm; vertical-align:bottom; border: 1px solid black;">
                    {{ $head->approvedby }} <br />
                    <span style="font-size: 9px; font-weight:bold;">{{ $head->approvedpos }}</span>
                </td>
            </tr>
        </table>

        <table class='page_footer' style='width: 100%; border-top: solid 1px #000;'>
            <tr>
                <td style='text-align: left; width: 90%; font-size:9px;'>
                    Flow | Date Printed: <b> {{ date('Y-m-d H:i A') }}</b>
                    {{ '| Advances Liquidation' }}
                </td>
                <td style="text-align: right; width: 10%; font-size:9px;">
                    <strong class="page-number"></strong>
                </td>
            </tr>
        </table>
    </footer>
</body>

</html>
