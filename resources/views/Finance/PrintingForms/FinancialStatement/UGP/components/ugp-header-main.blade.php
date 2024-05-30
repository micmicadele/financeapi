 <!-- Define header and footer blocks before your content -->
 <header>
     <div
         style="position:absolute; width:15mm; height:8mm; left:0mm; top:0mm; border:solid 0px #A7A7A7; background:#A7A7A7; ">
     </div>

     <div
         style="left:4mm; text-align:left; position:absolute; width:300mm; height:8mm; left:16mm; top:0mm; border:solid 0px
    #E3E3E3; background:#E3E3E3; font-size:20px;">
         <b>UNREALIZED GROSS PROFIT ANALYSIS</b>
     </div>

     <div style='position:absolute; width:80mm; height:12mm; left:2mm; top:8mm;'>
         <img src="eg_logo.png" width=250 height=70 />
     </div>

     <div align="right" style='position:absolute; width:100mm; height:5mm; right:3mm; top:22mm; font-size:12px;'>
         Period From
         {{ date('F j, Y', strtotime($header->date_from)) }} To {{ date('F j, Y', strtotime($header->date_to)) }}
     </div>

     <table border=1 style="font-size:12px; position:relative; width:100%; height:7mm; left:0mm; top:28mm; color:#222;">
         <tr>
             <th width='80mm' height='16' style='text-align:center; ' bgcolor='#f2f2f2'>
                 AREA
             </th>
             <th width='25mm' height='16' style='text-align:center; ' bgcolor='#f2f2f2'>
                 YEAR
             </th>
             <th width='30mm' height='16' style='text-align:center; ' bgcolor='#f2f2f2'>
                 CRM
             </th>
             <th width='30mm' height='16' style='text-align:center; ' bgcolor='#f2f2f2'>
                 PCF
             </th>
             <th width='30mm' height='16' style='text-align:center; ' bgcolor='#f2f2f2'>
                 NET OF PCF
             </th>
             <th width='30mm' height='16' style='text-align:center; ' bgcolor='#f2f2f2'>
                 GPR
             </th>
             <th width='40mm' height='16' style='text-align:center; ' bgcolor='#f2f2f2'>
                 UGP
             </th>
         </tr>
     </table>
 </header>
