<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Statement Of Financial Position</title>
    @include('Finance.Gardens.PrintingForms.FinancialStatement.IncomeStatement.components.soi-css')

    <style>
        @page {
            margin: 35mm 8mm 5mm;
            font-family: Helvetica;
        }

        header {
            position: fixed;
            top: -33mm;
            width: 100%;
        }

        footer {
            position: fixed;
            bottom: -5mm;
            left: 0px;
            right: 0px;
            height: 50px;
        }

        td {
            line-height: 1;
        }
    </style>
</head>

<body>
    @include('Finance.components.page-footer', ['footer_details' => $header])
    @include('Finance.Gardens.PrintingForms.FinancialStatement.FinancialPosition.components.asset-header')

    @php
        $ctotal = $ctotal1 = $ctotal2 = $nctotal = $nctotal1 = $nctotal2 = $ttotal = $ttotal1 = $ttotal2 = 0;
    @endphp

    <table class="w-full border-spacing-none" style="font-size: 10px">
        @if (count($disarray1) > 0)
            <tr>
                <td colspan="4" class="font-bold">CURRENT ASSETS</td>
            </tr>
            <tr>
                <td colspan="4">&nbsp;</td>
            </tr>
            @foreach ($disarray1 as $item1)
                <tr>
                    <td width="55%" class="pl-sm">
                        {{ $item1['acctname'] }}
                    </td>
                    <td class="text-right" width="15%">
                        {{ $item1['total'] == 0 ? '-' : number_format($item1['total'], 2) }}
                    </td>
                    <td class="text-right" width="15%">
                        {{ $item1['total1'] == 0 ? '-' : number_format($item1['total1'], 2) }}
                    </td>
                    <td class="text-right" width="15%">
                        {{ $item1['total2'] == 0 ? '-' : number_format($item1['total2'], 2) }}
                    </td>
                </tr>

                @php
                    $ctotal += $item1['total'];
                    $ctotal1 += $item1['total1'];
                    $ctotal2 += $item1['total2'];

                    $ttotal += $item1['total'];
                    $ttotal1 += $item1['total1'];
                    $ttotal2 += $item1['total2'];
                @endphp
            @endforeach
            <tr>
                <td>&nbsp;</td>
                <td colspan="3">
                    <hr />
                </td>
            </tr>
            <tr>
                <td class="font-bold pl-sm">TOTAL</td>
                <td class="text-right font-bold">
                    {{ $ctotal == 0 ? '-' : number_format($ctotal, 2) }}
                </td>
                <td class="text-right font-bold">
                    {{ $ctotal1 == 0 ? '-' : number_format($ctotal1, 2) }}
                </td>
                <td class="text-right font-bold">
                    {{ $ctotal2 == 0 ? '-' : number_format($ctotal2, 2) }}
                </td>
            </tr>
            <tr>
                <td colspan="4">&nbsp;</td>
            </tr>
            <tr>
                <td colspan="4">&nbsp;</td>
            </tr>
        @endif

        @if (count($disarray2) > 0)
            <tr>
                <td colspan="4" class="font-bold">NON CURRENT ASSETS</td>
            </tr>
            <tr>
                <td colspan="4">&nbsp;</td>
            </tr>
            @foreach ($disarray2 as $item2)
                <tr>
                    <td class="pl-sm" width="55%">
                        {{ $item2['acctname'] }}
                    </td>
                    <td class="text-right" width="15%">
                        {{ $item2['total'] == 0 ? '-' : number_format($item2['total'], 2) }}
                    </td>
                    <td class="text-right" width="15%">
                        {{ $item2['total1'] == 0 ? '-' : number_format($item2['total1'], 2) }}
                    </td>
                    <td class="text-right" width="15%">
                        {{ $item2['total2'] == 0 ? '-' : number_format($item2['total2'], 2) }}
                    </td>
                </tr>
                @php
                    $nctotal += $item2['total'];
                    $nctotal1 += $item2['total1'];
                    $nctotal2 += $item2['total2'];

                    $ttotal += $item2['total'];
                    $ttotal1 += $item2['total1'];
                    $ttotal2 += $item2['total2'];
                @endphp
            @endforeach
            <tr>
                <td>&nbsp;</td>
                <td colspan="3">
                    <hr />
                </td>
            </tr>
            <tr>
                <td class="font-bold pl-sm">TOTAL</td>
                <td class="text-right font-bold">
                    {{ $nctotal == 0 ? '-' : number_format($nctotal, 2) }}
                </td>
                <td class="text-right font-bold">
                    {{ $nctotal1 == 0 ? '-' : number_format($nctotal1, 2) }}
                </td>
                <td class="text-right font-bold">
                    {{ $nctotal2 == 0 ? '-' : number_format($nctotal2, 2) }}
                </td>
            </tr>
        @endif
        <tr>
            <td colspan="4">&nbsp;</td>
        </tr>
        <tr>
            <td class="font-bold">TOTAL ASSETS </td>
            <td class="text-right font-bold border-bottom-double">
                {{ $ttotal == 0 ? '-' : number_format($ttotal, 2) }}
            </td>
            <td class="text-right font-bold border-bottom-double">
                {{ $ttotal1 == 0 ? '-' : number_format($ttotal1, 2) }}
            </td>
            <td class="text-right font-bold border-bottom-double">
                {{ $ttotal2 == 0 ? '-' : number_format($ttotal2, 2) }}
            </td>
        </tr>
    </table>
</body>

</html>
