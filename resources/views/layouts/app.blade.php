<!DOCTYPE html>
<html lang="en" data-layout-mode="fluid" data-sidenav-size="default" data-bs-theme="light" data-topbar-color="light" data-menu-color="light">
<head>
    <meta charset="utf-8" />
    <title>@yield('title', 'Admin Panel')</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <link rel="shortcut icon" href="{{ asset('assets/images/favicon.ico') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendor/daterangepicker/daterangepicker.css') }}">
    
    <script src="{{ asset('assets/js/config.js') }}"></script>
    
    <link href="{{ asset('assets/css/app.min.css') }}?v={{ time() }}" rel="stylesheet" type="text/css" id="app-style" />
    <link href="{{ asset('assets/css/icons.min.css') }}?v={{ time() }}" rel="stylesheet" type="text/css" />
    <link href="{{ asset('assets/css/sidebar-toggle.css') }}?v={{ time() }}" rel="stylesheet" type="text/css" />
    <link href="{{ asset('assets/css/force-sidebar.css') }}?v={{ time() }}" rel="stylesheet" type="text/css" />
    <link href="{{ asset('assets/css/simple-dropdown.css') }}?v={{ time() }}" rel="stylesheet" type="text/css" />
    <link href="{{ asset('assets/css/remove-highlight.css') }}?v={{ time() }}" rel="stylesheet" type="text/css" />
    
    @stack('styles')
</head>

<body>
    @include('layouts.header')
    <div class="wrapper">
        @include('layouts.sidebar')

        <div class="content-page">

            <div class="content">
                <div class="container-fluid">
                    @if(session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            {{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif

                    @if(session('error'))
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            {{ session('error') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif

                    @yield('content')
                </div>
            </div>

            @include('layouts.footer')
        </div>
    </div>

    <script src="{{ asset('assets/js/vendor.min.js') }}"></script>
    <script src="{{ asset('assets/vendor/lucide/umd/lucide.min.js') }}"></script>
    <script src="{{ asset('assets/js/app.min.js') }}"></script>
    <script src="{{ asset('assets/js/simple-dropdown.js') }}"></script>
    <script src="{{ asset('assets/js/force-toggle.js') }}"></script>
    
    @stack('scripts')
</body>
</html>
