<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>CONTRACT RECEIVABLE MONITORING - LOT</title>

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
    <page backtop="35mm" backbottom="5mm" backleft="1mm" backright="1mm">

        <!-- Define header and footer blocks before your content -->
        <header>
            <div style='position:absolute; width:500mm; height:5mm; left:24mm; top:0mm; font-size:18px;'>
                <b>{{ $header->branch_location }}</b>
            </div>
            <div
                style='position:absolute; width:300mm; height:6mm; left:0mm; top:6mm; border:solid 0px #A7A7A7; background:#A7A7A7; font-size:20px;'>
            </div>
            <div
                style='position:absolute; width:317mm; height:6mm; left:18mm; top:6mm; vertical-align:middle; background:#E3E3E3; font-size:16px; padding-left:30px;'>
                <b>UNREALIZED GROSS PROFIT ANALYSIS</b>
            </div>
            <div style='position:absolute; width:100mm; height:5mm; right:0mm; top:7mm; font-size:12px;'>
                Period From
                {{ date('F j, Y', strtotime($header->date_from)) }} To {{ date('F j, Y', strtotime($header->date_to)) }}
            </div>

            <div style='position:absolute; width:20mm; height:6mm; left:4mm; top:0mm;'>
                <img src="eg_icon.png" width=70 height=70 />
            </div>



            <div style="position:absolute; width:328mm; height:7mm; left:0mm; top:24mm;">

                <table style='font-size:11px;'>
                    <tr>
                        <th  width='100mm' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>
                            AREA
                        </th>
                        <th width='25mm' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>
                           YEAR
                        </th>
                        <th width='43mm' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>
                           CRM
                        </th>
                        <th width='43mm' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>
                           PCF
                        </th>
                        <th width='43mm' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>
                           NET OF PCF
                        </th>
                        <th width='43mm' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>
                           GPR
                        </th>
                        <th  width='42mm' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>
                           UGP
                        </th>
                    </tr>
                </table>
            </div>
        </header>

        @php
            // initialize



            $totalCtr = 0;
        @endphp
    <table  style="font-size:9px; position:relative; width:342.5mm; height:7mm; left:0mm; top:14mm;">
        @foreach ($Rows as $RowKeys => $RowData)
        @php
        $totalRows = count($RowData);

            $rowcounter = 0;
        @endphp
        <tr>
            <td colspan="7"  style="font-size:11px;"><b><i>{{$RowKeys}}---{{$totalCtr}}</i></b></td>
        </tr>
       @foreach ($RowData as $DataKey => $DataValue)
       @php

           $rowcounter++;
       @endphp
       <tr style='border-top: 1px dashed rgb(177, 177, 177);border-bottom: 1px dashed rgb(177, 177, 177);'>
        <td width='100mm' >{{$DataValue["AREA"]}}</td>
        <td width='25mm' align="center" >{{$DataValue['YEAR'] }}</td>
        <td width='42mm' align="right" >{{$DataValue["CRM"]}}</td>
        <td width='42mm'  align="right" >{{$DataValue["PCF"]}}</td>
        <td width='42mm'  align="right" >{{$DataValue["NETOFPCF"]}}</td>
        <td width='42mm'  align="right" >{{$DataValue["GPR"]}}</td>
        <td width='42.5mm'   align="right">{{$DataValue["UGP"]}}</td>
    </tr>
    @if ($rowcounter % 25 == 0 )
    </table>
    <footer>
        <table style="width:340mm; border-top: solid 1px #000;">
            <tr>
                <td style="text-align: left; width: 50%; font-size:9px;">
                    <b>Run Date : {{ date('j-F Y h:i a') }}</b>
                </td>
                <td style="text-align: right; width: 50%; font-size:9px;">
                    <strong class="page-number"></strong>
                </td>
            </tr>
            </tr>
        </table>
    </footer>
    <div style="page-break-after: always; "></div>
    <table style='font-size:11px;'>
        <tr>
            <th  width='100mm' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>
                AREA
            </th>
            <th width='25mm' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>
               YEAR
            </th>
            <th width='43mm' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>
               CRM
            </th>
            <th width='43mm' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>
               PCF
            </th>
            <th width='43mm' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>
               NET OF PCF
            </th>
            <th width='43mm' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>
               GPR
            </th>
            <th  width='42mm' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>
               UGP
            </th>
        </tr>

    @endif

    @if ($rowcounter==$totalRows)

    <tr>
        <td align="right" colspan="2"><b><i>SUB TOTAL</i></b></td>
        <td align="right">{{$Totals[$RowKeys]["CRM"]}}</td>
        <td align="right"> {{$Totals[$RowKeys]["PCF"]}}</td>
        <td align="right">{{$Totals[$RowKeys]["NETOFPCF"]}}</td>
        <td><span></span></td>
        <td align="right">{{$Totals[$RowKeys]["UGP"]}}</td>
    </tr>

    <tr>  <td><span></span></td></tr>
    <tr>  <td><span></span></td></tr>
    <tr>  <td><span></span></td></tr>
    @endif
       @endforeach {{--End of RowData--}}
@php

@endphp

        @endforeach{{--End of RowKey--}}
        <tr>
            <td align="right" colspan="2"><b><i>GRAND TOTAL</i></b></td>
            <td  align="right">{{$Totals["GrandTotal"]["gTotal"]}}</td>
            <td><span></span></td>
            <td><span></span></td>
            <td><span></span></td>
            <td align="right">{{$Totals["GrandTotal"]["gtugp"]}}</td>
        </tr>
    </table>




        <footer>
            <table style="width:340mm; border-top: solid 1px #000;">
                <tr>
                    <td style="text-align: left; width: 50%; font-size:9px;">
                        <b>Run Date : {{ date('j-F Y h:i a') }}</b>
                    </td>
                    <td style="text-align: right; width: 50%; font-size:9px;">
                        <strong class="page-number"></strong>
                    </td>
                </tr>
                </tr>
            </table>
        </footer>


    </page>
</body>

</html>
