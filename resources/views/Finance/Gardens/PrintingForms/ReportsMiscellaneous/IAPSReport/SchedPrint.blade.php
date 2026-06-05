<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>CDRPrint3</title>

<head>
    <!-- <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css"> -->

    <style>
    /** Define the margins of your page **/
    @page {
        margin: 70px 25px;
    }

    body {
        font-family: 'Poppins', sans-serif;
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
        content: "Page: "counter(page);
    }
    </style>
</head>

<body>
    @include('Finance.Gardens.PrintingForms.ReportsMiscellaneous.IAPSReport.components.page-footer', ['footer_details'
    => $footer])
    @include('Finance.Gardens.PrintingForms.ReportsMiscellaneous.IAPSReport.components.sched-header-main')
    @php
    // initialize

    $totalBranch = 0;
    $branchCounter = 0;
    use Carbon\Carbon;
    @endphp
    <page>
        <!-- Define header and footer blocks before your content -->

        <table style="font-size:11px; position:relative;  height:7mm;top:4mm; color:#222;">
            @foreach ($body as $mainDate => $branch)
            <tr>
                <td style="text-align: center;" colspan="6"><b>DATE RELEASED</b></td>
            </tr>
            <tr>
                <td style="text-align: center;font-size:16px;" colspan="6">
                    <b>{{Carbon::parse($mainDate)->format('d M Y')}}</b>
                </td>
            </tr>
            @foreach ($branch as $brName => $data)
            @php
            $totalBranch = 0;
            @endphp
            <tr>
                <td style="text-align: left;" colspan="6"><b> {{ $brName }}</b></td>

            </tr>
            <tr>
                <td style="text-align: left;" colspan="6"><b>
                        <hr>
                    </b></td>
            </tr>
            @foreach ($data as $item)
            @php
            $totalBranch += $item['CheckAmt'];
            $branchCounter++;
            @endphp
            <tr>
                <td width='25mm'>&nbsp;</td>
                <td width='20mm'>{{Carbon::parse($item['Date'])->format('d M') }}</td>
                <td width='22mm'>{{$item['CK']}}</td>
                <td width='49mm'>{{$item['Bank']}}</td>
                <td width='49mm'> {{$item['Payee']}}</td>
                <td width='30mm' style="text-align: right;">{{number_format($item['CheckAmt'], 2)}}</td>

            </tr>
            @endforeach
            @if($branchCounter == count($data))
            <tr>
                <td colspan="5">
                    &nbsp;
                </td>
                <td><b>
                        <hr>
                    </b></td>
            </tr>
            <tr>
                <td colspan="5" style="text-align: right;"><b>TOTAL:</b></td>
                <td style="text-align: right;"><b>{{number_format($totalBranch, 2)}}</b></td>
            </tr>
            <tr>
                <td colspan="4">
                    &nbsp;
                </td>
                <td colspan="2"><b>
                        <hr>
                    </b></td>
            </tr>
            <tr>
                <td colspan="5" style="text-align: right;"><b>
                        {{'<< '.Carbon::parse($mainDate)->format('d M Y').' >>  TOTAL:'}}
                    </b></td>
                <td style="text-align: right;"><b>{{number_format($totalBranch, 2)}}</b></td>
            </tr>
            <tr>
                <td colspan="4">
                    &nbsp;
                </td>
                <td colspan="2"><b>
                        <hr>
                    </b></td>
            </tr>
            @php

            $branchCounter = 0;
            @endphp
            @endif
            @endforeach
            @endforeach
        </table>

    </page>

</body>

</html>
