 <!-- Define header and footer blocks before your content -->
 <header>
    <table class="w-full border-bottom" style="font-size: 18px">
        {{-- <td width="6%">
            <img src="eg_icon.png" width=70 height=70 />
        </td> --}}
        <td>
            <div class="font-bold uppercase"><b>{{ $header->title }}</b></div>
            <div style="text-transform: uppercase;">{{ $header->branch_details }}</div>
            <div style="font-style: italic;">{{ $header->period_covered }}</div>
        </td>
    </table>

     <table border=1>
         <tr>
             <th width='89mm' height='16' width="98mm" style='text-align:center; '>
                 AREA
             </th>
             <th width='35mm' height='16' style='text-align:center; '>
                 YEAR
             </th>
             <th width='35mm' height='16' width="50mm" style='text-align:center; '>
                 CRM
             </th>
             <th width='35mm' height='16' style='text-align:center; '>
                 PCF
             </th>
             <th width='35mm' height='16' style='text-align:center; '>
                 NET OF PCF
             </th>
             <th width='35mm' height='16' width="40mm" style='text-align:center; '>
                 GPR
             </th>
             <th width='45mm' height='16' style='text-align:center; '>
                 UGP
             </th>
         </tr>
     </table>
 </header>
