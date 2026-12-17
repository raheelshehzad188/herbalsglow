@extends('admins.master')
@section('title', 'My profile')
@section('page_title', 'My profile')
@section('page_subtitle', 'Update your name, email, and profile photo')
@section('admin', 'is-active')

@section('content')
@php
    $me = $admin ?? Session::get('admin');
    $avatarUrl = !empty($me->avatar) ? asset($me->avatar) : null;
    $letter = strtoupper(substr($me->name ?: ($me->email ?? 'A'), 0, 1));
@endphp
<div class="sa-settings-wrap is-form">
    @if(session('msg'))
        <div class="sa-card" style="margin-bottom:16px;border-left:3px solid {{ session('msg_type') === 'success' ? '#008060' : '#d72c0d' }}">
            {{ session('msg') }}
        </div>
    @endif

    <div class="sa-card" style="margin-bottom:16px;display:flex;align-items:center;gap:16px;">
        <div class="sa-user-avatar" style="width:56px;height:56px;font-size:20px;overflow:hidden;">
            @if($avatarUrl)
                <img src="{{ $avatarUrl }}" alt="" style="width:100%;height:100%;object-fit:cover;display:block;">
            @else
                {{ $letter }}
            @endif
        </div>
        <div>
            <strong style="display:block;font-size:16px;">{{ $me->name ?: 'Admin' }}</strong>
            <span class="sa-muted">{{ $me->email }}</span>
        </div>
    </div>

    <form method="post" action="{{ route('admins.profile.update') }}" enctype="multipart/form-data">
        @csrf
        <div class="sa-card">
            <div class="sa-card-head">
                <h3>Profile details</h3>
                <small>Shown in the admin sidebar</small>
            </div>

            <div class="sa-field">
                <label>Display name</label>
                <input type="text" name="name" value="{{ old('name', $me->name ?? '') }}" required maxlength="120" placeholder="Your name">
            </div>

            <div class="sa-field">
                <label>Email</label>
                <input type="email" name="email" value="{{ old('email', $me->email ?? '') }}" required maxlength="190" placeholder="you@example.com" autocomplete="email">
                <small class="sa-muted">Used to sign in to the store admin.</small>
            </div>

            <div class="sa-field">
                <label>Profile photo</label>
                <input type="file" name="avatar" accept="image/jpeg,image/png,image/webp,image/gif">
                <small class="sa-muted">JPG, PNG, WEBP or GIF. Max 2MB. Leave empty to keep current photo.</small>
            </div>

            @if($avatarUrl)
            <div class="sa-field">
                <label class="sa-check" style="display:flex;align-items:center;gap:8px;">
                    <input type="checkbox" name="remove_avatar" value="1">
                    <span>Remove current photo</span>
                </label>
            </div>
            @endif

            <div class="sa-field">
                <label>New password <span class="sa-muted">(optional)</span></label>
                <input type="password" name="password" minlength="6" autocomplete="new-password" placeholder="Leave blank to keep current">
            </div>

            <div class="sa-field">
                <label>Confirm password</label>
                <input type="password" name="password_confirmation" minlength="6" autocomplete="new-password">
            </div>
        </div>

        <div class="sa-form-footer">
            <button type="submit" class="sa-btn sa-btn-primary">Save profile</button>
            <a href="{{ route('admins.admin') }}" class="sa-btn sa-btn-secondary">Staff list</a>
        </div>
    </form>
</div>
@endsection
