@extends('admins.master')

@section('title','Edit menu')
@section('menus_active','active')

@push('styles')
<style>
.menu-layout { display:grid; grid-template-columns: 320px 1fr; gap:20px; }
@media (max-width: 991px) { .menu-layout { grid-template-columns: 1fr; } }
.menu-tree { list-style:none; margin:0; padding:0; min-height:40px; }
.menu-tree .menu-tree { margin-left:28px; margin-top:8px; }
.menu-item-row {
    display:flex; align-items:center; gap:10px;
    background:#fff; border:1px solid #e3e3e3; border-radius:10px;
    padding:10px 12px; margin-bottom:8px; cursor:grab;
}
.menu-item-row:active { cursor:grabbing; }
.menu-item-row .handle { color:#8c8c8c; font-size:16px; }
.menu-item-row .meta { color:#6d7175; font-size:12px; }
.menu-item-row form.inline-edit { display:none; width:100%; }
.menu-item-row.is-editing .summary { display:none; }
.menu-item-row.is-editing form.inline-edit { display:block; }
.sortable-ghost { opacity:.4; }
.menu-type-fields > div { display:none; }
.menu-type-fields[data-type="custom"] .for-custom,
.menu-type-fields[data-type="page"] .for-page,
.menu-type-fields[data-type="category"] .for-category,
.menu-type-fields[data-type="collection"] .for-collection { display:block; }
</style>
@endpush

@section('content')
<div class="wrapper wrapper-content animated fadeInRight">
    <div class="sa-page-head">
        <div>
            <h2 class="sa-h2">{{ $menu->name }}</h2>
            <p class="sa-muted">Add items, then drag to reorder. Drop under an item to nest (one level).</p>
        </div>
        <a href="{{ route('admins.menus') }}" class="sa-btn sa-btn-secondary">All menus</a>
    </div>

    <div class="sa-card">
        <form method="post" action="{{ route('admins.menus.update', $menu->id) }}">
            @csrf
            <div class="row">
                <div class="col-md-4">
                    <div class="sa-field">
                        <label>Name</label>
                        <input type="text" name="name" class="form-control" required value="{{ $menu->name }}">
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="sa-field">
                        <label>Display location</label>
                        <select name="location" class="form-control">
                            <option value="">Unassigned</option>
                            @foreach($locations as $key => $label)
                                <option value="{{ $key }}" {{ $menu->location === $key ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="sa-field">
                        <label>Status</label>
                        <label style="display:flex;gap:8px;align-items:center;margin-top:8px;">
                            <input type="checkbox" name="status" value="1" {{ (int)$menu->status === 1 ? 'checked' : '' }}> Active
                        </label>
                    </div>
                </div>
                <div class="col-md-2" style="display:flex;align-items:flex-end;">
                    <button class="sa-btn sa-btn-primary" type="submit">Save menu</button>
                </div>
            </div>
        </form>
    </div>

    <div class="menu-layout">
        <div class="sa-card">
            <h3>Add item</h3>
            <form method="post" action="{{ route('admins.menus.items.store', $menu->id) }}" id="addItemForm">
                @csrf
                <div class="sa-field">
                    <label>Title</label>
                    <input type="text" name="title" class="form-control" required>
                </div>
                <div class="sa-field">
                    <label>Link type</label>
                    <select name="type" class="form-control js-item-type">
                        <option value="custom">Custom URL</option>
                        <option value="page">Page</option>
                        <option value="category">Category</option>
                        <option value="collection">Collection</option>
                    </select>
                </div>
                <div class="menu-type-fields" data-type="custom">
                    <div class="sa-field for-custom">
                        <label>URL</label>
                        <input type="text" name="url" class="form-control" placeholder="/shop or https://…">
                    </div>
                    <div class="sa-field for-page">
                        <label>Page</label>
                        <select name="page_id" class="form-control">
                            <option value="">Select page</option>
                            @foreach($pages as $page)
                                <option value="{{ $page->id }}">{{ $page->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sa-field for-category">
                        <label>Category</label>
                        <select name="category_id" class="form-control">
                            <option value="">Select category</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sa-field for-collection">
                        <label>Collection</label>
                        <select name="collection_id" class="form-control">
                            <option value="">Select collection</option>
                            @foreach($collections as $col)
                                <option value="{{ $col->id }}">{{ $col->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="sa-field">
                    <label>Parent (optional)</label>
                    <select name="parent_id" class="form-control">
                        <option value="">Top level</option>
                        @foreach($parents as $p)
                            <option value="{{ $p->id }}">{{ $p->title }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sa-field">
                    <label><input type="checkbox" name="target" value="_blank"> Open in new tab</label>
                </div>
                <button class="sa-btn sa-btn-primary" type="submit">Add to menu</button>
            </form>
        </div>

        <div class="sa-card">
            <h3>Menu structure</h3>
            <p class="sa-muted" style="margin-top:0;">Drag the handle to sort. Sorting saves automatically.</p>
            @include('admins.menus._tree', ['nodes' => $tree, 'menu' => $menu, 'pages' => $pages, 'categories' => $categories, 'collections' => $collections, 'items' => $items])
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.2/Sortable.min.js"></script>
<script>
(function () {
  function bindType(select) {
    var wrap = select.closest('form').querySelector('.menu-type-fields');
    if (!wrap) return;
    wrap.setAttribute('data-type', select.value);
  }
  document.querySelectorAll('.js-item-type').forEach(function (el) {
    bindType(el);
    el.addEventListener('change', function () { bindType(el); });
  });

  document.querySelectorAll('[data-edit-toggle]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      btn.closest('.menu-item-row').classList.toggle('is-editing');
    });
  });

  var sortUrl = @json(route('admins.menus.items.sort', $menu->id));
  var token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

  function collect(list, parentId, acc) {
    Array.from(list.children).forEach(function (li, index) {
      var id = parseInt(li.getAttribute('data-id'), 10);
      if (!id) return;
      acc.push({ id: id, parent_id: parentId || 0, sort: index });
      var nested = li.querySelector(':scope > .menu-tree');
      if (nested) collect(nested, id, acc);
    });
  }

  function saveOrder() {
    var root = document.getElementById('menuRoot');
    var payload = [];
    collect(root, 0, payload);
    fetch(sortUrl, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': token,
        'Accept': 'application/json'
      },
      body: JSON.stringify({ items: payload })
    }).then(function (r) { return r.json(); }).then(function () {
      if (window.toastr) toastr.success('Order saved');
    }).catch(function () {
      if (window.toastr) toastr.error('Could not save order');
    });
  }

  function makeSortable(el) {
    new Sortable(el, {
      group: 'menu-items',
      handle: '.handle',
      animation: 150,
      fallbackOnBody: true,
      swapThreshold: 0.65,
      onEnd: saveOrder
    });
  }

  document.querySelectorAll('.menu-tree').forEach(makeSortable);
})();
</script>
@endpush
