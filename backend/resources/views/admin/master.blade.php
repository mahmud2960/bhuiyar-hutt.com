@php
	$adminGeneralSetting = $setting ?? null;
	$adminLogoFile = $adminGeneralSetting?->admin_logo;
	$adminLogoAvailable = filled($adminLogoFile)
		&& file_exists(public_path('setting/admin/'.basename($adminLogoFile)));
	$adminLogoUrl = $adminLogoAvailable
		? asset('setting/admin/'.basename($adminLogoFile))
		: asset('backend/assets/images/favicon-32x32.png');
@endphp
<!doctype html>
<html lang="en" class="semi-dark" data-admin-scroll>

<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">

	<link rel="icon" href="{{ $adminLogoUrl }}" />

	@include('admin.includes.style')
	<link rel="stylesheet" href="{{ asset('backend/assets/css/admin-glass.css') }}?v=4">
	@stack('style')
	<link rel="stylesheet" href="{{ asset('backend/assets/css/admin-orders.css') }}?v=7">

	<title>{{ $siteName }} Admin Panel</title>

	<style>
		.mm-loader {
			position: fixed;
			inset: 0;
			background: linear-gradient(135deg, #0f172a, #312e81, #4f46e5);
			z-index: 99999;
			display: flex;
			align-items: center;
			justify-content: center;
			transition: opacity .45s ease, visibility .45s ease;
		}

		.mm-loader.hide {
			opacity: 0;
			visibility: hidden;
		}

		.mm-loader-box {
			text-align: center;
			color: #fff;
		}

		.mm-loader-circle {
			width: 62px;
			height: 62px;
			border-radius: 50%;
			border: 5px solid rgba(255,255,255,.25);
			border-top-color: #fff;
			animation: mmSpin 1s linear infinite;
			margin: 0 auto 16px;
		}

		@keyframes mmSpin {
			to {
				transform: rotate(360deg);
			}
		}

		.mm-loader-box h4 {
			font-weight: 900;
			letter-spacing: .7px;
			margin-bottom: 5px;
			color: #fff;
		}

		.mm-loader-box p {
			margin: 0;
			opacity: .78;
			font-size: 13px;
		}

		@media (prefers-reduced-motion: reduce) {
			.mm-loader { transition: none; }
			.mm-loader-circle { animation: none; }
		}
	</style>
</head>

<body class="admin-glass">

	<div class="mm-loader" id="mmLoader">
		<div class="mm-loader-box">
			<div class="mm-loader-circle"></div>
			<h4>{{ $siteName }}</h4>
			<p>Loading admin panel...</p>
		</div>
	</div>

	<div class="wrapper">

		<div class="sidebar-wrapper">
			<div class="sidebar-header">
				<a class="admin-sidebar-brand" href="{{ route('admin.dashboard') }}" aria-label="{{ $siteName }} dashboard">
					@if ($adminLogoAvailable)
						<span class="admin-sidebar-uploaded-logo">
							<img src="{{ $adminLogoUrl }}" alt="{{ $siteName }} admin logo">
						</span>
					@else
						<span class="admin-sidebar-mark" aria-hidden="true"><i class="bx bx-store-alt"></i></span>
					@endif
					<span class="logo-text"><strong>{{ $siteName }}</strong><small>Admin panel</small></span>
				</a>

				<button type="button" class="toggle-icon ms-auto" aria-label="Toggle sidebar" aria-controls="admin-navigation">
					<i class="bx bx-arrow-to-left" aria-hidden="true"></i>
				</button>
			</div>

			<nav class="sidebar-scroll" id="admin-navigation" aria-label="Admin navigation" tabindex="0">
				@include('admin.includes.sidebar')
			</nav>
		</div>

		@include('admin.includes.header')

		@yield('content')

		@if (session('orderStatusSuccess') || $errors->orderStatus->any())
			<div class="alert {{ $errors->orderStatus->any() ? 'alert-danger' : 'alert-success' }} alert-dismissible fade show position-fixed bottom-0 end-0 m-3 mb-5 shadow" style="z-index: 1080" role="status">
				{{ $errors->orderStatus->first() ?: session('orderStatusSuccess') }}
				<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
			</div>
		@endif

		<div class="overlay toggle-icon"></div>

		<button type="button" class="back-to-top" aria-label="Back to top" hidden>
			<i class="bx bxs-up-arrow-alt" aria-hidden="true"></i>
		</button>

		<footer class="page-footer">
			<p class="mb-0">Copyright © {{ date('Y') }} {{ $siteName }}. All rights reserved.</p>
		</footer>
	</div>

	@include('admin.includes.script')
	@stack('script')

	<script>
		const adminAccount = document.querySelector('.admin-account');
		if (adminAccount) {
			document.addEventListener('click', event => {
				if (adminAccount.open && !adminAccount.contains(event.target)) adminAccount.open = false;
			});
			adminAccount.addEventListener('keydown', event => {
				if (event.key !== 'Escape' || !adminAccount.open) return;
				adminAccount.open = false;
				adminAccount.querySelector('summary').focus();
			});
		}

		window.addEventListener('load', function () {
			const loader = document.getElementById('mmLoader');

			if (loader) {
				setTimeout(function () {
					loader.classList.add('hide');
				}, 450);
			}
		});
	</script>

</body>

</html>
