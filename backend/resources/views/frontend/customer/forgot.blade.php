<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Forgot password</title></head><body>
<main style="max-width:480px;margin:48px auto;font-family:Arial,sans-serif"><h1>Forgot password</h1>
@if(session('success'))<p>{{ session('success') }}</p>@endif
<form method="POST" action="{{ route('customer.forgot.password') }}">@csrf
<label>Email<br><input type="email" name="email" required autocomplete="email"></label><br><br><button type="submit">Send reset link</button>
</form></main></body></html>
