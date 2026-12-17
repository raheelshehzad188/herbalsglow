@extends('admins.master')
@section('title', 'Social media')
@section('page_title', 'Social media')
@section('page_subtitle', 'Links shown in your storefront footer and header')
@section('setting', 'active')

@section('content')
<div class="sa-settings-wrap is-form">
<a class="sa-back-link" href="{{ route('admins.setting') }}">&larr; Settings</a>

<form method="post" action="{{ route('admins.setting.section', 'social') }}">
    @csrf
    @if(!empty($edit->id))
        <input type="hidden" name="hidden_id" value="{{ $edit->id }}">
    @endif

    <div class="sa-card">
        <div class="sa-card-head">
            <h3>Social links</h3>
        </div>
        <div class="sa-form-grid sa-form-grid-2">
            @foreach([
                ['instagram', 'Instagram'],
                ['facebook', 'Facebook'],
                ['twitter', 'Twitter / X'],
                ['tiktok', 'TikTok'],
                ['pinterest', 'Pinterest'],
                ['youtube', 'YouTube'],
            ] as [$name, $label])
            <div class="sa-field">
                <label>{{ $label }}</label>
                <input type="text" name="{{ $name }}" value="{{ $edit->{$name} ?? '' }}" placeholder="https://">
            </div>
            @endforeach
        </div>
    </div>

    <div class="sa-form-footer">
        <button type="submit" class="sa-btn sa-btn-primary">Save</button>
        <a href="{{ route('admins.setting') }}" class="sa-btn sa-btn-secondary">Cancel</a>
    </div>
</form>
</div>
@endsection
