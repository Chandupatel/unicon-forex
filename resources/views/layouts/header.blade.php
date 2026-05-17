<!-- ========== Topbar Start ========== -->
<div class="navbar-custom">
    <div class="topbar container-fluid">
        <div class="d-flex align-items-center gap-1">

            <!-- Logo -->
            <div class="logo-topbar">
                <a href="{{ route('dashboard') }}" class="logo-light">
                    <span class="logo-lg">
                        <img src="{{ asset('assets/images/admin-logo.png') }}" alt="logo">
                    </span>
                    <span class="logo-sm">
                        <img src="{{ asset('assets/images/admin-logo.png') }}" alt="logo">
                    </span>
                </a>

                <a href="{{ route('dashboard') }}" class="logo-dark">
                    <span class="logo-lg">
                        <img src="{{ asset('assets/images/admin-logo.png') }}" alt="logo">
                    </span>
                    <span class="logo-sm">
                        <img src="{{ asset('assets/images/admin-logo.png') }}" alt="logo">
                    </span>
                </a>
            </div>

            <!-- Sidebar Toggle -->
            <button class="button-toggle-menu">
                <i class="mdi mdi-menu"></i>
            </button>

            <h4 class="page-title d-none d-sm-block">@yield('page-title', 'Dashboards')</h4>
        </div>

        <ul class="topbar-menu d-flex align-items-center gap-3">

            <!-- Dark / Light Mode -->
            <li class="d-none d-sm-inline-block">
                <div class="nav-link" id="light-dark-mode">
                    <i class="ri-moon-line fs-22"></i>
                </div>
            </li>

            <!-- User Dropdown -->
            <li class="dropdown">
                <a class="nav-link dropdown-toggle arrow-none nav-user" data-bs-toggle="dropdown" href="#" role="button" aria-expanded="false">
                    <span class="account-user-avatar">
                        <img src="{{ asset('assets/images/users/avatar-1.jpg') }}" class="rounded-circle" width="32">
                    </span>
                    <span class="d-lg-block d-none">
                        <h5 class="my-0 fw-normal">
                            {{ Auth::user()->name }} <i class="ri-arrow-down-s-line fs-22"></i>
                        </h5>
                    </span>
                </a>

                <div class="dropdown-menu dropdown-menu-end dropdown-menu-animated profile-dropdown">
                    <div class="dropdown-header noti-title">
                        <h6 class="text-overflow m-0">Welcome !</h6>
                    </div>

                    <a href="#" class="dropdown-item">
                        <i class="ri-account-pin-circle-line me-1"></i> My Account
                    </a>

                    <form method="POST" action="{{ route('logout') }}" style="display: inline;">
                        @csrf
                        <button type="submit" class="dropdown-item">
                            <i class="ri-logout-circle-r-line me-1"></i> Logout
                        </button>
                    </form>
                </div>
            </li>

        </ul>
    </div>
</div>
<!-- ========== Topbar End ========== -->
