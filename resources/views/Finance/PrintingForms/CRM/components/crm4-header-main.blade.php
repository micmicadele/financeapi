<!-- Define header and footer blocks before your content -->
<header>
    <div style="position:absolute; width:100%; height:12mm; left:2mm; top:8mm;">
        <div style="position:absolute; width:80mm; height:5mm; text-align:right; right:5mm; font-size:12px;">
            <b>{{ $header['period_covered'] }}</b>
        </div>

        <div style="font-size:20px;">
            {{ $header['title']}}
        </div>
        <div style="font-size:10px;">
            {{ strtoupper($header['branch_details']->BrLoc) }}
        </div>


    </div>
    <div style="border: 1px solid #333333; width: 100%; margin-top: 26mm;" ></div>


</header>
