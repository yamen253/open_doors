<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'لوحة التحكم')</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;700&display=swap" rel="stylesheet">

    <style>
        :root {
            --bg: #f8f9fa;
            --sidebar-bg: linear-gradient(180deg, #0d6efd, #0a58ca);
            --sidebar-link-hover: rgba(255,255,255,0.2);
        }
        body {
            font-family: 'Tajawal', sans-serif;
            background-color: var(--bg);
        }
        .sidebar {
            min-height: 100vh;
            background: var(--sidebar-bg);
            color: white;
            position: sticky;
            top: 0;
            z-index: 1000;
        }
        .sidebar a {
            color: white;
            text-decoration: none;
            display: block;
            padding: 12px 20px;
            border-radius: 6px;
            margin: 5px 10px;
            transition: 0.3s;
        }
        .sidebar a:hover, .sidebar a.active {
            background-color: var(--sidebar-link-hover);
            padding-right: 25px;
        }
        .content {
            padding: 30px;
        }
        .navbar-top {
            background: white;
            border-bottom: 1px solid #ddd;
            padding: 10px 30px;
            min-height: 56px;
        }
    </style>
    @stack('styles')
</head>
<body>

<div class="container-fluid">
    <div class="row">
        <div class="col-md-3 col-lg-2 sidebar p-3 shadow">
            <h4 class="mb-4 text-center border-bottom pb-3">
                <i class="bi bi-speedometer2"></i> لوحة الأدمن
            </h4>


            @auth('admin')
                <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                    <i class="bi bi-house-door-fill"></i> الرئيسية
                </a>

                <a href="{{ route('admin.users.index') }}" class="{{ request()->routeIs('admin.users.index') ? 'active' : '' }}">
                    <i class="bi bi-people-fill"></i> إدارة المستخدمين
                </a>

                <a href="{{ route('admin.users.pending') }}" class="{{ request()->routeIs('admin.users.pending') ? 'active' : '' }}">
                    <i class="bi bi-hourglass-split"></i> طلبات الموافقة
                </a>


                <a href="{{ route('admin.wallet.requests') }}" class="position-relative {{ request()->routeIs('admin.wallet.requests') ? 'active' : '' }}">
                    <i class="bi bi-wallet2"></i> طلبات الشحن
                    @if(isset($pending_topups_count) && $pending_topups_count > 0)
                        <span class="position-absolute top-50 start-100 translate-middle badge rounded-pill bg-danger">
                            {{ $pending_topups_count }}
                        </span>
                    @endif
                </a>

                <div class="mt-5 px-3">
                    <form method="POST" action="{{ route('admin.logout') }}">
                        @csrf
                        <button type="submit" class="btn btn-danger w-100 shadow-sm">
                            <i class="bi bi-box-arrow-right"></i> تسجيل الخروج
                        </button>
                    </form>
                </div>
            @else
                <div class="text-center mt-5 p-3" style="background: rgba(255,255,255,0.1); border-radius: 10px;">
                    <i class="bi bi-shield-lock fs-1 d-block mb-2"></i>
                    <small>الرجاء تسجيل الدخول</small>
                </div>
            @endauth
        </div><div class="col-md-9 col-lg-10 p-0">
            <div class="navbar-top d-flex justify-content-end align-items-center">
                @auth('admin')
                    <span class="text-muted small">
                        <i class="bi bi-person-circle"></i> متصل الآن:
                        <strong>{{ auth('admin')->user()->name }}</strong>
                    </span>
                @endauth
            </div>

            <div class="content">

                @include('admin.partials.flash')


                @yield('content')
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
@stack('scripts')
</body>
</html>
