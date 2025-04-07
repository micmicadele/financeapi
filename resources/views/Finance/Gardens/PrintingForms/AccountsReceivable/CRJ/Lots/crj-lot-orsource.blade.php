<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>CASH RECEIPT JOURNAL</title>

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
            height: 50px;
        }

        .page-number:before {
            content: "Page: " counter(page);
        }
    </style>
</head>

<body>
    <page backtop='45mm' backbottom='5mm' backleft='0mm' backright='0mm'>

        @include(
            'Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.Lots.components.crj-lot-header-main',
            [
                'header' => $header,
            ]
        )

        @php
            $rowcounter = 0;
            $sub_count = 0;
            $maincount = 0;

            foreach ($body as $item => $val) {
                if (isset($val['acctcode']) && is_array($val['acctcode'])) {
                    $sub_count += count($val['acctcode']);
                }
            }
        @endphp

        <table border=1 style="font-size:9px; position:relative; width:100%; height:7mm; left:0mm; top:27mm;">
            @foreach ($body['data'] as $row)
                @php
                    $rowcounter++;
                    $maincount += count($row['acctcode']);
                    $modulo = $rowcounter % 2;
                @endphp

                @if ($modulo == 0)
                    <tr style='background-color:#ddd;'>
                    @else
                    <tr style='background-color:#fff;'>
                @endif

                <td width=60 align='center'>{{ $row['ordate'] }}</td>
                <td width=60 align='center'>{{ $row['ornum'] }}</td>
                <td width=70 align='center'>{{ $row['contnum'] }}</td>
                <td width=160 align='center'>{{ $row['payee'] }}</td>
                <td width=80>
                    @foreach ($row['paytype'] as $val)
                        {{ $val }}<br />
                    @endforeach
                </td>
                <td width=80 align='right'>
                    @foreach ($row['principal'] as $val)
                        {{ $val }}<br />
                    @endforeach
                </td>
                <td width=80 align='right'>
                    @foreach ($row['interest'] as $val)
                        {{ $val }}<br />
                    @endforeach
                </td>
                <td width=10>&nbsp;</td>
                <td width=90>
                    @foreach ($row['acctcode'] as $val)
                        {{ $val }}<br />
                    @endforeach
                </td>
                <td width=60 align='right'>
                    @foreach ($row['debit'] as $val)
                        {{ $val }}<br />
                    @endforeach
                </td>
                <td width=60 align='right'>
                    @foreach ($row['credit'] as $val)
                        {{ $val }}<br />
                    @endforeach
                </td>
                <td width=60 align='right'>
                    {{ $row['evat'] }} {{ $maincount }}
                </td>
                </tr>

                @if ($maincount > 31 && $sub_count != 34)
                    @include(
                        'Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.Lots.components.crj-lot-header-page-cut',
                        ['header' => $header]
                    )
                    @php $rowcounter = $maincount = 0; @endphp
                @endif
            @endforeach

            <tr>
                <td width=60>&nbsp;</td>
                <td width=60>&nbsp;</td>
                <td width=70>&nbsp;</td>
                <td width=160>&nbsp;</td>
                <td width=80>&nbsp;</td>
                <td colspan="8">
                    <hr />
                </td>
            </tr>
            <tr>
                <td colspan="5" align='right'><b>TOTAL</b>&nbsp;&nbsp;&nbsp;</td>
                <td align='right' width=80><b>{{ number_format($body['summary']['sum_or_principal'], 2) }}</b></td>
                <td align='right' width=80><b>{{ number_format($body['summary']['sum_or_interest'], 2) }}</b></td>
                <td colspan=2 width=100>&nbsp;</td>
                <td align='right' width=60><b>{{ number_format($body['summary']['sum_or_debit'], 2) }}</b></td>
                <td align='right' width=60><b>{{ number_format($body['summary']['sum_or_credit'], 2) }}</b></td>
                <td align='right' width=60><b>{{ number_format($body['summary']['sum_or_evat'], 2) }}</b></td>
            </tr>
        </table>
    </page>
</body>

</html>
