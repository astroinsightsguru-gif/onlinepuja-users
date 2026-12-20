<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Google connection · OnlinePuja</title>
    <style>
        body{margin:0;background:#f4f6fb;color:#182338;font:16px system-ui;display:grid;min-height:100vh;place-items:center}
        .card{background:#fff;border:1px solid #dbe3ef;border-radius:18px;padding:28px;max-width:480px;margin:20px}
        h1{font-size:22px}p{line-height:1.6;color:#55647a}.ok{color:#07845f}
    </style>
</head>
<body>
    <main class="card">
        <h1 class="{{ $result === 'connected' ? 'ok' : '' }}">{{ $result === 'connected' ? 'Connection complete' : 'Connection not completed' }}</h1>
        <p>{{ $message }}</p>
        <a href="{{ !empty($tracking) ? route('growth-os.marketing',['tab'=>'tracking']) : route('growth-os.ai') }}">Return to Growth OS</a>
    </main>
    <script>
        if (window.opener) {
            window.opener.postMessage({type:'onlinepuja-google-oauth',message:@json($message)}, window.location.origin);
        }
    </script>
</body>
</html>
