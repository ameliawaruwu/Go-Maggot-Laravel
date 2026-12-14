{{--
  Item menu navigasi user (dipakai semua navbar user).
  Desktop: tampil seperti menu teks biasa (ikon .nav-ico disembunyikan).
  Mobile (<= 768px): menjadi navigation bar mengambang di bawah layar (lihat css/responsive.css).
--}}
@php
    $navItems = [
        ['url' => route('home'),          'icon' => 'ri-home-5-line',         'label' => 'Home',     'active' => request()->is('home') || request()->is('/')],
        ['url' => route('about'),         'icon' => 'ri-information-line',    'label' => 'About',    'active' => request()->is('about')],
        ['url' => route('product.index'), 'icon' => 'ri-shopping-bag-3-line', 'label' => 'Products', 'active' => request()->is('daftar-produk') || request()->is('product-detail/*') || request()->is('checkout*')],
        ['url' => route('contact'),       'icon' => 'ri-phone-line',          'label' => 'Contact',  'active' => request()->is('contact')],
    ];
@endphp

@foreach ($navItems as $item)
    <li>
        <a href="{{ $item['url'] }}" class="{{ $item['active'] ? 'is-active' : '' }}">
            <i class="nav-ico {{ $item['icon'] }}"></i><span>{{ $item['label'] }}</span>
        </a>
    </li>
@endforeach

@guest
    <li>
        <a href="{{ route('login') }}" class="{{ request()->is('login') || request()->is('register') ? 'is-active' : '' }}">
            <i class="nav-ico ri-login-box-line"></i><span>Login</span>
        </a>
    </li>
@else
    {{-- Di desktop profil sudah ada sebagai avatar; item ini hanya untuk bottom nav mobile --}}
    <li class="nav-mobile-only">
        <a href="{{ route('profile.show') }}" class="{{ request()->is('profile') ? 'is-active' : '' }}">
            <i class="nav-ico ri-user-3-line"></i><span>Profil</span>
        </a>
    </li>
@endguest
