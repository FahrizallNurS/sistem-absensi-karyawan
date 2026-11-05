
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>@yield('title', 'Panel Owner') | Sistem Presensi Karyawan</title>

    <link rel="stylesheet" href="{{ asset('owner/css/base.css') }}">

    @stack('styles')
    <link rel="stylesheet" href="{{ asset('owner/css/logout-confirm.css') }}?v=36">
</head>
<body>
    @include('owner.components.sidebar')

    <div class="owner-overlay" data-owner-overlay></div>

    <div class="owner-main">
        @include('owner.components.topbar')

        <main class="owner-content">
            @yield('content')
        </main>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const sidebarToggle = document.querySelector('[data-owner-sidebar-toggle]');
            const overlay = document.querySelector('[data-owner-overlay]');
            const submenuToggle = document.querySelector('[data-owner-submenu-toggle]');

            function closeMobileSidebar() {
                document.body.classList.remove('owner-sidebar-open');
            }

            if (sidebarToggle) {
                sidebarToggle.addEventListener('click', function () {
                    if (window.innerWidth <= 900) {
                        document.body.classList.toggle('owner-sidebar-open');
                    } else {
                        document.body.classList.toggle('owner-sidebar-collapsed');
                    }
                });
            }

            if (overlay) {
                overlay.addEventListener('click', closeMobileSidebar);
            }

            if (submenuToggle) {
                submenuToggle.addEventListener('click', function () {
                    const group = submenuToggle.closest('.owner-nav-group');
                    const isCollapsed = group.classList.toggle('is-collapsed');

                    submenuToggle.setAttribute(
                        'aria-expanded',
                        String(!isCollapsed)
                    );
                });
            }

            document.querySelectorAll('[data-owner-placeholder]').forEach(function (link) {
                link.addEventListener('click', function (event) {
                    event.preventDefault();
                });
            });

            document.querySelectorAll('.owner-sidebar a[href]:not([href="#"])').forEach(function (link) {
                link.addEventListener('click', closeMobileSidebar);
            });
        });
    </script>

    @stack('scripts')
    <script src="{{ asset('owner/js/logout-confirm.js') }}?v=36" defer></script>
</body>
</html>
