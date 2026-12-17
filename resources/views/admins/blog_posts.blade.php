@extends('admins.master')

@section('title','Blog')
@section('page_title', 'Blog posts')
@section('page_subtitle', 'Create and edit store blog articles')
@section('blog_active','is-active')

@php
    $isEdit = !empty($edit->id);
    $editTitle = old('title_english', $edit->title_english ?? $edit->title ?? '');
    $editBody = old('description', $edit->description_english ?? $edit->content ?? '');
    $editSeoTitle = old('title', $edit->title ?? $editTitle);
    $editSeoDesc = old('seo_des', $edit->description ?? '');
    $editSeoKey = old('seo_key', $edit->keywords ?? '');
    $editImage = $edit->image ?? null;
    $editCategoryId = old('category', $edit->category_id ?? null);
    $editStatus = (int) old('status', $edit->status ?? 1);
@endphp

@section('content')
<div class="sa-page-head">
    <div>
        <h2 class="sa-h2">{{ $isEdit ? 'Edit blog post' : 'Add blog post' }}</h2>
        <p class="sa-muted">Image and SEO are optional. Title is required.</p>
    </div>
</div>

<div class="sa-card" style="margin-bottom:16px;">
    <form method="post" enctype="multipart/form-data" autocomplete="off"
          action="{{ $isEdit ? route('admins.blog', $edit->id) : route('admins.blog') }}"
          id="blog_post_form">
        @csrf
        <input type="hidden" name="hidden_id" value="{{ $isEdit ? $edit->id : 0 }}">

        <div class="row">
            <div class="col-md-8">
                <div class="sa-field">
                    <label for="title_english">Title <span style="color:#d72c0d;">*</span></label>
                    <input type="text" id="title_english" required name="title_english" value="{{ $editTitle }}" class="form-control" placeholder="Post title">
                </div>
                <div class="sa-field">
                    <label>Content</label>
                    <textarea class="summernote" name="description" id="description" rows="8">{{ $editBody }}</textarea>
                </div>
            </div>
            <div class="col-md-4">
                <div class="sa-field">
                    <label>Featured image</label>
                    <input type="file" onchange="readURL(this);" accept="image/png,image/gif,image/jpeg,image/webp" class="form-control" name="image">
                    <small class="sa-muted">Optional. JPG, PNG, WEBP or GIF.</small>
                    <img src="{{ $editImage ? asset($editImage) : '' }}" alt="" style="{{ $editImage ? 'width:100px;margin-top:8px;' : 'display:none;width:100px;margin-top:8px;' }}">
                </div>
                <div class="sa-field">
                    <label>Category</label>
                    @php $cate = \Illuminate\Support\Facades\DB::table('post_categories')->orderBy('id')->get(); @endphp
                    <select name="category" class="form-control">
                        <option value="">— None —</option>
                        @foreach($cate as $v)
                            @php $catLabel = $v->title_english ?? $v->name ?? $v->slug ?? ('Category #'.$v->id); @endphp
                            <option value="{{ $v->id }}" {{ (string) $editCategoryId === (string) $v->id ? 'selected' : '' }}>{{ $catLabel }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sa-field">
                    <label>Status</label>
                    <select name="status" class="form-control">
                        <option value="1" @if($editStatus === 1) selected @endif>Active</option>
                        <option value="0" @if($editStatus === 0) selected @endif>Inactive</option>
                    </select>
                </div>
                <div class="sa-field">
                    <label>SEO title</label>
                    <input type="text" name="title" value="{{ $editSeoTitle }}" class="form-control" placeholder="Auto-fills from title">
                </div>
                <div class="sa-field">
                    <label>SEO description</label>
                    <input type="text" name="seo_des" value="{{ $editSeoDesc }}" class="form-control" placeholder="Optional">
                </div>
                <div class="sa-field">
                    <label>SEO keywords</label>
                    <input type="text" name="seo_key" value="{{ $editSeoKey }}" class="form-control" placeholder="Optional">
                </div>
            </div>
        </div>

        <div style="display:flex;gap:8px;margin-top:8px;">
            <button class="sa-btn sa-btn-primary" type="submit">{{ $isEdit ? 'Update post' : 'Save post' }}</button>
            @if($isEdit)
                <a class="sa-btn sa-btn-secondary" href="{{ route('admins.blog') }}">Cancel</a>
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
                <th>Title</th>
                <th width="160">Created</th>
                <th width="160">Action</th>
            </tr>
            </thead>
            <tbody>
            @php $sr = 1; @endphp
            @forelse ($categories as $item)
                @php $rowTitle = $item->title_english ?? $item->title ?? $item->slug ?? ('Post #'.$item->id); @endphp
                <tr>
                    <td>{{ $sr++ }}</td>
                    <td><strong>{{ $rowTitle }}</strong></td>
                    <td>{{ $item->created_at ? \Carbon\Carbon::parse($item->created_at)->diffForHumans() : '—' }}</td>
                    <td style="white-space:nowrap;">
                        <a href="{{ route('admins.blog', $item->id) }}" class="sa-btn sa-btn-secondary">Edit</a>
                        <a href="javascript:void(0)" data-href="{{ url('/admin/blog/'.$item->id.'/delete') }}" class="sa-btn sa-btn-danger delete_record">Delete</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="sa-muted">No blog posts yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
function readURL(input) {
    if (input.files && input.files[0]) {
        var reader = new FileReader();
        reader.onload = function (e) {
            $(input).siblings('img').attr('src', e.target.result).show();
        };
        reader.readAsDataURL(input.files[0]);
    }
}
$(document).on('submit', '#blog_post_form', function () {
    var $desc = $('#description');
    if ($desc.length && $desc.next('.note-editor').length) {
        $desc.val($desc.summernote('code'));
    }
    return true;
});
</script>
@endpush
