<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Check Preparation</title>
</head>

<body style="font-family: Helvetica;">

    <div style="position:absolute; width:100mm; height:6.35mm; left:142mm; top:0mm; font-size:12px;">
        {{ $month1 }}
    </div>

    <div style="position:absolute; width:100mm; height:6.35mm; left:147mm; top:0mm; font-size:12px;">
        {{ $month2 }}
    </div>

    <div style="position:absolute; width:100mm; height:6.35mm; left:154mm; top:0mm; font-size:12px;">
        {{ $day1 }}
    </div>

    <div style="position:absolute; width:100mm; height:6.35mm; left:159mm; top:0mm; font-size:12px;">
        {{ $day2 }}
    </div>

    <div style="position:absolute; width:100mm; height:6.35mm; left:166mm; top:0mm; font-size:12px;">
        {{ $year1 }}
    </div>

    <div style="position:absolute; width:100mm; height:6.35mm; left:171mm; top:0mm; font-size:12px;">
        {{ $year2 }}
    </div>

    <div style="position:absolute; width:100mm; height:6.35mm; left:176mm; top:0mm; font-size:12px;">
        {{ $year3 }}
    </div>

    <div style="position:absolute; width:100mm; height:6.35mm; left:181mm; top:0mm; font-size:12px;">
        {{ $year4 }}
    </div>

    <div style="position:absolute; width:110mm; height:6.35mm; left:24mm; top:7mm; font-size:12px; font-weight:bolder;">
        &nbsp; {{ strtoupper(str_replace('enyesign1', 'Ñ', trim($payee))) }}
    </div>

    <div
        style="position:absolute; width:100mm; height:6.35mm; left:149mm; top:8mm; font-size:12px; font-weight:bolder;">
        &nbsp;{{ $amount }}&nbsp;
    </div>

    <div
        style="position:absolute; width:200mm; height:6.35mm; left: 19mm; top:15mm; font-size:12px; font-weight:bolder;">
        {{ $str_amount }}
    </div>

    <div style="position:absolute; width:100mm; height:6.35mm; left:13mm; top:45mm; font-size:10px;">
        {{ $misc }}
    </div>

</body>

</html>
