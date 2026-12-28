<header>
    <div class="topbar d-flex align-items-center">
        <nav class="navbar navbar-expand">
            <button type="button" class="mobile-toggle-menu" aria-label="Open admin navigation" aria-controls="admin-navigation"><i class="bx bx-menu" aria-hidden="true"></i></button>
            <span class="admin-workspace-label">Admin workspace</span>
            <div class="search-bar flex-grow-1">
                <div class="position-relative search-bar-box">
                    <input type="text" class="form-control search-control" placeholder="Type to search..."> <span class="position-absolute top-50 search-show translate-middle-y"><i class='bx bx-search'></i></span>
                    <span class="position-absolute top-50 search-close translate-middle-y"><i class='bx bx-x'></i></span>
                </div>
            </div>
            <div class="top-menu ms-auto">
                <ul class="navbar-nav align-items-center">
                    <li>
                        <a href="{{ $siteUrl }}" target="_blank" rel="noopener noreferrer" class="btn btn-primary admin-site-link" aria-label="Visit website (opens in a new tab)">
                            <i class="bx bx-link-external" aria-hidden="true"></i><span>Visit Website</span>
                        </a>
                    </li>
                </ul>
            </div>
            <details class="user-box admin-account">
                <summary class="admin-account-trigger" aria-label="Admin account menu">
                    <span class="admin-account-icon" aria-hidden="true"><i class="bx bx-user"></i></span>
                    <span class="user-name mb-0">Admin</span>
                    <i class="bx bx-chevron-down" aria-hidden="true"></i>
                </summary>

                <!-- Dropdown Menu -->
                <ul class="dropdown-menu admin-account-menu">
                    <li>
                        <a class="dropdown-item" href="{{url('/settings')}}">
                            <i class="bx bx-user"></i>
                            <span>Profile</span>
                        </a>
                    </li>

                    <li><div class="dropdown-divider mb-0"></div></li>

                    <li>
                        <a class="dropdown-item" href="{{ route('admin.logout') }}"
                           onclick="event.preventDefault(); document.getElementById('admin-logout-form').submit();">
                            <i class='bx bx-log-out-circle'></i>
                            <span>Logout</span>
                        </a>

                        <form id="admin-logout-form" action="{{ route('admin.logout') }}" method="POST" class="d-none">
                            @csrf
                        </form>
                    </li>
                </ul>
            </details>
        </nav>
    </div>
</header>


