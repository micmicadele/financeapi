 <!-- Define header and footer blocks before your content -->
 <header>
     <div
         style="position:absolute; width:15mm; height:8mm; left:0mm; top:0mm; border:solid 0px #A7A7A7; background:#A7A7A7; ">
     </div>

     <div
         style="left:4mm; text-align:left; position:absolute; width:250mm; height:8mm; left:16mm; top:0mm; border:solid 0px
    #E3E3E3; background:#E3E3E3; font-size:20px;">
         <b>GENERAL LEDGER</b>
     </div>

     <div style='position:absolute; width:80mm; height:12mm; left:2mm; top:8mm;'>
         <img src="eg_logo.png" width=250 height=70 />
     </div>

     <div align="right" style='position:absolute; width:100mm; height:5mm; right:0mm; top:18mm; font-size:12px;'>
         Period From
         {{ date('F j, Y', strtotime($header->date_from)) }} To {{ date('F j, Y', strtotime($header->date_to)) }}
     </div>

     <table border=1 style="font-size:12px; position:relative; width:260mm; height:7mm; left:0mm; top:0mm;">
         <tr>
             <th width='100' height='25' valign='middle' align='center' bgcolor='#C0C0C0'>DATE</th>
             <th width='100' height='25' valign='middle' align='center' bgcolor='#C0C0C0'>REF. NO.</th>
             <th width='668' height='25' valign='middle' align='center' bgcolor='#C0C0C0'>DESCRIPTION</th>
             <th width='100' height='25' valign='middle' align='center' bgcolor='#C0C0C0'>DEBIT</th>
             <th width='100' height='25' valign='middle' align='center' bgcolor='#C0C0C0'>CREDIT</th>
             <th width='100' height='25' valign='middle' align='center' bgcolor='#C0C0C0'>BALANCE</th>
         </tr>
     </table>
 </header>
