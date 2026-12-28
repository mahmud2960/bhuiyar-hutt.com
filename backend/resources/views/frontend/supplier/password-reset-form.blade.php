<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Reset supplier password</title></head>
<body>
    <main style="max-width:480px;margin:48px auto;font-family:Arial,sans-serif">
        <h1>Reset supplier password</h1>
        @if ($errors->any())
            <div style="color:#b91c1c">{{ $errors->first() }}</div>
        @endif
        <form method="POST" action="{{ route('vendor.new.password') }}">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <label>Email<br><input type="email" name="email" value="{{ old('email', $email) }}" required autocomplete="email"></label><br><br>
            <label>New password<br><input type="password" name="password" required minlength="8" autocomplete="new-password"></label><br><br>
            <label>Confirm password<br><input type="password" name="password_confirmation" required minlength="8" autocomplete="new-password"></label><br><br>
            <button type="submit">Reset password</button>
        </form>
    </main>
</body>
</html>
