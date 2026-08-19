<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Trial Balance</title>
    @include('Finance.Gardens.PrintingForms.FinancialStatement.IncomeStatement.components.soi-css')

    <style>
        @page {
            margin: 3mm 8mm;
            font-family: Helvetica;
        }

        /* header {
            position: fixed;
            top: -30mm;
            width: 100%;
        } */

        footer {
            position: fixed;
            bottom: -3mm;
            left: 0px;
            right: 0px;
            height: 20px;
        }
    </style>
</head>

<body>
    @include('Finance.components.page-footer', ['footer_details' => $footer])

    @php
        $rowcounter = 0;
        $count = 0;
        $tcoa_debit = $tcoa_credit = $tcrj_debit = $tcrj_credit = $tcrb_debit = $tcrb_credit = $tsj_debit = $tsj_credit = $tvrb_debit = $tvrb_credit = $tjv_debit = $tjv_credit = $tend_debit = $tend_credit = 0;
        $sub_coa_debit = $sub_coa_credit = $sub_crj_debit = $sub_crj_credit = $sub_crb_debit = $sub_crb_credit = $sub_sj_debit = $sub_sj_credit = $sub_vrb_debit = $sub_vrb_credit = $sub_jv_debit = $sub_jv_credit = $sub_end_debit = $sub_end_credit = 0;
    @endphp

    <table class="w-full border-spacing-none" style="font-size: 8px;">
        @foreach ($data as $index => $obj)
            @if ($rowcounter === 0)
                @include(
                    'Finance.Gardens.PrintingForms.FinancialStatement.TrialBalance.components.main-header',
                    [
                        'count' => $count,
                    ]
                )
            @endif
            @php
                $count = $index++;
                $acctname = strtoupper($obj->acctname);
                $acctcode = $obj->acctcode;
                $coa_debit = $obj->coa_debit ?? 0;
                $coa_credit = $obj->coa_credit ?? 0;
                $crj_debit = $obj->crj_debit ?? 0;
                $crj_credit = $obj->crj_credit ?? 0;
                $crb_debit = $obj->crb_debit ?? 0;
                $crb_credit = $obj->crb_credit ?? 0;
                $sj_debit = $obj->sj_debit ?? 0;
                $sj_credit = $obj->sj_credit ?? 0;
                $vrb_debit = $obj->dv_debit ?? 0;
                $vrb_credit = $obj->dv_credit ?? 0;
                $jv_debit = $obj->jv_debit ?? 0;
                $jv_credit = $obj->jv_credit ?? 0;

                $acct_name_length = strlen($obj->acctname);

                if ($acct_name_length > 37) {
                    $rowcounter += 3;
                } else {
                    $rowcounter += 2;
                }

                $sub_coa_debit += floatval($coa_debit);
                $sub_coa_credit += floatval($coa_credit);
                $sub_crj_debit += floatval($crj_debit);
                $sub_crj_credit += floatval($crj_credit);
                $sub_crb_debit += floatval($crb_debit);
                $sub_crb_credit += floatval($crb_credit);
                $sub_sj_debit += floatval($sj_debit);
                $sub_sj_credit += floatval($sj_credit);
                $sub_vrb_debit += floatval($vrb_debit);
                $sub_vrb_credit += floatval($vrb_credit);
                $sub_jv_debit += floatval($jv_debit);
                $sub_jv_credit += floatval($jv_credit);

                $sub_end_debit += round(
                    floatval($coa_debit) +
                        floatval($crj_debit) +
                        floatval($crb_debit) +
                        floatval($sj_debit) +
                        floatval($vrb_debit) +
                        floatval($jv_debit),
                    2,
                );

                $sub_end_credit += round(
                    floatval($coa_credit) +
                        floatval($crj_credit) +
                        floatval($crb_credit) +
                        floatval($sj_credit) +
                        floatval($vrb_credit) +
                        floatval($jv_credit),
                    2,
                );

                $tcoa_debit += $coa_debit;
                $tcoa_credit += floatval($coa_credit);
                $tcrj_debit += floatval($crj_debit);
                $tcrj_credit += floatval($crj_credit);
                $tcrb_debit += floatval($crb_debit);
                $tcrb_credit += floatval($crb_credit);
                $tsj_debit += floatval($sj_debit);
                $tsj_credit += floatval($sj_credit);
                $tvrb_debit += floatval($vrb_debit);
                $tvrb_credit += floatval($vrb_credit);
                $tjv_debit += floatval($jv_debit);
                $tjv_credit += floatval($jv_credit);

                $total_debit = round(
                    floatval($coa_debit) +
                        floatval($crj_debit) +
                        floatval($crb_debit) +
                        floatval($sj_debit) +
                        floatval($vrb_debit) +
                        floatval($jv_debit),
                    2,
                );

                $total_credit = round(
                    floatval($coa_credit) +
                        floatval($crj_credit) +
                        floatval($crb_credit) +
                        floatval($sj_credit) +
                        floatval($vrb_credit) +
                        floatval($jv_credit),
                    2,
                );

                $result = round($total_credit - $total_debit, 2);

                if ($result > 0) {
                    $end_debit = 0;
                    $end_credit = abs($result);
                } elseif ($result < 0) {
                    $end_credit = 0;
                    $end_debit = abs($result);
                } else {
                    $end_credit = 0;
                    $end_debit = 0;
                }
            @endphp

            <tr>
                <td width="16%" style="font-size: 7px;">
                    {{ $acctcode }}
                    <br />
                    {{ $acctname }}
                </td>
                <td width="6%" class="text-right pa-xxs">{{ $coa_debit == 0 ? '-' : number_format($coa_debit, 2) }}
                </td>
                <td width="6%" class="text-right pa-xxs">
                    {{ $coa_credit == 0 ? '-' : number_format($coa_credit, 2) }}</td>
                <td width="6%" class="text-right pa-xxs">{{ $crj_debit == 0 ? '-' : number_format($crj_debit, 2) }}
                </td>
                <td width="6%" class="text-right pa-xxs">
                    {{ $crj_credit == 0 ? '-' : number_format($crj_credit, 2) }}</td>
                <td width="6%" class="text-right pa-xxs">{{ $crb_debit == 0 ? '-' : number_format($crb_debit, 2) }}
                </td>
                <td width="6%" class="text-right pa-xxs">
                    {{ $crb_credit == 0 ? '-' : number_format($crb_credit, 2) }}</td>
                <td width="6%" class="text-right pa-xxs">{{ $sj_debit == 0 ? '-' : number_format($sj_debit, 2) }}
                </td>
                <td width="6%" class="text-right pa-xxs">{{ $sj_credit == 0 ? '-' : number_format($sj_credit, 2) }}
                </td>
                <td width="6%" class="text-right pa-xxs">{{ $vrb_debit == 0 ? '-' : number_format($vrb_debit, 2) }}
                </td>
                <td width="6%" class="text-right pa-xxs">
                    {{ $vrb_credit == 0 ? '-' : number_format($vrb_credit, 2) }}</td>
                <td width="6%" class="text-right pa-xxs">{{ $jv_debit == 0 ? '-' : number_format($jv_debit, 2) }}
                </td>
                <td width="6%" class="text-right pa-xxs">{{ $jv_credit == 0 ? '-' : number_format($jv_credit, 2) }}
                </td>
                <td width="6%" class="text-right pa-xxs">{{ $end_debit == 0 ? '-' : number_format($end_debit, 2) }}
                </td>
                <td width="6%" class="text-right pa-xxs">
                    {{ $end_credit == 0 ? '-' : number_format($end_credit, 2) }}</td>
            </tr>

            @if ($rowcounter >= 70)
                <tr class="font-bold">
                    <td class="pa-xxs">SUB-TOTAL</td>
                    <td class="text-right pa-xxs">{{ $sub_coa_debit == 0 ? '-' : number_format($sub_coa_debit, 2) }}
                    </td>
                    <td class="text-right pa-xxs">{{ $sub_coa_credit == 0 ? '-' : number_format($sub_coa_credit, 2) }}
                    </td>
                    <td class="text-right pa-xxs">{{ $sub_crj_debit == 0 ? '-' : number_format($sub_crj_debit, 2) }}
                    </td>
                    <td class="text-right pa-xxs">{{ $sub_crj_credit == 0 ? '-' : number_format($sub_crj_credit, 2) }}
                    </td>
                    <td class="text-right pa-xxs">{{ $sub_crb_debit == 0 ? '-' : number_format($sub_crb_debit, 2) }}
                    </td>
                    <td class="text-right pa-xxs">{{ $sub_crb_credit == 0 ? '-' : number_format($sub_crb_credit, 2) }}
                    </td>
                    <td class="text-right pa-xxs">{{ $sub_sj_debit == 0 ? '-' : number_format($sub_sj_debit, 2) }}</td>
                    <td class="text-right pa-xxs">{{ $sub_sj_credit == 0 ? '-' : number_format($sub_sj_credit, 2) }}
                    </td>
                    <td class="text-right pa-xxs">{{ $sub_vrb_debit == 0 ? '-' : number_format($sub_vrb_debit, 2) }}
                    </td>
                    <td class="text-right pa-xxs">{{ $sub_vrb_credit == 0 ? '-' : number_format($sub_vrb_credit, 2) }}
                    </td>
                    <td class="text-right pa-xxs">{{ $sub_jv_debit == 0 ? '-' : number_format($sub_jv_debit, 2) }}</td>
                    <td class="text-right pa-xxs">{{ $sub_jv_credit == 0 ? '-' : number_format($sub_jv_credit, 2) }}
                    </td>
                    <td class="text-right pa-xxs">{{ $sub_end_debit == 0 ? '-' : number_format($sub_end_debit, 2) }}
                    </td>
                    <td class="text-right pa-xxs">{{ $sub_end_credit == 0 ? '-' : number_format($sub_end_credit, 2) }}
                    </td>
                </tr>
                <tr>
                    <td colspan="15">
                        <div class="page_break"></div>
                    </td>
                </tr>
                @php
                    $rowcounter = 0;
                    $tend_debit += $sub_end_debit;
                    $tend_credit += $sub_end_credit;
                    $sub_coa_debit = $sub_coa_credit = $sub_crj_debit = $sub_crj_credit = $sub_crb_debit = $sub_crb_credit = $sub_sj_debit = $sub_sj_credit = $sub_vrb_debit = $sub_vrb_credit = $sub_jv_debit = $sub_jv_credit = $sub_end_debit = $sub_end_credit = 0;
                @endphp
            @endif
        @endforeach

        <tr class="font-bold">
            <td class="pa-xxs">TOTAL</td>
            <td class="text-right pa-xs">{{ $tcoa_debit == 0 ? '-' : number_format($tcoa_debit, 2) }}</td>
            <td class="text-right pa-xs">{{ $tcoa_credit == 0 ? '-' : number_format($tcoa_credit, 2) }}</td>
            <td class="text-right pa-xs">{{ $tcrj_debit == 0 ? '-' : number_format($tcrj_debit, 2) }}</td>
            <td class="text-right pa-xs">{{ $tcrj_credit == 0 ? '-' : number_format($tcrj_credit, 2) }}</td>
            <td class="text-right pa-xs">{{ $tcrb_debit == 0 ? '-' : number_format($tcrb_debit, 2) }}</td>
            <td class="text-right pa-xs">{{ $tcrb_credit == 0 ? '-' : number_format($tcrb_credit, 2) }}</td>
            <td class="text-right pa-xs">{{ $tsj_debit == 0 ? '-' : number_format($tsj_debit, 2) }}</td>
            <td class="text-right pa-xs">{{ $tsj_credit == 0 ? '-' : number_format($tsj_credit, 2) }}</td>
            <td class="text-right pa-xs">{{ $tvrb_debit == 0 ? '-' : number_format($tvrb_debit, 2) }}</td>
            <td class="text-right pa-xs">{{ $tvrb_credit == 0 ? '-' : number_format($tvrb_credit, 2) }}</td>
            <td class="text-right pa-xs">{{ $tjv_debit == 0 ? '-' : number_format($tjv_debit, 2) }}</td>
            <td class="text-right pa-xs">{{ $tjv_credit == 0 ? '-' : number_format($tjv_credit, 2) }}</td>
            <td class="text-right pa-xs">{{ $tend_debit == 0 ? '-' : number_format($tend_debit, 2) }}</td>
            <td class="text-right pa-xs">{{ $tend_credit == 0 ? '-' : number_format($tend_credit, 2) }}</td>
        </tr>
    </table>
</body>

</html>
