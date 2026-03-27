<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Check Preparation</title>
</head>

<body>
    <div
        style='position:absolute; width:100mm; height:6.35mm; left:143mm; top:1mm; font-size:12px; font-style:Courier New'>
        {{ $month1 }}
    </div>
    <div
        style='position:absolute; width:100mm; height:6.35mm; left:148mm; top:1mm; font-size:12px; font-style:Courier New'>
        {{ $month2 }}
    </div>
    <div
        style='position:absolute; width:100mm; height:6.35mm; left:155mm; top:1mm; font-size:12px; font-style:Courier New'>
        {{ $day1 }}
    </div>
    <div
        style='position:absolute; width:100mm; height:6.35mm; left:160mm; top:1mm; font-size:12px; font-style:Courier New'>
        {{ $day2 }}
    </div>
    <div
        style='position:absolute; width:100mm; height:6.35mm; left:167mm; top:1mm; font-size:12px; font-style:Courier New'>
        {{ $year1 }}
    </div>
    <div
        style='position:absolute; width:100mm; height:6.35mm; left:172mm; top:1mm; font-size:12px; font-style:Courier New'>
        {{ $year2 }}
    </div>
    <div
        style='position:absolute; width:100mm; height:6.35mm; left:177mm; top:1mm; font-size:12px; font-style:Courier New'>
        {{ $year3 }}
    </div>
    <div
        style='position:absolute; width:100mm; height:6.35mm; left:182mm; top:1mm; font-size:12px; font-style:Courier New'>
        {{ $year4 }}
    </div>
    <div
        style='position:absolute; width:110mm; height:6.35mm; left:27mm; top:8mm; font-size:12px; font-weight: 800; font-style:Courier New'>
        &nbsp; {{ str_replace('enyesign1', 'Ñ', trim($payee)) }}
    </div>
    <div
        style='position:absolute; width:100mm; height:6.35mm; left:150mm; top:9mm; font-size:12px; font-weight: 800; font-style:Courier New'>
        &nbsp;{{ $amount }}&nbsp;
    </div>
    <div
        style='position:absolute; width:200mm; height:6.35mm; left:22mm; top:16mm; font-size:12px; font-weight: 800; font-style:Courier New'>
        {{ $str_amount }}
    </div>
    <div
        style='position:absolute; width:100mm; height:6.35mm; left:14mm; top:45mm; font-size:10px; font-style:Courier New'>
        {{ $misc }}
    </div>
</body>

</html>
