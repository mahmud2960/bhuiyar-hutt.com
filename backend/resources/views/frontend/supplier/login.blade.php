<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Supplier login</title></head><body>
<main style="max-width:480px;margin:48px auto;font-family:Arial,sans-serif"><h1>Supplier login</h1>
@if(session('error'))<p style="color:#b91c1c">{{ session('error') }}</p>@endif
<form method="POST" action="{{ route('vendor.login') }}">@csrf
<label>Email<br><input type="email" name="email" required></label><br><br><label>Password<br><input type="password" name="password" required></label><br><br>
<button type="submit">Login</button> <a href="{{ route('vendor.forgot.password.form') }}">Forgot password?</a></form></main></body></html>
