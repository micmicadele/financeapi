<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>CASH RECEIPTS JOURNAL</title>

<head>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css">

    <style>
        /** Define the margins of your page **/
        @page {
            margin: 70px 25px;
        }

        header {
            position: fixed;
            top: -60px;
            left: 0px;
            right: 0px;
            height: 50px;
        }

        footer {
            position: fixed;
            bottom: -60px;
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
    @foreach ($body as $parent => $child)
        <page backtop="35mm" backbottom="5mm" backleft="1mm" backright="1mm">

            @foreach ($child as $child_key => $child_val)
                @php
                    $row_color = 0;
                    $total_or = 0;
                    $row_counter = 0;
                @endphp

                @if ($child_key == 0)
                    @include(
                        'Finance.PrintingForms.AccountsReceivable.CRJ.Lots.components.orsource-main-header',
                        ['header' => $header, 'branch' => $parent]
                    )

                    <table border=1
                        style="font-size:11px; position:relative; width:100%; height:7mm; left:0mm; top:26mm; color:#222;">
                        @foreach ($child_val['data'] as $row => $val)
                            @php
                                $modulo = $row_color % 2;
                            @endphp

                            @php
                                $row_counter += count($val['acctcode']);
                            @endphp

                            @if ($row_counter > 32 && $row_counter != 32)
                                @include(
                                    'Finance.PrintingForms.AccountsReceivable.CRJ.Lots.components.orsource-page-cut',
                                    ['header' => $header, 'branch' => $parent]
                                )

                                @php
                                    $row_counter = 0;
                                    $row_counter += count($val['acctcode']);
                                @endphp
                            @endif

                            @if ($modulo == 0)
                                <tr style='background-color:#f0f0f0;'>
                                @else
                                <tr style='background-color:#fff;'>
                            @endif

                            <td width=60 align='center'>{{ $val['ordate'] }}</td>
                            <td width=60 align='center'>{{ $val['ornum'] }}</td>
                            <td width=70 align='center'>{{ $val['contnum'] }}</td>
                            <td width=160 align='center'>{{ $val['payee'] }}</td>
                            <td width=70>
                                @foreach ($val['paytype'] as $paytype)
                                    {{ $paytype }} <br />
                                @endforeach
                            </td>
                            <td width=70 align='right'>
                                @foreach ($val['principal'] as $principal)
                                    {{ $principal }} <br />
                                @endforeach
                            </td>
                            <td width=70 align='right'>
                                @foreach ($val['interest'] as $interest)
                                    {{ $interest }} <br />
                                @endforeach
                            </td>
                            <td width=10>&nbsp;</td>
                            <td width=80>
                                @foreach ($val['acctcode'] as $acctcode)
                                    {{ $acctcode }} <br />
                                @endforeach
                            </td>
                            <td width=70 align='right'>
                                @foreach ($val['debit'] as $debit)
                                    {{ $debit }}<br />
                                @endforeach
                            </td>
                            <td width=70 align='right'>
                                @foreach ($val['credit'] as $credit)
                                    {{ $credit }}<br />
                                @endforeach
                            </td>
                            <td width=70 align='right'>
                                {{ $val['evat'] }}
                                {{-- TODO: --}}
                                {{ $row_counter }}
                            </td>
                            </tr>

                            @if ($row_counter > 32)
                                @include(
                                    'Finance.PrintingForms.AccountsReceivable.CRJ.Lots.components.orsource-page-cut',
                                    ['header' => $header, 'branch' => $parent]
                                )

                                @php $row_counter = 0;  @endphp
                            @endif

                            @php $row_color++; @endphp
                        @endforeach

                        <tr>
                            <td colspan=11>&nbsp;</td>
                        </tr>
                        <tr>
                            <td colspan=5>&nbsp;</td>
                            <td colspan=7>
                                <hr />
                            </td>
                        </tr>
                        <tr>
                            <td colspan=5 align='right'><b>TOTAL</b>&nbsp;&nbsp;&nbsp;</td>
                            <td align='right'>
                                <b>{{ number_format($child_val['summary']['principal'], 2) }}</b>
                            </td>
                            <td align='right'>
                                <b>{{ number_format($child_val['summary']['interest'], 2) }}</b>
                            </td>
                            <td colspan=2>&nbsp;</td>
                            <td align='right'>
                                <b>{{ number_format($child_val['summary']['debit'], 2) }}</b>
                            </td>
                            <td align='right'>
                                <b>{{ number_format($child_val['summary']['credit'], 2) }}</b>
                            </td>
                            <td align='right'>
                                <b>{{ number_format($child_val['summary']['evat'], 2) }}</b>
                            </td>
                        </tr>
                    </table>
                @endif

                @if ($child_key == 1)
                    @include(
                        'Finance.PrintingForms.AccountsReceivable.CRJ.Lots.components.accounts-header',
                        ['header' => $header, 'branch' => $parent]
                    )
                @endif

                {{-- @if ($child_key == 'gpc')
                    <div style="page-break-after: always; "></div>

                    @include('Finance.PrintingForms.AccountsReceivable.CRJ.Lots.components.jv-header', [
                        'header' => $header,
                        'branch' => $parent,
                    ])
                @endif --}}
                <div style="page-break-after: always; "></div>
            @endforeach

            <div style="page-break-after: always; "></div>

        </page>
    @endforeach

    </page>
</body>

</html>
