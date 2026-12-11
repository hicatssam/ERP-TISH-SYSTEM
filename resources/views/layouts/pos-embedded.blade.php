
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>@yield('title','TISH POS')</title>

<style>
:root{
    color-scheme:light;
    --surface:#ffffff;
    --text:#30242a;
    --text-muted:#81747a;
    --border:#e9dfe3;
}
*{box-sizing:border-box}
html,body{
    margin:0;
    min-height:100%;
    background:#faf6f7;
    color:var(--text);
    font-family:Arial,Tahoma,sans-serif;
}
body{padding:20px}
h1,h2,h3{margin-top:0}
button,input,select{font:inherit}
.form-input{
    width:100%;
    min-height:44px;
    border:1px solid var(--border);
    border-radius:9px;
    background:#fff;
    color:var(--text);
    padding:10px 12px;
}
.form-input:focus-visible,a:focus-visible,button:focus-visible{
    outline:2px solid #a31240;
    outline-offset:2px;
}
.qrh{width:100%;max-width:1500px}
.qrh-pagination{
    display:flex;
    align-items:center;
    justify-content:center;
    gap:14px;
    padding:16px 0;
    flex-wrap:wrap;
}
@@media(max-width:600px){
    body{padding:10px}
}
</style>
</head>
<body>
    @yield('content')
</body>
</html>
