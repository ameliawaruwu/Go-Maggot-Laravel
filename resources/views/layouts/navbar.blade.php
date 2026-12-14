<div class="navbar">
  <div class="logo">
    <a href="{{ route('home') }}"><span>Go</span>Maggot</a>
  </div>

  <ul class="menu">
        @include('layouts.nav-menu')
  </ul>

  <div class="nav-btn">
    {{-- Profile icon hanya saat sudah login --}}
    @auth
      @php
        $pg = \App\Models\Pengguna::where('email', auth()->user()->email)->first();
        $hasPhoto = $pg && $pg->foto_profil;
      @endphp

      <a href="{{ route('profile.show') }}" class="nav-avatar" aria-label="My Profile">
        @if($hasPhoto)
          <img src="{{ cdn_url('storage/' . $pg->foto_profil) }}" alt="Profile">
        @else
          {{-- sebelum isi foto profil: pakai ikon profile lama --}}
          <i class="ri-user-line"></i>
        @endif
      </a>
    @endauth

    <a href="{{ route('help') }}"><i class="ri-customer-service-2-fill"></i></a>
    <button type="button">Get A Quote</button>
    <i class="ri-menu-line"></i>
  </div>
</div>
