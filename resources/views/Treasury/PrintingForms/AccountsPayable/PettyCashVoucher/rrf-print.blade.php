<!doctype html>
<html lang="en">
<meta charset="UTF-8">
<title>RRF</title>

<head>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css">

    <style>
        /** Define the margins of your page **/
        @page {
            margin: 15px 25px;
        }

        footer {
            position: fixed;
            bottom: 0px;
            left: 0px;
            right: 0px;
            height: 25px;
        }

        .page-number:before {
            content: "Page: " counter(page);
        }

        th {
            border: 1px solid black;
            text-align: center;
        }

        td {
            word-wrap: break-word;
            word-break: break-word;
            white-space: normal;
        }
    </style>
</head>

@php
    $logo = 'eg_logo.png';
    if (trim($header['branch_details']->company) == 'VENTURES') {
        $logo = 'batven.png';
    } elseif (trim($header['branch_details']->company) == 'CREMATORY') {
        $logo = 'ecc.png';
    } elseif (trim($header['branch_details']->company) == 'MORTUARY') {
        $logo = 'chapels.png';
    } elseif (trim($header['branch_details']->company) == 'KIA') {
        $logo = 'plmi.png';
    } elseif (trim($header['branch_details']->company) == 'GARDEN PAWS') {
        $logo = 'pet.png';
    }
@endphp

<body>
    <page backtop="35mm" backbottom="5mm" backleft="1mm" backright="1mm">

        @include('Treasury.PrintingForms.AccountsPayable.PettyCashVoucher.components.rrf-header', [
            'header' => $header,
        ])

        @foreach ($body as $item)
            <div style="position:relative; width:265mm; height:5mm; left:0mm; top:40mm; font-size:12px;">
                <table border=0 cellspacing=0 cellpadding=0 style='font-size:12px; font-weight:600;'>
                    <tr>
                        <td width=60 style="text-align:center;">{{ $item['pcvnum'] }}</td>
                        <td width=80 style="text-align:right;">
                            {{ number_format($item['pcvamt'], 2) }}
                        </td>
                        <td width=100 style="text-align:left;">{{ $item['payee'] }}</td>
                        <td width=250 style="text-align:left; padding-left:5px;">
                            {{ $item['particular'] }}
                        </td>
                        <td width=120 style="text-align:left; padding-right:5px;">
                            @foreach ($item['acctcode'] as $acctcode)
                                {{ $acctcode }}
                                <br>
                            @endforeach
                        </td>
                        <td width=80 style="text-align:right; padding-left:5px;">
                            @foreach ($item['debit'] as $debit)
                                {{ number_format($debit, 2) }}
                                <br>
                            @endforeach
                        </td>
                        <td width=80 style="text-align:right; padding-left:5px;">
                            @foreach ($item['credit'] as $credit)
                                {{ number_format($credit, 2) }}
                                <br>
                            @endforeach
                        </td>
                    </tr>
                </table>
            </div>
        @endforeach

    </page>
</body>

</html>
