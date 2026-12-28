<!doctype html>
<html lang="en">
<body style="font-family:Arial,sans-serif;color:#222">
    <h2>Reset your supplier password</h2>
    <p>Hello {{ $supplier->first_name ?: 'Supplier' }},</p>
    <p>A password reset was requested for your {{ $siteName }} supplier account.</p>
    <p>
        <a href="{{ route('vendor.password.reset.form', ['token' => $token, 'email' => $supplier->email]) }}">
            Reset password
        </a>
    </p>
    <p>This link expires in 60 minutes. Ignore this email if you did not request it.</p>
</body>
</html>
