@extends('layouts.app')

@section('title', 'GoMaggot')

@push('styles')
  <link rel="stylesheet" href="{{ asset('css/orry/login.css') }}">
@endpush

@section('content')

<div class="auth-hero">
  <div class="wrapper">

    <div class="image-container">
      <img src="{{ cdn_url('images/foto login.jpg') }}" alt="Login Illustration">
    </div>

    <div class="form-box login">

      <h2>Login</h2>

      @if (session('success'))
        <div class="success-message">{{ session('success') }}</div>
      @endif

      {{-- ERROR MESSAGE --}}
      @if ($errors->any())
        <div class="error-message" style="color:red; margin-bottom:10px;">
          {{ $errors->first() }}
        </div>
      @endif
          
      <form action="{{ route('login.post') }}" method="POST" autocomplete="off">
      @csrf

    {{-- 🔁 TERUSKAN PARAM redirect DARI QUERY KE POST --}}
    <input type="hidden" name="redirect" value="{{ request('redirect') }}">
        
        {{-- HIDDEN DUMMY (TRIK AGAR BROWSER TIDAK AUTO-FILL) --}}
        <input type="text" name="fakeusernameremembered" style="display:none">
        <input type="password" name="fakepasswordremembered" style="display:none">

        {{-- INPUT EMAIL --}}
        <div class="input-box">
          <span class="icon"><i class="ri-mail-fill"></i></span>
          <input 
              type="email" 
              name="email" 
              value="{{ old('email') }}"
              required 
              autocomplete="off"
          >
          <label>Email</label>
        </div>

        {{-- INPUT PASSWORD --}}
        <div class="input-box password-box">
          <span class="icon lock-icon"><i class="ri-lock-fill"></i></span>
          <input 
              id="password" 
              type="password" 
              name="password" 
              required 
              autocomplete="new-password"
          >
          <label>Password</label>

          {{-- Icon tampil/sembunyikan password --}}
          <span class="toggle-password" id="toggleEye">
            <i class="ri-eye-off-line"></i>
          </span>
        </div>

        {{-- REMEMBER / FORGOT --}}
        <div class="remember-forgot">
          <label><input type="checkbox" name="remember"> Remember me</label>
          <a class="forgot-link" href="{{ route('help') }}">Forgot Password</a>
        </div>

        {{-- BUTTON LOGIN --}}
        <button type="submit" class="btn">Login</button>

        <div class="login-register">
          <p>Don't have an account? <a href="{{ route('register') }}">Register</a></p>
        </div>

      </form>
    </div>
  </div>
</div>

@include('auth.partials.toggle-password')

@endsection
