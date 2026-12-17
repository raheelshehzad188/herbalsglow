@extends('admins.master')

@section('title','Collections')
@section('collection_active','active')

@section('content')
<div class="wrapper wrapper-content animated fadeInRight">
    <div class="sa-page-head">
        <div>
            <h2 class="sa-h2">Collections</h2>
            <p class="sa-muted">Shopify-style collections for this store. Import from Admin → Import data → Import collections.</p>
        </div>
    </div>

    <div class="sa-card">
        <h3>{{ isset($edit->id) ? 'Edit collection' : 'Add collection' }}</h3>
        <form role="form" autocomplete="off" method="post" enctype="multipart/form-data">
            @csrf
            <div class="row">
                <div class="col-md-6">
                    <div class="sa-field">
                        <label>Title</label>
                        <input type="text" required name="name" value="{{ $edit->name ?? '' }}" class="form-control">
                    </div>
                    <div class="sa-field">
                        <label>Sort order</label>
                        <input type="number" name="sort" value="{{ $edit->sort ?? 0 }}" class="form-control" min="0">
                    </div>
                    <div class="sa-field">
                        <label>Home page sort</label>
                        <input type="number" name="home_sort" value="{{ $edit->home_sort ?? 0 }}" class="form-control" min="0">
                    </div>
                    <div class="sa-field">
                        <label>Featured image</label>
                        <input type="file" onchange="readURL(this);" @if(empty($edit->id)) required @endif accept="image/png, image/gif, image/jpeg, image/webp" class="form-control" name="image_one">
                        <img src="{{ !empty($edit->image) ? asset($edit->image) : '' }}" alt="" @if(empty($edit->image)) style="display:none;width:100px;margin-top:8px;" @else style="width:100px;margin-top:8px;" @endif>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="sa-field">
                        <label>Status</label>
                        <select name="status" class="form-control" required>
                            <option value="1" @if(($edit->status ?? 1) == 1) selected @endif>Active</option>
                            <option value="0" @if(isset($edit->status) && (int)$edit->status === 0) selected @endif>Inactive</option>
                        </select>
                    </div>
                    <div class="sa-field">
                        <label class="sa-check" style="display:flex;align-items:center;gap:8px;margin-top:28px;">
                            <input type="checkbox" name="show_on_home" value="1" @if(!empty($edit->show_on_home)) checked @endif>
                            Show on home
                        </label>
                    </div>
                    <div class="sa-field">
                        <label>Description</label>
                        <textarea class="form-control" name="short_description" rows="5">{{ $edit->short_description ?? '' }}</textarea>
                    </div>
                </div>
            </div>
            @error('name')
            <span class="help-block m-b-none text-danger">{{ $message }}</span>
            @enderror
            @if(isset($edit->id))
            <input type="hidden" name="hidden_id" value="{{ $edit->id }}">
            @endif
            <button class="sa-btn sa-btn-primary" type="submit">Save collection</button>
            @if(isset($edit->id))
            <a href="{{ route('admins.collection') }}" class="sa-btn sa-btn-secondary">Cancel</a>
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
                    <th>Collection</th>
                    <th>Slug</th>
                    <th>Sort</th>
                    <th>Home</th>
                    <th>Created</th>
                    <th></th>
                </tr>
                </thead>
                <tbody>
                @php $sr = 1; @endphp
                @foreach ($collections as $item)
                    <tr>
                        <td>{{ $sr++ }}</td>
                        <td>
                            @if($item->image)
                                <img src="{{ asset($item->image) }}" style="width:44px;height:44px;object-fit:cover;border-radius:8px;">
                            @endif
                        </td>
                        <td><strong>{{ $item->name }}</strong></td>
                        <td><code>{{ $item->slug }}</code></td>
                        <td>{{ $item->sort ?? 0 }}</td>
                        <td>{{ !empty($item->show_on_home) ? 'Yes' : '—' }}</td>
                        <td>{{ $item->created_at ? \Carbon\Carbon::parse($item->created_at)->diffForHumans() : '—' }}</td>
                        <td style="white-space:nowrap;">
                            <a href="{{ route('admins.collection') }}/{{ $item->id }}" class="sa-btn sa-btn-secondary">Edit</a>
                            <a href="javascript:void(0)" data-href="{{ route('admins.collection') }}/{{ $item->id }}/delete" class="sa-btn sa-btn-danger delete_record">Delete</a>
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
            $(input).next('img').attr('src', e.target.result).show();
        };
        reader.readAsDataURL(input.files[0]);
    }
}
</script>
@endpush
