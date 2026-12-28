<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Customer login</title></head><body>
<main style="max-width:480px;margin:48px auto;font-family:Arial,sans-serif"><h1>Customer login</h1>
@if(session('error'))<p style="color:#b91c1c">{{ session('error') }}</p>@endif
<form method="POST" action="{{ route('customer.login') }}">@csrf
<label>Email<br><input type="email" name="email" required autocomplete="email"></label><br><br>
<label>Password<br><input type="password" name="password" required autocomplete="current-password"></label><br><br>
<button type="submit">Login</button> <a href="{{ route('customer.forgot.password.form') }}">Forgot password?</a>
</form></main></body></html>
