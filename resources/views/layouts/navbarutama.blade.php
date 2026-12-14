<div class="navbar1">
    <div class="logo">
        <a href="{{ route('home') }}"><span>Go</span>Maggot</a>
    </div>
    <ul class="navbar-menu">
        @include('layouts.nav-menu')
    </ul>
    <div class="nav-btn">
        <i class="ri-search-line"></i>
        <a href="{{ url('help') }}"><i class="ri-customer-service-2-fill"></i></a> 
        <button>Get A Quote</button>
        <i class="ri-menu-line"></i>
    </div>
</div>

<script>
  // Toggle menu hamburger (mobile)
  (function () {
    var nav = document.currentScript.previousElementSibling;
    var btn = nav && nav.querySelector('.ri-menu-line');
    var menu = nav && nav.querySelector(':scope > ul');
    if (btn && menu) btn.addEventListener('click', function () { menu.classList.toggle('showmenu'); });
  })();
</script>
