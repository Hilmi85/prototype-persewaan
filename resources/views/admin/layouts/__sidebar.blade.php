<aside id="sidebar" aria-label="Navigasi admin">
    <div class="sidebar-wrapper active">
        <div class="sidebar-header">
            <div class="sidebar-topline">
                <a href="{{ route('dashboard') }}" class="sidebar-brand" aria-label="Quin Salon, dashboard">
                    <span class="sidebar-brand-mark" aria-hidden="true">Q</span>
                    <span class="sidebar-brand-copy">
                        <span class="sidebar-brand-name">Quin Salon</span>
                        <span class="sidebar-brand-caption">Panel administrasi</span>
                    </span>
                </a>

                <div class="sidebar-toggler x">
                    <a href="#" class="sidebar-hide d-xl-none" aria-label="Tutup navigasi">
                        <i class="bi bi-x-lg"></i>
                    </a>
                </div>
            </div>

            <div class="sidebar-tools">
                <span class="sidebar-tools-label">Tampilan</span>
                <div class="sidebar-tools-control" aria-label="Pengaturan tema">
                    <i class="bi bi-sun" aria-hidden="true"></i>
                    <div class="form-check form-switch">
                        <input
                            class="form-check-input"
                            type="checkbox"
                            id="toggle-dark"
                            aria-label="Aktifkan mode gelap">
                        <label class="form-check-label" for="toggle-dark">Mode gelap</label>
                    </div>
                    <i class="bi bi-moon-stars" aria-hidden="true"></i>
                </div>
            </div>
        </div>

        <nav class="sidebar-menu" aria-label="Menu utama">
            <ul class="menu">
                <li class="sidebar-title">Ringkasan</li>
                <li class="sidebar-item {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                    <a href="{{ route('dashboard') }}" class="sidebar-link" @if(request()->routeIs('dashboard')) aria-current="page" @endif>
                        <i class="bi bi-grid-fill" aria-hidden="true"></i>
                        <span>Dashboard</span>
                    </a>
                </li>

                <li class="sidebar-title">Operasional</li>
                <li class="sidebar-item {{ request()->routeIs('orders.*') ? 'active' : '' }}">
                    <a href="{{ route('orders.index') }}" class="sidebar-link" @if(request()->routeIs('orders.*')) aria-current="page" @endif>
                        <i class="bi bi-receipt-cutoff" aria-hidden="true"></i>
                        <span>Data Order</span>
                    </a>
                </li>
                <li class="sidebar-item {{ request()->routeIs('payments.*') ? 'active' : '' }}">
                    <a href="{{ route('payments.index') }}" class="sidebar-link" @if(request()->routeIs('payments.*')) aria-current="page" @endif>
                        <i class="bi bi-wallet2" aria-hidden="true"></i>
                        <span>Data Pembayaran</span>
                    </a>
                </li>
                <li class="sidebar-item {{ request()->routeIs('rental-bookings.*') ? 'active' : '' }}">
                    <a href="{{ route('rental-bookings.index') }}" class="sidebar-link" @if(request()->routeIs('rental-bookings.*')) aria-current="page" @endif>
                        <i class="bi bi-calendar-check-fill" aria-hidden="true"></i>
                        <span>Data Booking</span>
                    </a>
                </li>
                <li class="sidebar-item {{ request()->routeIs('reports.*') ? 'active' : '' }}">
                    <a href="{{ route('reports.index') }}" class="sidebar-link" @if(request()->routeIs('reports.*')) aria-current="page" @endif>
                        <i class="bi bi-file-earmark-bar-graph-fill" aria-hidden="true"></i>
                        <span>Laporan</span>
                    </a>
                </li>

                <li class="sidebar-title">Koleksi &amp; Stok</li>
                <li class="sidebar-item {{ request()->routeIs('items.*') ? 'active' : '' }}">
                    <a href="{{ route('items.index') }}" class="sidebar-link" @if(request()->routeIs('items.*')) aria-current="page" @endif>
                        <i class="bi bi-bag-fill" aria-hidden="true"></i>
                        <span>Data Item</span>
                    </a>
                </li>
                <li class="sidebar-item {{ request()->routeIs('bundles.*') ? 'active' : '' }}">
                    <a href="{{ route('bundles.index') }}" class="sidebar-link" @if(request()->routeIs('bundles.*')) aria-current="page" @endif>
                        <i class="bi bi-box2-heart-fill" aria-hidden="true"></i>
                        <span>Data Bundle</span>
                    </a>
                </li>
                <li class="sidebar-item {{ request()->routeIs('item-variants.*') && !request()->routeIs('item-variants.stockHistory') ? 'active' : '' }}">
                    <a href="{{ route('item-variants.index') }}" class="sidebar-link" @if(request()->routeIs('item-variants.*') && !request()->routeIs('item-variants.stockHistory')) aria-current="page" @endif>
                        <i class="bi bi-grid-3x3-gap-fill" aria-hidden="true"></i>
                        <span>Item Variant</span>
                    </a>
                </li>
                <li class="sidebar-item {{ request()->routeIs('item-variants.stockHistory') ? 'active' : '' }}">
                    <a href="{{ route('item-variants.stockHistory') }}" class="sidebar-link" @if(request()->routeIs('item-variants.stockHistory')) aria-current="page" @endif>
                        <i class="bi bi-clock-history" aria-hidden="true"></i>
                        <span>Histori Stok</span>
                    </a>
                </li>

                <li class="sidebar-title">Pengaturan</li>
                <li class="sidebar-item {{ request()->routeIs('recommendation-rules.*') ? 'active' : '' }}">
                    <a href="{{ route('recommendation-rules.index') }}" class="sidebar-link" @if(request()->routeIs('recommendation-rules.*')) aria-current="page" @endif>
                        <i class="bi bi-diagram-3-fill" aria-hidden="true"></i>
                        <span>Rule Rekomendasi</span>
                    </a>
                </li>
                <li class="sidebar-item {{ request()->routeIs('contact-settings.*') ? 'active' : '' }}">
                    <a href="{{ route('contact-settings.index') }}" class="sidebar-link" @if(request()->routeIs('contact-settings.*')) aria-current="page" @endif>
                        <i class="bi bi-whatsapp" aria-hidden="true"></i>
                        <span>Contact Setting</span>
                    </a>
                </li>

                @if (Auth::user()->role && Auth::user()->role->role_name === 'admin')
                    <li class="sidebar-title">Manajemen</li>
                    <li class="sidebar-item {{ request()->routeIs('categories.*') ? 'active' : '' }}">
                        <a href="{{ route('categories.index') }}" class="sidebar-link" @if(request()->routeIs('categories.*')) aria-current="page" @endif>
                            <i class="bi bi-tags-fill" aria-hidden="true"></i>
                            <span>Data Kategori</span>
                        </a>
                    </li>
                    <li class="sidebar-item {{ request()->routeIs('users.*') ? 'active' : '' }}">
                        <a href="{{ route('users.index') }}" class="sidebar-link" @if(request()->routeIs('users.*')) aria-current="page" @endif>
                            <i class="bi bi-people-fill" aria-hidden="true"></i>
                            <span>Data User</span>
                        </a>
                    </li>
                    <li class="sidebar-item {{ request()->routeIs('roles.*') ? 'active' : '' }}">
                        <a href="{{ route('roles.index') }}" class="sidebar-link" @if(request()->routeIs('roles.*')) aria-current="page" @endif>
                            <i class="bi bi-person-fill-gear" aria-hidden="true"></i>
                            <span>Data Role</span>
                        </a>
                    </li>
                @endif

                <li class="sidebar-title">Akun</li>
                <li class="sidebar-item">
                    <form method="POST" action="{{ route('admin.logout') }}">
                        @csrf
                        <button type="submit" class="sidebar-link border-0 bg-transparent w-100">
                            <i class="bi bi-box-arrow-right" aria-hidden="true"></i>
                            <span>Keluar</span>
                        </button>
                    </form>
                </li>
            </ul>
        </nav>
    </div>
</aside>
