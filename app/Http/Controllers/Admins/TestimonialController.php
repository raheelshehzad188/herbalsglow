<?php

namespace App\Http\Controllers\Admins;

use App\Http\Controllers\Controller;
use App\Models\Admins\Testimonial;
use App\Support\ProductImageProcessor;
use App\Support\StoreContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class TestimonialController extends Controller
{
    public static function defaults(): array
    {
        return [
            [
                'name' => 'Ayesha Khan',
                'city' => 'Lahore',
                'stars' => 5,
                'text' => 'Excellent quality! The color is long lasting and gives a natural look. Highly recommended!',
                'image' => 'theme5/images/reviews/ayesha-khan.webp',
                'sort' => 1,
            ],
            [
                'name' => 'Mariam Ali',
                'city' => 'Karachi',
                'stars' => 5,
                'text' => 'Fast delivery and original products. My hair looks shiny and healthy after using Apple hair color cream.',
                'image' => 'theme5/images/reviews/mariam-ali.webp',
                'sort' => 2,
            ],
            [
                'name' => 'Sadia Rehman',
                'city' => 'Islamabad',
                'stars' => 5,
                'text' => 'Best hair color products in Pakistan. Great customer service and packaging was perfect.',
                'image' => 'theme5/images/reviews/sadia-rehman.webp',
                'sort' => 3,
            ],
        ];
    }

    public function index(Request $request, $id = 0, $delete = null)
    {
        if (!Schema::hasTable('testimonials')) {
            return redirect(route('admins.dashboard'))->with([
                'msg' => 'Testimonials table is missing. Run migrations.',
                'msg_type' => 'error',
            ]);
        }

        $this->seedDefaultsIfEmpty();

        if ($delete && (int) $id > 0) {
            $row = Testimonial::find((int) $id);
            if ($row && StoreContext::owns($row)) {
                $this->deleteImageFile($row->image);
                $row->delete();
            }
            return redirect()->route('admins.testimonials')->with([
                'msg' => 'Testimonial deleted.',
                'msg_type' => 'success',
            ]);
        }

        $edit = null;
        if ((int) $id > 0 && !$delete) {
            $edit = Testimonial::find((int) $id);
            if (!$edit || !StoreContext::owns($edit)) {
                return redirect()->route('admins.testimonials')->with([
                    'msg' => 'Testimonial not found.',
                    'msg_type' => 'error',
                ]);
            }
        }

        if ($request->isMethod('post')) {
            $hiddenId = (int) $request->input('hidden_id', $id ?: 0);
            $row = $hiddenId > 0 ? Testimonial::find($hiddenId) : new Testimonial();

            if ($hiddenId > 0 && (!$row || !StoreContext::owns($row))) {
                return redirect()->route('admins.testimonials')->with([
                    'msg' => 'Testimonial not found.',
                    'msg_type' => 'error',
                ]);
            }

            // Some hosts / form.serializers drop a bare "name" field from POST.
            // Prefer customer_name, then name, then existing DB value on edit.
            $name = trim((string) (
                $request->input('customer_name')
                ?: $request->input('name')
                ?: $request->request->get('customer_name')
                ?: $request->request->get('name')
                ?: ''
            ));
            if ($name === '' && $hiddenId > 0 && $row) {
                $name = trim((string) ($row->name ?? ''));
            }
            if ($name === '') {
                return redirect()->back()->withInput()->with([
                    'msg' => 'Name is required.',
                    'msg_type' => 'error',
                ]);
            }

            $row->name = $name;
            $row->city = trim((string) $request->input('city', ''));
            $row->text = trim((string) $request->input('text', ''));
            $row->stars = max(1, min(5, (int) $request->input('stars', 5)));
            $row->sort = (int) $request->input('sort', 0);
            $row->status = (int) $request->input('status', 1) === 1 ? 1 : 0;
            StoreContext::assignToModel($row);

            if ($request->hasFile('image') && $request->file('image')->isValid()) {
                $path = ProductImageProcessor::store($request->file('image'), 'images/testimonials');
                if ($path) {
                    if (!empty($row->image) && strpos((string) $row->image, 'theme5/') !== 0) {
                        $this->deleteImageFile($row->image);
                    }
                    $row->image = $path;
                }
            }

            try {
                $row->save();
            } catch (\Throwable $e) {
                return redirect()->back()->withInput()->with([
                    'msg' => 'Could not save testimonial. ' . $e->getMessage(),
                    'msg_type' => 'error',
                ]);
            }

            return redirect()->route('admins.testimonials')->with([
                'msg' => $hiddenId > 0 ? 'Testimonial updated.' : 'Testimonial created.',
                'msg_type' => 'success',
            ]);
        }

        $items = Testimonial::orderBy('sort')->orderBy('id')->get();
        return view('admins.testimonials', compact('items', 'edit'));
    }

    public function seedDefaultsIfEmpty(): void
    {
        if (!Schema::hasTable('testimonials')) {
            return;
        }
        if (Testimonial::query()->exists()) {
            return;
        }
        self::seedForStore(StoreContext::id());
    }

    public static function seedForStore(?int $storeId): void
    {
        if (!Schema::hasTable('testimonials')) {
            return;
        }
        $q = Testimonial::withoutStore();
        if ($storeId) {
            $q->where('store_id', $storeId);
        }
        if ($q->exists()) {
            return;
        }
        foreach (self::defaults() as $row) {
            $item = new Testimonial();
            $item->store_id = $storeId;
            $item->name = $row['name'];
            $item->city = $row['city'];
            $item->text = $row['text'];
            $item->stars = $row['stars'];
            $item->image = $row['image'];
            $item->sort = $row['sort'];
            $item->status = 1;
            $item->save();
        }
    }

    protected function deleteImageFile(?string $path): void
    {
        $path = trim((string) $path);
        if ($path === '' || strpos($path, 'theme5/') === 0) {
            return;
        }
        $full = public_path(ltrim(str_replace('\\', '/', preg_replace('#^public/#', '', $path)), '/'));
        if (is_file($full)) {
            @unlink($full);
        }
    }
}
