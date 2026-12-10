<ul class="nav nav-tabs mb-3">
    <li class="nav-item"><a class="nav-link {{ request()->routeIs('admin.settings.edit') && request()->route('tab', 'general') === 'general' ? 'active' : '' }}" href="{{ route('admin.settings.edit', 'general') }}">General</a></li>
    <li class="nav-item"><a class="nav-link {{ request()->route('tab') === 'system' ? 'active' : '' }}" href="{{ route('admin.settings.edit', 'system') }}">System</a></li>
    @can('branding.manage')<li class="nav-item"><a class="nav-link {{ request()->routeIs('admin.branding.*') ? 'active' : '' }}" href="{{ route('admin.branding.edit') }}">Logo & Appearance</a></li>@endcan
</ul>
