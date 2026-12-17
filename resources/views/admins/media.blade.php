@extends('admins.master')

@section('title', 'Media')
@section('page_title', 'Social media links')
@section('page_subtitle', 'Icons and profile links shown on the storefront')
@section('media', 'is-active')

@php
    $isEdit = !empty($edit->id);
@endphp

@section('content')
<div class="sa-card" style="margin-bottom:16px;">
    <h3 style="margin:0 0 14px;">{{ $isEdit ? 'Edit media link' : 'Add media link' }}</h3>
    <form method="post" autocomplete="off" action="{{ $isEdit ? route('admins.media', $edit->id) : route('admins.media') }}">
        @csrf
        <input type="hidden" name="hidden_id" value="{{ $isEdit ? $edit->id : 0 }}">

        <div class="row">
            <div class="col-md-4">
                <div class="sa-field">
                    <label>Name <span style="color:#d72c0d;">*</span></label>
                    <input type="text" class="form-control" name="name" required
                           value="{{ old('name', $edit->name ?? '') }}" placeholder="Facebook">
                </div>
            </div>
            <div class="col-md-4">
                <div class="sa-field">
                    <label>Icon class / code</label>
                    <input type="text" class="form-control" name="icon"
                           value="{{ old('icon', $edit->icon ?? '') }}" placeholder="fa fa-facebook">
                </div>
            </div>
            <div class="col-md-4">
                <div class="sa-field">
                    <label>Link</label>
                    <input type="text" class="form-control" name="link"
                           value="{{ old('link', $edit->link ?? '') }}" placeholder="https://">
                </div>
            </div>
        </div>

        <div style="display:flex;gap:8px;margin-top:8px;">
            <button class="sa-btn sa-btn-primary" type="submit">{{ $isEdit ? 'Update' : 'Save' }}</button>
            @if($isEdit)
                <a class="sa-btn sa-btn-secondary" href="{{ route('admins.media') }}">Cancel</a>
            @endif
        </div>
    </form>
</div>

<div class="sa-card" style="padding:0;overflow:hidden;">
    <div class="table-responsive">
        <table class="sa-table dataTables-example">
            <thead>
            <tr>
                <th width="60">#</th>
                <th>Name</th>
                <th>Icon</th>
                <th>Link</th>
                <th width="140">Created</th>
                <th width="160">Action</th>
            </tr>
            </thead>
            <tbody>
            @php $sr = 1; @endphp
            @forelse(($categories ?? []) as $item)
                <tr>
                    <td>{{ $sr++ }}</td>
                    <td><strong>{{ $item->name }}</strong></td>
                    <td>{{ $item->icon }}</td>
                    <td>
                        @if(!empty($item->link))
                            <a href="{{ $item->link }}" target="_blank" rel="noopener">{{ \Illuminate\Support\Str::limit($item->link, 40) }}</a>
                        @else
                            <span class="sa-muted">—</span>
                        @endif
                    </td>
                    <td>{{ $item->created_at ? \Carbon\Carbon::parse($item->created_at)->diffForHumans() : '—' }}</td>
                    <td style="white-space:nowrap;">
                        <a href="{{ route('admins.media', $item->id) }}" class="sa-btn sa-btn-secondary">Edit</a>
                        <a href="javascript:void(0)" data-href="{{ url('/admin/media/'.$item->id.'/delete') }}" class="sa-btn sa-btn-danger delete_record">Delete</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="sa-muted">No media links yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
