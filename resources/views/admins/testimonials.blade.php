@extends('admins.master')
@section('title', 'Testimonials')
@section('page_title', 'Homepage testimonials')
@section('page_subtitle', 'Quotes shown in What Our Customers Say')
@section('testimonials', 'is-active')

@section('content')
@php
    $isEdit = !empty($edit->id);
    $nameValue = old('customer_name', old('name', $edit->name ?? ''));
@endphp
<div class="sa-card" style="margin-bottom:16px;">
    <h3 style="margin:0 0 14px;">{{ $isEdit ? 'Edit testimonial' : 'Add testimonial' }}</h3>
    <form method="post"
          action="{{ $isEdit ? route('admins.testimonials', $edit->id) : route('admins.testimonials') }}"
          enctype="multipart/form-data"
          autocomplete="off">
        @csrf
        <input type="hidden" name="hidden_id" value="{{ $isEdit ? $edit->id : 0 }}">

        <div class="row">
            <div class="col-md-6">
                <div class="sa-field">
                    <label for="testimonial_name">Name <span style="color:#d72c0d;">*</span></label>
                    {{-- Use customer_name (not "name") — bare "name" is often dropped from multipart POST --}}
                    <input type="text" id="testimonial_name" class="form-control" name="customer_name" required maxlength="120"
                           value="{{ $nameValue }}" placeholder="Customer name">
                    <input type="hidden" name="name" id="testimonial_name_mirror" value="{{ $nameValue }}">
                </div>
                <div class="sa-field">
                    <label>City</label>
                    <input type="text" class="form-control" name="city" maxlength="120"
                           value="{{ old('city', $edit->city ?? '') }}" placeholder="Lahore">
                </div>
                <div class="sa-field">
                    <label>Stars (1–5)</label>
                    <select class="form-control" name="stars" style="max-width:160px;">
                        @for($s = 5; $s >= 1; $s--)
                            <option value="{{ $s }}" @if((int) old('stars', $edit->stars ?? 5) === $s) selected @endif>{{ $s }} star{{ $s === 1 ? '' : 's' }}</option>
                        @endfor
                    </select>
                </div>
            </div>
            <div class="col-md-6">
                <div class="sa-field">
                    <label>Sort</label>
                    <input type="number" class="form-control" name="sort" min="0"
                           value="{{ old('sort', $edit->sort ?? 0) }}">
                    <small class="sa-muted">Lower numbers show first</small>
                </div>
                <div class="sa-field">
                    <label>Status</label>
                    <select class="form-control" name="status" style="max-width:220px;">
                        <option value="1" @if((int) old('status', $edit->status ?? 1) === 1) selected @endif>Active</option>
                        <option value="0" @if((int) old('status', $edit->status ?? 1) === 0) selected @endif>Inactive</option>
                    </select>
                </div>
                <div class="sa-field">
                    <label>Photo</label>
                    <input type="file" name="image" class="form-control" accept="image/jpeg,image/png,image/webp,image/gif">
                    @if(!empty($edit->image))
                        <img src="{{ storefront_img($edit->image) }}" alt="" style="width:72px;height:72px;object-fit:cover;border-radius:50%;margin-top:8px;">
                    @endif
                </div>
            </div>
        </div>

        <div class="sa-field">
            <label>Quote</label>
            <textarea class="form-control" name="text" rows="4" maxlength="800">{{ old('text', $edit->text ?? '') }}</textarea>
        </div>

        <div style="display:flex;gap:8px;margin-top:12px;">
            <button class="sa-btn sa-btn-primary" type="submit">{{ $isEdit ? 'Update' : 'Create' }}</button>
            @if($isEdit)
                <a class="sa-btn sa-btn-secondary" href="{{ route('admins.testimonials') }}">Cancel</a>
            @endif
        </div>
    </form>
</div>

<div class="sa-card" style="padding:0;overflow:hidden;">
    <div class="table-responsive">
        <table class="sa-table dataTables-example">
            <thead>
                <tr>
                    <th width="70">Photo</th>
                    <th>Name</th>
                    <th>City</th>
                    <th>Quote</th>
                    <th width="80">Stars</th>
                    <th width="80">Sort</th>
                    <th width="90">Status</th>
                    <th width="160">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse(($items ?? []) as $item)
                    <tr>
                        <td>
                            @if($item->image)
                                <img src="{{ storefront_img($item->image) }}" alt="" style="width:48px;height:48px;object-fit:cover;border-radius:50%;">
                            @endif
                        </td>
                        <td>{{ $item->name }}</td>
                        <td>{{ $item->city }}</td>
                        <td>{{ \Illuminate\Support\Str::limit($item->text, 80) }}</td>
                        <td>{{ (int) $item->stars }}</td>
                        <td>{{ (int) $item->sort }}</td>
                        <td>{{ ((int) $item->status === 1) ? 'Active' : 'Inactive' }}</td>
                        <td>
                            <a href="{{ route('admins.testimonials', $item->id) }}" class="btn btn-warning btn-sm">Edit</a>
                            <a href="{{ url('/admin/testimonials/' . $item->id . '/delete') }}"
                               class="btn btn-danger btn-sm"
                               onclick="return confirm('Delete this testimonial?')">Delete</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-muted">No testimonials yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
  var input = document.getElementById('testimonial_name');
  var mirror = document.getElementById('testimonial_name_mirror');
  if (!input || !mirror) return;
  var sync = function () { mirror.value = input.value; };
  input.addEventListener('input', sync);
  input.addEventListener('change', sync);
  sync();
})();
</script>
@endpush
