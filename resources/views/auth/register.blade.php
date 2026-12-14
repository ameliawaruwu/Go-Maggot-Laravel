@extends('layouts.app')

@section('title', 'GoMaggot')

@push('styles')
  <link rel="stylesheet" href="{{ asset('css/orry/login.css') }}">
@endpush

@section('content')

<div class="auth-hero">
  <div class="wrapper">

    <div class="image-container">
      <img src="{{ cdn_url('images/foto login.jpg') }}" alt="Register Illustration">
    </div>

    <div class="form-box register">

      <h2>Registration</h2>

      {{-- ERROR MESSAGE --}}
      @if ($errors->any())
        <div class="error-message" style="color:red; margin-bottom:10px;">
          {{ $errors->first() }}
        </div>
      @endif

      {{-- 🚀 FORM REGISTER --}}
      <form action="{{ route('register.post') }}" method="POST" autocomplete="off">
        @csrf

        {{-- Dummy anti-autofill --}}
        <input type="text" style="display:none">
        <input type="password" style="display:none">

        {{-- Username --}}
        <div class="input-box">
          <span class="icon"><i class="ri-user-fill"></i></span>
          <input type="text" name="name" value="{{ old('name') }}" required autocomplete="off">
          <label>Username</label>
        </div>

        {{-- Email --}}
        <div class="input-box">
          <span class="icon"><i class="ri-mail-fill"></i></span>
          <input type="email" name="email" value="{{ old('email') }}" required autocomplete="off">
          <label>Email</label>
        </div>

        {{-- Password --}}
        <div class="input-box password-box">
          <span class="icon lock-icon"><i class="ri-lock-fill"></i></span>
          <input id="password" type="password" name="password" required autocomplete="new-password">
          <label>Password</label>
          <span class="toggle-password"><i class="ri-eye-off-line"></i></span>
        </div>

        <button type="submit" class="btn">Register</button>

        <div class="login-register">
          <p>Already have an account? <a href="{{ route('login') }}">Login</a></p>
        </div>
      </form>
    </div>
  </div>
</div>

@include('auth.partials.toggle-password')

@endsection
