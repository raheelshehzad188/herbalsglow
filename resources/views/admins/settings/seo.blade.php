@extends('admins.master')
@section('title', 'SEO')
@section('page_title', 'SEO & tracking')
@section('page_subtitle', 'Search listing defaults and tracking scripts')
@section('setting', 'active')

@section('content')
<div class="sa-settings-wrap is-form">
<a class="sa-back-link" href="{{ route('admins.setting') }}">&larr; Settings</a>

<form method="post" action="{{ route('admins.setting.section', 'seo') }}">
    @csrf
    @if(!empty($edit->id))
        <input type="hidden" name="hidden_id" value="{{ $edit->id }}">
    @endif

    <div class="sa-card">
        <div class="sa-card-head">
            <h3>Search engine listing</h3>
        </div>
        <div class="sa-field">
            <label>SEO title</label>
            <input type="text" name="title" value="{{ $edit->title ?? '' }}">
        </div>
        <div class="sa-field">
            <label>SEO description</label>
            <input type="text" name="description" value="{{ $edit->description ?? '' }}">
        </div>
        <div class="sa-field">
            <label>SEO keywords</label>
            <input type="text" name="keywords" value="{{ $edit->keywords ?? '' }}">
        </div>
    </div>

    <div class="sa-card">
        <div class="sa-card-head">
            <h3>Head scripts</h3>
            <small>Google Analytics, Meta Pixel, etc.</small>
        </div>
        <div class="sa-field">
            <label>Scripts for &lt;head&gt;</label>
            <textarea name="head_scripts" rows="10" placeholder="Paste tracking scripts here">{{ $edit->head_scripts ?? '' }}</textarea>
        </div>
    </div>

    <div class="sa-form-footer">
        <button type="submit" class="sa-btn sa-btn-primary">Save</button>
        <a href="{{ route('admins.setting') }}" class="sa-btn sa-btn-secondary">Cancel</a>
    </div>
</form>
</div>
@endsection
