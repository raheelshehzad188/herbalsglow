@extends('admins.master')

@section('title','Category')
@section('category_active','active')
@section('category_child_1_active','active')
@section('category_active_c1','collapse in')

@section('content')
@php
    $isEdit = !empty($edit->id);
    $nameValue = old('category_name', old('name', $edit->name ?? ''));
@endphp
<div class="wrapper wrapper-content animated fadeInRight">
    <div class="sa-page-head">
        <div>
            <h2 class="sa-h2">Categories</h2>
            <p class="sa-muted">Organize products for this store. Image and SEO are optional.</p>
        </div>
    </div>

    <div class="sa-card">
        <h3>{{ $isEdit ? 'Edit category' : 'Add category' }}</h3>
        <form role="form" autocomplete="off" method="post" enctype="multipart/form-data"
              action="{{ $isEdit ? route('admins.category', $edit->id) : route('admins.category') }}">
            @csrf
            <input type="hidden" name="hidden_id" value="{{ $isEdit ? $edit->id : 0 }}">
            <div class="row">
                <div class="col-md-6">
                    <div class="sa-field">
                        <label for="category_name">Title <span style="color:#d72c0d;">*</span></label>
                        <input type="text" id="category_name" required name="category_name" value="{{ $nameValue }}" class="form-control" placeholder="e.g. Hair Color Cream">
                    </div>
                    <div class="sa-field">
                        <label>Sort order</label>
                        <input type="number" name="sort" value="{{ old('sort', $edit->sort ?? 0) }}" class="form-control" min="0">
                        <small>Lower numbers appear first</small>
                    </div>
                    <div class="sa-field">
                        <label>Home page sort</label>
                        <input type="number" name="home_sort" value="{{ old('home_sort', $edit->home_sort ?? 0) }}" class="form-control" min="0">
                    </div>
                    <div class="sa-field">
                        <label>Featured image</label>
                        <input type="file" onchange="readURL(this);" accept="image/png,image/gif,image/jpeg,image/webp" class="form-control" name="image_one">
                        <small class="sa-muted">Optional. JPG, PNG, WEBP or GIF.</small>
                        <img src="{{ !empty($edit->image) ? img_url($edit->image) : '' }}" alt="" @if(empty($edit->image)) style="display:none;width:100px;margin-top:8px;" @else style="width:100px;margin-top:8px;" @endif>
                    </div>
                    <div class="sa-field">
                        <label class="sa-flag" style="display:inline-flex;align-items:center;gap:8px;margin:0;">
                            <input type="checkbox" name="show_on_home" value="1"
                                {{ (int) old('show_on_home', $edit->show_on_home ?? 0) === 1 ? 'checked' : '' }}>
                            Show on homepage
                        </label>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="sa-field">
                        <label>SEO title</label>
                        <input type="text" class="form-control" value="{{ old('stitle', $seo->title ?? '') }}" name="stitle" placeholder="Auto-fills from title if empty">
                    </div>
                    <div class="sa-field">
                        <label>SEO description</label>
                        <input type="text" class="form-control" value="{{ old('sdescription', $seo->description ?? '') }}" name="sdescription" placeholder="Optional">
                    </div>
                    <div class="sa-field">
                        <label>SEO keywords</label>
                        <input type="text" class="form-control" value="{{ old('skeywords', $seo->keywords ?? '') }}" name="skeywords" placeholder="Optional">
                    </div>
                    <div class="sa-field">
                        <label>Status</label>
                        <select name="status" class="form-control" required>
                            <option value="1" @if((int) old('status', $edit->status ?? 1) === 1) selected @endif>Active</option>
                            <option value="0" @if((int) old('status', $edit->status ?? 1) === 0) selected @endif>Inactive</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="sa-field">
                <label>Description</label>
                <textarea class="summernote form-control" name="short_description" id="short_description" style="height:200px">{{ old('short_description', $edit->short_description ?? '') }}</textarea>
            </div>
            @error('name')
            <span class="help-block m-b-none text-danger">{{$message}}</span>
            @enderror
            <button class="sa-btn sa-btn-primary" type="submit">Save category</button>
            @if($isEdit)
            <a href="{{ route('admins.category') }}" class="sa-btn sa-btn-secondary">Cancel</a>
            @endif
        </form>
    </div>

    <div class="sa-card" style="padding:0;overflow:hidden;">
        <div class="table-responsive">
            <table class="sa-table dataTables-example">
                <thead>
                <tr>
                    <th>#</th>
                    <th>Image</th>
                    <th>Category</th>
                    <th>Sort</th>
                    <th>Home</th>
                    <th>Created</th>
                    <th>Show on home</th>
                    <th></th>
                </tr>
                </thead>
                <tbody>
                @php $sr=1; @endphp
                @foreach ($categories as $item)
                    <tr>
                        <td>{{$sr++}}</td>
                        <td>
                            @if(!empty($item->image))
                                <img src="{{ img_url($item->image) }}" style="width:44px;height:44px;object-fit:cover;border-radius:8px;" alt="">
                            @else
                                <span class="sa-muted">—</span>
                            @endif
                        </td>
                        <td><strong>{{$item->name}}</strong></td>
                        <td>{{$item->sort ?? 0}}</td>
                        <td>{{$item->home_sort ?? 0}}</td>
                        <td>{{\Carbon\Carbon::parse($item->created_at)->diffForHumans()}}</td>
                        <td>
                            <div class="switch">
                                <div class="onoffswitch">
                                    <input type="checkbox" name="product_status" data-id="{{$item->id}}" <?php echo $item->show_on_home==1 ? 'checked' : null; ?> class="onoffswitch-checkbox" id="example-{{$item->id}}">
                                    <label class="onoffswitch-label" for="example-{{$item->id}}">
                                        <span class="onoffswitch-inner"></span>
                                        <span class="onoffswitch-switch"></span>
                                    </label>
                                </div>
                            </div>
                        </td>
                        <td style="white-space:nowrap;">
                            <a href="{{route('admins.category')}}/{{$item->id}}" class="sa-btn sa-btn-secondary">Edit</a>
                            <a href="javascript:void(0)" data-href="{{route('admins.category')}}/{{$item->id}}/{{'delete'}}" class="sa-btn sa-btn-danger delete_record">Delete</a>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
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
function updateStatus(status,product_id) {
    if(product_id>0){
        $.ajax({
            headers: {'X-CSRF-TOKEN': "{{csrf_token()}}"},
            url : "{{route('admins.show_on_home')}}",
            type : "POST",
            data : { product_id : product_id, Status : status },
            success : function(response){ showToastr(response.msg,response.msg_type); }
        });
    }
}
$(document).ready(function(){
    $('input[name="product_status"]').change(function(){
        updateStatus($(this).is(':checked') ? 1 : 0, $(this).data('id'));
    });
});
</script>
@endpush
