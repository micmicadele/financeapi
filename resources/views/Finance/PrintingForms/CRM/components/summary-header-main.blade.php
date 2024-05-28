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
        <b>CONTRACT RECEIVABLE MONITORING - SUMMARY</b>
    </div>
    <div style='position:absolute; width:100mm; height:5mm; right:0mm; top:7mm; font-size:12px;'>
        Period From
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
