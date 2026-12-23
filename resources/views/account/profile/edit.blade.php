@extends('layouts.panel', ['title' => 'My profile'])

@section('content')
@php
    $profileErrors = $errors->updateProfile;
    $passwordErrors = $errors->updatePassword;
@endphp

<header style="margin-bottom: 32px;">
    <h1 style="font-size: 32px; margin: 0 0 8px;">My profile</h1>
    <p style="color: var(--slate-600);">View and update your personal information and password.</p>
</header>

<div style="display: grid; gap: 32px; max-width: 760px;">
    <section class="card-light">
        <h2 style="font-size: 22px; margin: 0 0 20px;">Personal information</h2>

        @if ($profileErrors->any())
            <div role="alert" style="background: #FEEBEE; color: #C62828; padding: 14px 18px; border-radius: 4px; margin-bottom: 20px; border-left: 4px solid #E53935;">
                Please check the highlighted fields and try again.
            </div>
        @endif

        <form method="POST" action="{{ route('account.profile.update') }}" style="display: grid; gap: 18px;">
            @csrf
            @method('PUT')

            <div>
                <label class="field-label" for="name">Full name</label>
                <input class="field-light" id="name" name="name" value="{{ old('name', $user->name) }}" required autocomplete="name">
                @if ($profileErrors->has('name'))<p class="error-text">{{ $profileErrors->first('name') }}</p>@endif
            </div>

            <div>
                <label class="field-label" for="email">Email address</label>
                <input class="field-light" id="email" type="email" value="{{ $user->email }}" disabled style="background: var(--ivory-100); color: var(--slate-600); cursor: not-allowed;">
                <p style="font-size: 13px; color: var(--slate-600); margin-top: 6px;">Email address cannot be changed.</p>
            </div>

            <div>
                <label class="field-label" for="phone">Phone number</label>
                <input class="field-light" id="phone" name="phone" type="tel" value="{{ old('phone', $user->phone) }}" autocomplete="tel">
                @if ($profileErrors->has('phone'))<p class="error-text">{{ $profileErrors->first('phone') }}</p>@endif
            </div>

            <div>
                <label class="field-label" for="date_of_birth">Date of birth</label>
                <input class="field-light" id="date_of_birth" name="date_of_birth" type="date" value="{{ old('date_of_birth', $user->date_of_birth?->format('Y-m-d')) }}" autocomplete="bday">
                @if ($profileErrors->has('date_of_birth'))<p class="error-text">{{ $profileErrors->first('date_of_birth') }}</p>@endif
            </div>

            <div>
                <label class="field-label" for="address_line_1">Address line 1</label>
                <input class="field-light" id="address_line_1" name="address_line_1" value="{{ old('address_line_1', $user->address_line_1) }}" autocomplete="address-line1">
                @if ($profileErrors->has('address_line_1'))<p class="error-text">{{ $profileErrors->first('address_line_1') }}</p>@endif
            </div>

            <div>
                <label class="field-label" for="address_line_2">Address line 2</label>
                <input class="field-light" id="address_line_2" name="address_line_2" value="{{ old('address_line_2', $user->address_line_2) }}" autocomplete="address-line2">
                @if ($profileErrors->has('address_line_2'))<p class="error-text">{{ $profileErrors->first('address_line_2') }}</p>@endif
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 18px;">
                <div>
                    <label class="field-label" for="city">Town / city</label>
                    <input class="field-light" id="city" name="city" value="{{ old('city', $user->city) }}" autocomplete="address-level2">
                    @if ($profileErrors->has('city'))<p class="error-text">{{ $profileErrors->first('city') }}</p>@endif
                </div>
                <div>
                    <label class="field-label" for="postcode">Postcode</label>
                    <input class="field-light" id="postcode" name="postcode" value="{{ old('postcode', $user->postcode) }}" autocomplete="postal-code">
                    @if ($profileErrors->has('postcode'))<p class="error-text">{{ $profileErrors->first('postcode') }}</p>@endif
                </div>
            </div>

            <div>
                <button type="submit" class="btn btn-navy">Save changes</button>
            </div>
        </form>
    </section>

    <section class="card-light">
        <h2 style="font-size: 22px; margin: 0 0 20px;">Change password</h2>

        <form method="POST" action="{{ route('account.profile.password') }}" style="display: grid; gap: 18px;">
            @csrf
            @method('PUT')

            <div>
                <label class="field-label" for="current_password">Current password</label>
                <input class="field-light" id="current_password" name="current_password" type="password" required autocomplete="current-password">
                @if ($passwordErrors->has('current_password'))<p class="error-text">{{ $passwordErrors->first('current_password') }}</p>@endif
            </div>

            <div>
                <label class="field-label" for="password">New password</label>
                <input class="field-light" id="password" name="password" type="password" required autocomplete="new-password">
                @if ($passwordErrors->has('password'))<p class="error-text">{{ $passwordErrors->first('password') }}</p>@endif
                <p style="font-size: 13px; color: var(--slate-600); margin-top: 6px;">At least 8 characters</p>
            </div>

            <div>
                <label class="field-label" for="password_confirmation">Confirm new password</label>
                <input class="field-light" id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password">
            </div>

            <div>
                <button type="submit" class="btn btn-navy">Update password</button>
            </div>
        </form>
    </section>
</div>
@endsection
