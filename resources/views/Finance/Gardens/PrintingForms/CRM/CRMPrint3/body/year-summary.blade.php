 {{-- this myarray2 --}}
 @if (count($yeararray) > 0 && count($myarray2) > 0)

     <table class="w-full border-spacing-none text-xs">
         @php
             // initialize
             $xType = $tempcontYear = '';
             $row_count = 0;
             $xCrjDp = $xCrjFp = $xCrjCs = 0;
             $xBegBal = $xCaBegBal = $xReBegBal = $xTrBegBal = $xUpBegBal = $xDwBegBal = $xSJ = $xCrjCs = $xCrjFp = $xCrjDp = $xCrjInst = $xAdjEntry = $xCaBalAmt = $xEndBal = 0;

             $tYear_lot_BegBal = $tYear_lot_CaBegBal = $tYear_lot_ReBegBal = $tYear_lot_TrBegBal = $tYear_lot_UpBegBal = $tYear_lot_DwBegBal = $xDwBegBal = $tYear_lot_SJ = $tYear_lot_CrjCs = $tYear_lot_CrjFp = $tYear_lot_CrjDp = $tYear_lot_CrjInst = $tYear_lot_AdjEntry = $tYear_lot_CaBalAmt = $tYear_lot_EndBal = 0;
             $tYear_plan_BegBal = $tYear_plan_CaBegBal = $tYear_plan_ReBegBal = $tYear_plan_TrBegBal = $tYear_plan_UpBegBal = $tYear_plan_DwBegBal = $tYear_plan_SJ = $tYear_plan_CrjCs = $tYear_plan_CrjFp = $tYear_plan_CrjDp = $tYear_plan_CrjInst = $tYear_plan_AdjEntry = $tYear_plan_CaBalAmt = $tYear_plan_EndBal = 0;
             $tYear_epi_BegBal = $tYear_epi_CaBegBal = $tYear_epi_ReBegBal = $tYear_epi_TrBegBal = $tYear_epi_UpBegBal = $tYear_epi_DwBegBal = $tYear_epi_SJ = $tYear_epi_CrjCs = $tYear_epi_CrjFp = $tYear_epi_CrjDp = $tYear_epi_CrjInst = $tYear_epi_AdjEntry = $tYear_epi_CaBalAmt = $tYear_epi_EndBal = 0;
             $gYear_BegBal = $gYear_CaBegBal = $gYear_ReBegBal = $gYear_TrBegBal = $gYear_UpBegBal = $gYear_DwBegBal = $gYear_SJ = $gYear_CrjCs = $gYear_CrjFp = $gYear_CrjDp = $gYear_CrjInst = $gYear_AdjEntry = $gYear_CaBalAmt = $gYear_EndBal = 0;
         @endphp

         @foreach ($yeararray as $rowyear)
             @php
                 // initialize
                 $xcontYear = $rowyear['Others'];
             @endphp
             @if ($row_count == 0 || $page_count == 0)
                 @include('Finance.Gardens.PrintingForms.CRM.components.crm3-header-main')
                 @if ($row_count == 0)
                     <tr>
                         <td colspan='16'><u><b>PER YEAR</b></u></td>
                     </tr>
                     <tr>
                         <td colspan='16'>&nbsp;</td>
                     </tr>
                 @endif
                 @php
                     $page_count++;
                 @endphp
             @endif

             @if ($xcontYear && $myarray2)
                 @foreach ($myarray2[$xcontYear] as $rowcontract)
                     @php
                         $xType = $rowcontract['Type'] ?? '';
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

                         $gYear_BegBal += $xBegBal;
                         $gYear_CaBegBal += $xCaBegBal;
                         $gYear_ReBegBal += $xReBegBal;
                         $gYear_TrBegBal += $xTrBegBal;
                         $gYear_UpBegBal += $xUpBegBal;
                         $gYear_DwBegBal += $xDwBegBal;
                         $gYear_SJ += $xSJ;
                         $gYear_CrjCs += $xCrjCs;
                         $gYear_CrjFp += $xCrjFp;
                         $gYear_CrjDp += $xCrjDp;
                         $gYear_CrjInst += $xCrjInst;
                         $gYear_AdjEntry += $xAdjEntry;
                         $gYear_CaBalAmt += $xCaBalAmt;
                         $gYear_EndBal += $xEndBal;

                         if ($xType == 'LOT') {
                             $tYear_lot_BegBal += $xBegBal;
                             $tYear_lot_CaBegBal += $xCaBegBal;
                             $tYear_lot_ReBegBal += $xReBegBal;
                             $tYear_lot_TrBegBal += $xTrBegBal;
                             $tYear_lot_UpBegBal += $xUpBegBal;
                             $tYear_lot_DwBegBal += $xDwBegBal;
                             $tYear_lot_SJ += $xSJ;
                             $tYear_lot_CrjCs += $xCrjCs;
                             $tYear_lot_CrjFp += $xCrjFp;
                             $tYear_lot_CrjDp += $xCrjDp;
                             $tYear_lot_CrjInst += $xCrjInst;
                             $tYear_lot_AdjEntry += $xAdjEntry;
                             $tYear_lot_CaBalAmt += $xCaBalAmt;
                             $tYear_lot_EndBal += $xEndBal;
                         }

                         if ($xType == 'PLAN') {
                             $tYear_plan_BegBal += $xBegBal;
                             $tYear_plan_CaBegBal += $xCaBegBal;
                             $tYear_plan_ReBegBal += $xReBegBal;
                             $tYear_plan_TrBegBal += $xTrBegBal;
                             $tYear_plan_UpBegBal += $xUpBegBal;
                             $tYear_plan_DwBegBal += $xDwBegBal;
                             $tYear_plan_SJ += $xSJ;
                             $tYear_plan_CrjCs += $xCrjCs;
                             $tYear_plan_CrjFp += $xCrjFp;
                             $tYear_plan_CrjDp += $xCrjDp;
                             $tYear_plan_CrjInst += $xCrjInst;
                             $tYear_plan_AdjEntry += $xAdjEntry;
                             $tYear_plan_CaBalAmt += $xCaBalAmt;
                             $tYear_plan_EndBal += $xEndBal;
                         }

                         if ($xType == 'EPI') {
                             $tYear_epi_BegBal += $xBegBal;
                             $tYear_epi_CaBegBal += $xCaBegBal;
                             $tYear_epi_ReBegBal += $xReBegBal;
                             $tYear_epi_TrBegBal += $xTrBegBal;
                             $tYear_epi_UpBegBal += $xUpBegBal;
                             $tYear_epi_DwBegBal += $xDwBegBal;
                             $tYear_epi_SJ += $xSJ;
                             $tYear_epi_CrjCs += $xCrjCs;
                             $tYear_epi_CrjFp += $xCrjFp;
                             $tYear_epi_CrjDp += $xCrjDp;
                             $tYear_epi_CrjInst += $xCrjInst;
                             $tYear_epi_AdjEntry += $xAdjEntry;
                             $tYear_epi_CaBalAmt += $xCaBalAmt;
                             $tYear_epi_EndBal += $xEndBal;
                         }
                         $row_count++;
                         if ($row_count >= 28) {
                             echo '<tr><td colspan="11"><div class="page_break"></div></td></tr>';
                             $row_count = 0;
                         }
                     @endphp

                     <tr>
                         @if ($tempcontYear != $xcontYear)
                             <td width="50mm" align='left'>{{ $xcontYear }}</td>
                         @else
                             <td width="50mm" align='left'>&nbsp;</td>
                         @endif

                         <td width="20mm" align='left'>{{ $xType }}</td>
                         <td width="15mm" align='right'>{{ $tYear_lot_BegBal ? number_format($xBegBal, 2) : '' }}
                         </td>
                         <td width="15mm" align='right'>{{ $tYear_lot_BegBal ? number_format($xCaBegBal, 2) : '' }}
                         </td>
                         <td width="15mm" align='right'>{{ $tYear_lot_BegBal ? number_format($xReBegBal, 2) : '' }}
                         </td>
                         <td width="15mm" align='right'>{{ $tYear_lot_BegBal ? number_format($xTrBegBal, 2) : '' }}
                         </td>
                         <td width="15mm" align='right'>{{ $tYear_lot_BegBal ? number_format($xUpBegBal, 2) : '' }}
                         </td>
                         <td width="15mm" align='right'>{{ $tYear_lot_BegBal ? number_format($xDwBegBal, 2) : '' }}
                         </td>
                         <td width="15mm" align='right'>{{ $tYear_lot_BegBal ? number_format($xSJ, 2) : '' }}</td>
                         <td width="15mm" align='right'>{{ $tYear_lot_BegBal ? number_format($xCrjCs, 2) : '' }}
                         </td>
                         <td width="15mm" align='right'>{{ $tYear_lot_BegBal ? number_format($xCrjFp, 2) : '' }}
                         </td>
                         <td width="15mm" align='right'>{{ $tYear_lot_BegBal ? number_format($xCrjDp, 2) : '' }}
                         </td>
                         <td width="15mm" align='right'>{{ $tYear_lot_BegBal ? number_format($xCrjInst, 2) : '' }}
                         </td>
                         <td width="20mm" align='right'>{{ $tYear_lot_BegBal ? number_format($xAdjEntry, 2) : '' }}
                         </td>
                         <td width="20mm" align='right'>{{ $tYear_lot_BegBal ? number_format($xCaBalAmt, 2) : '' }}
                         </td>
                         <td width="20mm" align='right'>{{ $tYear_lot_BegBal ? number_format($xEndBal, 2) : '' }}
                         </td>
                     </tr>

                     @php
                         $tempcontYear = $xcontYear;
                     @endphp
                 @endforeach
             @endif
         @endforeach

         @php
             $row_count++;
             if ($row_count >= 28) {
                 echo '<tr><td colspan="11"><div class="page_break"></div></td></tr>';
                 $row_count = 0;
             }
         @endphp
         <tr>
             <td colspan="2"></td>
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
                 <b>{{ $tYear_lot_BegBal ? number_format($tYear_lot_BegBal, 2) : '0.00' }}</b>
             </td>
             <td width="15mm" align='right'>
                 <b>{{ $tYear_lot_CaBegBal ? number_format($tYear_lot_CaBegBal, 2) : '0.00' }}</b>
             </td>
             <td width="15mm" align='right'>
                 <b>{{ $tYear_lot_ReBegBal ? number_format($tYear_lot_ReBegBal, 2) : '0.00' }}</b>
             </td>
             <td width="15mm" align='right'>
                 <b>{{ $tYear_lot_TrBegBal ? number_format($tYear_lot_TrBegBal, 2) : '0.00' }}</b>
             </td>
             <td width="15mm" align='right'>
                 <b>{{ $tYear_lot_UpBegBal ? number_format($tYear_lot_UpBegBal, 2) : '0.00' }}</b>
             </td>
             <td width="15mm" align='right'>
                 <b>{{ $tYear_lot_DwBegBal ? number_format($tYear_lot_DwBegBal, 2) : '0.00' }}</b>
             </td>
             <td width="15mm" align='right'><b>{{ $tYear_lot_SJ ? number_format($tYear_lot_SJ, 2) : '0.00' }}</b>
             </td>
             <td width="15mm" align='right'>
                 <b>{{ $tYear_lot_CrjCs ? number_format($tYear_lot_CrjCs, 2) : '0.00' }}</b>
             </td>
             <td width="15mm" align='right'>
                 <b>{{ $tYear_lot_CrjFp ? number_format($tYear_lot_CrjFp, 2) : '0.00' }}</b>
             </td>
             <td width="15mm" align='right'>
                 <b>{{ $tYear_lot_CrjDp ? number_format($tYear_lot_CrjDp, 2) : '0.00' }}</b>
             </td>
             <td width="15mm" align='right'>
                 <b>{{ $tYear_lot_CrjInst ? number_format($tYear_lot_CrjInst, 2) : '0.00' }}</b>
             </td>
             <td width="20mm" align='right'>
                 <b>{{ $tYear_lot_AdjEntry ? number_format($tYear_lot_AdjEntry, 2) : '0.00' }}</b>
             </td>
             <td width="20mm" align='right'>
                 <b>{{ $tYear_lot_CaBalAmt ? number_format($tYear_lot_CaBalAmt, 2) : '0.00' }}</b>
             </td>
             <td width="20mm" align='right'>
                 <b>{{ $tYear_lot_EndBal ? number_format($tYear_lot_EndBal, 2) : '0.00' }}</b>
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
                 <b>{{ $tYear_plan_BegBal ? number_format($tYear_plan_BegBal, 2) : '0.00' }}</b>
             </td>
             <td width="15mm" align='right'>
                 <b>{{ $tYear_plan_CaBegBal ? number_format($tYear_plan_CaBegBal, 2) : '0.00' }}</b>
             </td>
             <td width="15mm" align='right'>
                 <b>{{ $tYear_plan_ReBegBal ? number_format($tYear_plan_ReBegBal, 2) : '0.00' }}</b>
             </td>
             <td width="15mm" align='right'>
                 <b>{{ $tYear_plan_TrBegBal ? number_format($tYear_plan_TrBegBal, 2) : '0.00' }}</b>
             </td>
             <td width="15mm" align='right'>
                 <b>{{ $tYear_plan_UpBegBal ? number_format($tYear_plan_UpBegBal, 2) : '0.00' }}</b>
             </td>
             <td width="15mm" align='right'>
                 <b>{{ $tYear_plan_DwBegBal ? number_format($tYear_plan_DwBegBal, 2) : '0.00' }}</b>
             </td>
             <td width="15mm" align='right'><b>{{ $tYear_plan_SJ ? number_format($tYear_plan_SJ, 2) : '0.00' }}</b>
             </td>
             <td width="15mm" align='right'>
                 <b>{{ $tYear_plan_CrjCs ? number_format($tYear_plan_CrjCs, 2) : '0.00' }}</b>
             </td>
             <td width="15mm" align='right'>
                 <b>{{ $tYear_plan_CrjFp ? number_format($tYear_plan_CrjFp, 2) : '0.00' }}</b>
             </td>
             <td width="15mm" align='right'>
                 <b>{{ $tYear_plan_CrjDp ? number_format($tYear_plan_CrjDp, 2) : '0.00' }}</b>
             </td>
             <td width="15mm" align='right'>
                 <b>{{ $tYear_plan_CrjInst ? number_format($tYear_plan_CrjInst, 2) : '0.00' }}</b>
             </td>
             <td width="20mm" align='right'>
                 <b>{{ $tYear_plan_AdjEntry ? number_format($tYear_plan_AdjEntry, 2) : '0.00' }}</b>
             </td>
             <td width="20mm" align='right'>
                 <b>{{ $tYear_plan_CaBalAmt ? number_format($tYear_plan_CaBalAmt, 2) : '0.00' }}</b>
             </td>
             <td width="20mm" align='right'>
                 <b>{{ $tYear_plan_EndBal ? number_format($tYear_plan_EndBal, 2) : '0.00' }}</b>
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
                 <b>{{ $tYear_epi_BegBal ? number_format($tYear_epi_BegBal, 2) : '0.00' }}</b>
             </td>
             <td width="15mm" align='right'>
                 <b>{{ $tYear_epi_CaBegBal ? number_format($tYear_epi_CaBegBal, 2) : '0.00' }}</b>
             </td>
             <td width="15mm" align='right'>
                 <b>{{ $tYear_epi_ReBegBal ? number_format($tYear_epi_ReBegBal, 2) : '0.00' }}</b>
             </td>
             <td width="15mm" align='right'>
                 <b>{{ $tYear_epi_TrBegBal ? number_format($tYear_epi_TrBegBal, 2) : '0.00' }}</b>
             </td>
             <td width="15mm" align='right'>
                 <b>{{ $tYear_epi_UpBegBal ? number_format($tYear_epi_UpBegBal, 2) : '0.00' }}</b>
             </td>
             <td width="15mm" align='right'>
                 <b>{{ $tYear_epi_DwBegBal ? number_format($tYear_epi_DwBegBal, 2) : '0.00' }}</b>
             </td>
             <td width="15mm" align='right'><b>{{ $tYear_epi_SJ ? number_format($tYear_epi_SJ, 2) : '0.00' }}</b>
             </td>
             <td width="15mm" align='right'>
                 <b>{{ $tYear_epi_CrjCs ? number_format($tYear_epi_CrjCs, 2) : '0.00' }}</b>
             </td>
             <td width="15mm" align='right'>
                 <b>{{ $tYear_epi_CrjFp ? number_format($tYear_epi_CrjFp, 2) : '0.00' }}</b>
             </td>
             <td width="15mm" align='right'>
                 <b>{{ $tYear_epi_CrjDp ? number_format($tYear_epi_CrjDp, 2) : '0.00' }}</b>
             </td>
             <td width="15mm" align='right'>
                 <b>{{ $tYear_epi_CrjInst ? number_format($tYear_epi_CrjInst, 2) : '0.00' }}</b>
             </td>
             <td width="20mm" align='right'>
                 <b>{{ $tYear_epi_AdjEntry ? number_format($tYear_epi_AdjEntry, 2) : '0.00' }}</b>
             </td>
             <td width="20mm" align='right'>
                 <b>{{ $tYear_epi_CaBalAmt ? number_format($tYear_epi_CaBalAmt, 2) : '0.00' }}</b>
             </td>
             <td width="20mm" align='right'>
                 <b>{{ $tYear_epi_EndBal ? number_format($tYear_epi_EndBal, 2) : '0.00' }}</b>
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
             <td colspan="2"></td>
             <td colspan='14'>&nbsp;</td>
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
             <td width="15mm" align='right'>
                 <b>{{ $gYear_BegBal ? number_format($gYear_BegBal, 2) : '0.00' }}</b>
             </td>
             <td width="15mm" align='right'>
                 <b>{{ $gYear_CaBegBal ? number_format($gYear_CaBegBal, 2) : '0.00' }}</b>
             </td>
             <td width="15mm" align='right'>
                 <b>{{ $gYear_ReBegBal ? number_format($gYear_ReBegBal, 2) : '0.00' }}</b>
             </td>
             <td width="15mm" align='right'>
                 <b>{{ $gYear_TrBegBal ? number_format($gYear_TrBegBal, 2) : '0.00' }}</b>
             </td>
             <td width="15mm" align='right'>
                 <b>{{ $gYear_UpBegBal ? number_format($gYear_UpBegBal, 2) : '0.00' }}</b>
             </td>
             <td width="15mm" align='right'>
                 <b>{{ $gYear_DwBegBal ? number_format($gYear_DwBegBal, 2) : '0.00' }}</b>
             </td>
             <td width="15mm" align='right'>
                 <b>{{ $gYear_SJ ? number_format($gYear_SJ, 2) : '0.00' }}</b>
             </td>
             <td width="15mm" align='right'>
                 <b>{{ $gYear_CrjCs ? number_format($gYear_CrjCs, 2) : '0.00' }}</b>
             </td>
             <td width="15mm" align='right'>
                 <b>{{ $gYear_CrjFp ? number_format($gYear_CrjFp, 2) : '0.00' }}</b>
             </td>
             <td width="15mm" align='right'>
                 <b>{{ $gYear_CrjDp ? number_format($gYear_CrjDp, 2) : '0.00' }}</b>
             </td>
             <td width="15mm" align='right'>
                 <b>{{ $gYear_CrjInst ? number_format($gYear_CrjInst, 2) : '0.00' }}</b>
             </td>
             <td width="20mm" align='right'>
                 <b>{{ $gYear_AdjEntry ? number_format($gYear_AdjEntry, 2) : '0.00' }}</b>
             </td>
             <td width="20mm" align='right'>
                 <b>{{ $gYear_CaBalAmt ? number_format($gYear_CaBalAmt, 2) : '0.00' }}</b>
             </td>
             <td width="20mm" align='right'>
                 <b>{{ $gYear_EndBal ? number_format($gYear_EndBal, 2) : '0.00' }}</b>
             </td>
         </tr>
     </table>

     <div class="page_break"></div>
 @endif
