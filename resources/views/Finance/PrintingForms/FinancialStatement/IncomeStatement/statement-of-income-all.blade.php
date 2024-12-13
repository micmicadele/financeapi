<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Statement Of Income</title>
    @include('Finance.PrintingForms.FinancialStatement.IncomeStatement.components.soi-css')
</head>

<body>
    @include('Finance.components.page-footer', ['footer_details' => ''])
    @include('Finance.PrintingForms.FinancialStatement.IncomeStatement.components.soi-all-header')

    @php
        $subbg_amount1 = $subgl_amount1 = $subbg_amount1a = $subgl_amount1a = $subgl_amount1b = $subgl_amount1c = 0;
    @endphp

    <table class="w-full border-spacing-none text-sm">
        @if (count($disarrayA) > 0)
            <tr>
                <td colspan="11">REVENUE</td>
            </tr>
            @foreach ($disarrayA as $itemA)
                @php
                    $acctname = $itemA['acctname'];
                    $bg_amount = $itemA['bg_amount'];
                    $gl_amount = $itemA['gl_amount'];
                    $variance = $itemA['variance'];
                    $percentage = $itemA['percentage'];
                    $bg_amount2 = $itemA['bg_amount2'];
                    $gl_amount2 = $itemA['gl_amount2'];
                    $variance2 = $itemA['variance2'];
                    $percentage2 = $itemA['percentage2'];
                    $gl_amount3 = $itemA['gl_amount3'];
                    $gl_amount4 = $itemA['gl_amount4'];
                @endphp

                <tr>
                    <td width="20%">{{ $acctname }}</td>
                    <td width="8%">{{ number_format($bg_amount, 2) }}</td>
                    <td width="8%">{{ number_format($gl_amount, 2) }}</td>
                    <td width="8%">{{ number_format($variance, 2) }}</td>
                    <td width="8%">{{ number_format($percentage, 2) }}</td>
                    <td width="8%">{{ number_format($bg_amount2, 2) }}</td>
                    <td width="8%">{{ number_format($gl_amount2, 2) }}</td>
                    <td width="8%">{{ number_format($variance2, 2) }}</td>
                    <td width="8%">{{ number_format($percentage2, 2) }}</td>
                    <td width="8%">{{ number_format($gl_amount3, 2) }}</td>
                    <td width="8%">{{ number_format($gl_amount4, 2) }}</td>
                </tr>
            @endforeach
        @endif

    </table>
</body>

</html>
