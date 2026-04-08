<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Check Preparation</title>
</head>

<body style="font-family: Helvetica;">

    <div style="position:absolute; width:100mm; height:6.35mm; left:143mm; top:1mm; font-size:12px;">
        {{ $month1 }}
    </div>

    <div style="position:absolute; width:100mm; height:6.35mm; left:148mm; top:1mm; font-size:12px;">
        {{ $month2 }}
    </div>

    <div style="position:absolute; width:100mm; height:6.35mm; left:155mm; top:1mm; font-size:12px;">
        {{ $day1 }}
    </div>

    <div style="position:absolute; width:100mm; height:6.35mm; left:160mm; top:1mm; font-size:12px;">
        {{ $day2 }}
    </div>

    <div style="position:absolute; width:100mm; height:6.35mm; left:167mm; top:1mm; font-size:12px;">
        {{ $year1 }}
    </div>

    <div style="position:absolute; width:100mm; height:6.35mm; left:172mm; top:1mm; font-size:12px;">
        {{ $year2 }}
    </div>

    <div style="position:absolute; width:100mm; height:6.35mm; left:177mm; top:1mm; font-size:12px;">
        {{ $year3 }}
    </div>

    <div style="position:absolute; width:100mm; height:6.35mm; left:182mm; top:1mm; font-size:12px;">
        {{ $year4 }}
    </div>

    <div style="position:absolute; width:110mm; height:6.35mm; left:25mm; top:8mm; font-size:12px; font-weight:bolder;">
        &nbsp; {{ str_replace('enyesign1', 'Ñ', trim($payee)) }}
    </div>

    <div
        style="position:absolute; width:100mm; height:6.35mm; left:150mm; top:9mm; font-size:12px; font-weight:bolder;">
        &nbsp;{{ $amount }}&nbsp;
    </div>

    <div
        style="position:absolute; width:200mm; height:6.35mm; left: 20mm; top:16mm; font-size:12px; font-weight:bolder;">
        {{ $str_amount }}
    </div>

    <div style="position:absolute; width:100mm; height:6.35mm; left:14mm; top:45mm; font-size:10px;">
        {{ $misc }}
    </div>

</body>

</html>
