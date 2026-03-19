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
        style='position:absolute; width:100mm; height:6.35mm; left:147mm; top:6mm; font-size:12px; font-style:Courier New'>
        {{ $month1 }}
    </div>
    <div
        style='position:absolute; width:100mm; height:6.35mm; left:152mm; top:6mm; font-size:12px; font-style:Courier New'>
        {{ $month2 }}
    </div>
    <div
        style='position:absolute; width:100mm; height:6.35mm; left:159mm; top:6mm; font-size:12px; font-style:Courier New'>
        {{ $day1 }}
    </div>
    <div
        style='position:absolute; width:100mm; height:6.35mm; left:164mm; top:6mm; font-size:12px; font-style:Courier New'>
        {{ $day2 }}
    </div>
    <div
        style='position:absolute; width:100mm; height:6.35mm; left:171mm; top:6mm; font-size:12px; font-style:Courier New'>
        {{ $year1 }}
    </div>
    <div
        style='position:absolute; width:100mm; height:6.35mm; left:176mm; top:6mm; font-size:12px; font-style:Courier New'>
        {{ $year2 }}
    </div>
    <div
        style='position:absolute; width:100mm; height:6.35mm; left:181mm; top:6mm; font-size:12px; font-style:Courier New'>
        {{ $year3 }}
    </div>
    <div
        style='position:absolute; width:100mm; height:6.35mm; left:186mm; top:6mm; font-size:12px; font-style:Courier New'>
        {{ $year4 }}
    </div>
    <div
        style='position:absolute; width:110mm; height:6.35mm; left:31mm; top:14mm; font-size:12px; font-style:Courier New'>
        &nbsp; {{ str_replace('enyesign1', 'Ñ', trim($payee)) }}
    </div>
    <div
        style='position:absolute; width:100mm; height:6.35mm; left:155mm; top:15mm; font-size:12px; font-style:Courier New'>
        &nbsp;{{ $amount }}&nbsp;
    </div>
    <div
        style='position:absolute; width:200mm; height:6.35mm; left:25mm; top:23mm; font-size:12px; font-style:Courier New'>
        {{ $str_amount }}
    </div>
    <div
        style='position:absolute; width:100mm; height:6.35mm; left:14mm; top:55mm; font-size:10px; font-style:Courier New'>
        {{ $misc }}
    </div>
</body>

</html>
