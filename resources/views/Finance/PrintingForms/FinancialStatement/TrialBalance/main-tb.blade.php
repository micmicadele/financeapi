<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Statement Of Income</title>
    @include('Finance.PrintingForms.FinancialStatement.IncomeStatement.components.soi-css')

    <style>
        @page {
            margin: 35mm 8mm 8mm;
            font-family: Helvetica;
        }

        header {
            position: fixed;
            top: -33mm;
            width: 100%;
        }

        footer {
            position: fixed;
            bottom: -10mm;
            left: 0px;
            right: 0px;
            height: 50px;
        }
    </style>
</head>

<body>
    @include('Finance.components.page-footer', ['footer_details' => ''])
    @include('Finance.PrintingForms.FinancialStatement.TrialBalance.components.main-header')

    <table class="w-full table-spacing-none text-xs">
        @foreach ($data as $obj)
            @php
                $acctname = $obj['acctname'];
                $acctcode = $obj['acctcode'];
                $coa_debit = $obj['coa_debit'] ?? 0;
                $coa_credit = $obj['coa_credit'] ?? 0;
                $crj_debit = $obj['crj_debit'] ?? 0;
                $crj_credit = $obj['crj_credit'] ?? 0;
                $crb_debit = $obj['crb_debit'] ?? 0;
                $crb_credit = $obj['crb_credit'] ?? 0;
                $sj_debit = $obj['sj_debit'] ?? 0;
                $sj_credit = $obj['sj_credit'] ?? 0;
                $vrb_debit = $obj['dv_debit'] ?? 0;
                $vrb_credit = $obj['dv_credit'] ?? 0;
                $jv_debit = $obj['jv_debit'] ?? 0;
                $jv_credit = $obj['jv_credit'] ?? 0;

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
                <td width="16%" style="font-size: 9px;" class="text-left">
                    {{ $acctcode }}
                    <br />
                    {{ $acctname }}
                </td>
                <td width="6%" class="text-right">{{ $coa_debit == 0 ? '-' : number_format($coa_debit, 2) }}</td>
                <td width="6%" class="text-right">{{ $coa_credit == 0 ? '-' : number_format($coa_credit, 2) }}</td>
                <td width="6%" class="text-right">{{ $crj_debit == 0 ? '-' : number_format($crj_debit, 2) }}</td>
                <td width="6%" class="text-right">{{ $crj_credit == 0 ? '-' : number_format($crj_credit, 2) }}</td>
                <td width="6%" class="text-right">{{ $crb_debit == 0 ? '-' : number_format($crb_debit, 2) }}</td>
                <td width="6%" class="text-right">{{ $crb_credit == 0 ? '-' : number_format($crb_credit, 2) }}</td>
                <td width="6%" class="text-right">{{ $sj_debit == 0 ? '-' : number_format($sj_debit, 2) }}</td>
                <td width="6%" class="text-right">{{ $sj_credit == 0 ? '-' : number_format($sj_credit, 2) }}</td>
                <td width="6%" class="text-right">{{ $vrb_debit == 0 ? '-' : number_format($vrb_debit, 2) }}</td>
                <td width="6%" class="text-right">{{ $vrb_credit == 0 ? '-' : number_format($vrb_credit, 2) }}</td>
                <td width="6%" class="text-right">{{ $jv_debit == 0 ? '-' : number_format($jv_debit, 2) }}</td>
                <td width="6%" class="text-right">{{ $jv_credit == 0 ? '-' : number_format($jv_credit, 2) }}</td>
                <td width="6%" class="text-right">{{ $end_debit == 0 ? '-' : number_format($end_debit, 2) }}</td>
                <td width="6%" class="text-right">{{ $end_credit == 0 ? '-' : number_format($end_credit, 2) }}</td>
            </tr>
        @endforeach
    </table>
</body>

</html>
