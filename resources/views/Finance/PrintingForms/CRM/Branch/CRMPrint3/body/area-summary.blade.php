{{-- myarray1 --}}
@if (count($areaarray) > 0 && count($myarray1) > 0)
    @include('Finance.PrintingForms.CRM.Branch.components.crm3-header-main', [
        'header' => $header,
    ])

    @php
        $empname = '';
        $emppos = '';

        // initialize
        $tempArName = '';
    @endphp
    <span>zxc</span>
    <table style="font-size:10px; position:relative; width:100%; height:7mm; left:0mm; top:28mm;">
        <tr>
            <td colspan='16'><u><b>PER AREA</b></u></td>
        </tr>

        @foreach ($areaarray as $rowarea)
            @php
                $xAreaName = $rowarea['AreaName'];
            @endphp

            @foreach ($myarray1[$xAreaName] as $rowcontract)
                @php
                    $xType = $rowcontract['Type'];
                    $xBegBal = $rowcontract['BegBal'] ?? 0;
                    $xCaBegBal = $rowcontract['CaBegBal'] ?? 0;
                    $xReBegBal = $rowcontract['ReBegBal'] ?? 0;
                    $xTrBegBal = $rowcontract['TrBegBal'] ?? 0;
                    $xUpBegBal = $rowcontract['UpBegBal'] ?? 0;
                    $xDwBegBal = $rowcontract['DwBegBal'] ?? 0;
                    $xSJ = $rowcontract['SJ'] ?? 0;
                    $xCrjCs = $rowcontract['CrjCs'] ?? 0;
                    $xCrjFp = $rowcontract['CrjFp'] ?? 0;
                    $xCrjDp = $rowcontract['CrjDp'] ?? 0;
                    $xCrjInst = $rowcontract['CrjInst'] ?? 0;
                    $xAdjEntry = $rowcontract['AdjEntry'] ?? 0;
                    $xCaBalAmt = $rowcontract['CaBalAmt'] ?? 0;
                    $xEndBal = $rowcontract['EndBal'] ?? 0;

                    $gArea_BegBal += $xBegBal;
                    $gArea_CaBegBal += $xCaBegBal;
                    $gArea_ReBegBal += $xReBegBal;
                    $gArea_TrBegBal += $xTrBegBal;
                    $gArea_UpBegBal += $xUpBegBal;
                    $gArea_DwBegBal += $xDwBegBal;
                    $gArea_SJ += $xSJ;
                    $gArea_CrjCs += $xCrjCs;
                    $gArea_CrjFp += $xCrjFp;
                    $gArea_CrjDp += $xCrjDp;
                    $gArea_CrjInst += $xCrjInst;
                    $gArea_AdjEntry += $xAdjEntry;
                    $gArea_CaBalAmt += $xCaBalAmt;
                    $gArea_EndBal += $xEndBal;

                    if ($xType == 'LOT') {
                        $tArea_lot_BegBal += $xBegBal;
                        $tArea_lot_CaBegBal += $xCaBegBal;
                        $tArea_lot_ReBegBal += $xReBegBal;
                        $tArea_lot_TrBegBal += $xTrBegBal;
                        $tArea_lot_UpBegBal += $xUpBegBal;
                        $tArea_lot_DwBegBal += $xDwBegBal;
                        $tArea_lot_SJ += $xSJ;
                        $tArea_lot_CrjCs += $xCrjCs;
                        $tArea_lot_CrjFp += $xCrjFp;
                        $tArea_lot_CrjDp += $xCrjDp;
                        $tArea_lot_CrjInst += $xCrjInst;
                        $tArea_lot_AdjEntry += $xAdjEntry;
                        $tArea_lot_CaBalAmt += $xCaBalAmt;
                        $tArea_lot_EndBal += $xEndBal;
                    }

                    if ($xType == 'PLAN') {
                        $tArea_plan_BegBal += $xBegBal;
                        $tArea_plan_CaBegBal += $xCaBegBal;
                        $tArea_plan_ReBegBal += $xReBegBal;
                        $tArea_plan_TrBegBal += $xTrBegBal;
                        $tArea_plan_UpBegBal += $xUpBegBal;
                        $tArea_plan_DwBegBal += $xDwBegBal;
                        $tArea_plan_SJ += $xSJ;
                        $tArea_plan_CrjCs += $xCrjCs;
                        $tArea_plan_CrjFp += $xCrjFp;
                        $tArea_plan_CrjDp += $xCrjDp;
                        $tArea_plan_CrjInst += $xCrjInst;
                        $tArea_plan_AdjEntry += $xAdjEntry;
                        $tArea_plan_CaBalAmt += $xCaBalAmt;
                        $tArea_plan_EndBal += $xEndBal;
                    }

                    if ($xType == 'EPI') {
                        $tArea_epi_BegBal += $xBegBal;
                        $tArea_epi_CaBegBal += $xCaBegBal;
                        $tArea_epi_ReBegBal += $xReBegBal;
                        $tArea_epi_TrBegBal += $xTrBegBal;
                        $tArea_epi_UpBegBal += $xUpBegBal;
                        $tArea_epi_DwBegBal += $xDwBegBal;
                        $tArea_epi_SJ += $xSJ;
                        $tArea_epi_CrjCs += $xCrjCs;
                        $tArea_epi_CrjFp += $xCrjFp;
                        $tArea_epi_CrjDp += $xCrjDp;
                        $tArea_epi_CrjInst += $xCrjInst;
                        $tArea_epi_AdjEntry += $xAdjEntry;
                        $tArea_epi_CaBalAmt += $xCaBalAmt;
                        $tArea_epi_EndBal += $xEndBal;
                    }

                    $rowcounter++;
                @endphp

                <tr>
                    @if ($tempArName != $xAreaName)
                        <td width="50mm" align='left'> {{ $xAreaName }}</td>
                    @else
                        <td width="50mm" align='left'>&nbsp;</td>
                    @endif

                    <td width="20mm" align='left'>{{ $xType }}</td>
                    <td width="15mm" align='right'>{{ number_format($xBegBal, 2) }}</td>
                    <td width="15mm" align='right'>{{ number_format($xCaBegBal, 2) }}</td>
                    <td width="15mm" align='right'>{{ number_format($xReBegBal, 2) }}</td>
                    <td width="15mm" align='right'>{{ number_format($xTrBegBal, 2) }}</td>
                    <td width="15mm" align='right'>{{ number_format($xUpBegBal, 2) }}</td>
                    <td width="15mm" align='right'>{{ number_format($xDwBegBal, 2) }}</td>
                    <td width="15mm" align='right'>{{ number_format($xSJ, 2) }}</td>
                    <td width="15mm" align='right'>{{ number_format($xCrjCs, 2) }}</td>
                    <td width="15mm" align='right'>{{ number_format($xCrjFp, 2) }}</td>
                    <td width="15mm" align='right'>{{ number_format($xCrjDp, 2) }}</td>
                    <td width="15mm" align='right'>{{ number_format($xCrjInst, 2) }}</td>
                    <td width="20mm" align='right'>{{ number_format($xAdjEntry, 2) }}</td>
                    <td width="20mm" align='right'>{{ number_format($xCaBalAmt, 2) }}</td>
                    <td width="20mm" align='right'>{{ number_format($xEndBal, 2) }}</td>

                    @php
                        $tempArName = $xAreaName;
                    @endphp
            @endforeach
        @endforeach

        <tr>
            <td width="50mm">&nbsp;</td>
            <td width="20mm">&nbsp;</td>
            <td width="15mm" align='center' style='border-top: 4px double #333;'></td>
            <td width="15mm" align='center' style='border-top: 4px double #333;'></td>
            <td width="15mm" align='center' style='border-top: 4px double #333;'></td>
            <td width="15mm" align='center' style='border-top: 4px double #333;'></td>
            <td width="15mm" align='center' style='border-top: 4px double #333;'></td>
            <td width="15mm" align='center' style='border-top: 4px double #333;'></td>
            <td width="15mm" align='center' style='border-top: 4px double #333;'></td>
            <td width="15mm" align='center' style='border-top: 4px double #333;'></td>
            <td width="15mm" align='center' style='border-top: 4px double #333;'></td>
            <td width="15mm" align='center' style='border-top: 4px double #333;'></td>
            <td width="15mm" align='center' style='border-top: 4px double #333;'></td>
            <td width="20mm" align='center' style='border-top: 4px double #333;'></td>
            <td width="20mm" align='center' style='border-top: 4px double #333;'></td>
            <td width="20mm" align='center' style='border-top: 4px double #333;'></td>
        </tr>
        <tr>
            <td width="50mm"><b>TOTAL LOT</b></td>
            <td width="20mm"><b>&nbsp;</b></td>
            <td width="15mm" align='right'><b>{{ number_format($tArea_lot_BegBal, 2) }}</b></td>
            <td width="15mm" align='right'><b>{{ number_format($tArea_lot_CaBegBal, 2) }}</b></td>
            <td width="15mm" align='right'><b>{{ number_format($tArea_lot_ReBegBal, 2) }}</b></td>
            <td width="15mm" align='right'><b>{{ number_format($tArea_lot_TrBegBal, 2) }}</b></td>
            <td width="15mm" align='right'><b>{{ number_format($tArea_lot_UpBegBal, 2) }}</b></td>
            <td width="15mm" align='right'><b>{{ number_format($tArea_lot_DwBegBal, 2) }}</b></td>
            <td width="15mm" align='right'><b>{{ number_format($tArea_lot_SJ, 2) }}</b></td>
            <td width="15mm" align='right'><b>{{ number_format($tArea_lot_CrjCs, 2) }}</b></td>
            <td width="15mm" align='right'><b>{{ number_format($tArea_lot_CrjFp, 2) }}</b></td>
            <td width="15mm" align='right'><b>{{ number_format($tArea_lot_CrjDp, 2) }}</b></td>
            <td width="15mm" align='right'><b>{{ number_format($tArea_lot_CrjInst, 2) }}</b></td>
            <td width="20mm" align='right'><b>{{ number_format($tArea_lot_AdjEntry, 2) }}</b></td>
            <td width="20mm" align='right'><b>{{ number_format($tArea_lot_CaBalAmt, 2) }}</b></td>
            <td width="20mm" align='right'><b>{{ number_format($tArea_lot_EndBal, 2) }}</b></td>
        </tr>
        <tr>
            <td width="50mm"><b>TOTAL PLAN</b></td>
            <td width="20mm"><b>&nbsp;</b></td>
            <td width="15mm" align='right'><b>{{ number_format($tArea_plan_BegBal, 2) }}</b></td>
            <td width="15mm" align='right'><b>{{ number_format($tArea_plan_CaBegBal, 2) }}</b></td>
            <td width="15mm" align='right'><b>{{ number_format($tArea_plan_ReBegBal, 2) }}</b></td>
            <td width="15mm" align='right'><b>{{ number_format($tArea_plan_TrBegBal, 2) }}</b></td>
            <td width="15mm" align='right'><b>{{ number_format($tArea_plan_UpBegBal, 2) }}</b></td>
            <td width="15mm" align='right'><b>{{ number_format($tArea_plan_DwBegBal, 2) }}</b></td>
            <td width="15mm" align='right'><b>{{ number_format($tArea_plan_SJ, 2) }}</b></td>
            <td width="15mm" align='right'><b>{{ number_format($tArea_plan_CrjCs, 2) }}</b></td>
            <td width="15mm" align='right'><b>{{ number_format($tArea_plan_CrjFp, 2) }}</b></td>
            <td width="15mm" align='right'><b>{{ number_format($tArea_plan_CrjDp, 2) }}</b></td>
            <td width="15mm" align='right'><b>{{ number_format($tArea_plan_CrjInst, 2) }}</b></td>
            <td width="20mm" align='right'><b>{{ number_format($tArea_plan_AdjEntry, 2) }}</b></td>
            <td width="20mm" align='right'><b>{{ number_format($tArea_plan_CaBalAmt, 2) }}</b></td>
            <td width="20mm" align='right'><b>{{ number_format($tArea_plan_EndBal, 2) }}</b></td>
        </tr>
        <tr>
            <td width="50mm"><b>TOTAL EPI</b></td>
            <td width="20mm"><b>&nbsp;</b></td>
            <td width="15mm" align='right'><b>{{ number_format($tArea_epi_BegBal, 2) }}</b></td>
            <td width="15mm" align='right'><b>{{ number_format($tArea_epi_CaBegBal, 2) }}</b></td>
            <td width="15mm" align='right'><b>{{ number_format($tArea_epi_ReBegBal, 2) }}</b></td>
            <td width="15mm" align='right'><b>{{ number_format($tArea_epi_TrBegBal, 2) }}</b></td>
            <td width="15mm" align='right'><b>{{ number_format($tArea_epi_UpBegBal, 2) }}</b></td>
            <td width="15mm" align='right'><b>{{ number_format($tArea_epi_DwBegBal, 2) }}</b></td>
            <td width="15mm" align='right'><b>{{ number_format($tArea_epi_SJ, 2) }}</b></td>
            <td width="15mm" align='right'><b>{{ number_format($tArea_epi_CrjCs, 2) }}</b></td>
            <td width="15mm" align='right'><b>{{ number_format($tArea_epi_CrjFp, 2) }}</b></td>
            <td width="15mm" align='right'><b>{{ number_format($tArea_epi_CrjDp, 2) }}</b></td>
            <td width="15mm" align='right'><b>{{ number_format($tArea_epi_CrjInst, 2) }}</b></td>
            <td width="20mm" align='right'><b>{{ number_format($tArea_epi_AdjEntry, 2) }}</b></td>
            <td width="20mm" align='right'><b>{{ number_format($tArea_epi_CaBalAmt, 2) }}</b></td>
            <td width="20mm" align='right'><b>{{ number_format($tArea_epi_EndBal, 2) }}</b></td>
        </tr>
        <tr>
            <td colspan='2'></td>
            <td colspan='14'>
                <hr />
            </td>
        </tr>
        <tr>
            <td colspan='16'>&nbsp;</td>
        </tr>
        <tr>
            <td width="50mm"><b>GRAND TOTAL</b></td>
            <td width="20mm"><b>&nbsp;</b></td>
            <td width="15mm" align='right'><b>{{ number_format($gArea_BegBal, 2) }}</b></td>
            <td width="15mm" align='right'><b>{{ number_format($gArea_CaBegBal, 2) }}</b></td>
            <td width="15mm" align='right'><b>{{ number_format($gArea_ReBegBal, 2) }}</b></td>
            <td width="15mm" align='right'><b>{{ number_format($gArea_TrBegBal, 2) }}</b></td>
            <td width="15mm" align='right'><b>{{ number_format($gArea_UpBegBal, 2) }}</b></td>
            <td width="15mm" align='right'><b>{{ number_format($gArea_DwBegBal, 2) }}</b></td>
            <td width="15mm" align='right'><b>{{ number_format($gArea_SJ, 2) }}</b></td>
            <td width="15mm" align='right'><b>{{ number_format($gArea_CrjCs, 2) }}</b></td>
            <td width="15mm" align='right'><b>{{ number_format($gArea_CrjFp, 2) }}</b></td>
            <td width="15mm" align='right'><b>{{ number_format($gArea_CrjDp, 2) }}</b></td>
            <td width="15mm" align='right'><b>{{ number_format($gArea_CrjInst, 2) }}</b></td>
            <td width="20mm" align='right'><b>{{ number_format($gArea_AdjEntry, 2) }}</b></td>
            <td width="20mm" align='right'><b>{{ number_format($gArea_CaBalAmt, 2) }}</b></td>
            <td width="20mm" align='right'><b>{{ number_format($gArea_EndBal, 2) }}</b></td>
        </tr>
    </table>

    <div style="page-break-after: always; "></div>
@endif
