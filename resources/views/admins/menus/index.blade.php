@extends('admins.master')

@section('title','Menus')
@section('menus_active','active')

@section('content')
<div class="wrapper wrapper-content animated fadeInRight">
    <div class="sa-page-head">
        <div>
            <h2 class="sa-h2">Menus</h2>
            <p class="sa-muted">Create menus (Primary, Footer, …), then add items. Drag to sort on the edit screen.</p>
        </div>
    </div>

    <div class="sa-card">
        <h3>Add menu</h3>
        <form method="post" action="{{ route('admins.menus.store') }}" class="sa-inline-form">
            @csrf
            <div class="row">
                <div class="col-md-5">
                    <div class="sa-field">
                        <label>Name</label>
                        <input type="text" name="name" class="form-control" required placeholder="e.g. Primary">
                    </div>
                </div>
                <div class="col-md-5">
                    <div class="sa-field">
                        <label>Display location</label>
                        <select name="location" class="form-control">
                            <option value="">Unassigned</option>
                            @foreach($locations as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="col-md-2" style="display:flex;align-items:flex-end;">
                    <button class="sa-btn sa-btn-primary" type="submit">Create</button>
                </div>
            </div>
        </form>
    </div>

    <div class="sa-card" style="padding:0;overflow:hidden;">
        <div class="table-responsive">
            <table class="sa-table">
                <thead>
                <tr>
                    <th>Menu</th>
                    <th>Location</th>
                    <th>Items</th>
                    <th></th>
                </tr>
                </thead>
                <tbody>
                @forelse($menus as $menu)
                    <tr>
                        <td><strong>{{ $menu->name }}</strong></td>
                        <td>{{ $menu->location ? ($locations[$menu->location] ?? $menu->location) : '—' }}</td>
                        <td>{{ $menu->items()->count() }}</td>
                        <td style="white-space:nowrap;">
                            <a href="{{ route('admins.menus.edit', $menu->id) }}" class="sa-btn sa-btn-secondary">Edit items</a>
                            <a href="javascript:void(0)" data-href="{{ route('admins.menus.destroy', $menu->id) }}" class="sa-btn sa-btn-danger delete_record">Delete</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4">No menus yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
