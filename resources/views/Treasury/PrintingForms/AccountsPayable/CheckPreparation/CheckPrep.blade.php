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
        style='position:absolute; width:100mm; height:6.35mm; left:146mm; top:5mm; font-size:12px; font-style:Courier New'>
        {{ $month1 }}
    </div>
    <div
        style='position:absolute; width:100mm; height:6.35mm; left:151mm; top:5mm; font-size:12px; font-style:Courier New'>
        {{ $month2 }}
    </div>
    <div
        style='position:absolute; width:100mm; height:6.35mm; left:158mm; top:5mm; font-size:12px; font-style:Courier New'>
        {{ $day1 }}
    </div>
    <div
        style='position:absolute; width:100mm; height:6.35mm; left:163mm; top:5mm; font-size:12px; font-style:Courier New'>
        {{ $day2 }}
    </div>
    <div
        style='position:absolute; width:100mm; height:6.35mm; left:170mm; top:5mm; font-size:12px; font-style:Courier New'>
        {{ $year1 }}
    </div>
    <div
        style='position:absolute; width:100mm; height:6.35mm; left:175mm; top:5mm; font-size:12px; font-style:Courier New'>
        {{ $year2 }}
    </div>
    <div
        style='position:absolute; width:100mm; height:6.35mm; left:180mm; top:5mm; font-size:12px; font-style:Courier New'>
        {{ $year3 }}
    </div>
    <div
        style='position:absolute; width:100mm; height:6.35mm; left:185mm; top:5mm; font-size:12px; font-style:Courier New'>
        {{ $year4 }}
    </div>
    <div
        style='position:absolute; width:110mm; height:6.35mm; left:31mm; top:12mm; font-size:12px; font-style:Courier New'>
        &nbsp; {{ str_replace('enyesign1', 'Ñ', trim($payee)) }}
    </div>
    <div
        style='position:absolute; width:100mm; height:6.35mm; left:152mm; top:13mm; font-size:12px; font-style:Courier New'>
        &nbsp;{{ $amount }}&nbsp;
    </div>
    <div
        style='position:absolute; width:200mm; height:6.35mm; left:25mm; top:21mm; font-size:12px; font-style:Courier New'>
        {{ $str_amount }}
    </div>
    <div
        style='position:absolute; width:100mm; height:6.35mm; left:14mm; top:52mm; font-size:10px; font-style:Courier New'>
        {{ $misc }}
    </div>
</body>

</html>
