<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>GENERAL LEDGER TRANSACTIONS</title>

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
    <page backtop="50mm" backbottom="5mm" backleft="1mm" backright="1mm">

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
                <b>GENERAL LEDGER TRANSACTIONS </b>
            </div>
            <div style='position:absolute; width:100mm; height:5mm; right:0mm; top:7mm; font-size:12px;'>
                For the Period Ended
                {{ date('F j, Y', strtotime($header->date_from)) }} To {{ date('F j, Y', strtotime($header->date_to)) }}
            </div>

            <div style='position:absolute; width:20mm; height:6mm; left:4mm; top:0mm;'>
                <img src="eg_icon.png" width=70 height=70 />
            </div>

            <div
                style='position:absolute; width:50mm; height:7mm; right:0mm; top:12mm; font-size:16px; color:red; text-align:right;'>
                {{ $header->draft }}
            </div>

        </header>

        @php
            // initialize
            $tempArName = '';
            $tArea_lot_BegBal = $tArea_lot_CaBegBal = $tArea_lot_ReBegBal = $tArea_lot_TrBegBal = $tArea_lot_UpBegBal = $tArea_lot_DwBegBal = $tArea_lot_SJ = $tArea_lot_CrjCs = $tArea_lot_CrjFp = $tArea_lot_CrjDp = $tArea_lot_CrjInst = $tArea_lot_AdjEntry = $tArea_lot_CaBalAmt = $tArea_lot_EndBal = 0;
            $tArea_plan_BegBal = $tArea_plan_CaBegBal = $tArea_plan_ReBegBal = $tArea_plan_TrBegBal = $tArea_plan_UpBegBal = $tArea_plan_DwBegBal = $tArea_plan_SJ = $tArea_plan_CrjCs = $tArea_plan_CrjFp = $tArea_plan_CrjDp = $tArea_plan_CrjInst = $tArea_plan_AdjEntry = $tArea_plan_CaBalAmt = $tArea_plan_EndBal = 0;
            $tArea_epi_BegBal = $tArea_epi_CaBegBal = $tArea_epi_ReBegBal = $tArea_epi_TrBegBal = $tArea_epi_UpBegBal = $tArea_epi_DwBegBal = $tArea_epi_SJ = $tArea_epi_CrjCs = $tArea_epi_CrjFp = $tArea_epi_CrjDp = $tArea_epi_CrjInst = $tArea_epi_AdjEntry = $tArea_epi_CaBalAmt = $tArea_epi_EndBal = 0;
            $gArea_BegBal = $gArea_CaBegBal = $gArea_ReBegBal = $gArea_TrBegBal = $gArea_UpBegBal = $gArea_DwBegBal = $gArea_SJ = $gArea_CrjCs = $gArea_CrjFp = $gArea_CrjDp = $gArea_CrjInst = $gArea_AdjEntry = $gArea_CaBalAmt = $gArea_EndBal = 0;
        @endphp

        <table style="font-size:10px; position:relative; width:328mm; height:7mm; left:0mm; top:10mm;">
            <tr>
                <th width='100' height='25' valign='middle' align='center' bgcolor='#C0C0C0'>Account Entry</th>
                <th width='100' height='25' valign='middle' align='center' bgcolor='#C0C0C0'>Reference#</th>
                <th width='100' height='25' valign='middle' align='center' bgcolor='#C0C0C0'>Ref. Date</th>
                <th width='668' height='25' valign='middle' align='center' bgcolor='#C0C0C0'>Particulars</th>
                <th width='100' height='25' valign='middle' align='center' bgcolor='#C0C0C0'>Debit</th>
                <th width='100' height='25' valign='middle' align='center' bgcolor='#C0C0C0'>Credit</th>
                <th width='100' height='25' valign='middle' align='center' bgcolor='#C0C0C0'>Balance</th>
            </tr>

            <tr>
                <td colspan='16'>&nbsp;</td>
            </tr>
            @php
                $tempcode = '';
            @endphp
            @if (count($disarray) > 0)
                @foreach ($disarray as $row2)
                    @php
                        $refno = $row2['refno'];
                        $refdate = $row2['refdate'];
                        $acctcode = $row2['acctcode'];
                        $acctname = $row2['acctname'];
                        $particulars = $row2['particulars'];
                        $begbalance = floatval($row2['begbalance']);
                        $debit = floatval($row2['debit']);
                        $credit = floatval($row2['credit']);

                        if ($begbalance == 0 && $debit == 0) {
                            $balance = $credit;
                        }
                        if ($tempcode != $acctcode) {
                            $xbegbalance = $begbalance;
                        }
                        if (substr($acctcode, 0, 3) >= '200' && substr($acctcode, 0, 3) <= '400') {
                            $balance = floatval($xbegbalance + $credit - $debit);
                        } else {
                            $balance = floatval($debit + $xbegbalance - $credit);
                        }
                        $xbegbalance = $balance;

                        // WHAT IS THIS??
                        // if ($posted <= 0 && $particulars != 'BEGINNING BALANCE' && $particulars != 'ENDING BALANCE') {
                        //     $query = "INSERT INTO tfin_gltrans (brcode, acctcode, refno, refdate, particulars, debit, credit, balance, cutoffdate, remarks) VALUES ('$BrCode', '$acctcode', '$refno', '$refdate', '$particulars', $debit, $credit, $balance, '$cutoffdate', '$rem')";
                        //     try {
                        //         if (!$fin->execute($query)) {
                        //             echo 'error~0x01AEF01110x01 - Unknown error!';
                        //             $fin->RollbackTrans();
                        //             exit();
                        //         }
                        //     } catch (Exception $e) {
                        //         echo 'error~' . $e->getCode() . '-' . $e->getMessage();
                        //         $fin->RollbackTrans();
                        //         exit();
                        //     }
                        // }

                    @endphp

                    @if ($tempcode != $acctcode)
                        <tr>
                            <td colspan=7><b>{{ $acctcode }} - {{ $acctname }}</b></td>
                        </tr>
                    @endif

                    @php
                        if ($balance == 0) {
                            $balance = '-';
                        }
                        if ($debit == 0) {
                            $debit = '-';
                        }
                        if ($credit == 0) {
                            $credit = '-';
                        }
                    @endphp

                    @if ($particulars == 'ENDING BALANCE')
                        @if ($acctcode == '200 100' && $crbdebit > 0)
                            @php
                                $balance = floatval($balance - $crbdebit);
                            @endphp
                            <tr>
                                <td width=98>&nbsp;</td>
                                <td width=98 align=left>-</td>
                                <td width=99 align=center>-</td>
                                <td width=667 align=left>TOTAL AMOUNT FROM CASH REGISTRY BOOK</td>
                                <td width=99 align=right>{{ number_format($crbdebit, 2) }}</td>
                                <td width=99 align=right>&nbsp;</td>
                                <td width=99 align=right>{{ number_format($balance, 2) }}</td>
                            </tr>
                        @endif
                        <tr>
                            <td colspan=4>&nbsp;</td>
                            <td>
                                <hr>
                            </td>
                            <td>
                                <hr>
                            </td>
                            <td>
                                <hr>
                            </td>
                        </tr>
                        <tr>
                            <td width=98>&nbsp;</td>
                            <td width=98 align=left>&nbsp;</td>
                            <td width=99 align=center>&nbsp;</td>
                            <td width=667 align=right><b>{{ $acctcode }} - {{ $particulars }}</b></td>
                            <td width=99 align=right>&nbsp;</td>
                            <td width=99 align=right>&nbsp;</td>
                            <td width=99 align=right><b>{{ number_format($balance, 2) }}</b></td>
                        </tr>
                        <tr>
                            <td colspan=7>&nbsp;</td>
                        </tr>
                        <tr>
                            <td colspan=7>&nbsp;</td>
                        </tr>
                    @else
                        <tr>
                            <td width=98>&nbsp;</td>
                            <td width=98 align=left>{{ $refno }}</td>
                            <td width=99 align=center>{{ $refdate }}</td>";
                            @if ($particulars == 'BEGINNING BALANCE')
                                <td width=667 align=right>
                                    <b>{{ $particulars }}</b>
                                </td>
                            @else
                                <td width=667 align=left>{{ $particulars }}</td>
                            @endif
                            <td width=99 align=right>{{ number_format($debit, 2) }}</td>
                            <td width=99 align=right>{{ number_format($credit, 2) }}</td>
                            <td width=99 align=right>{{ number_format($balance, 2) }}</td>
                        </tr>
                    @endif

                    @php
                        $tbalance += $balance;
                        $tempcode = $acctcode;
                    @endphp
                @endforeach
            @endif
            <tr>
                <td>&nbsp;</td>
            </tr>
            <tr>
                <td>&nbsp;</td>
            </tr>
            <tr>
                <td colspan=3>&nbsp;</td>
                <td align=right><b>TOTAL ENDING BALANCE:</b></td>
                <td colspan=3 align=right><b>{{ number_format($tbalance, 2) }}</b></td>
            </tr>
        </table>

        <br />
        <div style="page-break-after: always; "></div>

        <footer>
            <table class='page_footer' style='width: 100%; border-top: solid 1px #000;'>
                <tr>
                    <td style='text-align: left; width: 50%; font-size:9px;'>
                        <b>{{ date('j-F Y h:i a') }}</b>
                    </td>
                    <td style="text-align: right; width: 50%; font-size:9px;">
                        {{-- <strong class="page-number"></strong> --}}
                    </td>
                </tr>
            </table>
        </footer>

    </page>
</body>

</html>
