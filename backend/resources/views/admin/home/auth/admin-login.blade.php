<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $siteName }} Dashboard</title>

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;
            font-family: 'Poppins', sans-serif;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 25px;
            background:
                radial-gradient(circle at top left, rgba(99,102,241,.35), transparent 32%),
                radial-gradient(circle at bottom right, rgba(236,72,153,.28), transparent 32%),
                linear-gradient(135deg, #0f172a, #312e81, #4f46e5);
            overflow: hidden;
        }

        .mm-glow {
            position: fixed;
            width: 280px;
            height: 280px;
            border-radius: 50%;
            filter: blur(80px);
            opacity: .45;
            z-index: 0;
        }

        .glow-1 {
            background: #06b6d4;
            top: -80px;
            left: -80px;
        }

        .glow-2 {
            background: #ec4899;
            bottom: -80px;
            right: -80px;
        }

        .login-wrapper {
            width: 100%;
            max-width: 980px;
            min-height: 560px;
            display: grid;
            grid-template-columns: 1.1fr .9fr;
            border-radius: 34px;
            overflow: hidden;
            position: relative;
            z-index: 2;
            background: rgba(255,255,255,.10);
            border: 1px solid rgba(255,255,255,.16);
            backdrop-filter: blur(22px);
            box-shadow: 0 30px 80px rgba(0,0,0,.35);
        }

        .login-brand {
            padding: 55px;
            color: #fff;
            background:
                linear-gradient(135deg, rgba(255,255,255,.10), rgba(255,255,255,.03));
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .brand-badge {
            display: inline-block;
            width: fit-content;
            padding: 9px 18px;
            border-radius: 999px;
            background: rgba(255,255,255,.12);
            border: 1px solid rgba(255,255,255,.18);
            font-size: 13px;
            font-weight: 700;
            margin-bottom: 25px;
        }

        .login-brand h1 {
            font-size: 50px;
            line-height: 1.1;
            font-weight: 900;
            margin-bottom: 18px;
        }

        .login-brand p {
            font-size: 15px;
            line-height: 1.8;
            color: rgba(255,255,255,.78);
            max-width: 430px;
        }

        .brand-stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 12px;
            margin-top: 45px;
        }

        .stat-box {
            padding: 18px 12px;
            border-radius: 20px;
            background: rgba(255,255,255,.10);
            border: 1px solid rgba(255,255,255,.12);
            text-align: center;
        }

        .stat-box h3 {
            font-size: 24px;
            font-weight: 900;
            margin-bottom: 4px;
        }

        .stat-box span {
            font-size: 11px;
            color: rgba(255,255,255,.72);
            font-weight: 600;
        }

        .login-card {
            background: #ffffff;
            padding: 55px 45px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .login-card h2 {
            font-size: 32px;
            font-weight: 900;
            color: #111827;
            margin-bottom: 8px;
            text-align: center;
        }

        .login-card .subtitle {
            color: #64748b;
            font-size: 14px;
            text-align: center;
            margin-bottom: 32px;
        }

        .input-group {
            margin-bottom: 18px;
        }

        .input-group label {
            display: block;
            font-size: 13px;
            font-weight: 800;
            color: #334155;
            margin-bottom: 8px;
        }

        .input-box {
            width: 100%;
            height: 54px;
            border: 1px solid #e5e7eb;
            border-radius: 16px;
            padding: 0 16px;
            font-size: 14px;
            font-weight: 600;
            color: #111827;
            background: #f8fafc;
            outline: none;
            transition: .3s ease;
        }

        .input-box:focus {
            border-color: #6366f1;
            background: #fff;
            box-shadow: 0 0 0 5px rgba(99,102,241,.12);
        }

        .login-btn {
            width: 100%;
            height: 55px;
            border: none;
            border-radius: 16px;
            background: linear-gradient(135deg, #4f46e5, #7c3aed);
            color: #fff;
            font-size: 15px;
            font-weight: 900;
            cursor: pointer;
            transition: .3s ease;
            box-shadow: 0 14px 30px rgba(79,70,229,.32);
            margin-top: 8px;
        }

        .login-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 18px 40px rgba(79,70,229,.42);
        }

        .links {
            margin-top: 24px;
            display: flex;
            flex-direction: column;
            gap: 10px;
            text-align: center;
        }

        .links a {
            text-decoration: none;
            font-size: 13px;
            font-weight: 800;
            color: #4f46e5;
            transition: .3s ease;
        }

        .links a:hover {
            color: #ec4899;
        }

        .alert {
            margin-top: 16px;
            padding: 12px 14px;
            border-radius: 14px;
            font-size: 13px;
            font-weight: 700;
            text-align: center;
        }

        .alert-error {
            background: #fee2e2;
            color: #b91c1c;
        }

        .alert-success {
            background: #dcfce7;
            color: #166534;
        }

        .footer-text {
            margin-top: 25px;
            text-align: center;
            font-size: 12px;
            color: #94a3b8;
            font-weight: 600;
        }

        @media (max-width: 850px) {
            body {
                overflow: auto;
            }

            .login-wrapper {
                grid-template-columns: 1fr;
                max-width: 480px;
            }

            .login-brand {
                padding: 35px 30px;
                text-align: center;
                align-items: center;
            }

            .login-brand h1 {
                font-size: 34px;
            }

            .brand-stats {
                width: 100%;
                margin-top: 28px;
            }

            .login-card {
                padding: 38px 28px;
            }
        }

        @media (max-width: 480px) {
            .brand-stats {
                grid-template-columns: 1fr;
            }

            .login-card h2 {
                font-size: 26px;
            }
        }
    </style>
    <link rel="stylesheet" href="{{ asset('backend/assets/css/admin-glass.css') }}">
</head>

<body class="admin-glass-login">

    <div class="mm-glow glow-1"></div>
    <div class="mm-glow glow-2"></div>

    <div class="login-wrapper">

        <div class="login-brand">
            <div>
                <div class="brand-badge">
                    🔐 Secure Admin Access
                </div>

                <h1>
                    {{ $siteName }}<br>
                    Admin Panel
                </h1>

                <p>
                    Manage your orders, products, customers and business activities
                    from one powerful and modern dashboard.
                </p>
            </div>

            <div class="brand-stats">
                <div class="stat-box">
                    <h3>24/7</h3>
                    <span>Control</span>
                </div>

                <div class="stat-box">
                    <h3>100%</h3>
                    <span>Secure</span>
                </div>

                <div class="stat-box">
                    <h3>Fast</h3>
                    <span>Access</span>
                </div>
            </div>
        </div>

        <form class="login-card" action="{{ route('admin.login') }}" method="post">
            @csrf

            <h2>Welcome Back</h2>
            <p class="subtitle">Login to continue to your dashboard</p>

            <div class="input-group">
                <label>User Name / Email</label>
                <input class="input-box" type="text" name="email" placeholder="Enter your username or email">
            </div>

            <div class="input-group">
                <label>Password</label>
                <input class="input-box" type="password" name="password" placeholder="Enter your password">
            </div>

            <input class="login-btn" type="submit" value="Login Now">

            <div class="links">
                <a href="{{ url('https://www.facebook.com/mahmudalhasanshakib') }}" target="_blank">
                    Need Help? Contact SHAKIB
                </a>

                <a href="{{ $siteUrl }}" target="_blank">
                    Visit {{ $siteName }} Website
                </a>
            </div>

            @if(Session::has('error'))
                <div class="alert alert-error">
                    {{ Session::get('error') }}
                </div>
            @endif

            @if(Session::has('success'))
                <div class="alert alert-success">
                    {{ Session::get('success') }}
                </div>
            @endif

            <div class="footer-text">
                © {{ date('Y') }} {{ $siteName }}. All rights reserved.
            </div>
        </form>

    </div>

</body>
</html>
