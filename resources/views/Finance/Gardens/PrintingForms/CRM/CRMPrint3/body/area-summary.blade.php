{{-- myarray1 --}}
@if (count($areaarray) > 0 && count($myarray1) > 0)
    @php
        $empname = '';
        $emppos = '';
        // initialize
        $tempArName = '';

        $row_count = 0;
        $gArea_BegBal = $gArea_CaBegBal = $gArea_ReBegBal = $gArea_TrBegBal = $gArea_UpBegBal = $gArea_DwBegBal = $gArea_SJ = $gArea_CrjCs = $gArea_CrjFp = $gArea_CrjDp = $gArea_CrjInst = $gArea_AdjEntry = $gArea_CaBalAmt = $gArea_EndBal = 0;
        $tArea_lot_BegBal = $tArea_lot_CaBegBal = $tArea_lot_ReBegBal = $tArea_lot_TrBegBal = $tArea_lot_UpBegBal = $tArea_lot_DwBegBal = $tArea_lot_SJ = $tArea_lot_CrjCs = $tArea_lot_CrjFp = $tArea_lot_CrjDp = $tArea_lot_CrjInst = $tArea_lot_AdjEntry = $tArea_lot_CaBalAmt = $tArea_lot_EndBal = 0;
        $tArea_plan_BegBal = $tArea_plan_CaBegBal = $tArea_plan_ReBegBal = $tArea_plan_TrBegBal = $tArea_plan_UpBegBal = $tArea_plan_DwBegBal = $tArea_plan_SJ = $tArea_plan_CrjCs = $tArea_plan_CrjFp = $tArea_plan_CrjDp = $tArea_plan_CrjInst = $tArea_plan_AdjEntry = $tArea_plan_CaBalAmt = $tArea_plan_EndBal = 0;
        $tArea_epi_BegBal = $tArea_epi_CaBegBal = $tArea_epi_ReBegBal = $tArea_epi_TrBegBal = $tArea_epi_UpBegBal = $tArea_epi_DwBegBal = $tArea_epi_SJ = $tArea_epi_CrjCs = $tArea_epi_CrjFp = $tArea_epi_CrjDp = $tArea_epi_CrjInst = $tArea_epi_AdjEntry = $tArea_epi_CaBalAmt = $tArea_epi_EndBal = 0;

    @endphp
    {{-- <span>zxc</span> --}}
    <table class="w-full border-spacing-none text-xs">

        @foreach ($areaarray as $rowarea)
            @php
                $xAreaName = $rowarea['AreaName'];
            @endphp
            @if ($row_count == 0 || $page_count == 0)
                @include('Finance.Gardens.PrintingForms.CRM.components.crm3-header-main')
                @if ($row_count == 0)
                    <tr>
                        <td colspan='16'><u><b>PER AREA</b></u></td>
                    </tr>
                @endif
                @php
                    $page_count++;
                @endphp
            @endif

            @foreach ($myarray1[$xAreaName] as $rowcontract)
                @php
                    $xType = $rowcontract['Type'];
                    $xBegBal = floatval($rowcontract['BegBal']) ?? 0;
                    $xCaBegBal = floatval($rowcontract['CaBegBal']) ?? 0;
                    $xReBegBal = floatval($rowcontract['ReBegBal']) ?? 0;
                    $xTrBegBal = floatval($rowcontract['TrBegBal']) ?? 0;
                    $xUpBegBal = floatval($rowcontract['UpBegBal']) ?? 0;
                    $xDwBegBal = floatval($rowcontract['DwBegBal']) ?? 0;
                    $xSJ = floatval($rowcontract['SJ']) ?? 0;
                    $xCrjCs = floatval($rowcontract['CrjCs']) ?? 0;
                    $xCrjFp = floatval($rowcontract['CrjFp']) ?? 0;
                    $xCrjDp = floatval($rowcontract['CrjDp']) ?? 0;
                    $xCrjInst = floatval($rowcontract['CrjInst']) ?? 0;
                    $xAdjEntry = floatval($rowcontract['AdjEntry']) ?? 0;
                    $xCaBalAmt = floatval($rowcontract['CaBalAmt']) ?? 0;
                    $xEndBal = floatval($rowcontract['EndBal']) ?? 0;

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

                    $row_count++;
                    if ($row_count >= 28) {
                        echo '<tr><td colspan="11"><div class="page_break"></div></td></tr>';
                        $row_count = 0;
                    }
                @endphp

                <tr>
                    @if ($tempArName != $xAreaName)
                        <td width="50mm" align='left'> {{ $xAreaName }}</td>
                    @else
                        <td width="50mm" align='left'>&nbsp;</td>
                    @endif

                    <td width="20mm" align='left'>{{ $xType }}</td>
                    <td width="15mm" align='right'>{{ $xBegBal ? number_format($xBegBal, 2) : '' }}</td>
                    <td width="15mm" align='right'>{{ $xCaBegBal ? number_format($xCaBegBal, 2) : '' }}</td>
                    <td width="15mm" align='right'>{{ $xReBegBal ? number_format($xReBegBal, 2) : '' }}</td>
                    <td width="15mm" align='right'>{{ $xTrBegBal ? number_format($xTrBegBal, 2) : '' }}</td>
                    <td width="15mm" align='right'>{{ $xUpBegBal ? number_format($xUpBegBal, 2) : '' }}</td>
                    <td width="15mm" align='right'>{{ $xDwBegBal ? number_format($xDwBegBal, 2) : '' }}</td>
                    <td width="15mm" align='right'>{{ $xSJ ? number_format($xSJ, 2) : '' }}</td>
                    <td width="15mm" align='right'>{{ $xCrjCs ? number_format($xCrjCs, 2) : '' }}</td>
                    <td width="15mm" align='right'>{{ $xCrjFp ? number_format($xCrjFp, 2) : '' }}</td>
                    <td width="15mm" align='right'>{{ $xCrjDp ? number_format($xCrjDp, 2) : '' }}</td>
                    <td width="15mm" align='right'>{{ $xCrjInst ? number_format($xCrjInst, 2) : '' }}</td>
                    <td width="20mm" align='right'>{{ $xAdjEntry ? number_format($xAdjEntry, 2) : '' }}</td>
                    <td width="20mm" align='right'>{{ $xCaBalAmt ? number_format($xCaBalAmt, 2) : '' }}</td>
                    <td width="20mm" align='right'>{{ $xEndBal ? number_format($xEndBal, 2) : '' }}</td>

                    @php
                        $tempArName = $xAreaName;
                    @endphp
            @endforeach
        @endforeach

        @php
            $row_count++;
            if ($row_count >= 28) {
                echo '<tr><td colspan="11"><div class="page_break"></div></td></tr>';
                $row_count = 0;
            }
        @endphp
        <tr>
            <td colspan="2">&nbsp;</td>
            <td colspan="14">
                <hr />
            </td>
        </tr>
        @php
            $row_count++;
            if ($row_count >= 28) {
                echo '<tr><td colspan="11"><div class="page_break"></div></td></tr>';
                $row_count = 0;
            }
        @endphp
        <tr>
            <td colspan="2"><b>TOTAL LOT</b></td>
            <td width="15mm" align='right'>
                <b>{{ $tArea_lot_BegBal ? number_format($tArea_lot_BegBal, 2) : '0.00' }}</b>
            </td>
            <td width="15mm" align='right'>
                <b>{{ $tArea_lot_BegBal ? number_format($tArea_lot_CaBegBal, 2) : '0.00' }}</b>
            </td>
            <td width="15mm" align='right'>
                <b>{{ $tArea_lot_BegBal ? number_format($tArea_lot_ReBegBal, 2) : '0.00' }}</b>
            </td>
            <td width="15mm" align='right'>
                <b>{{ $tArea_lot_BegBal ? number_format($tArea_lot_TrBegBal, 2) : '0.00' }}</b>
            </td>
            <td width="15mm" align='right'>
                <b>{{ $tArea_lot_BegBal ? number_format($tArea_lot_UpBegBal, 2) : '0.00' }}</b>
            </td>
            <td width="15mm" align='right'>
                <b>{{ $tArea_lot_BegBal ? number_format($tArea_lot_DwBegBal, 2) : '0.00' }}</b>
            </td>
            <td width="15mm" align='right'><b>{{ $tArea_lot_BegBal ? number_format($tArea_lot_SJ, 2) : '0.00' }}</b>
            </td>
            <td width="15mm" align='right'>
                <b>{{ $tArea_lot_BegBal ? number_format($tArea_lot_CrjCs, 2) : '0.00' }}</b>
            </td>
            <td width="15mm" align='right'>
                <b>{{ $tArea_lot_BegBal ? number_format($tArea_lot_CrjFp, 2) : '0.00' }}</b>
            </td>
            <td width="15mm" align='right'>
                <b>{{ $tArea_lot_BegBal ? number_format($tArea_lot_CrjDp, 2) : '0.00' }}</b>
            </td>
            <td width="15mm" align='right'>
                <b>{{ $tArea_lot_BegBal ? number_format($tArea_lot_CrjInst, 2) : '0.00' }}</b>
            </td>
            <td width="20mm" align='right'>
                <b>{{ $tArea_lot_BegBal ? number_format($tArea_lot_AdjEntry, 2) : '0.00' }}</b>
            </td>
            <td width="20mm" align='right'>
                <b>{{ $tArea_lot_BegBal ? number_format($tArea_lot_CaBalAmt, 2) : '0.00' }}</b>
            </td>
            <td width="20mm" align='right'>
                <b>{{ $tArea_lot_BegBal ? number_format($tArea_lot_EndBal, 2) : '0.00' }}</b>
            </td>
        </tr>
        @php
            $row_count++;
            if ($row_count >= 28) {
                echo '<tr><td colspan="11"><div class="page_break"></div></td></tr>';
                $row_count = 0;
            }
        @endphp
        <tr>
            <td colspan="2"><b>TOTAL PLAN</b></td>
            <td width="15mm" align='right'>
                <b>{{ $tArea_plan_BegBal ? number_format($tArea_plan_BegBal, 2) : '0.00' }}</b>
            </td>
            <td width="15mm" align='right'>
                <b>{{ $tArea_plan_CaBegBal ? number_format($tArea_plan_CaBegBal, 2) : '0.00' }}</b>
            </td>
            <td width="15mm" align='right'>
                <b>{{ $tArea_plan_ReBegBal ? number_format($tArea_plan_ReBegBal, 2) : '0.00' }}</b>
            </td>
            <td width="15mm" align='right'>
                <b>{{ $tArea_plan_TrBegBal ? number_format($tArea_plan_TrBegBal, 2) : '0.00' }}</b>
            </td>
            <td width="15mm" align='right'>
                <b>{{ $tArea_plan_UpBegBal ? number_format($tArea_plan_UpBegBal, 2) : '0.00' }}</b>
            </td>
            <td width="15mm" align='right'>
                <b>{{ $tArea_plan_DwBegBal ? number_format($tArea_plan_DwBegBal, 2) : '0.00' }}</b>
            </td>
            <td width="15mm" align='right'><b>{{ $tArea_plan_SJ ? number_format($tArea_plan_SJ, 2) : '0.00' }}</b>
            </td>
            <td width="15mm" align='right'>
                <b>{{ $tArea_plan_CrjCs ? number_format($tArea_plan_CrjCs, 2) : '0.00' }}</b>
            </td>
            <td width="15mm" align='right'>
                <b>{{ $tArea_plan_CrjFp ? number_format($tArea_plan_CrjFp, 2) : '0.00' }}</b>
            </td>
            <td width="15mm" align='right'>
                <b>{{ $tArea_plan_CrjDp ? number_format($tArea_plan_CrjDp, 2) : '0.00' }}</b>
            </td>
            <td width="15mm" align='right'>
                <b>{{ $tArea_plan_CrjInst ? number_format($tArea_plan_CrjInst, 2) : '0.00' }}</b>
            </td>
            <td width="20mm" align='right'>
                <b>{{ $tArea_plan_AdjEntry ? number_format($tArea_plan_AdjEntry, 2) : '0.00' }}</b>
            </td>
            <td width="20mm" align='right'>
                <b>{{ $tArea_plan_CaBalAmt ? number_format($tArea_plan_CaBalAmt, 2) : '0.00' }}</b>
            </td>
            <td width="20mm" align='right'>
                <b>{{ $tArea_plan_EndBal ? number_format($tArea_plan_EndBal, 2) : '0.00' }}</b>
            </td>
        </tr>
        @php
            $row_count++;
            if ($row_count >= 28) {
                echo '<tr><td colspan="11"><div class="page_break"></div></td></tr>';
                $row_count = 0;
            }
        @endphp
        <tr>
            <td colspan="2"><b>TOTAL EPI</b></td>
            <td width="15mm" align='right'>
                <b>{{ $tArea_epi_BegBal ? number_format($tArea_epi_BegBal, 2) : '0.00' }}</b>
            </td>
            <td width="15mm" align='right'>
                <b>{{ $tArea_epi_CaBegBal ? number_format($tArea_epi_CaBegBal, 2) : '0.00' }}</b>
            </td>
            <td width="15mm" align='right'>
                <b>{{ $tArea_epi_ReBegBal ? number_format($tArea_epi_ReBegBal, 2) : '0.00' }}</b>
            </td>
            <td width="15mm" align='right'>
                <b>{{ $tArea_epi_TrBegBal ? number_format($tArea_epi_TrBegBal, 2) : '0.00' }}</b>
            </td>
            <td width="15mm" align='right'>
                <b>{{ $tArea_epi_UpBegBal ? number_format($tArea_epi_UpBegBal, 2) : '0.00' }}</b>
            </td>
            <td width="15mm" align='right'>
                <b>{{ $tArea_epi_DwBegBal ? number_format($tArea_epi_DwBegBal, 2) : '0.00' }}</b>
            </td>
            <td width="15mm" align='right'><b>{{ $tArea_epi_SJ ? number_format($tArea_epi_SJ, 2) : '0.00' }}</b>
            </td>
            <td width="15mm" align='right'>
                <b>{{ $tArea_epi_CrjCs ? number_format($tArea_epi_CrjCs, 2) : '0.00' }}</b>
            </td>
            <td width="15mm" align='right'>
                <b>{{ $tArea_epi_CrjFp ? number_format($tArea_epi_CrjFp, 2) : '0.00' }}</b>
            </td>
            <td width="15mm" align='right'>
                <b>{{ $tArea_epi_CrjDp ? number_format($tArea_epi_CrjDp, 2) : '0.00' }}</b>
            </td>
            <td width="15mm" align='right'>
                <b>{{ $tArea_epi_CrjInst ? number_format($tArea_epi_CrjInst, 2) : '0.00' }}</b>
            </td>
            <td width="20mm" align='right'>
                <b>{{ $tArea_epi_AdjEntry ? number_format($tArea_epi_AdjEntry, 2) : '0.00' }}</b>
            </td>
            <td width="20mm" align='right'>
                <b>{{ $tArea_epi_CaBalAmt ? number_format($tArea_epi_CaBalAmt, 2) : '0.00' }}</b>
            </td>
            <td width="20mm" align='right'>
                <b>{{ $tArea_epi_EndBal ? number_format($tArea_epi_EndBal, 2) : '0.00' }}</b>
            </td>
        </tr>
        @php
            $row_count++;
            if ($row_count >= 28) {
                echo '<tr><td colspan="11"><div class="page_break"></div></td></tr>';
                $row_count = 0;
            }
        @endphp
        <tr>
            <td colspan='2'></td>
            <td colspan='14'>
                <hr />
            </td>
        </tr>
        @php
            $row_count++;
            if ($row_count >= 28) {
                echo '<tr><td colspan="11"><div class="page_break"></div></td></tr>';
                $row_count = 0;
            }
        @endphp
        <tr>
            <td colspan='16'>&nbsp;</td>
        </tr>
        @php
            $row_count++;
            if ($row_count >= 28) {
                echo '<tr><td colspan="11"><div class="page_break"></div></td></tr>';
                $row_count = 0;
            }
        @endphp
        <tr>
            <td colspan="2"><b>GRAND TOTAL</b></td>
            <td width="15mm" align='right'><b>{{ $gArea_BegBal ? number_format($gArea_BegBal, 2) : '0.00' }}</b>
            </td>
            <td width="15mm" align='right'>
                <b>{{ $gArea_CaBegBal ? number_format($gArea_CaBegBal, 2) : '0.00' }}</b>
            </td>
            <td width="15mm" align='right'>
                <b>{{ $gArea_ReBegBal ? number_format($gArea_ReBegBal, 2) : '0.00' }}</b>
            </td>
            <td width="15mm" align='right'>
                <b>{{ $gArea_TrBegBal ? number_format($gArea_TrBegBal, 2) : '0.00' }}</b>
            </td>
            <td width="15mm" align='right'>
                <b>{{ $gArea_UpBegBal ? number_format($gArea_UpBegBal, 2) : '0.00' }}</b>
            </td>
            <td width="15mm" align='right'>
                <b>{{ $gArea_DwBegBal ? number_format($gArea_DwBegBal, 2) : '0.00' }}</b>
            </td>
            <td width="15mm" align='right'><b>{{ $gArea_SJ ? number_format($gArea_SJ, 2) : '0.00' }}</b></td>
            <td width="15mm" align='right'><b>{{ $gArea_CrjCs ? number_format($gArea_CrjCs, 2) : '0.00' }}</b>
            </td>
            <td width="15mm" align='right'><b>{{ $gArea_CrjFp ? number_format($gArea_CrjFp, 2) : '0.00' }}</b>
            </td>
            <td width="15mm" align='right'><b>{{ $gArea_CrjDp ? number_format($gArea_CrjDp, 2) : '0.00' }}</b>
            </td>
            <td width="15mm" align='right'><b>{{ $gArea_CrjInst ? number_format($gArea_CrjInst, 2) : '0.00' }}</b>
            </td>
            <td width="20mm" align='right'>
                <b>{{ $gArea_AdjEntry ? number_format($gArea_AdjEntry, 2) : '0.00' }}</b>
            </td>
            <td width="20mm" align='right'>
                <b>{{ $gArea_CaBalAmt ? number_format($gArea_CaBalAmt, 2) : '0.00' }}</b>
            </td>
            <td width="20mm" align='right'><b>{{ $gArea_EndBal ? number_format($gArea_EndBal, 2) : '0.00' }}</b>
            </td>
        </tr>
    </table>

    <div class="page_break"></div>
@endif
