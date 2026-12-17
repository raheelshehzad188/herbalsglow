@extends('admins.master')
@section('title','Staff')
@section('page_title','Staff')
@section('page_subtitle','Store admin accounts')
@section('admin','is-active')

@section('page_actions')
    <a class="sa-btn sa-btn-secondary sa-btn-sm" href="{{ route('admins.profile') }}">My profile</a>
    <button class="sa-btn sa-btn-primary sa-btn-sm" type="button" data-toggle="modal" data-target="#createAdminModal">Add admin</button>
@endsection

@section('content')
<div class="sa-card">
    @if(session('msg'))
        <div class="alert alert-{{ session('msg_type') == 'success' ? 'success' : 'danger' }}" style="margin-bottom:16px;">
            {{ session('msg') }}
        </div>
    @endif

    <div class="table-responsive">
        <table class="table table-striped table-bordered table-hover">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Updated</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($edit as $row)
                <tr>
                    <td>{{ $row->id }}</td>
                    <td>
                        <div style="display:flex;align-items:center;gap:8px;">
                            @php
                                $av = !empty($row->avatar) ? asset($row->avatar) : null;
                                $nm = $row->name ?: $row->email;
                                $lt = strtoupper(substr($nm, 0, 1));
                            @endphp
                            <span class="sa-user-avatar" style="width:28px;height:28px;{{ $av ? 'background:transparent;padding:0;overflow:hidden;' : '' }}">
                                @if($av)
                                    <img src="{{ $av }}" alt="" style="width:100%;height:100%;object-fit:cover;border-radius:50%;">
                                @else
                                    {{ $lt }}
                                @endif
                            </span>
                            {{ $row->name ?: '—' }}
                        </div>
                    </td>
                    <td>{{ $row->email }}</td>
                    <td>{{ optional($row->updated_at)->format('Y-m-d H:i') }}</td>
                    <td>
                        @if(Session::has('admin') && Session::get('admin')->id == $row->id)
                            <a href="{{ route('admins.profile') }}" class="btn btn-primary btn-sm">Edit profile</a>
                        @else
                            <button class="btn btn-warning btn-sm" type="button" onclick="editAdmin({{ $row->id }}, @json($row->name), @json($row->email))">Edit</button>
                            <a href="{{ route('admins.delete_admin', $row->id) }}" class="btn btn-danger btn-sm"
                               onclick="return confirm('Delete this admin?')">Delete</a>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="createAdminModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Create admin</h4>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form action="{{ route('admins.create_admin') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="form-group">
                        <label>Name</label>
                        <input type="text" class="form-control" name="name" required maxlength="120">
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" class="form-control" name="email" required>
                    </div>
                    <div class="form-group">
                        <label>Password</label>
                        <input type="password" class="form-control" name="password" required minlength="6">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="editAdminModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Edit admin</h4>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form action="{{ route('admins.update_admin') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="form-group">
                        <label>Name</label>
                        <input type="text" class="form-control" id="edit_name" name="name" required maxlength="120">
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" class="form-control" id="edit_email" name="email" required>
                    </div>
                    <div class="form-group">
                        <label>Password <small>(leave blank to keep)</small></label>
                        <input type="password" class="form-control" id="edit_password" name="password" minlength="6">
                    </div>
                    <input type="hidden" id="edit_id" name="id">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
window.editAdmin = function(id, name, email) {
    $('#edit_id').val(id);
    $('#edit_name').val(name || '');
    $('#edit_email').val(email || '');
    $('#edit_password').val('');
    $('#editAdminModal').modal('show');
};
</script>
@endpush
