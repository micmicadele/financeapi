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
                    $orsource_row_counter = $account_row_counter = $gpc_row_counter = 0;
                @endphp

                @if ($child_key == 'orsource')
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
                                $orsource_row_counter += count($val['acctcode']);
                            @endphp

                            @if ($orsource_row_counter > 32 && $orsource_row_counter != 32)
                                @include(
                                    'Finance.PrintingForms.AccountsReceivable.CRJ.Lots.components.orsource-page-cut',
                                    ['header' => $header, 'branch' => $parent]
                                )

                                @php
                                    $orsource_row_counter = 0;
                                    $orsource_row_counter += count($val['acctcode']);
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
                                {{ $orsource_row_counter }}
                            </td>
                            </tr>

                            @if ($orsource_row_counter > 32)
                                @include(
                                    'Finance.PrintingForms.AccountsReceivable.CRJ.Lots.components.orsource-page-cut',
                                    ['header' => $header, 'branch' => $parent]
                                )

                                @php $orsource_row_counter = 0;  @endphp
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

                    @include('Finance.components.page-footer', ['footer_details' => (array) $header])

                    <div style="page-break-after: always; "></div>
                @endif

                @if ($child_key == 'accounts')
                    @include(
                        'Finance.PrintingForms.AccountsReceivable.CRJ.Lots.components.accounts-header',
                        ['header' => $header, 'branch' => $parent]
                    )

                    @php $total_account = count($child_val['data']); @endphp

                    <table border=1
                        style="font-size:11px; position:relative; width:100%; height:7mm; left:0mm; top:26mm; color:#222;">
                        @foreach ($child_val['data'] as $row => $val)
                            @php
                                $modulo = $row_color % 2;
                            @endphp

                            @php $account_row_counter++; @endphp

                            @if ($account_row_counter > 25 && $total_account != 25)
                                @include(
                                    'Finance.PrintingForms.AccountsReceivable.CRJ.Lots.components.accounts-page-cut',
                                    ['header' => $header, 'branch' => $parent]
                                )

                                @php
                                    $account_row_counter = 0;
                                    $account_row_counter++;
                                @endphp
                            @endif

                            @if ($modulo == 0)
                                <tr style='background-color:#f0f0f0;'>
                                @else
                                <tr style='background-color:#fff;'>
                            @endif

                            <td width=90 align='left'>{{ $val['acctcode'] }}</td>
                            <td width=230 align='left'>{{ $val['acctname'] }}</td>
                            <td width=100 align='right'>{{ $val['pdr'] }}</td>
                            <td width=100 align='right'>
                                {{ $val['pcr'] }}
                                {{-- TODO: --}}
                                {{ $account_row_counter }}
                            </td>
                            </tr>

                            @if ($account_row_counter > 32)
                                @include(
                                    'Finance.PrintingForms.AccountsReceivable.CRJ.Lots.components.accounts-page-cut',
                                    ['header' => $header, 'branch' => $parent]
                                )

                                @php $account_row_counter = 0;  @endphp
                            @endif

                            @php $row_color++; @endphp
                        @endforeach

                        <tr>
                            <td colspan=4>&nbsp;</td>
                        </tr>
                        <tr>
                            <td colspan=2>&nbsp;</td>
                            <td colspan=2>
                                <hr />
                            </td>
                        </tr>
                        <tr>
                            <td colspan=2 align='right'><b>TOTAL</b>&nbsp;&nbsp;&nbsp;</td>
                            <td align='right'>
                                <b>{{ number_format($child_val['summary']['debit'], 2) }}</b>
                            </td>
                            <td align='right'>
                                <b>{{ number_format($child_val['summary']['credit'], 2) }}</b>
                            </td>
                        </tr>
                    </table>

                    @include('Finance.components.page-footer', ['footer_details' => (array) $header])

                    <div style="page-break-after: always; "></div>
                @endif

                @if ($child_key == 'gpc' && count($child_val['data']) > 0)
                    @include('Finance.PrintingForms.AccountsReceivable.CRJ.Lots.components.jv-header', [
                        'header' => $header,
                        'branch' => $parent,
                    ])

                    @include('Finance.components.page-footer', ['footer_details' => (array) $header])

                    <div style="page-break-after: always; "></div>
                @endif
            @endforeach

            <div style="page-break-after: always; "></div>

        </page>
    @endforeach

    </page>
</body>

</html>
