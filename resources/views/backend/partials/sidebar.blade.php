<div class="main-menu menu-fixed menu-light menu-accordion menu-shadow" data-scroll-to-active="true">
    <div class="navbar-header">
        <ul class="nav navbar-nav flex-row align-items-center h-100">
            <li class="nav-item mr-auto">
                <a class="navbar-brand m-0" href="{{ route('dashboard') }}">
                    <x-edushare-logo :sidebar="true" size="sm" />
                </a>
            </li>
            <li class="nav-item nav-toggle">
                <a class="nav-link modern-nav-toggle pr-0" data-toggle="collapse">
                    <i class="d-block d-xl-none text-primary toggle-icon font-medium-4" data-feather="x"></i>
                    <i class="d-none d-xl-block collapse-toggle-icon font-medium-4 text-primary" data-feather="disc" data-ticon="disc"></i>
                </a>
            </li>
        </ul>
    </div>

    <div class="shadow-bottom"></div>

    <div class="main-menu-content">
        <ul class="navigation navigation-main" id="main-menu-navigation" data-menu="menu-navigation">

            <!-- Dashboard -->
            <li class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <a class="d-flex align-items-center" href="{{ route('dashboard') }}">
                    <i data-feather="shield"></i>
                    <span class="menu-title text-truncate">Dashboard</span>
                </a>
            </li>

            <!-- Super Admin Governance -->
            <li class="navigation-header">
                <span>Governance</span>
                <i data-feather="more-horizontal"></i>
            </li>

            <li class="{{ request()->routeIs('governance.verification') ? 'active' : '' }}">
                <a class="d-flex align-items-center justify-content-between" href="{{ route('governance.verification') }}">
                    <div class="d-flex align-items-center">
                        <i data-feather="user-check"></i>
                        <span class="menu-title text-truncate">Verification</span>
                    </div>
                    @if(($pendingFacultyCount ?? 0) > 0)
                        <span class="badge badge-pill badge-light-warning ml-auto">{{ $pendingFacultyCount }}</span>
                    @endif
                </a>
            </li>

            <li class="{{ request()->routeIs('governance.resources') ? 'active' : '' }}">
                <a class="d-flex align-items-center" href="{{ route('governance.resources') }}">
                    <i data-feather="file-text"></i>
                    <span class="menu-title text-truncate">Resources</span>
                </a>
            </li>

            <li class="{{ request()->routeIs('governance.catalog') ? 'active' : '' }}">
                <a class="d-flex align-items-center" href="{{ route('governance.catalog') }}">
                    <i data-feather="folder"></i>
                    <span class="menu-title text-truncate">Catalog</span>
                </a>
            </li>

            <li class="{{ request()->routeIs('governance.reports') ? 'active' : '' }}">
                <a class="d-flex align-items-center justify-content-between" href="{{ route('governance.reports') }}">
                    <div class="d-flex align-items-center">
                        <i data-feather="alert-triangle"></i>
                        <span class="menu-title text-truncate">Reports</span>
                    </div>
                    @if(($pendingReportsCount ?? 0) > 0)
                        <span class="badge badge-pill badge-light-danger ml-auto">{{ $pendingReportsCount }}</span>
                    @endif
                </a>
            </li>

            <li class="{{ request()->routeIs('governance.audit-logs') ? 'active' : '' }}">
                <a class="d-flex align-items-center" href="{{ route('governance.audit-logs') }}">
                    <i data-feather="activity"></i>
                    <span class="menu-title text-truncate">Audit Logs</span>
                </a>
            </li>

            <!-- User Accounts (Users, Roles) -->
            <li class="nav-item has-sub {{ request()->routeIs(['governance.users', 'admin.role.*', 'user.*']) ? 'open active' : '' }}">
                <a class="d-flex align-items-center" href="#">
                    <i data-feather="users"></i>
                    <span class="menu-title text-truncate">User Accounts</span>
                </a>
                <ul class="menu-content">
                    <li class="{{ request()->routeIs(['governance.users', 'user.*']) ? 'active' : '' }}">
                        <a href="{{ route('governance.users') }}">
                            <i data-feather="circle"></i>
                            <span class="menu-item">Users</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('admin.role.*') ? 'active' : '' }}">
                        <a href="{{ route('admin.role.list') }}">
                            <i data-feather="circle"></i>
                            <span class="menu-item">Roles</span>
                        </a>
                    </li>
                </ul>
            </li>

            <!-- CMS (Landing Page Management) -->
            <li class="nav-item has-sub {{ request()->routeIs('cms.*') ? 'open active' : '' }}">
                <a class="d-flex align-items-center" href="#">
                    <i data-feather="layout"></i>
                    <span class="menu-title text-truncate">CMS</span>
                </a>
                <ul class="menu-content">
                    <li class="{{ request()->routeIs('cms.hero') ? 'active' : '' }}">
                        <a href="{{ route('cms.hero') }}">
                            <i data-feather="circle"></i>
                            <span class="menu-item">Hero Section</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('cms.carousel') ? 'active' : '' }}">
                        <a href="{{ route('cms.carousel') }}">
                            <i data-feather="circle"></i>
                            <span class="menu-item">Carousel Slides</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('cms.how-it-works') ? 'active' : '' }}">
                        <a href="{{ route('cms.how-it-works') }}">
                            <i data-feather="circle"></i>
                            <span class="menu-item">How It Works</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('cms.sections') ? 'active' : '' }}">
                        <a href="{{ route('cms.sections') }}">
                            <i data-feather="circle"></i>
                            <span class="menu-item">Banner &amp; Footer</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('cms.faq') ? 'active' : '' }}">
                        <a href="{{ route('cms.faq') }}">
                            <i data-feather="circle"></i>
                            <span class="menu-item">FAQ</span>
                        </a>
                    </li>
                </ul>
            </li>

           

           

            <!-- Settings Group -->
            <li class="navigation-header">
                <span>Settings</span>
                <i data-feather="more-horizontal"></i>
            </li>

            <li class="nav-item has-sub {{ request()->routeIs(['profile', 'system.setting', 'admin.setting', 'admin.setting.mail']) ? 'open active' : '' }}">
                <a class="d-flex align-items-center" href="#">
                    <i data-feather="settings"></i>
                    <span class="menu-title text-truncate">System Settings</span>
                </a>
                <ul class="menu-content">
                    <li class="{{ request()->routeIs('profile') ? 'active' : '' }}">
                        <a href="{{ route('profile') }}">
                            <i data-feather="circle"></i>
                            <span class="menu-item">Profile Settings</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('system.setting') ? 'active' : '' }}">
                        <a href="{{ route('system.setting') }}">
                            <i data-feather="circle"></i>
                            <span class="menu-item">General Settings</span>
                        </a>
                    </li>
                   
                    <li class="{{ request()->routeIs('admin.setting') ? 'active' : '' }}">
                        <a href="{{ route('admin.setting') }}">
                            <i data-feather="circle"></i>
                            <span class="menu-item">Admin Settings</span>
                        </a>
                    </li>
                    <!-- <li class="{{ request()->routeIs('admin.setting.mail') ? 'active' : '' }}">
                        <a href="{{ route('admin.setting.mail') }}">
                            <i data-feather="circle"></i>
                            <span class="menu-item">Mail Settings</span>
                        </a>
                    </li> -->
                </ul>
            </li>

        </ul>
    </div>
</div>