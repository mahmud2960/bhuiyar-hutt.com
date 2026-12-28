
@php
    $landingPageMenuActive = request()->routeIs(
        'admin.landing-pages.*'
    );
@endphp

<li class="{{ $landingPageMenuActive ? 'mm-active' : '' }}">

    <a class="has-arrow" href="javascript:;">
        <div class="parent-icon">
            <i class='bx bx-layout'></i>
        </div>

        <div class="menu-title">
            Landing Page
        </div>
    </a>

    <ul class="{{ $landingPageMenuActive ? 'mm-show' : '' }}">

        <li class="{{ request()->routeIs('admin.landing-pages.index') ? 'mm-active' : '' }}">
            <a href="{{ route('admin.landing-pages.index') }}">
                <i class="bx bx-right-arrow-alt"></i>
                All Landing Pages
            </a>
        </li>

        <li class="{{ request()->routeIs('admin.landing-pages.create') ? 'mm-active' : '' }}">
            <a href="{{ route('admin.landing-pages.create') }}">
                <i class="bx bx-right-arrow-alt"></i>
                Create Landing Page
            </a>
        </li>

    </ul>
</li>
