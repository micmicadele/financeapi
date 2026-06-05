<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>VRB</title>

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
    @php
    // initialize

    $rowcounter = 0;
    $titlecounter = 1;
    $subrowcounter = 0;
    $subtitlecounter = 1;
    $totalSumCredit = 0;
    $totalSumDebit = 0;
    use Carbon\Carbon;
    @endphp
    <page backtop="35mm" backbottom="5mm" backleft="1mm" backright="1mm">
        @include('Finance.Gardens.PrintingForms.ReportsMiscellaneous.IAPSReport.components.jvrb-header-main')
        <table style="font-size:11px; position:relative; width:100%; height:7mm; left:0mm; top:9mm;">
            @foreach ($body as $title => $data)
            @php
            $totalDebit =0;
            $totalCredit =0;
            @endphp
            @if($title !='First' && $title !='DIRECT COST')
            <tr>
                <td colspan="4" style="text-align: center;"><b>{{$title}}</b></td>
            </tr>
            @endif
            @if($title == 'DIRECT COST')
            @foreach($data as $title2 => $drCost)
            @php
            $totalSubCredit = 0;
            $totalSubDebit = 0;
            @endphp
            <tr>
                <td colspan="4" style="text-align: center;"><b>{{$title2}}</b></td>
            </tr>

            @foreach($drCost as $acct)
            @php
            $totalSubCredit += $acct['Credit'];
            $totalSubDebit += $acct['Debit'];
            $subrowcounter++
            @endphp
            <tr>
                <td width='20mm'>{{$acct['AcctCode']}}</td>
                <td width='121.5mm'>{{$acct['AcctName']}}</td>
                <td style="text-align: right;" width='29mm'>{{number_format($acct['Debit'], 2)}}</td>
                <td style="text-align: right;" width='29mm'>{{number_format($acct['Credit'], 2)}}</td>
            </tr>
            @if($subrowcounter == count($drCost))
            @php
            $subrowcounter = 0;
            $totalDebit += $totalSubDebit;
            $totalCredit +=$totalSubCredit;
            @endphp
            <tr>
                <td colspan="2" style="text-align: right;"><b>SUB-TOTAL:</b></td>
                <td style="text-align: right;"><b>{{number_format($totalSubDebit, 2)}}</b></td>
                <td style="text-align: right;"><b>{{number_format($totalSubCredit, 2)}}</b></td>
            </tr>
            @endif
            @endforeach
            @if($subtitlecounter == count($data))
            <tr>
                <td colspan="2" style="text-align: right;"><b>TOTAL:</b></td>
                <td style="text-align: right;"><b>{{number_format($totalDebit, 2)}}</b></td>
                <td style="text-align: right;"><b>{{number_format($totalCredit, 2)}}</b></td>
            </tr>
        </table>
        @php
        $titlecounter++;
        @endphp
        <div style="page-break-after: always;"></div>
        @include('Finance.Gardens.PrintingForms.ReportsMiscellaneous.IAPSReport.components.jvrb-header-main')
        <table style="font-size:11px; position:relative; width:100%; height:7mm; left:0mm; top:9mm;">
            @endif
            @php
            $subtitlecounter++;

            @endphp
            @endforeach



            @else
            @foreach($data as $acct)
            @php
            $totalCredit += $acct['Credit'];
            $totalDebit += $acct['Debit'];
            $rowcounter++
            @endphp
            <tr>
                <td width='20mm'>{{$acct['AcctCode']}}</td>
                <td width='121.5mm'>{{$acct['AcctName']}}</td>
                <td style="text-align: right;" width='29mm'>{{number_format($acct['Debit'], 2)}}</td>
                <td style="text-align: right;" width='29mm'>{{number_format($acct['Credit'], 2)}}</td>
            </tr>

            @if($rowcounter == 46)
        </table>
        <div style="page-break-after: always;"></div>
        @include('Finance.Gardens.PrintingForms.ReportsMiscellaneous.IAPSReport.components.jvrb-header-main')
        <table style="font-size:11px; position:relative; width:100%; height:7mm; left:0mm; top:9mm;">
            @endif

            @if($rowcounter == count($data))
            <tr>
                <td colspan="2" style="text-align: right;"><b>TOTAL:</b></td>
                <td style="text-align: right;"><b>{{number_format($totalDebit, 2)}}</b></td>
                <td style="text-align: right;"><b>{{number_format($totalCredit, 2)}}</b></td>
            </tr>
        </table>
        @php
        $rowcounter =0;
        $titlecounter++;
        @endphp

        @if($titlecounter <= count($body)) <div style="page-break-after: always;">
            </div>
            @include('Finance.Gardens.PrintingForms.ReportsMiscellaneous.IAPSReport.components.jvrb-header-main')
            <table style="font-size:11px; position:relative; width:100%; height:7mm; left:0mm; top:9mm;">
                @endif
                @endif
                @endforeach
                <!-- 2nd foreach -->
                @endif
                <!-- end if of DIRECT COST -->


                @endforeach
                <!-- end of 1st foreach -->
            </table>


            <div style="page-break-after: always;"></div>
            <header>
                <div style='position:absolute; width:100%; height:5mm; left:0mm; top:0mm; font-size:12px;'><b>JOURNAL
                        VOUCHER [CONTRACT RECEIVABLES] - {{ $header['branch_name'] }}</b></div>
                <div style='position:absolute; width:100%; height:5mm; left:0mm; top:3mm; font-size:12px;'><b>FOR THE
                        MONTH OF {{$header['month']}} </b></div>
                <div style='position:absolute; width:100%; height:5mm; left:0mm; top:7mm; font-size:12px;'><b>PERIOD
                        COVERAGE: </b>{{ $header['period'] }}</div>
                <div style="position:absolute; width:100%; height:7mm; left:0mm; top:11mm;"></div>
            </header>
            <table style='font-size:11px; width:50%;' border="1" cellpadding="0" cellspacing="0">
                @foreach($data2 as $title => $summary)
                @php
                $totalSumCredit = 0;
                $totalSumDebit = 0;
                @endphp
                <tr>
                    <td colspan="3">{{$title}}</td>
                </tr>
                <tr>
                    <td style="text-align: center;">YEAR</td>
                    <td style="text-align: center;">DEBIT</td>
                    <td style="text-align: center;">CREDIT</td>
                </tr>
                @foreach($summary as $year)
                <tr>
                    <td style="text-align: center;">{{$year['Year']}}</td>
                    <td style="text-align: right;">{{number_format($year['Debit'],2)}}</td>
                    <td style="text-align: right;">{{number_format($year['Credit'],2)}}</td>
                </tr>
                @php
                $totalSumCredit += $year['Credit'];
                $totalSumDebit += $year['Debit'];
                @endphp
                @endforeach

                @endforeach
                <tr>
                    <td style="text-align: center;"><b>TOTAL :</b></td>
                    <td style="text-align: right;">{{number_format($totalSumDebit,2)}}</td>
                    <td style="text-align: right;">{{number_format($totalSumCredit,2)}}</td>
                </tr>
            </table>
            <div style="page-break-after: always;"></div>
            <header>
                <div style='position:absolute; width:100%; height:5mm; left:0mm; top:0mm; font-size:12px;'><b>JOURNAL
                        VOUCHER [UNREALIZED GROSS PROFIT] - {{ $header['branch_name'] }}</b></div>
                <div style='position:absolute; width:100%; height:5mm; left:0mm; top:3mm; font-size:12px;'><b>FOR THE
                        MONTH OF {{$header['month']}} </b></div>
                <div style='position:absolute; width:100%; height:5mm; left:0mm; top:7mm; font-size:12px;'><b>PERIOD
                        COVERAGE: </b>{{ $header['period'] }}</div>
                <div style="position:absolute; width:100%; height:7mm; left:0mm; top:11mm;"></div>
            </header>
            <table style='font-size:11px; width:50%;' border="1" cellpadding="0" cellspacing="0">
                @php
                $totalSumCredit = 0;
                $totalSumDebit = 0;
                $yearRowCounter = 0;
                @endphp
                @foreach($data3 as $title => $summary)

                <tr>
                    <td colspan="3">{{$title}}</td>
                </tr>
                <tr>
                    <td style="text-align: center;">YEAR</td>
                    <td style="text-align: center;">DEBIT</td>
                    <td style="text-align: center;">CREDIT</td>
                </tr>
                @foreach($summary as $year)
                @php
                $yearRowCounter++;
                @endphp
                <tr>
                    <td style="text-align: center;">{{$year['Year']}}</td>
                    <td style="text-align: right;"><b>{{number_format($year['Debit'],2)}}</b></td>
                    <td style="text-align: right;"><b>{{number_format($year['Credit'],2)}}</b></td>
                </tr>
                @php
                $totalSumCredit += $year['Credit'];
                $totalSumDebit += $year['Debit'];
                @endphp
                @endforeach
                <tr>
                    <td style="text-align: center;"><b>TOTAL :</b></td>
                    <td style="text-align: right;"><b>{{number_format($totalSumDebit,2)}}</b></td>
                    <td style="text-align: right;"><b>{{number_format($totalSumCredit,2)}}</b></td>
                </tr>
                @endforeach
                <!-- <tr>
                    <td style="text-align: center;"><b>TOTAL :</b></td>
                    <td style="text-align: right;">{{number_format($totalSumDebit,2)}}</td>
                    <td style="text-align: right;">{{number_format($totalSumCredit,2)}}</td>
                </tr> -->
            </table>
    </page>


    <!-- Other Page -->



</body>

</html>
