<!doctype html>
<html lang="en"><body style="font-family:Arial,sans-serif;color:#222">
<h2>Reset your {{ $siteName }} password</h2>
<p>Hello {{ $user->first_name ?: $user->name ?: 'Customer' }},</p>
<p><a href="{{ route('customer.new.password.form', ['token' => $token, 'email' => $user->email]) }}">Reset password</a></p>
<p>This link expires in 60 minutes. Ignore this email if you did not request it.</p>
</body></html>
