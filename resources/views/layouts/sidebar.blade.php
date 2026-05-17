<!-- ========== Left Sidebar Start ========== -->
<div class="leftside-menu">

    <!-- Logo Light -->
    <a href="{{ route('skin-tones.index') }}" class="logo logo-light">
        <span class="logo-lg">
            <img src="{{ asset('assets/images/admin-logo.png') }}" alt="logo">
        </span>
        <span class="logo-sm">
            <img src="{{ asset('assets/images/admin-logo.png') }}" alt="small logo">
        </span>
    </a>

    <!-- Logo Dark -->
    <a href="{{ route('skin-tones.index') }}" class="logo logo-dark">
        <span class="logo-lg">
            <img src="{{ asset('assets/images/admin-logo.png') }}" alt="dark logo">
        </span>
        <span class="logo-sm">
            <img src="{{ asset('assets/images/admin-logo.png') }}" alt="small logo">
        </span>
    </a>

    <!-- Sidebar Menu -->
    <div data-simplebar>
        <ul class="side-nav">

            <li class="side-nav-title">Main</li>

            <!-- Dashboard -->
            <li class="side-nav-item">
                <a href="{{ route('dashboard') }}" class="side-nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                    <i class="ri-dashboard-2-line"></i>
                    <span> Dashboard </span>
                    <span class="badge bg-success float-end">9+</span>
                </a>
            </li>
            <li class="side-nav-item">
                <a href="{{ route('skin-tones.index') }}" class="side-nav-link {{ request()->routeIs('skin-tones.*') ? 'active' : '' }}">
                    <i class="bi bi-person-fill-gear"></i>
                    <span>Manage Skin Tone </span>
                </a>
            </li>
            <li class="side-nav-item">
                <a href="{{ route('coupons.index') }}" class="side-nav-link {{ request()->routeIs('coupons.*') ? 'active' : '' }}">
                    <i class="bi bi-person-fill-gear"></i>
                    <span>Manage Coupon </span>
                </a>
            </li>
            <li class="side-nav-item">
                <a href="#" class="side-nav-link">
                    <i class="bi bi-currency-dollar"></i>
                    <span>Manage Deals </span>
                </a>
            </li>
            <li class="side-nav-item">
                <a href="#" class="side-nav-link">
                    <i class="bi bi-shop-window"></i>
                    <span>Manage Stores </span>
                </a>
            </li>
            <li class="side-nav-item">
                <a href="#" class="side-nav-link">
                    <i class="bi bi-diagram-2-fill"></i>
                    <span>Manage Products </span>
                </a>
            </li>
            <li class="side-nav-item">
                <a href="#" class="side-nav-link">
                    <i class="bi bi-gem"></i>
                    <span>Manage Membership plans</span>
                </a>
            </li>

            <li class="side-nav-item">
                <a data-bs-toggle="collapse" href="#sidebarReports" aria-expanded="false" aria-controls="sidebarReports"
                    class="side-nav-link">
                    <i class="ri-bar-chart-line"></i>
                    <span> Reports </span>
                    <span class="menu-arrow"></span>
                </a>

                <div class="collapse" id="sidebarReports">
                    <ul class="side-nav-second-level">
                        <li><a href="#">Customer Reports</a></li>
                        <li><a href="#">Booking Reports</a></li>
                        <li><a href="#">Sales Reports</a></li>
                        <li><a href="#">Coupon Reports</a></li>
                        <li><a href="#">Review Reports</a></li>
                    </ul>
                </div>
            </li>

            <li class="side-nav-item">
                <a data-bs-toggle="collapse" href="#sidebarBooking" aria-expanded="false" aria-controls="sidebarBooking"
                    class="side-nav-link">
                    <i class="ri-bar-chart-line"></i>
                    <span> Booking History </span>
                    <span class="menu-arrow"></span>
                </a>

                <div class="collapse" id="sidebarBooking">
                    <ul class="side-nav-second-level">
                        <li><a href="#">Todays Booking</a></li>
                        <li><a href="#">Future Booking</a></li>
                        <li><a href="#">Past Booking</a></li>
                    </ul>
                </div>
            </li>


            <li class="side-nav-item"
                style="background-color: #000000; border-radius: 10px; box-shadow: 0px 0px 7px white;">
                <a href="#" class="side-nav-link">
                    <i class="bi bi-chevron-up"></i>
                    <span>Push Notification</span>
                </a>
            </li>

        </ul>
    </div>

</div>
<!-- ========== Left Sidebar End ========== -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
