@extends('layouts.app')

@section('content')
<style>
    .mm-dashboard-wrap {
        min-height: 75vh;
        display: flex;
        align-items: center;
        justify-content: center;
        background: linear-gradient(135deg, #eef2ff, #f8fafc);
        padding: 30px 15px;
    }

    .mm-dashboard-card {
        width: 100%;
        max-width: 850px;
        border: 0;
        border-radius: 24px;
        overflow: hidden;
        box-shadow: 0 18px 45px rgba(15, 23, 42, .12);
    }

    .mm-dashboard-header {
        background: linear-gradient(135deg, #111827, #312e81);
        color: #fff;
        padding: 35px;
        text-align: center;
    }

    .mm-dashboard-header h2 {
        margin: 0;
        font-size: 32px;
        font-weight: 800;
    }

    .mm-dashboard-header p {
        margin: 8px 0 0;
        opacity: .8;
    }

    .mm-dashboard-body {
        background: #fff;
        padding: 35px;
        text-align: center;
    }

    .mm-user-avatar {
        width: 85px;
        height: 85px;
        border-radius: 50%;
        background: linear-gradient(135deg, #667eea, #764ba2);
        color: #fff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 34px;
        font-weight: 800;
        margin: -75px auto 18px;
        border: 6px solid #fff;
        box-shadow: 0 10px 25px rgba(99, 102, 241, .28);
    }

    .mm-user-name {
        font-size: 26px;
        font-weight: 800;
        color: #111827;
        margin-bottom: 8px;
    }

    .mm-user-role {
        display: inline-block;
        background: #eef2ff;
        color: #312e81;
        padding: 7px 18px;
        border-radius: 999px;
        font-weight: 700;
        margin-bottom: 25px;
    }

    .mm-info-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 16px;
        margin-top: 25px;
    }

    .mm-info-box {
        background: #f8fafc;
        border: 1px solid #e5e7eb;
        border-radius: 18px;
        padding: 22px 14px;
    }

    .mm-info-box i {
        font-size: 32px;
        color: #4f46e5;
        margin-bottom: 10px;
    }

    .mm-info-box h5 {
        margin: 0;
        font-size: 15px;
        color: #475569;
        font-weight: 700;
    }

    .mm-info-box p {
        margin: 5px 0 0;
        font-size: 13px;
        color: #64748b;
    }

    @media (max-width: 768px) {
        .mm-info-grid {
            grid-template-columns: 1fr;
        }

        .mm-dashboard-header h2 {
            font-size: 25px;
        }
    }
</style>

<div class="mm-dashboard-wrap">
    <div class="card mm-dashboard-card">

        <div class="mm-dashboard-header">
            <h2>{{ $siteName }} Dashboard</h2>
            <p>Welcome to admin control panel</p>
        </div>

        <div class="mm-dashboard-body">

            <div class="mm-user-avatar">
                {{ strtoupper(substr(auth('admin')->user()->name ?? 'A', 0, 1)) }}
            </div>

            @if (session('status'))
                <div class="alert alert-success mb-4" role="alert">
                    {{ session('status') }}
                </div>
            @endif

            <div class="mm-user-name">
                {{ auth('admin')->user()->name }}
            </div>

            <div class="mm-user-role">
                Admin Account
            </div>

            <div class="mm-info-grid">

                <div class="mm-info-box">
                    <i class="bx bx-user-circle"></i>
                    <h5>Profile</h5>
                    <p>Logged in successfully</p>
                </div>

                <div class="mm-info-box">
                    <i class="bx bx-shield-quarter"></i>
                    <h5>Security</h5>
                    <p>Admin access enabled</p>
                </div>

                <div class="mm-info-box">
                    <i class="bx bx-store"></i>
                    <h5>{{ $siteName }}</h5>
                    <p>Manage your store easily</p>
                </div>

            </div>

        </div>
    </div>
</div>
@endsection
