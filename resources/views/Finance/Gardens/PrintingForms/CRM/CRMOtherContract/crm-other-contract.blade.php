<!doctype html>
<html lang="en">
<meta charset="UTF-8">
<title>{{ $header['pdf_name'] }} </title>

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

        @include('Finance.Gardens.PrintingForms.CRM.components.crm-other-header-main', [
            'header' => $header,
        ])

        @php
            // initialize
            $tempArName = '';
            $tempcontYear = '';
            $totalCtr = 0;
            $rowcounter = 0;
            $t_BegBal = $t_CaBegBal = $t_ReBegBal = $t_TrBegBal = $t_UpBegBal = $t_DwBegBal = $t_SJ = $t_CrjCs = $t_CrjFp = $t_CrjDp = $t_CrjInst = $t_AdjEntry = $t_CaBalAmt = $t_EndBal = 0;
            $g_BegBal = $g_CaBegBal = $g_ReBegBal = $g_TrBegBal = $g_UpBegBal = $g_DwBegBal = $g_SJ = $g_CrjCs = $g_CrjFp = $g_CrjDp = $g_CrjInst = $g_AdjEntry = $g_CaBalAmt = $g_EndBal = 0;
        @endphp

        <table style="font-size:10px; position:relative; width:100%; height:7mm; left:0mm; top:28mm; color:#222;">

            <tr>
                <td colspan="2"><b>GROUP AREA TOTAL</b></td>
                <td width="16mm" align='right'>{{ $t_BegBal ? number_format($t_BegBal, 2) : '-' }}</td>
                <td width="16mm" align='right'>{{ $t_CaBegBal ? number_format($t_CaBegBal, 2) : '-' }}</td>
                <td width="16mm" align='right'>{{ $t_ReBegBal ? number_format($t_ReBegBal, 2) : '-' }}</td>
                <td width="16mm" align='right'>{{ $t_TrBegBal ? number_format($t_TrBegBal, 2) : '-' }}</td>
                <td width="16mm" align='right'>{{ $t_UpBegBal ? number_format($t_UpBegBal, 2) : '-' }}</td>
                <td width="16mm" align='right'>{{ $t_DwBegBal ? number_format($t_DwBegBal, 2) : '-' }}</td>
                <td width="16mm" align='right'>{{ $t_SJ ? number_format($t_SJ, 2) : '-' }}</td>
                <td width="16mm" align='right'>{{ $t_CrjCs ? number_format($t_CrjCs, 2) : '-' }}</td>
                <td width="16mm" align='right'>{{ $t_CrjFp ? number_format($t_CrjFp, 2) : '-' }}</td>
                <td width="16mm" align='right'>{{ $t_CrjDp ? number_format($t_CrjDp, 2) : '-' }}</td>
                <td width="16mm" align='right'>{{ $t_CrjInst ? number_format($t_CrjInst, 2) : '-' }}</td>
                <td width="21mm" align='right'>{{ $t_AdjEntry ? number_format($t_AdjEntry, 2) : '-' }}</td>
                <td width="21mm" align='right'>{{ $t_CaBalAmt ? number_format($t_CaBalAmt, 2) : '-' }}</td>
                <td width="21mm" align='right'>{{ $t_EndBal ? number_format($t_EndBal, 2) : '-' }}</td>
                <td width="21mm" align='left'>&nbsp;</td>
            </tr>

            <tr>
                <td colspan='2'></td>
                <td colspan='15'>
                    <hr />
                </td>
            </tr>

            <tr>
                <td width="21mm"><b>GRAND TOTAL</b></td>
                <td width="21mm"><b></b></td>
                <td width="16mm" align='right'>{{ $g_BegBal ? number_format($g_BegBal, 2) : '-' }}</td>
                <td width="16mm" align='right'>{{ $g_CaBegBal ? number_format($g_CaBegBal, 2) : '-' }}</td>
                <td width="16mm" align='right'>{{ $g_ReBegBal ? number_format($g_ReBegBal, 2) : '-' }}</td>
                <td width="16mm" align='right'>{{ $g_TrBegBal ? number_format($g_TrBegBal, 2) : '-' }}</td>
                <td width="16mm" align='right'>{{ $g_UpBegBal ? number_format($g_UpBegBal, 2) : '-' }}</td>
                <td width="16mm" align='right'>{{ $g_DwBegBal ? number_format($g_DwBegBal, 2) : '-' }}</td>
                <td width="16mm" align='right'>{{ $g_SJ ? number_format($g_SJ, 2) : '-' }}</td>
                <td width="16mm" align='right'>{{ $g_CrjCs ? number_format($g_CrjCs, 2) : '-' }}</td>
                <td width="16mm" align='right'>{{ $g_CrjFp ? number_format($g_CrjFp, 2) : '-' }}</td>
                <td width="16mm" align='right'>{{ $g_CrjDp ? number_format($g_CrjDp, 2) : '-' }}</td>
                <td width="16mm" align='right'>{{ $g_CrjInst ? number_format($g_CrjInst, 2) : '-' }}</td>
                <td width="21mm" align='right'>{{ $g_AdjEntry ? number_format($g_AdjEntry, 2) : '-' }}</td>
                <td width="21mm" align='right'>{{ $g_CaBalAmt ? number_format($g_CaBalAmt, 2) : '-' }}</td>
                <td width="21mm" align='right'>{{ $g_EndBal ? number_format($g_EndBal, 2) : '-' }}</td>
                <td width="21mm" align='left'>&nbsp;</td>
            </tr>
            <tr>
                <td colspan="2"></td>
                <td colspan="15">
                    <hr />
                </td>
            </tr>
        </table>

        @include('Finance.components.page-footer', ['footer_details' => []])
    </page>
</body>

</html>
