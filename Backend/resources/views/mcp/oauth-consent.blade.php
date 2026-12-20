<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Authorize MCP access | OnlinePuja.live</title>
    <style>
        body{margin:0;background:#f1f5f9;color:#172033;font:16px/1.5 system-ui,-apple-system,"Segoe UI",sans-serif}
        main{max-width:560px;margin:8vh auto;padding:32px;background:#fff;border:1px solid #dbe3ef;border-radius:16px;box-shadow:0 12px 40px #17203318}
        h1{font-size:24px;margin:0 0 8px}p{color:#475569}ul{padding-left:22px}li{margin:8px 0}
        .buttons{display:flex;gap:12px;margin-top:28px}.buttons button{border:0;border-radius:9px;padding:12px 18px;font-weight:650;cursor:pointer}
        .approve{background:#d97706;color:#fff}.deny{background:#e2e8f0;color:#172033}
    </style>
</head>
<body>
<main>
    <h1>Allow {{ $clientName }} to access OnlinePuja MCP?</h1>
    <p>You are signed in to the OnlinePuja admin account. Review the requested access before continuing.</p>
    <ul>
        @foreach ($scopes as $scope)
            <li>{{ $scope }}</li>
        @endforeach
    </ul>
    <form method="post" action="{{ url('/oauth/authorize') }}">
        @csrf
        <input type="hidden" name="code" value="{{ $authorizationCode }}">
        <div class="buttons">
            <button class="approve" type="submit" name="decision" value="approve">Allow access</button>
            <button class="deny" type="submit" name="decision" value="deny">Cancel</button>
        </div>
    </form>
</main>
</body>
</html>
