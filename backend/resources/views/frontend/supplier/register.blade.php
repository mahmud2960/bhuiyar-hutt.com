<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Supplier registration</title></head><body>
<main style="max-width:560px;margin:48px auto;font-family:Arial,sans-serif"><h1>Supplier registration</h1>
@if($errors->any())<p style="color:#b91c1c">{{ $errors->first() }}</p>@endif
<form method="POST" action="{{ route('vendor.register.store') }}" enctype="multipart/form-data">@csrf
<label>First name<br><input name="first_name" required></label><br><br><label>Last name<br><input name="last_name" required></label><br><br>
<label>Email<br><input type="email" name="email" required></label><br><br><label>Phone<br><input name="phone" required></label><br><br>
<label>Shop name<br><input name="shop_name" required></label><br><br><label>Address<br><textarea name="address" required></textarea></label><br><br>
<label>Logo<br><input type="file" name="logo" accept="image/png,image/jpeg,image/webp" required></label><br><br>
<label>Password<br><input type="password" name="password" required minlength="8"></label><br><br><label>Confirm password<br><input type="password" name="password_confirmation" required minlength="8"></label><br><br>
<button type="submit">Register</button></form></main></body></html>
