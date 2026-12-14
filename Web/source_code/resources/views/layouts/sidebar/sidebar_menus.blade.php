<aside class="sidebar {{ hasPermission('branch_switch') ? 'branch-enable' : '' }}" id="sidebar">
    {{-- Header --}}
    <div class="sidebar-header">
        @include('layouts.sidebar.inc.header')
    </div>
    {{-- /Header --}}

    {{-- Branch --}}
    @if (hasPermission('branch_switch'))
        <div class="sidebar-branch">
            <x-navbar.branch-dropdown />
        </div>
    @endif
    {{-- / Branch --}}

    {{-- Menu --}}
    <div class="sidebar-menu hide-scrollbar" id="autosidebar">
        <div class="sidebar-menu-section">
            <x-sidebar />
        </div>

        {{-- Footer --}}
        @include('layouts.sidebar.inc.footer')
    </div>
    {{-- /Menu --}}

</aside>

<script>
    // Sidebar Scroll Position
    window.addEventListener('load', () => {
        const sidebar = document.getElementById('autosidebar');
        setTimeout(() => {
            const scrollPosition = localStorage.getItem('sidebarScroll');
            if (scrollPosition !== null) {
                sidebar.style.scrollBehavior = 'auto';
                sidebar.scrollTop = 0;
                requestAnimationFrame(() => {
                    sidebar.style.scrollBehavior = 'smooth';
                    sidebar.scrollTo({
                        top: parseInt(scrollPosition, 10),
                        behavior: 'smooth'
                    });
                });
            }
        }, 100);
        sidebar.addEventListener('scroll', () => {
            localStorage.setItem('sidebarScroll', sidebar.scrollTop);
        });
    });
    // /Sidebar Scroll Position
</script>
