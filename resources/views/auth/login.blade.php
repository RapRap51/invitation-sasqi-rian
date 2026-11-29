@extends('layouts.auth')

@section('title', 'Login Panitia - Sasqia & Rian')

@section('content')

<div class="admin-login-page">

    <div class="admin-login-card">

        <div class="admin-login-brand">

            <div class="admin-login-logo">
                S&R
            </div>

            <h1>
                Sasqia & Rian
            </h1>

            <p>
                Panel Panitia
            </p>

        </div>


        @if ($errors->any())

            <div class="admin-alert admin-alert-error">

                @foreach ($errors->all() as $error)

                    <div>
                        {{ $error }}
                    </div>

                @endforeach

            </div>

        @endif


        <form
            method="POST"
            action="{{ route('login.process') }}"
            class="admin-login-form"
        >

            @csrf


            <div class="admin-form-group">

                <label class="admin-label">
                    Email
                </label>

                <input
                    type="email"
                    name="email"
                    class="admin-input"
                    value="{{ old('email') }}"
                    placeholder="Masukkan email"
                    autocomplete="email"
                    required
                >

            </div>


            <div class="admin-form-group">

                <label class="admin-label" for="loginPassword">
                    Password
                </label>

                <div class="password-field">
                    <input
                        type="password"
                        name="password"
                        id="loginPassword"
                        class="admin-input"
                        placeholder="Masukkan password"
                        autocomplete="current-password"
                        required
                    >

                    {{-- Tampilkan / sembunyikan password --}}
                    <button
                        type="button"
                        class="password-toggle"
                        aria-controls="loginPassword"
                        aria-pressed="false"
                        aria-label="Tampilkan password"
                        title="Tampilkan password"
                    >
                        <svg class="icon-show" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                        <svg class="icon-hide" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M17.9 17.9A10.4 10.4 0 0 1 12 19c-6.4 0-10-7-10-7a18.6 18.6 0 0 1 4.1-5.1M9.9 5.2A9.9 9.9 0 0 1 12 5c6.4 0 10 7 10 7a18.7 18.7 0 0 1-2.2 3.2M14.1 14.1a3 3 0 1 1-4.2-4.2"/><path d="M2 2l20 20"/></svg>
                    </button>
                </div>

            </div>


            <button
                type="submit"
                class="admin-btn admin-login-button"
            >
                Masuk ke Panel
            </button>

        </form>


        <div class="admin-login-footer">
            Sasqia & Rian Wedding
        </div>

    </div>

</div>

<script>
    document.querySelectorAll('.password-toggle').forEach(function (button) {
        var input = document.getElementById(button.getAttribute('aria-controls'));
        button.addEventListener('click', function () {
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            button.setAttribute('aria-pressed', show ? 'true' : 'false');
            var label = show ? 'Sembunyikan password' : 'Tampilkan password';
            button.setAttribute('aria-label', label);
            button.title = label;
            input.focus();
        });
    });
</script>

@endsection