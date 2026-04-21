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
            content: "Page: " counter(page);
        }
    </style>
</head>

<body>
    @include('Finance.components.page-footer', ['footer_details' => $footer])
    @php
        // initialize

        $rowcounter = 0;
        $titlecounter = 1;
        $subrowcounter = 0;
        $subtitlecounter = 1;
        use Carbon\Carbon;
    @endphp
    <page  backtop="35mm" backbottom="5mm" backleft="1mm" backright="1mm">
        @include('Finance.Gardens.PrintingForms.ReportsMiscellaneous.IAPSReport.components.jvrb-header-main')
        <table style="font-size:11px; position:relative; width:100%; height:7mm; left:0mm; top:4mm;"  >
        @foreach ($body as $title => $data)
         @php
         $totalDebit = 0;
         $totalCredit = 0;
         @endphp
            @if($title != 'First' && $title !='DIRECT COST')
            <tr>
                <td colspan="4" style="text-align: center;">
                <b><u>{{$title. '--'. $titlecounter}}</u></b>
                </td>
            </tr>
            @if($title =='DIRECT COST')
            <tr>
            <td colspan="4" style="text-align: center;">
            </td>
            </tr>
            @endif
            @endif
         @if($title == 'DIRECT COST')
         @foreach ($data as $item => $sub)
                @php
                 $subTotalCredit = 0;
                 $subTotalDebit = 0;
                @endphp
                <tr>
                <td colspan=4 style="text-align: center;"><u>{{$item}}</u></td>
                </tr>
              @foreach ($sub as $subData)
                <tr>
                <td>{{$subData['AcctCode']}}</td>
                <td>{{$subData['AcctName']}}</td>
                <td style="text-align: right;">{{number_format($subData['Debit'], 2)}}</td>
                <td style="text-align: right;">{{number_format($subData['Credit'], 2)}}</td>
                </tr>
                @php
                $subTotalCredit += $subData['Credit'];
                $subTotalDebit += $subData['Debit'];
                $subrowcounter++;
                @endphp
              @if($subrowcounter == count($sub))
                @php
                $subrowcounter = 0;
                @endphp
                <tr>
                <td colspan="2" style="text-align: right;">
                    <b>
                    SUBTOTAL
                    </b>
                </td>
                <td style="text-align: right;">
                    <b>
                    {{number_format($subTotalDebit, 2)}}
                    </b>
                </td>
                <td style="text-align: right;">
                    <b>
                    {{number_format($subTotalCredit, 2)}}
                    </b>
                </td>
                </tr>
              @endif
              @endforeach
              @php
              $totalDebit += $subTotalDebit;
              $totalCredit += $subTotalCredit;

              @endphp
              @if($subtitlecounter == count($data))
            <tr>
                <td colspan="2" style="text-align: right;">
                    <b>
                    TOTAL
                    </b>
                </td>
                <td style="text-align: right;">
                    <b>
                    {{number_format($totalDebit, 2)}}
                    </b>
                </td>
                <td style="text-align: right;">
                    <b>
                    {{number_format($totalCredit, 2)}}
                    </b>
                </td>
            </tr>
        </table>
            <div style="page-break-after: always;"></div>
            @php
              $titlecounter++;
            @endphp
              @include('Finance.Gardens.PrintingForms.ReportsMiscellaneous.IAPSReport.components.jvrb-header-main')
              <table style="font-size:11px; position:relative; width:100%; height:7mm; left:0mm; top:4mm;"  >
              @endif
            @php
            $subtitlecounter++;
            @endphp
         @endforeach <!-- end of Direct Cost foreach -->
         @else
         @foreach($data as $item)
            <tr>
              <td width='20mm'>
                {{$item['AcctCode'] }}
            </td>
            <td width='121.5mm'>
                {{$item['AcctName']}}
            </td>
            <td style="text-align: right;" width='29mm'>
                {{ $item['Debit'] == 0 ? '' :number_format($item['Debit'],2)}}
            </td>
            <td style="text-align: right;" width='29mm'>
                {{ $item['Credit'] == 0 ? '' : number_format($item['Credit'],2)}}
            </td>
            </tr>
          @php
           $totalCredit += $item['Credit'];
           $totalDebit += $item['Debit'];
           $rowcounter++;
          @endphp
         @if($rowcounter == count($data))
         @php
         $rowcounter = 0;
         @endphp
            <tr>
                <td colspan="2" style="text-align: right;">
                    <b>
                    TOTAL
                    </b>
                </td>
                <td style="text-align: right;">
                    <b>
                    {{number_format($totalDebit, 2)}}
                    </b>
                </td>
                <td style="text-align: right;">
                    <b>
                    {{number_format($totalCredit, 2)}}
                    </b>
                </td>
            </tr>
            </table>
            <div style="page-break-after: always;"></div>
            @include('Finance.Gardens.PrintingForms.ReportsMiscellaneous.IAPSReport.components.jvrb-header-main')
            <table style="font-size:11px; position:relative; width:100%; height:7mm; left:0mm; top:4mm;"  >
         @endif
         @endforeach
         @endif <!-- end if of Direct Cost -->
         @endforeach <!-- end of 1st foreach -->
        </table>



    </page>


    <!-- Other Page -->



</body>

</html>
