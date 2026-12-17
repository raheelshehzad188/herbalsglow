<ul class="menu-tree" @if(empty($nested)) id="menuRoot" @endif>
    @forelse($nodes as $item)
        <li data-id="{{ $item->id }}">
            <div class="menu-item-row">
                <span class="handle" title="Drag">☰</span>
                <div class="summary" style="flex:1;">
                    <strong>{{ $item->title }}</strong>
                    <div class="meta">{{ $item->type }} · {{ $item->href }}</div>
                </div>
                <button type="button" class="sa-btn sa-btn-secondary" data-edit-toggle>Edit</button>
                <a href="javascript:void(0)" data-href="{{ route('admins.menus.items.destroy', [$menu->id, $item->id]) }}" class="sa-btn sa-btn-danger delete_record">Remove</a>
                <form class="inline-edit" method="post" action="{{ route('admins.menus.items.update', [$menu->id, $item->id]) }}">
                    @csrf
                    <div class="row">
                        <div class="col-md-4">
                            <input type="text" name="title" class="form-control" value="{{ $item->title }}" required>
                        </div>
                        <div class="col-md-3">
                            <select name="type" class="form-control js-item-type">
                                <option value="custom" {{ $item->type === 'custom' ? 'selected' : '' }}>Custom URL</option>
                                <option value="page" {{ $item->type === 'page' ? 'selected' : '' }}>Page</option>
                                <option value="category" {{ $item->type === 'category' ? 'selected' : '' }}>Category</option>
                                <option value="collection" {{ $item->type === 'collection' ? 'selected' : '' }}>Collection</option>
                            </select>
                        </div>
                        <div class="col-md-5">
                            <div class="menu-type-fields" data-type="{{ $item->type }}">
                                <div class="for-custom">
                                    <input type="text" name="url" class="form-control" value="{{ $item->url }}" placeholder="/shop">
                                </div>
                                <div class="for-page">
                                    <select name="page_id" class="form-control">
                                        @foreach($pages as $page)
                                            <option value="{{ $page->id }}" {{ (int)$item->type_id === (int)$page->id ? 'selected' : '' }}>{{ $page->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="for-category">
                                    <select name="category_id" class="form-control">
                                        @foreach($categories as $cat)
                                            <option value="{{ $cat->id }}" {{ (int)$item->type_id === (int)$cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="for-collection">
                                    <select name="collection_id" class="form-control">
                                        @foreach($collections as $col)
                                            <option value="{{ $col->id }}" {{ (int)$item->type_id === (int)$col->id ? 'selected' : '' }}>{{ $col->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div style="margin-top:8px;display:flex;gap:8px;align-items:center;">
                        <label><input type="checkbox" name="target" value="_blank" {{ $item->target === '_blank' ? 'checked' : '' }}> New tab</label>
                        <button class="sa-btn sa-btn-primary" type="submit">Update</button>
                    </div>
                </form>
            </div>
            @include('admins.menus._tree', ['nodes' => $item->child_nodes ?? [], 'nested' => true, 'menu' => $menu, 'pages' => $pages, 'categories' => $categories, 'collections' => $collections])
        </li>
    @empty
        @if(empty($nested))
            <li class="sa-muted" style="padding:12px;">No items yet. Add one on the left.</li>
        @endif
    @endforelse
</ul>
