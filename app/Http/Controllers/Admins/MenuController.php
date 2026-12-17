<?php

namespace App\Http\Controllers\Admins;

use App\Http\Controllers\Controller;
use App\Models\Admins\Category;
use App\Models\Admins\Collection;
use App\Models\Admins\Menu;
use App\Models\Admins\MenuItem;
use App\Models\Admins\Pages;
use App\Support\StoreContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class MenuController extends Controller
{
    public static function locations(): array
    {
        return [
            'primary' => 'Primary (header)',
            'top_bar' => 'Top bar',
            'footer' => 'Footer column 1',
            'footer_2' => 'Footer column 2',
            'footer_3' => 'Footer column 3',
        ];
    }

    protected function assertMenu(?Menu $menu): Menu
    {
        if (!$menu) {
            abort(404);
        }
        $storeId = StoreContext::id();
        if ($storeId && (int) ($menu->store_id ?? 0) && (int) $menu->store_id !== (int) $storeId) {
            abort(403, 'This record belongs to another store.');
        }
        return $menu;
    }

    public function index()
    {
        $this->ensureDefaults();
        $menus = Menu::orderBy('id')->get();
        $locations = self::locations();
        return view('admins.menus.index', compact('menus', 'locations'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:120',
            'location' => 'nullable|string|max:64',
        ]);

        $location = $this->normalizeLocation($request->location);
        $this->clearLocation($location);

        $menu = new Menu();
        $menu->name = $request->name;
        $menu->location = $location;
        $menu->status = 1;
        $menu->save();

        return redirect()->route('admins.menus.edit', $menu->id)->with([
            'msg' => 'Menu created. Add items below.',
            'msg_type' => 'success',
        ]);
    }

    public function edit($id)
    {
        $menu = $this->assertMenu(Menu::find($id));
        $items = $menu->items()->get();
        $tree = $this->nest($items);
        $pages = Schema::hasTable('pages') ? Pages::orderBy('name')->get(['id', 'name', 'slug', 'route']) : collect();
        $categories = Schema::hasTable('categories') ? Category::orderBy('name')->get(['id', 'name', 'slug']) : collect();
        $collections = Schema::hasTable('collections') ? Collection::orderBy('name')->get(['id', 'name', 'slug']) : collect();
        $locations = self::locations();
        $parents = $items->filter(function ($item) {
            return empty($item->parent_id);
        });

        return view('admins.menus.edit', compact(
            'menu', 'tree', 'items', 'pages', 'categories', 'collections', 'locations', 'parents'
        ));
    }

    public function update(Request $request, $id)
    {
        $menu = $this->assertMenu(Menu::find($id));
        $request->validate([
            'name' => 'required|string|max:120',
            'location' => 'nullable|string|max:64',
        ]);

        $location = $this->normalizeLocation($request->location);
        $this->clearLocation($location, $menu->id);

        $menu->name = $request->name;
        $menu->location = $location;
        $menu->status = $request->boolean('status') ? 1 : 0;
        $menu->save();

        return back()->with(['msg' => 'Menu saved', 'msg_type' => 'success']);
    }

    public function destroy($id)
    {
        $menu = $this->assertMenu(Menu::find($id));
        MenuItem::where('menu_id', $menu->id)->delete();
        $menu->delete();
        return redirect()->route('admins.menus')->with(['msg' => 'Menu deleted', 'msg_type' => 'success']);
    }

    public function storeItem(Request $request, $id)
    {
        $menu = $this->assertMenu(Menu::find($id));
        $request->validate([
            'title' => 'required|string|max:160',
            'type' => 'nullable|string|max:32',
        ]);

        $type = $request->type ?: 'custom';
        $max = (int) MenuItem::where('menu_id', $menu->id)
            ->where(function ($q) use ($request) {
                $pid = (int) $request->parent_id;
                if ($pid > 0) {
                    $q->where('parent_id', $pid);
                } else {
                    $q->whereNull('parent_id')->orWhere('parent_id', 0);
                }
            })
            ->max('sort');

        $item = new MenuItem();
        $item->menu_id = $menu->id;
        $item->parent_id = ((int) $request->parent_id) ?: null;
        $item->title = $request->title;
        $item->type = $type;
        $item->type_id = $this->typeIdFor($type, $request);
        $item->url = $type === 'custom' ? (string) $request->url : null;
        $item->target = $request->target === '_blank' ? '_blank' : null;
        $item->sort = $max + 1;
        $item->status = 1;
        $item->save();

        return back()->with(['msg' => 'Item added', 'msg_type' => 'success']);
    }

    public function updateItem(Request $request, $id, $itemId)
    {
        $menu = $this->assertMenu(Menu::find($id));
        $item = MenuItem::where('menu_id', $menu->id)->findOrFail($itemId);
        $request->validate([
            'title' => 'required|string|max:160',
        ]);

        $type = $request->type ?: $item->type ?: 'custom';
        $parentId = (int) $request->parent_id;
        if ($parentId === (int) $item->id) {
            $parentId = 0;
        }

        $item->title = $request->title;
        $item->type = $type;
        $item->type_id = $this->typeIdFor($type, $request);
        $item->url = $type === 'custom' ? (string) $request->url : $item->url;
        $item->target = $request->target === '_blank' ? '_blank' : null;
        $item->parent_id = $parentId ?: null;
        $item->save();

        return back()->with(['msg' => 'Item updated', 'msg_type' => 'success']);
    }

    public function destroyItem($id, $itemId)
    {
        $menu = $this->assertMenu(Menu::find($id));
        $item = MenuItem::where('menu_id', $menu->id)->findOrFail($itemId);
        MenuItem::where('menu_id', $menu->id)->where('parent_id', $item->id)->update(['parent_id' => $item->parent_id]);
        $item->delete();
        return back()->with(['msg' => 'Item removed', 'msg_type' => 'success']);
    }

    public function sortItems(Request $request, $id)
    {
        $menu = $this->assertMenu(Menu::find($id));
        $rows = $request->input('items', []);
        if (!is_array($rows)) {
            return response()->json(['ok' => false], 422);
        }

        $ids = MenuItem::where('menu_id', $menu->id)->pluck('id')->all();
        $idSet = array_flip($ids);

        foreach ($rows as $row) {
            $itemId = (int) ($row['id'] ?? 0);
            if (!$itemId || !isset($idSet[$itemId])) {
                continue;
            }
            $parentId = (int) ($row['parent_id'] ?? 0);
            if ($parentId === $itemId || ($parentId && !isset($idSet[$parentId]))) {
                $parentId = 0;
            }
            MenuItem::where('id', $itemId)->where('menu_id', $menu->id)->update([
                'parent_id' => $parentId ?: null,
                'sort' => (int) ($row['sort'] ?? 0),
            ]);
        }

        return response()->json(['ok' => true]);
    }

    protected function typeIdFor(string $type, Request $request): ?int
    {
        if (in_array($type, ['page', 'category', 'collection'], true)) {
            $id = (int) $request->input($type . '_id', $request->type_id);
            return $id ?: null;
        }
        return null;
    }

    protected function normalizeLocation($location): ?string
    {
        $location = trim((string) $location);
        if ($location === '' || $location === 'none') {
            return null;
        }
        return $location;
    }

    protected function clearLocation(?string $location, $exceptId = null): void
    {
        if (!$location) {
            return;
        }
        $q = Menu::where('location', $location);
        if ($exceptId) {
            $q->where('id', '!=', $exceptId);
        }
        $q->update(['location' => null]);
    }

    protected function nest($items)
    {
        $byParent = [];
        foreach ($items as $item) {
            $pid = (int) ($item->parent_id ?? 0);
            $byParent[$pid][] = $item;
        }
        $build = function ($parentId) use (&$build, $byParent) {
            $out = [];
            foreach ($byParent[$parentId] ?? [] as $item) {
                $item->child_nodes = $build((int) $item->id);
                $out[] = $item;
            }
            return $out;
        };
        return $build(0);
    }

    protected function ensureDefaults(): void
    {
        if (Menu::count() > 0) {
            return;
        }

        $defaults = [
            [
                'name' => 'Primary',
                'location' => 'primary',
                'items' => [
                    ['title' => 'Home', 'url' => '/'],
                    ['title' => 'Shop', 'url' => '/shop'],
                    ['title' => 'Hair Colors', 'url' => '/collections'],
                    ['title' => 'Hair Care', 'url' => '/#categories'],
                    ['title' => 'About', 'url' => '/about'],
                    ['title' => 'Contact', 'url' => '/contact'],
                    ['title' => 'Blog', 'url' => '/blogs'],
                ],
            ],
            [
                'name' => 'Footer',
                'location' => 'footer',
                'items' => [
                    ['title' => 'Home', 'url' => '/'],
                    ['title' => 'Shop', 'url' => '/shop'],
                    ['title' => 'Hair Colors', 'url' => '/collections'],
                    ['title' => 'About Us', 'url' => '/about'],
                    ['title' => 'Contact Us', 'url' => '/contact'],
                ],
            ],
            [
                'name' => 'Footer 2',
                'location' => 'footer_2',
                'items' => [
                    ['title' => 'My Account', 'url' => '/login'],
                    ['title' => 'Track Order', 'url' => '/track_order'],
                    ['title' => 'FAQs', 'url' => '/faq'],
                    ['title' => 'Cart', 'url' => '/cart'],
                ],
            ],
        ];

        foreach ($defaults as $row) {
            $menu = new Menu();
            $menu->name = $row['name'];
            $menu->location = $row['location'];
            $menu->status = 1;
            $menu->save();
            foreach ($row['items'] as $i => $itemRow) {
                MenuItem::create([
                    'menu_id' => $menu->id,
                    'title' => $itemRow['title'],
                    'url' => $itemRow['url'],
                    'type' => 'custom',
                    'sort' => $i,
                    'status' => 1,
                ]);
            }
        }
    }
}
