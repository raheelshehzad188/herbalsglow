@extends('admins.master')
@section('title', 'FAQ')
@section('page_title', 'FAQ')
@section('page_subtitle', 'Store frequently asked questions')
@section('faq', 'is-active')

@section('content')
@php
    $isEdit = !empty($edit->id);
@endphp
<div class="sa-card" style="margin-bottom:16px;">
    @if(session('msg'))
        <div class="alert alert-{{ session('msg_type') === 'success' ? 'success' : 'danger' }}" style="margin-bottom:16px;">
            {{ session('msg') }}
        </div>
    @endif

    <h3 style="margin:0 0 14px;">{{ $isEdit ? 'Edit FAQ' : 'Create FAQ' }}</h3>
    <form method="post" action="{{ route('admins.faq') }}" id="faqForm">
        @csrf
        @if($isEdit)
            <input type="hidden" name="hidden_id" value="{{ $edit->id }}">
            <input type="hidden" name="id" value="{{ $edit->id }}">
        @endif

        <div class="form-group">
            <label>Question</label>
            <input type="text" class="form-control" name="question" required
                   value="{{ old('question', $edit->question ?? '') }}">
        </div>

        <div class="form-group">
            <label>Answer</label>
            <textarea class="form-control summernote" name="answer" id="answer" rows="8">{{ old('answer', $edit->answer ?? '') }}</textarea>
        </div>

        <div class="form-group">
            <label>Status</label>
            <select class="form-control" name="status" style="max-width:220px;">
                <option value="1" @if((int) old('status', $edit->status ?? 1) === 1) selected @endif>Active</option>
                <option value="0" @if((int) old('status', $edit->status ?? 1) === 0) selected @endif>Inactive</option>
            </select>
        </div>

        <div style="display:flex;gap:8px;margin-top:12px;">
            <button class="sa-btn sa-btn-primary" type="submit">{{ $isEdit ? 'Update FAQ' : 'Create FAQ' }}</button>
            @if($isEdit)
                <a class="sa-btn sa-btn-secondary" href="{{ route('admins.faq') }}">Cancel</a>
            @endif
        </div>
    </form>
</div>

<div class="sa-card">
    <h3 style="margin:0 0 14px;">FAQ list</h3>
    <div class="table-responsive">
        <table class="table table-striped table-bordered table-hover dataTables-example">
            <thead>
                <tr>
                    <th width="60">#</th>
                    <th>Question</th>
                    <th width="90">Status</th>
                    <th width="160">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse(($sliders ?? []) as $i => $item)
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td>{{ $item->question }}</td>
                        <td>{{ ((int) ($item->status ?? 1) === 1) ? 'Active' : 'Inactive' }}</td>
                        <td>
                            <a href="{{ route('admins.faq', $item->id) }}" class="btn btn-warning btn-sm">Edit</a>
                            <a href="{{ url('/admin/faq/' . $item->id . '/delete') }}"
                               class="btn btn-danger btn-sm"
                               onclick="return confirm('Delete this FAQ?')">Delete</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="text-muted">No FAQs yet. Create one above.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function () {
    $('#faqForm').on('submit', function () {
        if ($('#answer').data('summernote')) {
            if ($('#answer').summernote('codeview.isActivated')) {
                $('#answer').summernote('codeview.deactivate');
            }
            $('#answer').val($('#answer').summernote('code'));
        }
        return true;
    });
});
</script>
@endpush
