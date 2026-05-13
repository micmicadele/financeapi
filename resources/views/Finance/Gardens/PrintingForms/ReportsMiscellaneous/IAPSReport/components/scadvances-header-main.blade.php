 <!-- Define header and footer blocks before your content -->
 <header>
     <div
         style='text-align:left; position:absolute; width:300mm; height:8mm; left:0mm; top:0mm; background:#E3E3E3; font-size:20px; '>
         <b>{{$header['title']}}</b>
     </div>
     <br />
     <br />

     <table style="font-size: 11px; border-bottom: solid 1px black; width: 100%;">
         <td>
             <img src="eg_logo.png" width=250 height=70 />
         </td>
         <td style="text-align: right;">
             <div><b>{{ $header['branch_name'] }}</b></div>
             <div><b>{{ $header['branch_address'] }}</b></div>
             <div style="text-transform: uppercase;font-size:15px"><b>FOR THE MONTH OF
                     {{$header['month'].' '.$header['year']}} </b></div>

         </td>
     </table>

 </header>
