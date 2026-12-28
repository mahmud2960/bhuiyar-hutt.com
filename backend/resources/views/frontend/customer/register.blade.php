<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Create account</title></head><body>
<main style="max-width:480px;margin:48px auto;font-family:Arial,sans-serif"><h1>Create account</h1>
@if($errors->any())<p style="color:#b91c1c">{{ $errors->first() }}</p>@endif
<form method="POST" action="{{ route('customer.register') }}">@csrf
<label>Name<br><input name="name" value="{{ old('name') }}" required></label><br><br>
<label>Email<br><input type="email" name="email" value="{{ old('email') }}" required></label><br><br>
<label>Address<br><textarea name="address">{{ old('address') }}</textarea></label><br><br>
<label>Password<br><input type="password" name="password" required minlength="8"></label><br><br>
<label>Confirm password<br><input type="password" name="password_confirmation" required minlength="8"></label><br><br>
<button type="submit">Register</button></form></main></body></html>
