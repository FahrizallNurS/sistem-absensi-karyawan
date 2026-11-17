
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('owner/images/favicon-owner.svg') }}?v=1">

    <title>@yield('title', $title ?? 'Panel Owner') | Sistem Presensi Karyawan</title>

    <link rel="stylesheet" href="{{ asset('owner/css/base.css') }}">

    @if ($livewirePage ?? false)
        @vite('resources/css/owner.css')
        @livewireStyles
    @endif

    @if ($ownerLocationAssets ?? false)
        @vite('resources/js/office-location-map.js')
    @endif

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
            @isset($slot)
                {{ $slot }}
            @endisset
        </main>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            window.addEventListener('owner-profile-photo-updated', function (event) {
                const avatar = document.querySelector('[data-owner-avatar]');
                const photo = avatar?.querySelector('[data-owner-avatar-photo]');
                const initial = avatar?.querySelector('[data-owner-avatar-initial]');
                const photoUrl = event.detail?.url;

                if (!photo || !photoUrl) return;

                photo.src = photoUrl;
                photo.hidden = false;
                if (initial) initial.hidden = true;
            });

            const sidebarToggle = document.querySelector('[data-owner-sidebar-toggle]');
            const overlay = document.querySelector('[data-owner-overlay]');
            const submenuToggle = document.querySelector('[data-owner-submenu-toggle]');
            const submenuGroup = submenuToggle?.closest('.owner-nav-group');
            const submenuPanel = submenuGroup?.querySelector('.owner-subnav');
            const ownerSidebar = document.querySelector('.owner-sidebar');
            const desktopSidebarQuery = window.matchMedia('(min-width: 901px)');
            const sidebarStorageKey = 'owner.sidebar.collapsed';
            let submenuPlaceholder = null;

            try {
                if (desktopSidebarQuery.matches && localStorage.getItem(sidebarStorageKey) === 'true') {
                    document.body.classList.add('owner-sidebar-collapsed');
                }
            } catch (error) {
                // Sidebar tetap bisa digunakan jika penyimpanan browser tidak tersedia.
            }

            function closeMobileSidebar() {
                document.body.classList.remove('owner-sidebar-open');
            }

            function isDesktopSidebarCollapsed() {
                return desktopSidebarQuery.matches
                    && document.body.classList.contains('owner-sidebar-collapsed');
            }

            function closeFloatingSubmenu() {
                if (!submenuPanel?.classList.contains('owner-subnav-floating')) return;

                submenuPanel.classList.remove('is-open');
                submenuPanel.hidden = true;
                submenuToggle.setAttribute('aria-expanded', 'false');
            }

            function positionFloatingSubmenu() {
                if (!submenuPanel?.classList.contains('is-open')) return;

                const sidebarRect = ownerSidebar.getBoundingClientRect();
                const panelHeight = submenuPanel.offsetHeight;
                const top = Math.max(
                    8,
                    Math.min(submenuToggle.getBoundingClientRect().top, window.innerHeight - panelHeight - 8)
                );

                submenuPanel.style.left = `${sidebarRect.right + 8}px`;
                submenuPanel.style.top = `${top}px`;
            }

            function syncSubmenuPlacement() {
                if (!submenuPanel || !submenuGroup || !submenuToggle) return;

                if (isDesktopSidebarCollapsed()) {
                    if (!submenuPlaceholder) {
                        submenuPlaceholder = document.createComment('owner-subnav-position');
                        submenuPanel.before(submenuPlaceholder);
                    }

                    if (submenuPanel.parentElement !== document.body) {
                        document.body.append(submenuPanel);
                    }

                    submenuPanel.classList.add('owner-subnav-floating');
                    submenuPanel.classList.remove('is-open');
                    submenuPanel.hidden = true;
                    submenuToggle.setAttribute('aria-expanded', 'false');
                    return;
                }

                if (submenuPlaceholder?.parentNode) {
                    submenuPlaceholder.parentNode.insertBefore(
                        submenuPanel,
                        submenuPlaceholder
                    );
                    submenuPlaceholder.remove();
                    submenuPlaceholder = null;
                }

                submenuPanel.classList.remove('owner-subnav-floating', 'is-open');
                submenuPanel.hidden = false;
                submenuPanel.style.left = '';
                submenuPanel.style.top = '';
                submenuGroup.classList.remove('is-collapsed');
                submenuToggle.setAttribute('aria-expanded', 'true');
            }

            function toggleSubmenu() {
                if (isDesktopSidebarCollapsed()) {
                    if (submenuPanel.hidden) {
                        submenuPanel.hidden = false;
                        submenuPanel.classList.add('is-open');
                        submenuToggle.setAttribute('aria-expanded', 'true');
                        positionFloatingSubmenu();
                    } else {
                        closeFloatingSubmenu();
                    }

                    return;
                }

                const isCollapsed = submenuGroup.classList.toggle('is-collapsed');
                submenuToggle.setAttribute('aria-expanded', String(!isCollapsed));
            }

            syncSubmenuPlacement();

            if (sidebarToggle) {
                sidebarToggle.addEventListener('click', function () {
                    if (window.innerWidth <= 900) {
                        const isOpen = document.body.classList.toggle('owner-sidebar-open');
                        sidebarToggle.setAttribute('aria-expanded', String(isOpen));
                    } else {
                        const isCollapsed = document.body.classList.toggle('owner-sidebar-collapsed');

                        try {
                            localStorage.setItem(sidebarStorageKey, String(isCollapsed));
                        } catch (error) {
                            // Status tetap berlaku sampai halaman ditutup.
                        }

                        sidebarToggle.setAttribute('aria-expanded', String(!isCollapsed));
                        syncSubmenuPlacement();
                    }
                });
            }

            if (sidebarToggle) {
                sidebarToggle.setAttribute(
                    'aria-expanded',
                    String(!document.body.classList.contains('owner-sidebar-collapsed'))
                );
            }

            if (overlay) {
                overlay.addEventListener('click', closeMobileSidebar);
            }

            if (submenuToggle) {
                submenuToggle.addEventListener('click', toggleSubmenu);

                document.addEventListener('click', function (event) {
                    if (
                        submenuPanel.classList.contains('owner-subnav-floating')
                        && !submenuPanel.hidden
                        && !submenuPanel.contains(event.target)
                        && !submenuToggle.contains(event.target)
                    ) {
                        closeFloatingSubmenu();
                    }
                });

                submenuPanel.addEventListener('click', function (event) {
                    if (event.target.closest('a')) closeFloatingSubmenu();
                });

                document.addEventListener('keydown', function (event) {
                    if (event.key === 'Escape') closeFloatingSubmenu();
                });

                window.addEventListener('resize', function () {
                    syncSubmenuPlacement();
                    positionFloatingSubmenu();
                });

                document.querySelector('.owner-sidebar-nav')?.addEventListener(
                    'scroll',
                    closeFloatingSubmenu
                );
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
    @if ($livewirePage ?? false)
        @livewireScripts
    @endif
    <script src="{{ asset('owner/js/logout-confirm.js') }}?v=36" defer></script>
</body>
</html>
