<?php

namespace App\Http\Controllers\Admins;

use App\Models\Admins\Category;
use App\Models\Admins\Collection;
use App\Models\Admins\Box;
use App\Models\Admins\Brand;
use App\Models\Admins\Colors;
use App\Models\Admins\Size;
use App\Models\Admins\Shap;
use App\Models\Admins\Media;
use App\Models\Admins\Blog_Post;
use App\Models\Admins\Slider;
use App\Models\Admins\Client;
use App\Models\Admins\PaymentMethod;
use App\Models\Admins\Contact;
use App\Models\Admins\Faq;
use App\Models\Admins\Gallerie;
use App\Models\Admins\ProductShade;
use App\Models\Admins\SubCategory;
use App\Models\Admins\Admin;
use App\Models\Admins\Blog_Category;
use App\Models\Admins\Product;
use App\Models\Admins\Order;
use App\Models\Admins\Pages;
use App\Models\Admins\Setting;
use App\Models\Admins\Learn_setting;
use App\Models\Admins\Rating;
use App\Models\Admins\ProductsToMeta;
use App\Models\Admins\CategoriesToMeta;
use App\Models\Admins\Coupon;
use App\Models\Newsletter;
use App\Http\Controllers\Controller;
use App\Support\ProductFormValidation;
use App\Support\ProductImageProcessor;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use DB;
use Mail;
use Intervention\Image\Facades\Image as ImageFacade;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;
use Session;
use Illuminate\Validation\ValidationException;
use App\Support\StoreContext;
use Illuminate\Support\Facades\Schema;

class AdminController extends Controller
{
    public function __construct()
    {
        // Laravel handles sessions automatically
        // session_start(); // Remove this line as Laravel manages sessions
    }

    protected function storeScopedQuery($query, ?string $table = null)
    {
        return StoreContext::apply($query, $table);
    }

    protected function assertStoreOwns($model)
    {
        if ($model && !StoreContext::owns($model)) {
            abort(403, 'This record belongs to another store.');
        }
        return $model;
    }

    protected function postedHiddenId(Request $request): int
    {
        $posted = $request->input('hidden_id');
        if ($posted !== null && $posted !== '' && (int) $posted > 0) {
            return (int) $posted;
        }
        $routeId = $request->route('id');
        if (is_numeric($routeId) && (int) $routeId > 0) {
            return (int) $routeId;
        }
        return 0;
    }

    protected function uniqueNameInStore(string $table, Request $request, string $column = 'name')
    {
        $id = $this->postedHiddenId($request);
        $storeId = StoreContext::id();

        return [
            'required',
            'string',
            'max:255',
            function ($attribute, $value, $fail) use ($table, $column, $id, $storeId) {
                $value = is_string($value) ? trim($value) : $value;
                if ($value === '' || $value === null) {
                    return;
                }
                try {
                    $q = \DB::table($table)->where($column, $value);
                    if ($storeId && Schema::hasColumn($table, 'store_id')) {
                        $q->where('store_id', $storeId);
                    }
                    if ($id > 0) {
                        $q->where('id', '<>', $id);
                    }
                    if ($q->exists()) {
                        $fail('This '.$column.' is already used.');
                    }
                } catch (\Throwable $e) {
                }
            },
        ];
    }

    protected function adminValidate(Request $request, array $rules)
    {
        $validator = \Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return redirect()->back()->withInput()->withErrors($validator)->with([
                'msg' => $validator->errors()->first(),
                'msg_type' => 'error',
            ]);
        }
        return null;
    }

    protected function findOwnedOrNew(string $class, Request $request)
    {
        $id = $this->postedHiddenId($request);
        if ($id > 0) {
            $model = $this->assertStoreOwns($class::find($id));
            if (!$model) {
                return null;
            }
            return $model;
        }
        $model = new $class();
        StoreContext::assignToModel($model);
        return $model;
    }

    protected function adminSaveFailed(\Throwable $e)
    {
        \Log::error('admin save failed: '.$e->getMessage(), [
            'file' => $e->getFile(),
            'line' => $e->getLine(),
        ]);
        return redirect()->back()->withInput()->with([
            'msg' => 'Could not save. '.$e->getMessage(),
            'msg_type' => 'error',
        ]);
    }

    public function adminloginpage()
    {
        try {
            if(Session::has('admin'))
            {
                return redirect(url('/admin/dashboard'));
            }
            return view('admins.login');
        } catch (\Exception $e) {
            // Log error for debugging
            \Log::error('Admin login page error: ' . $e->getMessage());
            return view('admins.login');
        }
    }

    function admin_login_submit(Request $req)
    {   
        $user = Admin::where(['email'=>$req->email])->first();
        
        if ($user) {
            if (Hash::check($req->password, $user->password)) {
                // Store admin data in Laravel session
                Session::put('admin', $user);
                $req->session()->put('admin', $user);
                return redirect('admin/dashboard');
            } else {
                $req->session()->flash('invalid','Enter Your Correct Password');
                return redirect()->back();
            }
        } else {
            $req->session()->flash('invalid','Invalid Email & Password');
            return redirect()->back();
        }
    }
    
    function admin(){
        $edit=Admin::all();
        return view('admins.admin',compact('edit'));
    }

    public function profile()
    {
        $admin = Session::get('admin');
        if (!$admin || empty($admin->id)) {
            return redirect(url('/admin/login'));
        }
        $fresh = Admin::find($admin->id);
        if ($fresh) {
            Session::put('admin', $fresh);
            $admin = $fresh;
        }
        return view('admins.profile', compact('admin'));
    }

    public function updateProfile(Request $request)
    {
        $sessionAdmin = Session::get('admin');
        if (!$sessionAdmin || empty($sessionAdmin->id)) {
            return redirect(url('/admin/login'));
        }

        $admin = Admin::find($sessionAdmin->id);
        if (!$admin) {
            return redirect(url('/admin/login'));
        }

        $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|max:190|unique:admins,email,' . $admin->id,
            'password' => 'nullable|string|min:6|confirmed',
            'avatar' => 'nullable|image|mimes:jpeg,jpg,png,webp,gif|max:2048',
        ]);

        $admin->name = trim((string) $request->input('name'));
        $admin->email = strtolower(trim((string) $request->input('email')));

        if ($request->boolean('remove_avatar') && !empty($admin->avatar)) {
            $old = public_path(ltrim(str_replace('\\', '/', $admin->avatar), '/'));
            if (is_file($old)) {
                @unlink($old);
            }
            $admin->avatar = null;
        }

        if ($request->hasFile('avatar')) {
            $dir = public_path('images/admins');
            if (!is_dir($dir)) {
                @mkdir($dir, 0755, true);
            }
            if (!empty($admin->avatar)) {
                $old = public_path(ltrim(str_replace('\\', '/', $admin->avatar), '/'));
                if (is_file($old)) {
                    @unlink($old);
                }
            }
            $file = $request->file('avatar');
            $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
            $name = 'admin_' . $admin->id . '_' . time() . '.' . $ext;
            $file->move($dir, $name);
            $admin->avatar = 'images/admins/' . $name;
        }

        if ($request->filled('password')) {
            $admin->password = Hash::make($request->input('password'));
        }

        $admin->save();
        Session::put('admin', $admin->fresh());

        return redirect()->route('admins.profile')->with([
            'msg' => 'Profile updated. Sidebar name and photo are updated.',
            'msg_type' => 'success',
        ]);
    }
    
    function create_admin(Request $req)
    {
        $req->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|unique:admins,email',
            'password' => 'required|min:6'
        ]);
        
        $admin = new Admin();
        $admin->name = trim((string) $req->name);
        $admin->email = $req->email;
        $admin->password = Hash::make($req->password);
        $admin->save();
        
        return redirect(route('admins.admin'))->with([
            'msg'=>'Admin created Successfully',
            'msg_type'=>'success',
        ]);
    }
    
    function update_admin(Request $req)
    {
        $req->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|unique:admins,email,'.$req->id,
            'password' => 'nullable|min:6'
        ]);
        
        $admin = Admin::find($req->id);
        if (!$admin) {
            return redirect(route('admins.admin'))->with([
                'msg' => 'Admin not found',
                'msg_type' => 'error',
            ]);
        }
        $admin->name = trim((string) $req->name);
        $admin->email = $req->email;
        if ($req->filled('password')) {
        $admin->password = Hash::make($req->password);
        }
        $admin->save();

        if (Session::has('admin') && (int) Session::get('admin')->id === (int) $admin->id) {
            Session::put('admin', $admin->fresh());
        }
        
        return redirect(route('admins.admin'))->with([
            'msg'=>'Admin updated Successfully',
            'msg_type'=>'success',
        ]);
    }
    
    function delete_admin($id)
    {
        // Prevent deleting the current logged-in admin
        if(Session::has('admin') && Session::get('admin')->id == $id) {
            return redirect(route('admins.admin'))->with([
                'msg'=>'You cannot delete your own account',
                'msg_type'=>'error',
            ]);
        }
        
        $admin = Admin::find($id);
        if($admin) {
            $admin->delete();
            return redirect(route('admins.admin'))->with([
                'msg'=>'Admin deleted Successfully',
                'msg_type'=>'success',
            ]);
        } else {
            return redirect(route('admins.admin'))->with([
                'msg'=>'Admin not found',
                'msg_type'=>'error',
            ]);
        }
    }


    function logout(Request $req)
    {
        // Clear Laravel session
        Session::flush();
        $req->session()->flush();
        $req->session()->invalidate();
        $req->session()->regenerateToken();

        return redirect('admin/login');
    }
    function login()
    {
        return view('admin/login'); 
    }

    public function dashboard(){
        $cordersQ = DB::table('orders')->where('status', 2);
        $unrordersQ = DB::table('orders')->whereIn('status', [0, 1]);
        if (Schema::hasColumn('orders', 'store_id') && StoreContext::id()) {
            $cordersQ->where('store_id', StoreContext::id());
            $unrordersQ->where('store_id', StoreContext::id());
        }
        $corders = $cordersQ->count();
        $unrorders = $unrordersQ->count();
        $products = Product::count();
        $categories = Category::count();
        $rating = Rating::count();
        $urreviews = Rating::where('is_read', 0)->count();
        return view('admins.dashboard', compact('categories', 'products', 'rating', 'corders', 'unrorders', 'urreviews'));
    }
    
    public function boxs(Request $request,$id=0,$delete=null){
        $edit=null;
        $seo = null;
        if(isset($delete) && $id>0){
            Box::find($id)->delete();
            return redirect(route('admins.boxs'))->with([
                'msg'=>'Box Deleted Successfully',
                'msg_type'=>'success',
            ]);
        }
        if($id>0 && !isset($delete)){
            $edit=Box::find($id);
        }
        if ($request->isMethod('post')) {

            if($this->postedHiddenId($request) > 0){
                
                $category=Box::find($request->hidden_id);
                $category->icon=$request->icon;
                $category->txt=$request->txt;
                $category->heading=$request->heading;
                $category->sort=$request->sort ?? 0;
                
                $category->updated_at=Date('Y-m-d h:i:s');
                $category->save();
                
                
            }else{
                
                $category=new Box();
                $category->created_at=Date('Y-m-d h:i:s');
                $category->icon=$request->icon;
                $category->txt=$request->txt;
                $category->heading=$request->heading;
                $category->sort=$request->sort ?? 0;
                $category->updated_at=Date('Y-m-d h:i:s');
                $category->save();
                
                
            }
            
            
           
            return redirect(route('admins.boxs'))->with([
                'msg'=>'Category Saved Successfully',
                'msg_type'=>'success',
            ]);
        }
        $categories=Box::orderBy('sort', 'ASC')->orderBy('id', 'DESC')->get();
        return view('admins.box',compact('categories','edit','seo'));
    }
    public function brand(Request $request,$id=0,$delete=null){
        $edit=null;
        $seo = null;
        if(isset($delete) && $id>0){
            $del = Brand::find($id);
            $this->assertStoreOwns($del);
            if ($del) { $del->delete(); }
            return redirect(route('admins.brand'))->with([
                'msg'=>'Brand Deleted Successfully',
                'msg_type'=>'success',
            ]);
        }
        if($id>0 && !isset($delete)){
            $edit=$this->assertStoreOwns(Brand::find($id));
        }
        if ($request->isMethod('post')) {
            $postedId = $this->postedHiddenId($request);
            if (!$request->filled('name') && $postedId > 0) {
                $existingName = optional(Brand::find($postedId))->name;
                if ($existingName) {
                    $request->merge(['name' => $existingName]);
                }
            }
            if ($fail = $this->adminValidate($request, ['name' => $this->uniqueNameInStore('brands', $request)])) {
                return $fail;
            }

            if($this->postedHiddenId($request) > 0){
                
                $category=$this->assertStoreOwns(Brand::find($this->postedHiddenId($request)));
                if (!$category) {
                    return redirect()->back()->with(['msg'=>'Brand not found.','msg_type'=>'error']);
                }
                $category->name=$request->name;
                $category->status=$request->status;
                $category->slug= strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $request->name)));
                 $category->title=$request->title;
                $category->description=$request->description;
                 $tags = preg_replace('/\s+/', '-', $request->tags);
               
                $category->keywords=$tags;
                 $category->s_schema=$request->s_schema;
                $this->saveBrandLogo($request, $category);
                $category->updated_at=Date('Y-m-d h:i:s');
                $category->save();
                
                
            }else{
                
                $category=new Brand();
                StoreContext::assignToModel($category);
                $category->created_at=Date('Y-m-d h:i:s');
                $category->name=$request->name;
                $category->status=$request->status;
                $category->title=$request->title;
                $category->description=$request->description;
                $tags = preg_replace('/\s+/', '-', $request->tags);
               
                $category->keywords=$tags;
                $this->saveBrandLogo($request, $category);
                $category->slug= strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $request->name)));
                $category->updated_at=Date('Y-m-d h:i:s');
                $category->save();
                
                
                
                
            }
            
            
           
            return redirect(route('admins.brand'))->with([
                'msg'=>'Brand Saved Successfully',
                'msg_type'=>'success',
            ]);
        }
        $categories = Brand::orderBy('id', 'desc')->get();
        return view('admins.brand',compact('categories','edit','seo'));
    }

    private function saveBrandLogo(Request $request, Brand $brand): void
    {
        if (!$request->hasFile('image_one')) {
            return;
        }
        $file = $request->file('image_one');
        if (!$file || !$file->isValid()) {
            return;
        }
        $ext = strtolower($file->getClientOriginalExtension() ?: '');
        if ($ext === 'svg') {
            $dir = public_path('images/brand');
            if (!is_dir($dir)) {
                @mkdir($dir, 0755, true);
            }
            $name = time() . '.svg';
            $file->move($dir, $name);
            $brand->image = 'public/images/brand/' . $name;
            return;
        }
        $path = ProductImageProcessor::store($file, 'images/brand');
        if ($path) {
            $brand->image = $path;
        }
    }
    public function category(Request $request,$id=0,$delete=null){
        $edit=null;
        $seo = null;
        if(isset($delete) && $id>0){
            $del = Category::find($id);
            $this->assertStoreOwns($del);
            if ($del) { $del->delete(); }
            return redirect(route('admins.category'))->with([
                'msg'=>'Category Deleted Successfully',
                'msg_type'=>'success',
            ]);
        }
        if($id>0 && !isset($delete)){
            $seo = CategoriesToMeta::where('cid', '=',  $id)->first();
            $edit=$this->assertStoreOwns(Category::find($id));
        }
        if ($request->isMethod('post')) {
            $postedId = $this->postedHiddenId($request);

            // Same name-empty workaround as brands (multipart POST can drop "name")
            $postedName = trim((string) ($request->input('category_name') ?? $request->input('name') ?? ''));
            if ($postedName === '' && $postedId > 0) {
                $postedName = trim((string) (optional(Category::find($postedId))->name ?? ''));
            }
            if ($postedName !== '') {
                $request->merge(['name' => $postedName]);
            }

            if ($fail = $this->adminValidate($request, ['name' => $this->uniqueNameInStore('categories', $request)])) {
                return $fail;
            }

            try {
                if ($postedId > 0) {
                    $category = $this->assertStoreOwns(Category::find($postedId));
                    if (!$category) {
                        return redirect()->back()->with(['msg'=>'Category not found.','msg_type'=>'error']);
                    }
                } else {
                    $category = new Category();
                    StoreContext::assignToModel($category);
                    $category->created_at = Date('Y-m-d h:i:s');
                }

                $category->name = $postedName;
                $category->status = (int) $request->input('status', 1) === 1 ? 1 : 0;
                $category->short_description = $request->input('short_description', $request->input('short_discriiption'));
                $category->sort = (int) ($request->sort ?? 0);
                $category->home_sort = (int) ($request->home_sort ?? 0);
                if (Schema::hasColumn('categories', 'show_on_home')) {
                    $category->show_on_home = $request->boolean('show_on_home') ? 1 : 0;
                }
                $category->slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $postedName))) ?: ('category-' . time());
                $this->saveCategoryImage($request, $category);
                $category->updated_at = Date('Y-m-d h:i:s');
                $category->save();

                $seoTitle = trim((string) $request->input('stitle', ''));
                $seoDesc = trim((string) $request->input('sdescription', ''));
                $seoKeys = trim((string) $request->input('skeywords', ''));
                if ($seoTitle === '') {
                    $seoTitle = $postedName;
                }
                if ($seoDesc === '') {
                    $seoDesc = $postedName;
                }
                if ($seoKeys === '') {
                    $seoKeys = $postedName;
                }

                $seoRow = CategoriesToMeta::where('cid', $category->id)->first();
                if (!$seoRow) {
                    $seoRow = new CategoriesToMeta();
                    $seoRow->cid = $category->id;
                }
                $seoRow->title = $seoTitle;
                $seoRow->description = $seoDesc;
                $seoRow->keywords = $seoKeys;
                $seoRow->save();
            } catch (\Throwable $e) {
                return $this->adminSaveFailed($e);
            }

            return redirect(route('admins.category'))->with([
                'msg'=>'Category Saved Successfully',
                'msg_type'=>'success',
            ]);
        }
        $categories=Category::orderBy('sort', 'ASC')->orderBy('id', 'DESC')->get();
        return view('admins.category',compact('categories','edit','seo'));
    }

    private function saveCategoryImage(Request $request, Category $category): void
    {
        if (!$request->hasFile('image_one')) {
            return;
        }
        $file = $request->file('image_one');
        if (!$file || !$file->isValid()) {
            return;
        }
        $path = ProductImageProcessor::store($file, 'images/category');
        if ($path) {
            $category->image = $path;
        }
    }

    public function collection(Request $request, $id = 0, $delete = null)
    {
        $edit = null;
        if (isset($delete) && $id > 0) {
            $del = Collection::find($id);
            $this->assertStoreOwns($del);
            if ($del) {
                $del->delete();
            }
            return redirect(route('admins.collection'))->with([
                'msg' => 'Collection deleted successfully',
                'msg_type' => 'success',
            ]);
        }
        if ($id > 0 && !isset($delete)) {
            $edit = $this->assertStoreOwns(Collection::find($id));
        }
        if ($request->isMethod('post')) {
            if ($fail = $this->adminValidate($request, ['name' => $this->uniqueNameInStore('collections', $request)])) {
                return $fail;
            }

            if ($this->postedHiddenId($request) > 0) {
                $row = $this->assertStoreOwns(Collection::find($this->postedHiddenId($request)));
                if (!$row) {
                    return redirect()->back()->with(['msg'=>'Collection not found.','msg_type'=>'error']);
                }
            } else {
                $row = new Collection();
                StoreContext::assignToModel($row);
            }

            $row->name = $request->name;
            $row->status = (int) $request->status;
            $row->short_description = $request->short_description;
            $row->sort = (int) ($request->sort ?? 0);
            $row->home_sort = (int) ($request->home_sort ?? 0);
            $row->show_on_home = $request->boolean('show_on_home') ? 1 : 0;
            $row->slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $request->name)));

            if ($request->hasFile('image_one')) {
                $path = ProductImageProcessor::store($request->file('image_one'), 'images/collection');
                if ($path) {
                    $row->image = $path;
                }
            }

            $row->save();

            return redirect(route('admins.collection'))->with([
                'msg' => 'Collection saved successfully',
                'msg_type' => 'success',
            ]);
        }

        $collections = Collection::orderBy('sort', 'ASC')->orderBy('id', 'DESC')->get();
        return view('admins.collection', compact('collections', 'edit'));
    }
    
    public function colors(Request $request,$id=0,$delete=null){
        $edit=null;
        if(isset($delete) && $id>0){
            Colors::find($id)->delete();
            return redirect(route('admins.colors'))->with([
                'msg'=>'Colors Deleted Successfully',
                'msg_type'=>'success',
            ]);
        }
        if($id>0 && !isset($delete)){
            $edit=Colors::find($id);
        }
        if ($request->isMethod('post')) {

            if ($fail = $this->adminValidate($request, ['name' => $this->uniqueNameInStore('colors', $request)])) {
                return $fail;
            }

            if($this->postedHiddenId($request) > 0){
                $category=Colors::find($this->postedHiddenId($request));
                if (!$category) {
                    return redirect()->back()->with(['msg'=>'Color not found.','msg_type'=>'error']);
                }
                $category->name=$request->name;
                $category->updated_at=Date('Y-m-d h:i:s');
                $category->save();
                
            }else{
                
                $category=new Colors();
                $category->created_at=Date('Y-m-d h:i:s');
                $category->name=$request->name;
                $category->updated_at=Date('Y-m-d h:i:s');
                $category->save();
                
            }
            
            
           
            return redirect(route('admins.colors'))->with([
                'msg'=>'colors Saved Successfully',
                'msg_type'=>'success',
            ]);
        }
        $categories=Colors::all();
        return view('admins.colors',compact('categories','edit'));
    }
    
    public function shap(Request $request,$id=0,$delete=null){
        $edit=null;
        if(isset($delete) && $id>0){
            Shap::find($id)->delete();
            return redirect(route('admins.shap'))->with([
                'msg'=>'Shap Deleted Successfully',
                'msg_type'=>'success',
            ]);
        }
        if($id>0 && !isset($delete)){
            $edit=Shap::find($id);
        }
        if ($request->isMethod('post')) {

            if ($fail = $this->adminValidate($request, ['name' => $this->uniqueNameInStore('shap', $request)])) {
                return $fail;
            }

            if($this->postedHiddenId($request) > 0){
                $category=Shap::find($this->postedHiddenId($request));
                if (!$category) {
                    return redirect()->back()->with(['msg'=>'Shape not found.','msg_type'=>'error']);
                }
                $category->name=$request->name;
                $category->updated_at=Date('Y-m-d h:i:s');
                $category->save();
                
            }else{
                
                $category=new Shap();
                $category->created_at=Date('Y-m-d h:i:s');
                $category->name=$request->name;
                $category->updated_at=Date('Y-m-d h:i:s');
                $category->save();
                
            }
            
            
           
            return redirect(route('admins.shap'))->with([
                'msg'=>'Shap Saved Successfully',
                'msg_type'=>'success',
            ]);
        }
        $categories=Shap::all();
        return view('admins.shap',compact('categories','edit'));
    }
    
    public function home_cats(Request $request,$id=0,$delete=null){
        $edit=null;
        if(isset($delete) && $id>0){
            DB::table('home_cats')->delete($id);
            return redirect(route('admins.home_cats'))->with([
                'msg'=>'Category Deleted Successfully',
                'msg_type'=>'success',
            ]);
        }
        if($id>0 && !isset($delete)){
            $edit=DB::table('home_cats')->where('home_cats.id', $id)->first();
            // dd($edit);
        }
        if ($request->isMethod('post')) {

            if ($fail = $this->adminValidate($request, ['name' => $this->uniqueNameInStore('home_cats', $request)])) {
                return $fail;
            }

            if($this->postedHiddenId($request) > 0){
                $in = array(
                        'updated_at' => Date('Y-m-d h:i:s'),
                        'name' => $request->name,
                        'status' => $request->status,
                        'sort' => $request->sort,
                        );
                $id = DB::table('home_cats')->where('id', $this->postedHiddenId($request))->update($in);
                
            }else{
                $in = array(
                        'updated_at' => Date('Y-m-d h:i:s'),
                        'created_at' => Date('Y-m-d h:i:s'),
                        'name' => $request->name,
                        'status' => $request->status,
                        'sort' => $request->sort,
                        );
                $id = DB::table('home_cats')->insert($in);;
                
            }
            
            
           
            return redirect(route('admins.home_cats'))->with([
                'msg'=>'Category Saved Successfully',
                'msg_type'=>'success',
            ]);
        }
        $categories=DB::table('home_cats')->get();;
        return view('admins.home_cats',compact('categories','edit'));
    }
    
    public function clarity(Request $request,$id=0,$delete=null){
        $edit=null;
        if(isset($delete) && $id>0){
            DB::table('calarity')->delete($id);
            return redirect(route('admins.clarity'))->with([
                'msg'=>'Clarity Deleted Successfully',
                'msg_type'=>'success',
            ]);
        }
        if($id>0 && !isset($delete)){
            $edit=DB::table('calarity')->where('calarity.id', $id)->first();
            // dd($edit);
        }
        if ($request->isMethod('post')) {

            if ($fail = $this->adminValidate($request, ['name' => $this->uniqueNameInStore('calarity', $request)])) {
                return $fail;
            }

            if($this->postedHiddenId($request) > 0){
                $in = array(
                        'updated_at' => Date('Y-m-d h:i:s'),
                        'name' => $request->name,
                        );
                $id = DB::table('calarity')->where('id', $this->postedHiddenId($request))->update($in);
                
            }else{
                $in = array(
                        'updated_at' => Date('Y-m-d h:i:s'),
                        'created_at' => Date('Y-m-d h:i:s'),
                        'name' => $request->name,
                        );
                $id = DB::table('calarity')->insert($in);;
                
            }
            
            
           
            return redirect(route('admins.clarity'))->with([
                'msg'=>'Size Saved Successfully',
                'msg_type'=>'success',
            ]);
        }
        $categories=DB::table('calarity')->get();;
        return view('admins.calarity',compact('categories','edit'));
    }
    public function size(Request $request,$id=0,$delete=null){
        $edit=null;
        if(isset($delete) && $id>0){
            Size::find($id)->delete();
            return redirect(route('admins.size'))->with([
                'msg'=>'Size Deleted Successfully',
                'msg_type'=>'success',
            ]);
        }
        if($id>0 && !isset($delete)){
            $edit=Size::find($id);
        }
        if ($request->isMethod('post')) {

            if ($fail = $this->adminValidate($request, ['name' => $this->uniqueNameInStore('size', $request)])) {
                return $fail;
            }

            if($this->postedHiddenId($request) > 0){
                $category=Size::find($this->postedHiddenId($request));
                if (!$category) {
                    return redirect()->back()->with(['msg'=>'Size not found.','msg_type'=>'error']);
                }
                $category->name=$request->name;
                $category->updated_at=Date('Y-m-d h:i:s');
                $category->save();
                
            }else{
                
                $category=new Size();
                $category->created_at=Date('Y-m-d h:i:s');
                $category->name=$request->name;
                $category->updated_at=Date('Y-m-d h:i:s');
                $category->save();
                
            }
            
            
           
            return redirect(route('admins.size'))->with([
                'msg'=>'Size Saved Successfully',
                'msg_type'=>'success',
            ]);
        }
        $categories=Size::all();
        return view('admins.size',compact('categories','edit'));
    }
    
    public function subcategory(Request $request,$id=0,$delete=null)
    {
        $edit=null;
        $seo = null;
        if(isset($delete) && $id>0){
            SubCategory::find($id)->delete();
            return redirect(route('admins.subcategory'))->with([
                'msg'=>'SubCategory Deleted Successfully',
                'msg_type'=>'success',
            ]);
        }
        if($id>0 && !isset($delete)){
             $seo = CategoriesToMeta::where('id', '=',  $id)->first();
            $edit=SubCategory::find($id);
        }
        if ($request->isMethod('post')) {

            if ($fail = $this->adminValidate($request, [
                'name' => $this->uniqueNameInStore('sub_categories', $request),
                'category_id' => 'required',
            ])) {
                return $fail;
            }

            if($this->postedHiddenId($request) > 0){
              
                $category=SubCategory::find($this->postedHiddenId($request));
                if (!$category) {
                    return redirect()->back()->with(['msg'=>'Sub category not found.','msg_type'=>'error']);
                }
                $seo = CategoriesToMeta::where('id', '=',  $request->hidden_id)->first(); 
                
                 
            }else{
                $category=new SubCategory();
                $category->created_at=Date('Y-m-d h:i:s');
            }
            
            
           
            $category->name=$request->name;
            $category->slug=strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $request->name)));
            $category->category_id=$request->category_id;
            $category->updated_at=Date('Y-m-d h:i:s');
            $category->save();
            
          
             
            
                
            return redirect(route('admins.subcategory'))->with([
                'msg'=>'SubCategory Saved Successfully',
                'msg_type'=>'success',
            ]);
        }
        $categories=Category::all();
        $sub_categories=$users = SubCategory::leftJoin('categories', 'categories.id', '=', 'sub_categories.category_id')
        ->select('sub_categories.*', 'categories.name AS parent_category')
        ->get();
        return view('admins.subcategory',compact('categories','sub_categories','edit' , 'seo'));
    }
    
    public function news_letters(Request $request,$id=0,$delete=null)
    {
        if(isset($delete) && $id>0){
            Newsletter::find($id)->delete();
            return redirect(route('admins.news_letters'))->with([
                'msg'=>'Subcriber Deleted Successfully',
                'msg_type'=>'success',
            ]);
        }
        $news_letters=Newsletter::get();
        return view('admins.news_letters',compact('news_letters'));
    }
    
    public function coupon(Request $request,$id=0,$delete=null){
        $edit=null;
        if(isset($delete) && $id>0){
            Coupon::find($id)->delete();
            return redirect(route('admins.coupon'))->with([
                'msg'=>'Coupon Deleted Successfully',
                'msg_type'=>'success',
            ]);
        }
        if($id>0 && !isset($delete)){
            $edit=Coupon::find($id);
        }
        if ($request->isMethod('post')) {

            if ($fail = $this->adminValidate($request, [
                'code' => $this->uniqueNameInStore('coupons', $request, 'code'),
                'discount' => 'required',
            ])) {
                return $fail;
            }

            if($this->postedHiddenId($request) > 0){
                $coupon=Coupon::find($request->hidden_id);
            }else{
                $coupon=new Coupon();
                $coupon->created_at=Date('Y-m-d h:i:s');
            }
            $coupon->code=$request->code;
            $coupon->discount=$request->discount;
            $coupon->updated_at=Date('Y-m-d h:i:s');
            $coupon->save();
            return redirect(route('admins.coupon'))->with([
                'msg'=>'Coupon Saved Successfully',
                'msg_type'=>'success',
            ]);
        }
        $coupons=Coupon::all();
        return view('admins.coupons',compact('coupons','edit'));
    }
    
    public function products(Request $request,$id=0,$delete=null){
        
        $products = Product::with('category:id,name')
            ->orderBy('products.id', 'DESC')
            ->get([
                'products.id',
                'products.product_name',
                'products.slug',
                'products.image_one',
                'products.category_id',
                'products.selling_price',
                'products.discount_price',
                'products.product_quantity',
                'products.status',
            ]);
        return view('admins.products', compact('products'));
    }
    
    
    
     public function products_api()
{
    
    $start = $_GET['start'];
    $length = $_GET['length'];
    $srch = $_GET['search']['value'];

$query = Product::select('products.*')->orderBy('products.id','DESC');

if (!empty($srch)) {
    $query->where(function($q) use ($srch) {
        $q->where('product_name', 'like', '%' . $srch . '%')
          ->orWhere('product_code', 'like', '%' . $srch . '%')
          ->orWhere('product_quantity', 'like', '%' . $srch . '%');
          
    });
}


$tot = $query->get();

$ret = $query->offset($start)->limit($length)->get();

    $data = array();
    $i = 0;
    foreach($ret as $k => $v)
    {
        $i++;
        $st = '<div class="switch">
        <div class="onoffswitch">
            <input type="checkbox" name="product_status" data-id="' . $v->id . '" ' . ($v->status == 1 ? 'checked' : '') . ' class="onoffswitch-checkbox" id="example-' . $v->id . '">
            <label class="onoffswitch-label" for="example-' . $v->id . '">
                <span class="onoffswitch-inner"></span>
                <span class="onoffswitch-switch"></span>
            </label>
        </div>
    </div>';
      $action = '<a href="' . route('admins.product_form', $v->id) . '" class="btn btn-success btn-sm"><i class="fa fa-edit"></i>&nbsp;Edit</a>' .
          '<a  class="btn btn-danger btn-sm"  onclick="deleteProduct(' . $v->id . ', \'' . route('admins.product_delete', ['id' => $v->id]) . '\')"><i class="fa fa-times"></i>&nbsp;Delete</a>';


          $category_id = Category::where(['id'=>$v->category_id])->get();   
        $category_name = (isset($category_id[0]->name)?$category_id[0]->name:'');
        $image = '<img src="' . asset($v->image_one) . '" alt="">';

         

        $data[] = array($start + $i, $image, $v->product_code, $v->product_name, $category_name,$v->product_quantity, $st,$action);
    }
    
    $r = array('draw' => $_GET['draw'], 'recordsTotal' => count($tot), 'recordsFiltered' => count($tot), 'data' => $data);
    echo json_encode($r);
    exit();
}
    
    public function review(Request $request,$id=0,$delete=null){
        $storeId = StoreContext::id();
        if ($request->isMethod('post') && $request->filled('review_id')) {
            $row = $this->assertStoreOwns(Rating::find($request->input('review_id')));
            if ($row) {
                if (Schema::hasColumn('rating', 'city')) {
                    $row->city = trim((string) $request->input('city', ''));
                }
                if (Schema::hasColumn('rating', 'show_on_home')) {
                    $row->show_on_home = $request->boolean('show_on_home') ? 1 : 0;
                }
                if ($request->hasFile('image') && Schema::hasColumn('rating', 'image')) {
                    $path = ProductImageProcessor::store($request->file('image'), 'images/reviews');
                    if ($path) {
                        $row->image = $path;
                    }
                }
                $row->save();
                return redirect()->route('admins.review')->with([
                    'msg' => 'Review updated.',
                    'msg_type' => 'success',
                ]);
            }
            return redirect()->route('admins.review')->with([
                'msg' => 'Review not found.',
                'msg_type' => 'error',
            ]);
        }
        $query = Rating::query()->orderByDesc('id');
        if ($storeId && Schema::hasColumn('rating', 'store_id')) {
            $query->withoutStore()->where('store_id', $storeId);
        }
        $reviews = $query->get();
        $pendingreviews = $reviews->where('status', 0);
        $readQ = Rating::query();
        if ($storeId && Schema::hasColumn('rating', 'store_id')) {
            $readQ->withoutStore()->where('store_id', $storeId);
        }
        $readQ->update(['is_read' => 1]);
        return view('admins.review', compact('reviews', 'pendingreviews'));
    }
    
    public function pages(Request $request,$id=0,$delete=null){
        $pages = Pages::all();
        return view('admins.pages',compact('pages'));
    }
    public function msections(Request $request,$id=0,$delete=null){
        $pages = DB::table('sections')->get();
        foreach($pages as $k => $v)
        {
            $page = DB::table('pages')->where('pages.id', $v->menu)->first();
            if(isset($page->name))
            {
            $v->menu = $page->name;
            }
            else
            {
                $v->menu = ' ';
            }
        }
        return view('admins.msections',compact('pages'));
    }
    
    public function setting(Request $request, $section = null)
    {
        $sections = ['general', 'homepage', 'social', 'seo', 'permalinks', 'theme'];
        $edit = $this->resolveStoreSetting();
        $themes = \App\Support\ThemeRegistry::all();

        if ($section === null || $section === '' || $section === '0') {
            return view('admins.settings.index', compact('edit'));
        }

        if (!in_array($section, $sections, true)) {
            return redirect()->route('admins.setting');
        }

        if ($request->isMethod('post')) {
            if (!$edit || !$edit->id) {
                return redirect()->route('admins.setting')->with([
                    'msg' => 'Settings record not found.',
                    'msg_type' => 'danger',
                ]);
            }

            try {
                $this->saveSettingSection($request, $edit, $section);
            } catch (\Throwable $e) {
                return $this->adminSaveFailed($e);
            }

            return redirect()->route('admins.setting.section', $section)->with([
                'msg' => 'Settings saved.',
                'msg_type' => 'success',
            ]);
        }

        $themeId = \App\Support\ThemeSettings::assignedThemeId();
        $themeSchema = \App\Support\ThemeRegistry::schema($themeId);
        $themeValues = \App\Support\ThemeSettings::values();
        return view('admins.settings.' . $section, compact('edit', 'themes', 'section', 'themeId', 'themeSchema', 'themeValues'));
    }

    private function resolveStoreSetting()
    {
        $edit = null;
        $storeId = StoreContext::id();
        if ($storeId && Schema::hasColumn('setting', 'store_id')) {
            $edit = Setting::where('store_id', $storeId)->orderBy('id')->first();
            if (empty($edit)) {
                $base = Setting::orderBy('id')->first();
                $edit = $base ? $base->replicate() : new Setting();
                $edit->store_id = $storeId;
                $edit->save();
            }
            return $edit;
        }
        if (empty($edit)) {
            $edit = Setting::orderBy('id')->first();
        }
        return $edit;
    }

    private function saveSettingSection(Request $request, Setting $setting, string $section): void
    {
        $uploadImage = function (string $field, string $prefix = '') use ($request, $setting) {
            if (!$request->hasFile($field)) {
                return;
            }
            $file = $request->file($field);
            $ext = strtolower($file->getClientOriginalExtension() ?: '');
            if ($ext === 'svg') {
                $name = time() . ($prefix ? '_' . $prefix : '') . '.svg';
                $file->move(public_path('images'), $name);
                $setting->{$field} = 'public/images/' . $name;
                return;
            }
            $path = ProductImageProcessor::store($file, 'images', time() . ($prefix ? '_' . $prefix : ''));
            if ($path) {
                $setting->{$field} = $path;
            }
        };

        if ($section === 'general') {
            $uploadImage('logo1', 'favicon');
            $uploadImage('wlogo', 'wlogo');
            $uploadImage('logo', 'logo');
            foreach ([
                'shipping_charges', 'site_title', 'email', 'phone', 'whatsapp',
                'dir_link', 'track_order_link', 'about_us_link', 'contact_us_link', 'welcome_message',
            ] as $col) {
                if ($request->has($col)) {
                    $setting->{$col} = $request->input($col);
                }
            }
            foreach (['topbar_1', 'topbar_2', 'topbar_3'] as $col) {
                if ($request->has($col) && Schema::hasColumn('setting', $col)) {
                    $setting->{$col} = $request->input($col);
                }
            }
        }

        if ($section === 'homepage') {
            $themeId = \App\Support\ThemeSettings::assignedThemeId();
            if ($themeId === 5) {
                $files = [];
                foreach ((array) $request->file('ts', []) as $key => $file) {
                    if ($file) {
                        $files[$key] = $file;
                    }
                }
                \App\Support\ThemeSettings::save(
                    (array) $request->input('ts', []),
                    \App\Support\StoreContext::store(),
                    $files
                );
            }
            foreach ([
                'homepage_image_one', 'homepage_image_two', 'homepage_image_3',
                'homepage_image_4', 'homepage_image_5', 'homepage_image_6',
            ] as $field) {
                $uploadImage($field);
            }
            foreach ([
                'homepage_img1d', 'homepage_img2d', 'homepage_img3d',
                'homepage_img4d', 'homepage_img5d', 'homepage_img6d',
                'homepage_footer', 'news_text',
            ] as $col) {
                if ($request->has($col)) {
                    $setting->{$col} = $request->input($col);
                }
            }
            if ($request->has('footer')) {
                $setting->footer_text = $request->input('footer');
            }
        }

        if ($section === 'social') {
            foreach (['instagram', 'facebook', 'twitter', 'tiktok', 'pinterest', 'youtube'] as $col) {
                if ($request->has($col)) {
                    $setting->{$col} = $request->input($col);
                }
            }
        }

        if ($section === 'seo') {
            foreach (['title', 'description', 'keywords', 'head_scripts'] as $col) {
                if ($request->has($col)) {
                    $setting->{$col} = $request->input($col);
                }
            }
        }

        if ($section === 'permalinks') {
            if (Schema::hasColumn('setting', 'product_url_prefix') && $request->has('product_url_prefix')) {
                $setting->product_url_prefix = \App\Support\StorefrontPermalinks::normalizeProduct($request->input('product_url_prefix'));
            }
            if (Schema::hasColumn('setting', 'category_url_prefix') && $request->has('category_url_prefix')) {
                $setting->category_url_prefix = \App\Support\StorefrontPermalinks::normalizeCategory($request->input('category_url_prefix'));
            }
            if (Schema::hasColumn('setting', 'collection_url_prefix') && $request->has('collection_url_prefix')) {
                $setting->collection_url_prefix = \App\Support\StorefrontPermalinks::normalizeCollection($request->input('collection_url_prefix'));
            }
            if (Schema::hasColumn('setting', 'page_url_prefix') && $request->has('page_url_prefix')) {
                $setting->page_url_prefix = \App\Support\StorefrontPermalinks::normalizePage($request->input('page_url_prefix'));
            }
            \App\Support\StorefrontPermalinks::clearCache();
        }

        if ($section === 'theme') {
            foreach (['primary_color', 'navigation_color', 'button_color', 'theme_style'] as $col) {
                if ($request->has($col)) {
                    $setting->{$col} = $request->input($col);
                }
            }
            if ($request->has('active_theme')) {
                $setting->active_theme = $request->input('active_theme') ?? 2;
            }
            if (Schema::hasColumn('setting', 'home_layout') && $request->has('home_layout')) {
                    $allowedHomes = \App\Support\ThemeRegistry::homeIds((int) $setting->active_theme);
                    $setting->home_layout = in_array((int) $request->home_layout, $allowedHomes, true)
                        ? (int) $request->home_layout
                        : ($allowedHomes[0] ?? 1);
                }

                $currentStore = StoreContext::store() ?: \App\Support\CurrentStore::get();
                if ($currentStore && in_array((int) $setting->active_theme, storefront_theme_ids(), true)) {
                    $currentStore->active_theme = (int) $setting->active_theme;
                    $currentStore->save();
            }
        }

        $setting->save();
    }

    public function themeSettings(Request $request)
    {
        $store = StoreContext::store();
        if (!$store) {
            return redirect('/admin/setting')->with([
                'msg' => 'No store is assigned to this account.',
                'msg_type' => 'danger',
            ]);
        }

        if ($request->isMethod('post')) {
            $files = [];
            foreach ((array) $request->file('ts', []) as $key => $file) {
                if ($file) {
                    $files[$key] = $file;
                }
            }
            \App\Support\ThemeSettings::save((array) $request->input('ts', []), $store, $files);
            return redirect('/admin/theme-settings')->with([
                'msg' => 'Theme settings saved for this store only.',
                'msg_type' => 'success',
            ]);
        }

        $themeId = \App\Support\ThemeSettings::assignedThemeId($store);
        $schema = \App\Support\ThemeSettings::schema($store);
        $values = \App\Support\ThemeSettings::values($store);
        $schemaPath = theme_path($themeId, 'settings.json');

        return view('admins.theme_settings', compact('store', 'themeId', 'schema', 'values', 'schemaPath'));
    }
    
     public function learn_setting(Request $request,$id=0,$delete=null){
        if ($request->isMethod('post')){
            // dd($request);
            if($request->hidden_id){
                
                $setting=Learn_setting::find($request->hidden_id);
                
                
                
                if(isset($request->learn_img_1)){
                    $imageone = $request->learn_img_1;
                    $pimage_name = time().$imageone->getClientOriginalName();
                    $imageone->move(public_path('/images/'),$pimage_name);
                    $setting->learn_img_1 = 'public/images/'.$pimage_name;
                }
                
                if(isset($request->learn_img_2)){
                    $imageone = $request->learn_img_2;
                    $pimage_name = time().$imageone->getClientOriginalName();
                    $imageone->move(public_path('/images/'),$pimage_name);
                    $setting->learn_img_2 = 'public/images/'.$pimage_name;
                }
                
                if(isset($request->learn_img_3)){
                    $imageone = $request->learn_img_3;
                    $pimage_name = time().$imageone->getClientOriginalName();
                    $imageone->move(public_path('/images/'),$pimage_name);
                    $setting->learn_img_3 = 'public/images/'.$pimage_name;
                }
                
              
             
                $setting->p_1=$request->p_1;
                $setting->p2=$request->p2;
                $setting->p3=$request->p3;
                $setting->p4=$request->p4;
                $setting->p5=$request->p5;
                $setting->p6=$request->p6;
               
                $setting->save();
            }
        }
        
        $edit = Learn_setting::where('id', '=',  '1')->first();
        return view('admins.learn_setting',compact('edit'));
    }
    
    public function orders(Request $request){
        // Checkout saves new orders as status=0 (pending). Status=1 is also open.
        $ordersQuery = DB::table('orders')
            ->whereIn('status', [0, 1])
            ->orderBy('id', 'DESC');
        if (Schema::hasColumn('orders', 'store_id') && StoreContext::id()) {
            $ordersQuery->where('store_id', StoreContext::id());
        }
        $orders = $ordersQuery->get();
        if (Schema::hasColumn('orders', 'is_read')) {
            $mark = DB::table('orders')->whereIn('status', [0, 1]);
            if (Schema::hasColumn('orders', 'store_id') && StoreContext::id()) {
                $mark->where('store_id', StoreContext::id());
            }
            $mark->update(['is_read' => 1]);
        }
        return view('admins.orders', compact('orders'));
    }
    
    
    
    public function delete_order(Request $request){
        $ids = $request->input('id', []);
        if (!is_array($ids)) {
            $ids = [$ids];
        }
        $ids = array_filter(array_map('intval', $ids));
        if ($ids) {
            $q = DB::table('orders')->whereIn('id', $ids);
            if (Schema::hasColumn('orders', 'store_id') && StoreContext::id()) {
                $q->where('store_id', StoreContext::id());
            }
            $q->delete();
        }
        return redirect()->back()->with([
            'msg'=>'Selected records deleted successfully.',
            'msg_type'=>'success',
        ]);
    }
     public function contact(Request $request){
        $orders=Contact::orderBy('id','DESC')->get();
        return view('admins.contact',compact('orders'));
    }
    public function complete_orders(Request $request){
        $ordersQuery = DB::table('orders')->where('status', 2)->orderBy('id', 'DESC');
        if (Schema::hasColumn('orders', 'store_id') && StoreContext::id()) {
            $ordersQuery->where('store_id', StoreContext::id());
        }
        $orders = $ordersQuery->get();
        return view('admins.corder', compact('orders'));
    }
    
    public function product_form(Request $request,$id=0)
    {
        //  dd($request);
        $edit=null;
        if ($request->isMethod('post')){
          try {
            $hiddenId = (int) ($request->input('hidden_id') ?: $id);
            if ($hiddenId > 0 && $request->hasFile('image_one') && (
                $request->input('_images_only') === '1'
                || trim((string) $request->input('product_name', '')) === ''
            )) {
                $product = $this->assertStoreOwns(Product::find($hiddenId));
                if ($product) {
                    $this->storeUploadedProductImages($request, $product, $hiddenId);
                    $product->save();
                    if ($this->productFormWantsJson($request)) {
                        return response()->json([
                            'ok' => true,
                            'id' => (int) $product->id,
                            'image' => (string) $product->image_one,
                        ]);
                    }
                }
            }
            $postedKeys = array_values(array_diff($request->keys(), ['_token']));
            $contentLength = (int) $request->server('CONTENT_LENGTH', 0);
            $productName = trim((string) $request->input('product_name', ''));

            $this->mergeProductFormSnapshot($request);

            $postMax = $this->phpIniBytes('post_max_size');
            if ($postedKeys === [] && $contentLength > 0 && $this->productFormValueMissing($request, 'product_name')) {
                $payload = [
                    'msg' => 'Upload too large for server (PHP post_max_size '.$this->formatBytes($postMax).'). Save the product first, then add images on Edit.',
                    'msg_type' => 'error',
                    'product_form_restore_hint' => true,
                ];
                if ($this->productFormWantsJson($request)) {
                    return response()->json(['ok' => false] + $payload, 422);
                }
                return redirect()->back()->withInput()->with($payload);
            }
            if ($postMax > 0 && $contentLength > $postMax && $this->productFormValueMissing($request, 'product_name')) {
                $payload = [
                    'msg' => 'Total upload exceeds server limit ('.$this->formatBytes($postMax).'). Save without images first, then add photos on Edit.',
                    'msg_type' => 'error',
                    'product_form_restore_hint' => true,
                ];
                if ($this->productFormWantsJson($request)) {
                    return response()->json(['ok' => false] + $payload, 422);
                }
                return redirect()->back()->withInput()->with($payload);
            }

            // Legacy gallery preview stuffed base64 into a text field; drop it so validation/POST limits stay sane.
            if ($request->has('gallary_images') && !is_array($request->input('gallary_images'))) {
                $request->request->remove('gallary_images');
            }

            $hiddenId = (int) ($request->input('hidden_id') ?: $id);

            $backfilledCore = $this->backfillProductFormCore($request, $hiddenId);
            if ($backfilledCore >= 4 && $contentLength > 512000) {
                session()->flash('msg', 'Some form fields were too large to upload. Core product data was kept from the last save. Try again without adding large gallery images at once.');
                session()->flash('msg_type', 'warning');
            }

            $isCreate = $hiddenId <= 0;

            $validator = ProductFormValidation::makeValidator($request);

            if ($validator->fails()) {
                $fileKeys = array_keys($request->allFiles());
                $flashInput = $request->except(array_merge($fileKeys, ['gallary_images']));

                $errorLines = $validator->errors()->all();
                $msg = $errorLines !== []
                    ? implode(' ', array_slice($errorLines, 0, 4))
                    : 'Please fix the highlighted fields. Nothing was saved.';

                if ($this->productFormWantsJson($request)) {
                    return response()->json([
                        'ok' => false,
                        'msg' => $msg,
                        'errors' => $validator->errors()->toArray(),
                        'input' => $flashInput,
                    ], 422);
                }

                $response = redirect()->back()
                    ->withErrors($validator)
                    ->withInput($flashInput)
                    ->with([
                        'msg' => $msg,
                        'msg_type' => 'error',
                    ]);

                $coreMissing = $this->productFormValueMissing($request, 'product_name')
                    || $this->productFormValueMissing($request, 'slug')
                    || $this->productFormValueMissing($request, 'selling_price')
                    || $this->productFormValueMissing($request, 'category_id');
                if ($isCreate && $coreMissing && ($contentLength > 8192 || count($postedKeys) <= 8)) {
                    $response->with('product_form_restore_hint', true);
                }

                return $response;
            }

            $productName = trim((string) $request->input('product_name', ''));

            if($request->colors !== null){
                $colorsInput = $request->colors;
                if (!is_array($colorsInput)) {
                    $colorsInput = [$colorsInput];
                }
                $allcolors = implode(',', array_filter($colorsInput, function ($v) {
                    return $v !== null && $v !== '';
                }));
            }else{
                $allcolors = '';
            }
            $home_cats = '';
            if($request->home_cats !== null){
                $homeCatsInput = $request->home_cats;
                if (!is_array($homeCatsInput)) {
                    $homeCatsInput = [$homeCatsInput];
                }
                $home_cats = implode(',', array_filter($homeCatsInput, function ($v) {
                    return $v !== null && $v !== '';
                }));
            }

            $categoryInput = $request->category_id;
            if (is_array($categoryInput)) {
                $categoryInput = reset($categoryInput);
            }
            $cats = ($categoryInput === null || $categoryInput === '') ? null : (int) $categoryInput;

            $intOrNull = function ($value) {
                if (is_array($value)) {
                    $value = reset($value);
                }
                if ($value === null || $value === '') {
                    return null;
                }
                return is_numeric($value) ? 0 + $value : $value;
            };

            $hiddenId = (int) ($request->hidden_id ?: $id);
            if($hiddenId > 0){
                // dd($_REQUEST);
                $product=$this->assertStoreOwns(Product::find($hiddenId));
                if (!$product) {
                    return redirect(route('admins.products'))->with(['msg'=>'Product not found','msg_type'=>'error']);
                }
                
                // if(isset($request->image_one)){
                //     $imageone = $request->image_one;
                //     $pimage_name = time().$imageone->getClientOriginalName();
                //     $imageone->move(public_path('/images/products/'),$pimage_name);
                //     $product->image_one = 'public/images/products/'.$pimage_name;
                // }
                
                if ($request->hasFile('image_one')) {
                    $path = ProductImageProcessor::store($request->file('image_one'), 'images/products');
                    if ($path) {
                        $product['image_one'] = $path;
                    }
                }
                
                $product->category_id = $cats !== null ? $cats : $product->category_id;
                $product->product_name = $productName;
                if ($request->product_details !== null) {
                    $product->product_details = $request->product_details;
                }
                if ($request->add_info !== null) {
                    $product->add_info = $request->add_info;
                }
                if ($request->short_discriiption !== null) {
                    $product->short_discriiption = $request->short_discriiption;
                }
                if ($request->tags !== null) {
                    $product->tags = trim((string) preg_replace('/\s*,\s*/', ',', str_replace('-', ' ', (string) $request->tags)));
                }
                $shipping = $intOrNull($request->shipping_price);
                if ($shipping !== null) {
                    $product->shipping_price = $shipping;
                }
                $slug = trim((string) $request->input('slug', ''));
                if ($slug !== '') {
                    $product->slug = $slug;
                }
                $brand = $intOrNull($request->brand);
                if ($brand !== null) {
                    $product->setAttribute('brand', $brand);
                }
                if ($request->ptype !== null) {
                    $product->ptype = $request->ptype;
                }
                $subcat = $intOrNull($request->subcategory_id);
                if ($subcat !== null) {
                    $product->subcategory_id = $subcat;
                }
                if(isset($home_cats))
                $product->home_cats=$home_cats;
                else
                $product->home_cats=$product->home_cats ?: '';
                $selling = $intOrNull($request->selling_price);
                if ($selling !== null) {
                    $product->selling_price = $selling;
                }
                $discount = $intOrNull($request->discount_price);
                if ($discount !== null) {
                    $product->discount_price = $discount;
                }
                $qty = $intOrNull($request->product_quantity);
                if ($qty !== null) {
                    $product->product_quantity = $qty;
                }
                if ($request->size !== null) {
                    $product->size = $request->size;
                }
                if ($request->made_in !== null) {
                    $product->made_in = $request->made_in;
                }
                $product->main_slider=isset($request->main_slider) ? 1 : 0;
                $product->hot_deal=isset($request->hot_deal) ? 1 : 0;
                $product->New_Arrival=isset($request->New_Arrival) ? 1 : 0;
                $product->Featured=isset($request->Featured) ? 1 : 0;
                $product->best_rated=isset($request->best_rated) ? 1 : 0;
                $product->mid_slider=isset($request->mid_slider) ? 1 : 0;
                $product->hot_new=isset($request->hot_new) ? 1 : 0;
                $product->Sale=isset($request->Sale) ? 1 : 0;
                $product->status=1;
                $this->applyProductPdpFields($request, $product);
                
                // dd($request->short_discriiption);
                $product->save();
                $this->syncProductShades($request, $product->id);
                $this->syncProductFaqs($request, $product->id);
                
                // dd($request->gallary_images);
                
                 if ($request->hasFile('gallary_images')) {
                foreach ($request->file('gallary_images') as $image) {
                    $this->storeGalleryFile($image, $hiddenId);
            }
                 }

                
                
                
    
                
                $webName = env('WEB_NAME', 'Store');
                $seoTitle = trim((string) $request->stitle) !== ''
                    ? $request->stitle
                    : ('Buy ' . $productName . ' | ' . $webName);
                $seoDesc = trim((string) $request->sdescription) !== ''
                    ? $request->sdescription
                    : strip_tags((string) $request->short_discriiption);
                $seoKeys = trim((string) ($request->skeywords ?: $request->tags));
                $seoKeys = trim(preg_replace('/\s+/', ' ', str_replace('-', ' ', $seoKeys)));

                $seo = ProductsToMeta::where('pid', '=', $hiddenId)->orderByDesc('id')->first();
                $seoEmpty = trim((string) $request->stitle) === ''
                    && trim((string) $request->sdescription) === ''
                    && trim((string) $request->skeywords) === '';
                if($seo !== null){
                    if (!$seoEmpty || trim((string) $seo->title) === '' || $seo->title === 'Buy  | Store') {
                        $seo->title = $seoTitle;
                        $seo->description = $seoDesc;
                        $seo->keywords = $seoKeys;
                        $seo->save();
                    }
                }else{
                    $seo = new ProductsToMeta;
                    $seo['title'] = $seoTitle;
                    $seo['description'] = $seoDesc;
                    $seo['keywords'] = $seoKeys;
                    $seo['pid'] = $hiddenId;
                    $seo->save();
                }
                
                
            }else{
                // dd($request);
                $product=new Product();
                StoreContext::assignToModel($product);
                
                // if(isset($request->image_one)){
                //     $imageone = $request->image_one;
                //     $pimage_name = time().$imageone->getClientOriginalName();
                //     $imageone->move(public_path('/images/products/'),$pimage_name);
                //     $product->image_one = 'public/images/products/'.$pimage_name;
                // }
                if ($request->hasFile('image_one')) {
                    $path = ProductImageProcessor::store($request->file('image_one'), 'images/products');
                    if (!$path) {
                        $file = $request->file('image_one');
                        $dir = public_path('images/products');
                        if (!is_dir($dir)) {
                            @mkdir($dir, 0775, true);
                        }
                        $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
                        $name = time() . '_' . uniqid() . '.' . $ext;
                        $file->move($dir, $name);
                        $path = 'public/images/products/' . $name;
                    }
                    $product['image_one'] = $path;
                }
                $product->slug= strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $productName)));
                
                $product->category_id=$cats;
                $product->product_name=$productName;
                $product->product_details=$request->product_details;
                $product->short_discriiption=$request->short_discriiption;
                $product->add_info=$request->add_info;
                $product->tags = trim((string) preg_replace('/\s*,\s*/', ',', str_replace('-', ' ', (string) $request->tags)));
                $product->shipping_price=$intOrNull($request->shipping_price);
                $product->slug=$request->slug;
                $product->setAttribute('brand', $intOrNull($request->brand));
                $product->ptype=$request->ptype;
                $product->subcategory_id=$intOrNull($request->subcategory_id);
                if(isset($home_cats))
                $product->home_cats=$home_cats;
                else
                $product->home_cats='';
                $product->selling_price=$intOrNull($request->selling_price);
                $product->discount_price=$intOrNull($request->discount_price);
                $product->product_quantity=$intOrNull($request->product_quantity);
                $product->size=$request->size;
                $product->made_in=$request->made_in;
                $product->main_slider=isset($request->main_slider) ? 1 : 0;
                $product->hot_deal=isset($request->hot_deal) ? 1 : 0;
                $product->New_Arrival=isset($request->New_Arrival) ? 1 : 0;
                $product->Featured=isset($request->Featured) ? 1 : 0;
                $product->best_rated=isset($request->best_rated) ? 1 : 0;
                $product->mid_slider=isset($request->mid_slider) ? 1 : 0;
                $product->hot_new=isset($request->hot_new) ? 1 : 0;
                $product->Sale=isset($request->Sale) ? 1 : 0;
                $product->status=1;
                $this->applyProductPdpFields($request, $product);
                
                
                $product->save();
    
                $lastid = $product->id;
                $this->syncProductShades($request, $lastid);
                $this->syncProductFaqs($request, $lastid);
                if ($request->hasFile('gallary_images')) {
                foreach ($request->file('gallary_images') as $image) {
                    $this->storeGalleryFile($image, $lastid);
            }
                }
                
               
                $webName = env('WEB_NAME', 'Store');
                $seo = new ProductsToMeta;
                $seo['title'] = trim((string) $request->stitle) !== ''
                    ? $request->stitle
                    : ('Buy ' . $productName . ' | ' . $webName);
                $seo['description'] = trim((string) $request->sdescription) !== ''
                    ? $request->sdescription
                    : strip_tags((string) $request->short_discriiption);
                $seoKeys = trim((string) ($request->skeywords ?: $request->tags));
                $seo['keywords'] = trim(preg_replace('/\s+/', ' ', str_replace('-', ' ', $seoKeys)));
                $seo['pid'] = $lastid;
                $seo->save();
                
            }
            
            
            
            
            
            

            if ($this->productFormWantsJson($request)) {
                session()->flash('msg', 'Product Saved Successfully');
                session()->flash('msg_type', 'success');
                return response()->json([
                    'ok' => true,
                    'id' => (int) ($product->id ?? $hiddenId),
                    'redirect' => '/admin/products?saved=1',
                    'msg' => 'Product Saved Successfully',
                ]);
            }

            return $this->relativeRoute('admins.products')->with([
                'msg'=>'Product Saved Successfully',
                'msg_type'=>'success',
            ]);
          } catch (\Throwable $e) {
            \Log::error('product_form save failed: '.$e->getMessage(), [
                'product_id' => $id,
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);
            if ($this->productFormWantsJson($request)) {
                return response()->json([
                    'ok' => false,
                    'msg' => 'Could not save product. '.$e->getMessage(),
                ], 500);
            }
            return redirect()->back()->withInput()->with([
                'msg' => 'Could not save product. '.$e->getMessage(),
                'msg_type' => 'error',
            ]);
          }
        }
        try {
            $id = (int) $id;
            $categories=Category::orderBy('name')->get(['id','name']);
            $scategories=SubCategory::orderBy('name')->get(['id','name','category_id']);

            $colors = Schema::hasTable('colors') ? Colors::all() : collect();
            $brands = Schema::hasTable('brands') ? Brand::orderBy('name')->get(['id','name']) : collect();
            $size = Schema::hasTable('size') ? Size::all() : collect();
            $calarity = Schema::hasTable('calarity') ? DB::table('calarity')->get() : collect();
            $home_cats = Schema::hasTable('home_cats') ? DB::table('home_cats')->where('status','=',1)->get() : collect();
            $shap = Schema::hasTable('shap') ? Shap::all() : collect();
            if($id>0) {
                $edit=$this->assertStoreOwns(Product::findorFail($id));
            } else {
                $edit = new Product();
                $edit->setAttribute('brand', null);
            }
            $seo = ProductsToMeta::where('pid', $id)->orderByDesc('id')->get();
            $productShades = ($id > 0 && Schema::hasTable('product_shades'))
                ? ProductShade::where('product_id', $id)->orderBy('sort')->orderBy('id')->get()
                : collect();
            $productFaqs = collect();
            if ($id > 0 && Schema::hasTable('pfaqs')) {
                $faqQuery = DB::table('pfaqs')->where('product_id', $id);
                if (Schema::hasColumn('pfaqs', 'sort')) {
                    $faqQuery->orderBy('sort');
                }
                $productFaqs = $faqQuery->orderBy('id')->get();
            }
            $view = view('admins.product_form',compact('categories','scategories','brands','edit','seo','colors','size','calarity','shap','home_cats','productShades','productFaqs'));
            $view->render();
            return $view;
        } catch (\Throwable $e) {
            \Log::error('product_form page failed: '.$e->getMessage(), [
                'product_id' => $id,
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);
            return redirect(route('admins.products'))->with([
                'msg' => 'Could not open product form. '.$e->getMessage(),
                'msg_type' => 'error',
            ]);
        }
    }
    private function convertToWebp($sourcePath)
    {
        $image = imagecreatefromstring(file_get_contents($sourcePath));
        imagewebp($image, $sourcePath . '.webp', 80);
        imagedestroy($image);
    }
    
    public function page_form(Request $request,$id=0)
    {
         
         
        $edit=null;
        if ($request->isMethod('post')){
            if(isset($_REQUEST['section']))
            {
                if(empty($request->name)){
                return back()->with([
                    'msg'=>'section name is Required!',
                    'msg_type'=>'danger',
                ]);
                if(empty($request->menu)){
                return back()->with([
                    'msg'=>'section Parent menu is Required!',
                    'msg_type'=>'danger',
                ]);
            }
                
            }
            }
            else
            {
            if(empty($_REQUEST['name'])){
                
                return back()->with([
                    'msg'=>'name field Required!',
                    'msg_type'=>'danger',
                ]);
            }
            }
            
            if($request->hidden_id){
                if(isset($_REQUEST['section']))
                {
                    $in = array(
                        'name' => $request->name,
                        'position' => $request->position,
                        'status' => $request->status,
                        'menu' => $request->menu,
                        'content'=>utf8_encode($request->content),
                        'menu_type' => $request->menu_type,
                        );
                        $id = DB::table('sections')->where('id', $request->hidden_id)->update($in);
                        if($id)
                        {
                            return redirect(route('admins.msections'))->with([
                'msg'=>'Section update Successfully',
                'msg_type'=>'success',
            ]);
                        }
                }
                else
                {
                    $page = Pages::find($request->hidden_id);
                    $page->name=$request->name;
                    $page->menu_type=$request->menu_type;
                    $page->slug=$request->slug;
                    $page->content=utf8_encode($request->content);
                    $page->status=$request->status;
                    $page->position=$request->position;
                    $page->seo_title=$request->seo_title;
                    $page->seo_description=$request->seo_description;
                    // $page->seo_meta=$request->seo_meta;
                    $page->seo_keywords=$request->seo_keywords;
                    $page->section=$request->sections;
                    $page->page_image_status=$request->image_status;
                    if($request->page_image_one)
                    {
                        $file = $request->page_image_one;
                        
                        $name = time().$file->getClientOriginalName();
                        $file->move(public_path('img/slider'),$name);
                        $page['page_image'] = $name;
                    }
                    
                    $page->parent=$request->parent;
                     $page->route=$request->route;
                    $page->save();
                }
                
            }else{
                
                if(isset($_REQUEST['section']))
                {
                    $in = array(
                        'name' => $request->name,
                        'position' => $request->position,
                        'status' => $request->status,
                        'menu' => $request->menu,
                        );
                        $id = DB::table('sections')->insert($in);
                        if($id)
                        {
                            return redirect(route('admins.msections'))->with([
                'msg'=>'Section add Successfully',
                'msg_type'=>'success',
            ]);
                        }
                    
                }
                else
                {
                if(isset($_REQUEST['section']))
                {
                    return back()->with([
                        'msg'=>'name field is Required!',
                        'msg_type'=>'danger',
                    ]);
                }
                
                $page = new Pages();
                $page->name=$request->name;
                $page->slug=$request->slug;
                $page->content=$request->content;
                $page->position=$request->position;
                $page->seo_title=$request->seo_title;
                $page->seo_description=$request->seo_description;
                // $page->seo_meta=$request->seo_meta;
                $page->seo_keywords=$request->seo_keywords;
                $page->status=$request->status;
                $page->parent=$request->parent;
                $page->section=$request->sections;
                 $page->page_image_status=1;
                    if($request->page_image_one)
                    {
                        $file = $request->page_image_one;
                        
                        $name = time().$file->getClientOriginalName();
                        $file->move(public_path('img/slider'),$name);
                        $page['page_image'] = $name;
                    }
                    
                $page->route=$request->route;
                $page->save();
            }   
            }
            
            return redirect(route('admins.pages'))->with([
                'msg'=>'pages Saved Successfully',
                'msg_type'=>'success',
            ]);
        }
        $page = Pages::all();
        $sections = DB::table('sections')->get();
        
        
        if(isset($_REQUEST['section']))
        {
            if($id > 0)
            {
                $edit = DB::table('sections')->where('sections.id', $id)->first();
            }
            return view('admins.section_form',compact('page','edit'));
        }
        else{
            if($id>0){
            $edit=Pages::findorFail($id);
        }
        $categories=Category::all();
        // dd($categories);
        $products=Product::all();
            return view('admins.page_form',compact('page','edit','sections','categories','products'));
        }
        $categories=Category::all();
        $products=Product::all();
        return view('admins.page_form',compact('page','edit','categories','products'));
    }
    public function get_subCategory_html(Request $request)
    {
        $options="";
        $sub_categories=SubCategory::where('category_id',$request->category_id)->get();
        $sub_cat_id=$request->sub_category_id;
        if(count($sub_categories)>0){
            foreach($sub_categories as $sub_category)
            {
                $selected=$sub_cat_id>0 && $sub_category->id==$sub_cat_id ? "selected" : null;
                $options.='<option '.$selected.' value="'.$sub_category->id.'">'.$sub_category->name.'</option>';
            }
        }
        echo $options;
    }
    public function product_delete($id)
    {
        $product=Product::find($id);
        $img_one=public_path().'/'.$product->image_one;
        if(\File::exists($img_one)){
            \File::delete($img_one);
        } 
        $img_two=public_path().'/'.$product->image_two;
        if(\File::exists($img_two)){
            \File::delete($img_two);
        } 
        $img_three=public_path().'/'.$product->image_three;
        if(\File::exists($img_three)){
            \File::delete($img_three);
        } 
        $product->delete();
        return redirect(route('admins.products'))->with([
            'msg'=>'Product Deleted Successfully',
            'msg_type'=>'success',
        ]);
    }
    public function gallery_delete($id)
    {
        $gallery = Gallerie::find($id);
        if (!$gallery) {
            return redirect()->back()->with([
                'msg' => 'Gallery image not found.',
                'msg_type' => 'error',
            ]);
        }
        $rel = ltrim((string) $gallery->photo, '/');
        if (strpos($rel, 'public/') === 0) {
            $rel = substr($rel, 7);
        }
        $img = public_path($rel);
        if ($rel !== '' && \File::exists($img)) {
            \File::delete($img);
        }
        $productId = $gallery->product_id;
        $gallery->delete();
        return redirect()->route('admins.product_form', $productId)->with([
            'msg' => 'Gallery image deleted.',
            'msg_type' => 'success',
        ]);
    }
    public function review_delete($id)
    {
        $product=Rating::find($id);
        $product->delete();
        return redirect(route('admins.review'))->with([
            'msg'=>'Review Deleted Successfully',
            'msg_type'=>'success',
        ]);
    }
    public function order_delete($id)
    {
        $deleted = DB::table('orders')->where('id', $id)->delete();

        if($deleted)
        {
        return redirect(route('admins.orders'))->with([
            'msg'=>'Order Deleted Successfully',
            'msg_type'=>'success',
        ]);
        }
        else
        {
            return redirect(route('admins.orders'))->with([
            'msg'=>'Order not found',
            'msg_type'=>'error',
        ]);
        }
    }
    public function meg_delete($id)
    {
        $product=Contact::find($id);
        $product->delete();
        return redirect(route('admins.contact'))->with([
            'msg'=>'Message Deleted Successfully',
            'msg_type'=>'success',
        ]);
    }
    
    public function order_edit($id)
    {
        return redirect(url('admin/order-detail/' . $id));
    }
    private function send_grid($to,$subj, $html,$from = 'info@live-x-martplace.com')
    {
        $arrayEmails = [$to];
$emailSubject = $subj;
$emailBody = $html;
$_SESSION['email_msg'] = $html ;

Mail::send('emails.normal',
	['html' => $emailBody],
	function($message) use ($arrayEmails, $emailSubject) {
		$message->to($arrayEmails)
        ->subject($emailSubject)->setBody($_SESSION['email_msg'], 'text/html');
        unset($_SESSION['email_msg']);
	}
);
        return true;


    }
    
    public function up_delivery_status(Request $request)
    {
        $order = \App\Models\Order::withoutStore()->find($request->id);
        if (!$order) {
            return redirect(route('admins.orders'))->with([
                'msg' => 'Order not found',
                'msg_type' => 'error',
            ]);
        }
        if (Schema::hasColumn('orders', 'store_id') && StoreContext::id() && (int) $order->store_id !== (int) StoreContext::id()) {
                   return redirect(route('admins.orders'))->with([
                'msg' => 'Order not found',
                'msg_type' => 'error',
            ]);
        }

        $dstatus = (int) $request->dstatus;
        if (Schema::hasColumn('orders', 'dstatus')) {
            $order->dstatus = $dstatus;
        }
        if (Schema::hasColumn('orders', 'shipping_company')) {
            $order->shipping_company = $request->company;
        }
        if (Schema::hasColumn('orders', 'track_url')) {
           $order->track_url = $request->track_url;
        }
        if (Schema::hasColumn('orders', 'track_no')) {
           $order->track_no = $request->track_no;
        }
        if (Schema::hasColumn('orders', 'note')) {
           $order->note = $request->note;
        }

        if (in_array($dstatus, [1, 2, 3, 4], true)) {
            $order->status = 2;
        } else {
            $order->status = 0;
        }
           $order->save();

        return redirect(url('admin/order-detail/' . $order->id))->with([
            'msg' => 'Order Updated Successfully',
            'msg_type' => 'success',
        ]);
    }
    
    public function page_delete($id)
    {
        $product=Pages::find($id);
        $product->delete();
        return redirect(route('admins.pages'))->with([
            'msg'=>'Page Deleted Successfully',
            'msg_type'=>'success',
        ]);
    }
    public function section_delete($id)
    {
        $product=DB::table('sections')->delete($id);
        // $product->delete();
        return redirect(route('admins.msections'))->with([
            'msg'=>'Section Deleted Successfully',
            'msg_type'=>'success',
        ]);
    }
    public function update_product_status(Request $request)
    {
        $product = $this->assertStoreOwns(Product::find($request->product_id));
        if (!$product) {
            return response()->json(['msg' => 'Product not found', 'msg_type' => 'error'], 404);
        }
        $product->status = (int) $request->input('status', $request->input('Status', 0)) ? 1 : 0;
        $product->save();
        return response()->json([
            'msg'=>'Product Status Updated',
            'msg_type'=>'success',
        ]);
    }

    public function update_product_featured(Request $request)
    {
        $product = $this->assertStoreOwns(Product::find($request->product_id));
        if (!$product) {
            return response()->json(['msg' => 'Product not found', 'msg_type' => 'error'], 404);
        }
        $product->Featured = (int) $request->input('featured', 0) ? 1 : 0;
        $product->save();
        return response()->json([
            'msg' => $product->Featured ? 'Product will show on homepage' : 'Product removed from homepage',
            'msg_type' => 'success',
        ]);
    }
    public function update_review_status(Request $request)
    {
        $product=Rating::find($request->review_id);
        $product->status=$request->Status;
        $product->save();
        return response()->json([
            'msg'=>'Review Status Updated',
            'msg_type'=>'success',
        ]);
    }
    public function media(Request $request,$id=0,$delete=null){
        if (!Schema::hasTable('media')) {
            try {
                Schema::create('media', function ($table) {
                    $table->increments('id');
                    $table->text('name')->nullable();
                    $table->text('icon')->nullable();
                    $table->text('link')->nullable();
                    $table->timestamps();
                });
            } catch (\Throwable $e) {
                return redirect(route('admins.dashboard'))->with([
                    'msg' => 'Media table is missing. Run migrations.',
                    'msg_type' => 'error',
                ]);
            }
        }

        $edit = null;
        if (isset($delete) && $id > 0) {
            $row = Media::find($id);
            if ($row) {
                $row->delete();
            }
            return redirect(route('admins.media'))->with([
                'msg' => 'Media Deleted Successfully',
                'msg_type' => 'success',
            ]);
        }
        if ($id > 0 && !isset($delete)) {
            $edit = Media::find($id);
        }
        if ($request->isMethod('post')) {
            $postedId = $this->postedHiddenId($request);
            $name = trim((string) $request->input('name', ''));
            $icon = trim((string) $request->input('icon', ''));
            $link = trim((string) $request->input('link', ''));
            if ($name === '') {
                return redirect()->back()->withInput()->with([
                    'msg' => 'Name is required.',
                    'msg_type' => 'error',
                ]);
            }

            try {
                $row = $postedId > 0 ? Media::find($postedId) : new Media();
                if ($postedId > 0 && !$row) {
                    return redirect(route('admins.media'))->with([
                        'msg' => 'Media not found.',
                        'msg_type' => 'error',
                    ]);
                }
                $row->name = $name;
                $row->icon = $icon;
                $row->link = $link;
                if (!$row->exists) {
                    $row->created_at = now();
                }
                $row->updated_at = now();
                $row->save();
            } catch (\Throwable $e) {
                return $this->adminSaveFailed($e);
            }

            return redirect(route('admins.media'))->with([
                'msg' => $postedId > 0 ? 'Media updated successfully' : 'Media saved successfully',
                'msg_type' => 'success',
            ]);
        }

        try {
            $categories = Media::orderByDesc('id')->get();
        } catch (\Throwable $e) {
            $categories = collect();
        }
        return view('admins.media', compact('categories', 'edit'));
    }
    public function blog_category(Request $request, $id = 0, $delete = null)
    {
        $edit = null;
        if (isset($delete) && $id > 0) {
            Blog_Category::find($id)?->delete();
            return redirect(route('admins.blog_category'))->with([
                'msg' => 'Blog Category Deleted Successfully',
                'msg_type' => 'success',
            ]);
        }
        if ($id > 0 && !isset($delete)) {
            $edit = Blog_Category::find($id);
        }
        if ($request->isMethod('post')) {
            $category = $this->postedHiddenId($request) > 0
                ? Blog_Category::find($this->postedHiddenId($request))
                : new Blog_Category();
            if (!$category) {
                return redirect(route('admins.blog_category'))->with([
                    'msg' => 'Category not found.',
                    'msg_type' => 'error',
                ]);
            }
            $title = trim((string) $request->input('title_english', 'Blog'));
            $slug = trim((string) $request->input('slug', ''));
            if ($slug === '') {
                $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title), '-')) ?: 'blog';
            }
            if (Schema::hasColumn('post_categories', 'title_english')) {
                $category->title_english = $title;
            }
            if (Schema::hasColumn('post_categories', 'name')) {
                $category->name = $title;
            }
            if (Schema::hasColumn('post_categories', 'slug')) {
                $category->slug = $slug;
            }
            if (Schema::hasColumn('post_categories', 'title_urdu')) {
                $category->title_urdu = $request->input('title_urdu');
            }
            if (Schema::hasColumn('post_categories', 'title')) {
                $category->title = $request->input('title', $title);
            }
            if (Schema::hasColumn('post_categories', 'description')) {
                $category->description = $request->input('seo_des');
            }
            if (Schema::hasColumn('post_categories', 'keywords')) {
                $category->keywords = $request->input('seo_key');
            }
            if (!$category->exists && Schema::hasColumn('post_categories', 'created_at')) {
                $category->created_at = now();
            }
            $category->updated_at = now();
                $category->save();
            
            return redirect(route('admins.blog_category'))->with([
                'msg' => 'Blog Category Saved Successfully',
                'msg_type' => 'success',
            ]);
        }
        $categories = Blog_Category::all();
        return view('admins.blog_category', compact('categories', 'edit'));
    }
    public function blog(Request $request, $id = 0, $delete = null)
    {
        $edit = null;
        if (isset($delete) && $id > 0) {
            Blog_Post::find($id)?->delete();
            return redirect(route('admins.blog'))->with([
                'msg' => 'Blog Deleted Successfully',
                'msg_type' => 'success',
            ]);
        }
        if ($id > 0 && !isset($delete)) {
            $edit = Blog_Post::find($id);
            if (!$edit) {
                return redirect(route('admins.blog'))->with([
                    'msg' => 'Blog not found.',
                    'msg_type' => 'error',
                ]);
            }
        }
        if ($request->isMethod('post')) {
            $postedId = $this->postedHiddenId($request);
            $post = $postedId > 0 ? Blog_Post::find($postedId) : new Blog_Post();
            if ($postedId > 0 && !$post) {
                return redirect(route('admins.blog'))->with([
                    'msg' => 'Blog not found.',
                    'msg_type' => 'error',
                ]);
            }

            $title = trim((string) (
                $request->input('title_english')
                ?? $request->input('post_title')
                ?? $request->input('title')
                ?? ''
            ));
            if ($title === '' && $postedId > 0 && $post) {
                $title = trim((string) ($post->title_english ?? $post->title ?? ''));
            }
            if ($title === '') {
                return redirect()->back()->withInput()->with([
                    'msg' => 'Title is required.',
                    'msg_type' => 'error',
                ]);
            }

            $body = (string) $request->input('description', '');
            $slugSource = $title;
            $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $slugSource), '-')) ?: ('blog-' . time());
            $seoTitle = trim((string) $request->input('title', '')) ?: $title;
            $seoDesc = trim((string) $request->input('seo_des', '')) ?: $title;
            $seoKeys = trim((string) $request->input('seo_key', '')) ?: $title;

            try {
                if (Schema::hasColumn('posts', 'title_english')) {
                    $post->title_english = $title;
                }
                if (Schema::hasColumn('posts', 'title')) {
                    $post->title = $seoTitle;
                }
                if (Schema::hasColumn('posts', 'slug')) {
                    $post->slug = $slug;
                }
                if (Schema::hasColumn('posts', 'description_english')) {
                    $post->description_english = $body;
                }
                if (Schema::hasColumn('posts', 'content')) {
                    $post->content = $body;
                }
                if (Schema::hasColumn('posts', 'description')) {
                    $post->description = $seoDesc;
                }
                if (Schema::hasColumn('posts', 'keywords')) {
                    $post->keywords = $seoKeys;
                }
                if (Schema::hasColumn('posts', 'category_id')) {
                    $post->category_id = $request->filled('category') ? (int) $request->input('category') : null;
                }
                if (Schema::hasColumn('posts', 'status')) {
                    $post->status = (int) $request->input('status', $post->exists ? ($post->status ?? 1) : 1) === 1 ? 1 : 0;
                }
                if ($request->hasFile('image') && Schema::hasColumn('posts', 'image')) {
                    $path = ProductImageProcessor::store($request->file('image'), 'images/blogs');
                    if ($path) {
                        $post->image = $path;
                    }
                }
                if (!$post->exists && Schema::hasColumn('posts', 'created_at')) {
                    $post->created_at = now();
                }
                if (Schema::hasColumn('posts', 'updated_at')) {
                    $post->updated_at = now();
                }
                $post->save();
            } catch (\Throwable $e) {
                return $this->adminSaveFailed($e);
            }

            return redirect(route('admins.blog'))->with([
                'msg' => $postedId > 0 ? 'Blog updated successfully' : 'Blog saved successfully',
                'msg_type' => 'success',
            ]);
        }

        $select = ['id', 'slug', 'image', 'status', 'created_at', 'updated_at'];
        foreach (['title', 'title_english', 'shopify_handle', 'category_id'] as $col) {
            if (Schema::hasColumn('posts', $col)) {
                $select[] = $col;
            }
        }
        $categories = Blog_Post::query()
            ->select($select)
            ->orderByDesc('id')
            ->get();

        return view('admins.blog_posts', compact('categories', 'edit'));
    }
    
    
    
       public function orders_all(Request $request,$id=0,$delete=null){
           
          
        
       if(isset($delete) && $id > 0){
    DB::table('orders')->where('id', $id)->delete();
    return redirect(route('admins.all-orders'))->with([
        'msg' => 'Order Deleted Successfully',
        'msg_type' => 'success',
    ]);
}

       
       
       $orders = DB::table('orders')->get();
        return view('admins.all-orders', ['orders' => $orders]);
         
       
    }
    
    
    
     public function orders_all_api()
{
    $status = $_GET['status'];
    $start = $_GET['start'];
    $length = $_GET['length'];
    $srch = $_GET['search']['value'];

$query = DB::table('orders')->orderBy('id', 'asc');



if (!empty($srch)) {
    $query->where(function($q) use ($srch) {
        $q->where('city', 'like', '%' . $srch . '%')
          ->orWhere('customer_name', 'like', '%' . $srch . '%')
          ->orWhere('phone', 'like', '%' . $srch . '%')
          ->orWhere('address', 'like', '%' . $srch . '%')
          ->orWhere('email', 'like', '%' . $srch . '%');
    });
}


$tot = $query->get();

$ret = $query->offset($start)->limit($length)->get();

    $data = array();
    $i = 0;
    foreach($ret as $k => $v)
    {
        $i++;
        
        if($v->status == 1){
           $st = '<a class="btn btn-success btn-block">Not Delivered</a>
               <a href="' . url('admin/mark-as-delivered/' . $v->id) . '" class="btn btn-info  btn-block">Mark as Delivered</a>
        ';  
        }else if($v->status == 2){
              $st = '<a  class="btn btn-success btn-block">Delivered</a> ';
        }
        
       
         $actions = '<a href="' . url('admin/detail/' . $v->id) . '" target="_blank" class="btn btn-info btn-block">View More</a>
                            <a href="' . url('admin/delete-orders/' . $v->id) . '" class="btn btn-danger btn-block">Delete</a>';

         

        $data[] = array($start + $i, $v->customer_name, $v->phone, $v->email, $v->city, $v->address, $st,$actions);
    }
    
    $r = array('draw' => $_GET['draw'], 'recordsTotal' => count($tot), 'recordsFiltered' => count($tot), 'data' => $data);
    echo json_encode($r);
    exit();
}
    
    
    
    public function new_orders_delete($id)
    {
        $del = DB::table('orders')->delete($id);
        if($del){
           return redirect(route('admins.all-orders'))->with([
                'msg'=>'Order Deleted Successfully',
                'msg_type'=>'success',
            ]);
        }else{
            return back()->with('message', "something went wrong");
        }
    }
    
    public function status_deliverd($id)
{
    
    $updated = DB::table('orders')
                 ->where('id', $id)
                 ->update(['status' => 2]);

    if($updated){
        return redirect(route('admins.all-orders'))->with([
            'msg' => 'Order status updated to delivered successfully',
            'msg_type' => 'success',
        ]);
    } else {
        return back()->with('message', "Something went wrong");
    }
}


public function detail($id)
{
    $q = DB::table('orders')->where('id', $id);
    if (Schema::hasColumn('orders', 'store_id') && StoreContext::id()) {
        $q->where('store_id', StoreContext::id());
    }
    $order = $q->first();
    if (!$order) {
        return redirect(route('admins.orders'))->with([
            'msg' => 'Order not found',
            'msg_type' => 'error',
        ]);
    }

    $productDetails = json_decode($order->product_detail ?? '[]', true);
    if (!is_array($productDetails)) {
        $productDetails = [];
    }

    $lineItems = [];
    foreach ($productDetails as $detail) {
        $pid = (int) ($detail['id'] ?? 0);
        $qty = (int) ($detail['qty'] ?? 1);
        $product = $pid ? DB::table('products')->where('id', $pid)->first() : null;
        if (!$product) {
            continue;
        }
        $unit = (float) (($product->discount_price ?: $product->selling_price) ?? 0);
        $lineItems[] = [
            'id' => $pid,
                'name' => $product->product_name,
            'sku' => $product->product_code ?? ($product->sku ?? ''),
            'image' => $product->image_one ?? '',
            'qty' => $qty,
            'unit' => $unit,
            'line' => $unit * $qty,
        ];
    }

    $setting = DB::table('setting');
    if (Schema::hasColumn('setting', 'store_id') && StoreContext::id()) {
        $setting->where('store_id', StoreContext::id());
    }
    $setting = $setting->first() ?: DB::table('setting')->where('id', 1)->first();

    return view('admins.order_detail', [
        'order' => $order,
        'lineItems' => $lineItems,
        'setting' => $setting,
    ]);
}

    
    
    
    
    
    public function post_form(Request $request,$id=0)
    {

    }
    public function post_delete(){
        
    }

    public function slider(Request $request,$id=0,$delete=null)
    {
        $edit=null;
        if(isset($delete) && $id>0){
            $slider=Slider::find($id);
            $file_path=public_path().'/'.$slider->slider_image;
            if(\File::exists($file_path)){
                \File::delete($file_path);
            }           
            $slider->delete();
            return redirect(route('admins.slider'))->with([
                'msg'=>'Slider Deleted Successfully',
                'msg_type'=>'success',
            ]);
        }
        if($id>0 && !isset($delete)){
            $edit=Slider::find($id);
        }
        if ($request->isMethod('post')) {
            if($this->postedHiddenId($request) > 0){
                $slider=Slider::find($request->hidden_id);
            }else{
                $slider=new Slider();
                $slider->created_at=Date('Y-m-d h:i:s');
            }
            $slider->p = $request->p;
            $slider->button = $request->button;
            $slider->heading = $request->heading;
            $slider->image_url = $request->image_url;
            $slider->ga_id = $request->ga_id;
            $slider->ga_name = $request->ga_name;
            $slider->title_size = $request->title_size ?: '18px';
            $slider->sort = (int) ($request->sort ?? 0);
            $slider->status = $request->has('status') ? 1 : 0;
            $slider->updated_at=Date('Y-m-d h:i:s');
            
           if ($request->hasFile('slider_image')) {
            $path = ProductImageProcessor::store($request->file('slider_image'), 'img/slider');
            if ($path) {
                $slider['slider_image'] = basename($path);
            }
        }



            // if($request->slider_image)
            // {
            //     $file = $request->slider_image;
                
            //     $name = time().$file->getClientOriginalName();
            //     $file->move(public_path('img/slider'),$name);
            //     $slider['slider_image'] = $name;
                
                
                
            //     // if($request->hidden_id){
            //     //     $image=public_path().'/'.$slider->slider_image;
            //     //     if(\File::exists($image)){
            //     //         \File::delete($image);
            //     //     } 
            //     // }
            //     // $img_name=hexdec(uniqid()).'.'.$request->slider_image->getClientOriginalExtension();
            //     // $img_path='/images/sliders/'.$img_name;
            //     // \Image::make($request->slider_image)->save(public_path().'/images/sliders/'.$img_name);
            //     // $slider->slider_image=$img_path;
            // }
            
            $slider->save();
            return redirect(route('admins.slider'))->with([
                'msg'=>'Slider Saved Successfully',
                'msg_type'=>'success',
            ]);
        }
        $sliders=Slider::orderBy('sort')->orderBy('id')->get();
        $categories=Category::all();
        return view('admins.slider',compact('sliders','categories','edit'));
    }
    public function clients(Request $request, $id = 0, $delete = null)
    {
        $edit = null;
        if (isset($delete) && $id > 0) {
            $client = Client::find($id);
            if ($client) {
                if (!empty($client->image)) {
                    $file_path = public_path('img/clients/' . basename($client->image));
                    if (\File::exists($file_path)) {
                        \File::delete($file_path);
                    }
                }
                $client->delete();
            }
            return redirect(route('admins.clients'))->with([
                'msg' => 'Client Deleted Successfully',
                'msg_type' => 'success',
            ]);
        }
        if ($id > 0 && !isset($delete)) {
            $edit = Client::find($id);
        }
        if ($request->isMethod('post')) {
            $postTooLarge = $this->clientPostTooLargeError($request);
            if ($postTooLarge) {
                return $this->clientFormErrorRedirect($request, $postTooLarge);
            }

            $uploadError = $this->clientImageUploadError($request);
            if ($uploadError) {
                return $this->clientFormErrorRedirect($request, $uploadError);
            }

            $rules = [
                'label' => 'required|string|max:255',
                'sort' => 'nullable|integer|min:0',
            ];
            if ($this->postedHiddenId($request) <= 0) {
                $rules['image'] = 'required|image|mimes:jpeg,jpg,png,gif,webp|max:10240';
            } elseif ($request->hasFile('image')) {
                $rules['image'] = 'image|mimes:jpeg,jpg,png,gif,webp|max:10240';
            }

            try {
                $request->validate($rules);
            } catch (ValidationException $e) {
                return redirect()
                    ->back()
                    ->withInput()
                    ->withErrors($e->errors())
                    ->with([
                        'msg' => 'Validation failed: ' . collect($e->errors())->flatten()->first(),
                        'msg_type' => 'error',
                    ]);
            }

            if ($this->postedHiddenId($request) > 0) {
                $client = Client::find($request->hidden_id);
                if (!$client) {
                    return redirect()->route('admins.clients')->with([
                        'msg' => 'Client not found.',
                        'msg_type' => 'error',
                    ]);
                }
            } else {
                $client = new Client();
                $client->created_at = date('Y-m-d H:i:s');
            }

            $client->label = $request->label;
            $client->sort = $request->sort ?? 0;

            if ($request->hasFile('image')) {
                $storeResult = $this->storeClientImage($request->file('image'), $client->image);
                if (empty($storeResult['name'])) {
                    return $this->clientFormErrorRedirect(
                        $request,
                        $storeResult['error'] ?? 'Could not save image.'
                    );
                }
                $client->image = $storeResult['name'];
            } elseif ($this->postedHiddenId($request) > 0 && $this->clientImageWasSubmittedButMissing($request)) {
                return $this->clientFormErrorRedirect(
                    $request,
                    'Image upload failed. File may be too large — increase PHP upload_max_filesize and post_max_size (max 10MB allowed).'
                );
            }

            $client->save();

            $redirectId = $client->id;
            $successMsg = 'Client Saved Successfully';
            if ($request->hasFile('image')) {
                $successMsg .= ' (image updated)';
            }

            return redirect()
                ->route('admins.clients', $redirectId > 0 ? $redirectId : null)
                ->with([
                    'msg' => $successMsg,
                    'msg_type' => 'success',
                ]);
        }
        $clients = Client::orderBy('sort', 'ASC')->orderBy('id', 'DESC')->get();
        return view('admins.clients', compact('clients', 'edit'));
    }

    private function clientFormErrorRedirect(Request $request, string $message)
    {
        $redirect = redirect()->back()->withInput()->with([
            'msg' => $message,
            'msg_type' => 'error',
        ]);

        if ($request->filled('hidden_id')) {
            $redirect = redirect()
                ->route('admins.clients', $request->hidden_id)
                ->withInput()
                ->with([
                    'msg' => $message,
                    'msg_type' => 'error',
                ]);
        }

        return $redirect;
    }

    private function clientPostTooLargeError(Request $request): ?string
    {
        $contentLength = (int) $request->server('CONTENT_LENGTH', 0);
        if ($contentLength > 0 && !$request->has('label') && !$request->hasFile('image')) {
            return 'Request too large. Increase PHP post_max_size and upload_max_filesize (try 12M or higher).';
        }

        return null;
    }

    private function clientImageWasSubmittedButMissing(Request $request): bool
    {
        $fileName = $_FILES['image']['name'] ?? '';
        return $fileName !== '' && !$request->hasFile('image');
    }

    private function clientImageUploadError(Request $request): ?string
    {
        if (!isset($_FILES['image']) || !is_array($_FILES['image'])) {
            return null;
        }

        $error = (int) ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE);
        $fileName = $_FILES['image']['name'] ?? '';

        if ($error === UPLOAD_ERR_NO_FILE || $fileName === '') {
            return null;
        }

        if ($error === UPLOAD_ERR_OK) {
            if ($request->hasFile('image') && $request->file('image')->isValid()) {
                return null;
            }
            return 'Image upload failed: ' . ($request->file('image') ? $request->file('image')->getErrorMessage() : 'invalid file.');
        }

        $messages = [
            UPLOAD_ERR_INI_SIZE => 'Image is too large (upload_max_filesize). Max allowed: 10MB.',
            UPLOAD_ERR_FORM_SIZE => 'Image is too large for this form.',
            UPLOAD_ERR_PARTIAL => 'Image upload was interrupted. Please try again.',
            UPLOAD_ERR_NO_TMP_DIR => 'Server temp folder missing. Contact hosting support.',
            UPLOAD_ERR_CANT_WRITE => 'Server could not write the uploaded file.',
            UPLOAD_ERR_EXTENSION => 'Server blocked this image type.',
        ];

        return $messages[$error] ?? 'Image upload failed (PHP error code ' . $error . ').';
    }

    private function storeClientImage($file, ?string $oldImage = null): array
    {
        if (!$file) {
            return ['name' => null, 'error' => 'No image file received.'];
        }

        if (!$file->isValid()) {
            return ['name' => null, 'error' => 'Invalid image: ' . $file->getErrorMessage()];
        }

        $uploadDir = public_path('img/clients');
        if (!is_dir($uploadDir) && !@mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
            return ['name' => null, 'error' => 'Cannot create folder: public/img/clients — check permissions.'];
        }

        if (!is_writable($uploadDir)) {
            return ['name' => null, 'error' => 'Folder not writable: public/img/clients — chmod 755 or 775.'];
        }

        if (!empty($oldImage)) {
            $oldPath = $uploadDir . DIRECTORY_SEPARATOR . basename($oldImage);
            if (is_file($oldPath)) {
                @unlink($oldPath);
            }
        }

        $path = ProductImageProcessor::store($file, 'img/clients');
        if (!$path || !is_file(public_path(preg_replace('#^public/#', '', $path)))) {
            return ['name' => null, 'error' => 'Could not save the image as WebP.'];
        }

        return ['name' => basename($path), 'error' => null];
    }

    public function payment_methods(Request $request, $id = 0, $delete = null)
    {
        $edit = null;
        if (isset($delete) && $id > 0) {
            PaymentMethod::find($id)->delete();
            return redirect(route('admins.payment_methods'))->with([
                'msg' => 'Payment Method Deleted Successfully',
                'msg_type' => 'success',
            ]);
        }
        if ($id > 0 && !isset($delete)) {
            $edit = PaymentMethod::find($id);
        }
        if ($request->isMethod('post')) {
            if ($this->postedHiddenId($request) > 0) {
                $item = PaymentMethod::find($request->hidden_id);
            } else {
                $item = new PaymentMethod();
                $item->created_at = date('Y-m-d h:i:s');
            }
            $item->title = $request->title;
            $item->detail = $request->detail;
            $item->sort = $request->sort ?? 0;
            $item->updated_at = date('Y-m-d h:i:s');
            $item->save();
            return redirect(route('admins.payment_methods'))->with([
                'msg' => 'Payment Method Saved Successfully',
                'msg_type' => 'success',
            ]);
        }
        $payment_methods = PaymentMethod::orderBy('sort', 'ASC')->orderBy('id', 'DESC')->get();
        return view('admins.payment_methods', compact('payment_methods', 'edit'));
    }

    public function faq(Request $request, $id = 0, $delete = null)
    {
        $storeId = StoreContext::id();
        $table = Schema::hasTable('faq') ? 'faq' : (Schema::hasTable('faqs') ? 'faqs' : null);
        if (!$table) {
            return redirect(route('admins.dashboard'))->with([
                'msg' => 'FAQ table is missing. Run migrations.',
                'msg_type' => 'error',
            ]);
        }

        $base = function () use ($table, $storeId) {
            $q = DB::table($table);
            if ($storeId && Schema::hasColumn($table, 'store_id')) {
                $q->where(function ($inner) use ($storeId) {
                    $inner->where('store_id', $storeId)->orWhereNull('store_id');
                });
            }
            return $q;
        };

        if ($delete && (int) $id > 0) {
            $base()->where('id', (int) $id)->delete();
            // Keep legacy faqs table in sync when present
            if ($table === 'faq' && Schema::hasTable('faqs')) {
                DB::table('faqs')->where('id', (int) $id)->delete();
            }
            return redirect(route('admins.faq'))->with([
                'msg' => 'FAQ deleted successfully',
                'msg_type' => 'success',
            ]);
        }

        $edit = null;
        if ((int) $id > 0 && !$delete) {
            $edit = $base()->where('id', (int) $id)->first();
            if (!$edit) {
            return redirect(route('admins.faq'))->with([
                    'msg' => 'FAQ not found',
                    'msg_type' => 'error',
            ]);
        }
        }

        if ($request->isMethod('post')) {
            $question = trim((string) $request->input('question', ''));
            $answer = (string) $request->input('answer', '');
            $status = (int) $request->input('status', 1) === 1 ? 1 : 0;

            if ($question === '' || trim(strip_tags($answer)) === '') {
                return redirect()->back()->withInput()->with([
                    'msg' => 'Question and answer are required.',
                    'msg_type' => 'error',
                ]);
            }

            try {
                $payload = [
                    'question' => $question,
                    'answer' => $answer,
                    'updated_at' => now(),
                ];
                if (Schema::hasColumn($table, 'status')) {
                    $payload['status'] = $status;
                }
                if (Schema::hasColumn($table, 'store_id')) {
                    $payload['store_id'] = $storeId;
                }
                // Legacy faq schema requires these NOT NULL columns
                if (Schema::hasColumn($table, 'name')) {
                    $payload['name'] = $question;
                }
                if (Schema::hasColumn($table, 'pid')) {
                    $payload['pid'] = (int) $request->input('pid', 0);
                }
                if (Schema::hasColumn($table, 'a_name')) {
                    $payload['a_name'] = trim((string) $request->input('a_name', 'Admin'));
                }

                $hiddenId = (int) ($request->input('hidden_id') ?: $request->input('id') ?: 0);
                if ($hiddenId > 0) {
                    $base()->where('id', $hiddenId)->update($payload);
                    $msg = 'FAQ updated successfully';
                } else {
                    $payload['created_at'] = now();
                    $newId = DB::table($table)->insertGetId($payload);
                    if ($table === 'faq' && Schema::hasTable('faqs')) {
                        $mirror = [
                            'question' => $question,
                            'answer' => $answer,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ];
                        if (Schema::hasColumn('faqs', 'status')) {
                            $mirror['status'] = $status;
                        }
                        try {
                            DB::table('faqs')->insert($mirror);
                        } catch (\Throwable $e) {
                            // non-fatal mirror
                        }
                    }
                    $msg = 'FAQ created successfully';
                }
            } catch (\Throwable $e) {
                return $this->adminSaveFailed($e);
            }

            return redirect(route('admins.faq'))->with([
                'msg' => $msg,
                'msg_type' => 'success',
            ]);
        }

        $sliders = $base()->orderByDesc('id')->get();
        return view('admins.faq', compact('sliders', 'edit'));
    }

    public function show_on_home(Request $request)
    {
        $category = Category::find($request->product_id);
        if($category) {
            $category->show_on_home = $request->Status;
            $category->save();
            
            return response()->json([
                'msg' => 'Category status updated successfully',
                'msg_type' => 'success'
            ]);
        }
        
        return response()->json([
            'msg' => 'Category not found',
            'msg_type' => 'error'
        ]);
    }

    protected function storeUploadedProductImages(Request $request, Product $product, int $productId): void
    {
        if ($request->hasFile('image_one')) {
            $path = ProductImageProcessor::store($request->file('image_one'), 'images/products');
            if ($path) {
                $product->image_one = $path;
            }
        }
        if ($request->hasFile('gallary_images')) {
            foreach ((array) $request->file('gallary_images') as $image) {
                if ($image) {
                    $this->storeGalleryFile($image, $productId);
                }
            }
        }
        $this->storeNamedProductImage($request, $product, 'before_image', 'before');
        $this->storeNamedProductImage($request, $product, 'after_image', 'after');
    }

    protected function productFormWantsJson(Request $request): bool
    {
        if ($request->input('_wants_json') === '1' || $request->input('_wants_json') === 1) {
            return true;
        }

        return $request->ajax()
            || $request->wantsJson()
            || strtolower((string) $request->header('X-Requested-With')) === 'xmlhttprequest';
    }

    /** Redirect staying on current host (avoids APP_URL pointing at another domain). */
    protected function relativeRoute(string $name, array $parameters = [])
    {
        $path = route($name, $parameters, false);
        if (!is_string($path) || $path === '') {
            $path = '/admin/products';
        }

        return redirect()->to($path);
    }

    protected function phpIniBytes(string $key): int
    {
        $raw = ini_get($key);
        if ($raw === false || $raw === '') {
            return 0;
        }
        $raw = trim((string) $raw);
        if (is_numeric($raw)) {
            return (int) $raw;
        }
        $unit = strtolower(substr($raw, -1));
        $num = (float) substr($raw, 0, -1);
        $mult = ['k' => 1024, 'm' => 1048576, 'g' => 1073741824][$unit] ?? 1;

        return (int) round($num * $mult);
    }

    protected function formatBytes(int $bytes): string
    {
        if ($bytes <= 0) {
            return 'unknown';
        }
        if ($bytes >= 1048576) {
            return round($bytes / 1048576, 1).' MB';
        }

        return round($bytes / 1024).' KB';
    }

    /**
     * Client sends a JSON snapshot of text fields when multipart POST is truncated.
     */
    protected function mergeProductFormSnapshot(Request $request): void
    {
        $raw = $request->input('_form_snapshot');
        if (!is_string($raw) || $raw === '') {
            return;
        }
        if (strlen($raw) > 131072) {
            return;
        }
        $data = json_decode($raw, true);
        if (!is_array($data)) {
            return;
        }

        $keys = [
            'product_name', 'slug', 'selling_price', 'discount_price', 'product_quantity', 'shipping_price',
            'category_id', 'brand', 'subcategory_id', 'tags', 'size', 'made_in', 'ptype',
            'short_discriiption', 'product_details', 'add_info', 'stitle', 'sdescription', 'skeywords',
            'Featured', 'New_Arrival', 'Sale', 'show_original_badge',
            'main_slider', 'hot_deal', 'best_rated', 'mid_slider', 'hot_new',
        ];

        $merge = [];
        foreach ($keys as $key) {
            if (!$this->productFormValueMissing($request, $key)) {
                continue;
            }
            if (!array_key_exists($key, $data)) {
                continue;
            }
            $val = $data[$key];
            if ($val === null || $val === '') {
                continue;
            }
            $merge[$key] = $val;
        }

        if ($merge !== []) {
            $request->merge($merge);
        }
    }

    protected function productFormValueMissing(Request $request, string $key): bool
    {
        if (!$request->has($key)) {
            return true;
        }
        $val = $request->input($key);
        if ($val === null) {
            return true;
        }
        if (is_string($val) && trim($val) === '') {
            return true;
        }
        if (is_array($val) && $val === []) {
            return true;
        }

        return false;
    }

    /**
     * On edit, large multipart payloads can drop early fields (product_name, slug, etc.).
     * Backfill missing core fields from the existing row so validation matches what the user sees.
     *
     * @return int Number of core fields backfilled
     */
    protected function backfillProductFormCore(Request $request, int $productId): int
    {
        if ($productId <= 0) {
            return 0;
        }
        $existing = $this->assertStoreOwns(Product::find($productId));
        if (!$existing) {
            return 0;
        }

        $filled = 0;
        $merge = [];

        if (trim((string) $request->input('product_name', '')) === '') {
            $merge['product_name'] = (string) $existing->product_name;
            $filled++;
        }
        if (trim((string) $request->input('slug', '')) === '') {
            $merge['slug'] = (string) ($existing->slug ?? '');
            $filled++;
        }
        $sell = $request->input('selling_price');
        if ($sell === null || $sell === '') {
            $merge['selling_price'] = $existing->selling_price;
            $filled++;
        }
        $cat = $request->input('category_id');
        if ($cat === null || $cat === '' || (is_array($cat) && $cat === [])) {
            $merge['category_id'] = $existing->category_id;
            $filled++;
        }

        if ($merge !== []) {
            $request->merge($merge);
        }

        return $filled;
    }

    protected function applyProductPdpFields(Request $request, Product $product): void
    {
        if (Schema::hasColumn('products', 'show_original_badge')) {
            $product->show_original_badge = $request->boolean('show_original_badge') ? 1 : 0;
        }
        $this->storeNamedProductImage($request, $product, 'before_image', 'before');
        $this->storeNamedProductImage($request, $product, 'after_image', 'after');
        $this->syncProductPdpFeatures($request, $product);
        $this->syncProductPdpBenefits($request, $product);
        $this->syncProductPdpList($request, $product, 'pdp_ingredients', 'pdp_ingredients', 'images/ingredients', 'ing');
    }

    protected function syncProductPdpFeatures(Request $request, Product $product): void
    {
        if (!Schema::hasColumn('products', 'pdp_features') || !$request->exists('pdp_features')) {
            return;
        }
        $rows = $request->input('pdp_features', []);
        if (!is_array($rows)) {
            return;
        }
        $out = [];
        foreach ($rows as $i => $row) {
            if (!is_array($row)) {
                continue;
            }
            $title = trim((string) ($row['title'] ?? ''));
            $image = trim((string) ($row['existing'] ?? ''));
            $file = $request->file('pdp_features.' . $i . '.image');
            if ($file instanceof UploadedFile) {
                $path = ProductImageProcessor::store($file, 'images/features', time() . '_feat_' . $i);
                if ($path) {
                    $image = $path;
                }
            }
            if ($title === '') {
                continue;
            }
            $out[] = [
                'title' => $title,
                'image' => $image,
            ];
        }
        $product->pdp_features = $out;
    }

    protected function syncProductPdpBenefits(Request $request, Product $product): void
    {
        if (!Schema::hasColumn('products', 'pdp_benefits') || !$request->exists('pdp_benefits')) {
            return;
        }
        $rows = $request->input('pdp_benefits', []);
        if (!is_array($rows)) {
            return;
        }
        $out = [];
        foreach ($rows as $i => $row) {
            if (!is_array($row)) {
                continue;
            }
            $title = trim((string) ($row['title'] ?? ''));
            $text = trim((string) ($row['text'] ?? ''));
            $image = trim((string) ($row['existing'] ?? ''));
            $file = $request->file('pdp_benefits.' . $i . '.image');
            if ($file instanceof UploadedFile) {
                $path = ProductImageProcessor::store($file, 'images/benefits', time() . '_ben_' . $i);
                if ($path) {
                    $image = $path;
                }
            }
            if ($title === '' && $text === '') {
                continue;
            }
            $out[] = [
                'title' => $title !== '' ? $title : $text,
                'text' => $text,
                'image' => $image,
            ];
        }
        $product->pdp_benefits = $out;
    }

    protected function syncProductPdpList(Request $request, Product $product, string $column, string $input, string $dirRel, string $prefix): void
    {
        if (!Schema::hasColumn('products', $column) || !$request->exists($input)) {
            return;
        }
        $rows = $request->input($input, []);
        if (!is_array($rows)) {
            return;
        }
        $out = [];
        foreach ($rows as $i => $row) {
            if (!is_array($row)) {
                continue;
            }
            $title = trim((string) ($row['title'] ?? ''));
            $text = trim((string) ($row['text'] ?? ''));
            $image = trim((string) ($row['existing'] ?? ''));
            $file = $request->file($input . '.' . $i . '.image');
            if ($file instanceof UploadedFile) {
                $path = ProductImageProcessor::store(
                    $file,
                    trim($dirRel, '/'),
                    time() . '_' . $prefix . '_' . $i
                );
                if ($path) {
                    $image = $path;
                }
            }
            if ($title === '' && $text === '') {
                continue;
            }
            $out[] = [
                'title' => $title !== '' ? $title : $text,
                'text' => $text,
                'image' => $image,
            ];
        }
        $product->{$column} = $out;
    }

    protected function storeNamedProductImage(Request $request, Product $product, string $field, string $prefix): void
    {
        if (!Schema::hasColumn('products', $field) || !$request->hasFile($field)) {
            return;
        }
        $file = $request->file($field);
        if (!$file instanceof UploadedFile) {
            return;
        }
        $path = ProductImageProcessor::store($file, 'images/products', time() . '_' . $prefix);
        if ($path) {
            $product->{$field} = $path;
        }
    }

    protected function storeGalleryFile($image, $productId): void
    {
        if (!$image instanceof UploadedFile) {
            return;
        }
        $path = ProductImageProcessor::store($image, 'gallery');
        if (!$path) {
            return;
        }
        Gallerie::create([
            'product_id' => $productId,
            'photo' => $path,
        ]);
    }

    protected function syncProductShades(Request $request, $productId): void
    {
        if (!Schema::hasTable('product_shades')) {
            return;
        }
        if (!$request->exists('shades')) {
            return;
        }
        $rows = $request->input('shades', []);
        if (!is_array($rows)) {
            return;
        }
        $keep = [];
        foreach ($rows as $i => $row) {
            $name = trim((string) ($row['name'] ?? ''));
            $id = (int) ($row['id'] ?? 0);
            if ($name === '' && $id <= 0) {
                continue;
            }
            $shade = $id ? ProductShade::where('product_id', $productId)->find($id) : null;
            if (!$shade) {
                if ($name === '') {
                    continue;
                }
                $shade = new ProductShade();
                $shade->product_id = $productId;
            }
            if ($name !== '') {
                $shade->name = $name;
            }
            $shade->color_code = trim((string) ($row['color_code'] ?? '')) ?: null;
            $shade->sort = $i;
            $file = $request->file('shades.' . $i . '.image');
            if ($file instanceof UploadedFile) {
                $path = ProductImageProcessor::store($file, 'images/shades', time() . '_' . $i);
                if ($path) {
                    $shade->image = $path;
                }
            }
            if ($shade->name) {
                $shade->save();
                $keep[] = $shade->id;
            }
        }
        $q = ProductShade::where('product_id', $productId);
        if ($keep) {
            $q->whereNotIn('id', $keep);
        }
        $q->delete();
    }

    protected function syncProductFaqs(Request $request, $productId): void
    {
        if (!Schema::hasTable('pfaqs') || !$request->exists('faqs')) {
            return;
        }
        $rows = $request->input('faqs', []);
        if (!is_array($rows)) {
            return;
        }
        $questionCol = Schema::hasColumn('pfaqs', 'question') ? 'question' : (Schema::hasColumn('pfaqs', 'ques') ? 'ques' : null);
        $answerCol = Schema::hasColumn('pfaqs', 'answer') ? 'answer' : (Schema::hasColumn('pfaqs', 'ans') ? 'ans' : null);
        if (!$questionCol || !$answerCol) {
            return;
        }
        $hasSort = Schema::hasColumn('pfaqs', 'sort');
        $hasTimestamps = Schema::hasColumn('pfaqs', 'updated_at');
        $keep = [];
        foreach ($rows as $i => $row) {
            if (!is_array($row)) {
                continue;
            }
            $question = trim((string) ($row['question'] ?? ''));
            $answer = trim((string) ($row['answer'] ?? ''));
            $id = (int) ($row['id'] ?? 0);
            if ($question === '' && $answer === '' && $id <= 0) {
                continue;
            }
            if ($question === '') {
                continue;
            }
            $payload = [
                $questionCol => $question,
                $answerCol => $answer,
            ];
            if ($hasSort) {
                $payload['sort'] = $i;
            }
            if ($hasTimestamps) {
                $payload['updated_at'] = now();
            }
            if ($id > 0) {
                $exists = DB::table('pfaqs')->where('product_id', $productId)->where('id', $id)->exists();
                if ($exists) {
                    DB::table('pfaqs')->where('id', $id)->update($payload);
                    $keep[] = $id;
                    continue;
                }
            }
            $payload['product_id'] = $productId;
            if ($hasTimestamps) {
                $payload['created_at'] = now();
            }
            $keep[] = (int) DB::table('pfaqs')->insertGetId($payload);
        }
        $del = DB::table('pfaqs')->where('product_id', $productId);
        if ($keep) {
            $del->whereNotIn('id', $keep);
        }
        $del->delete();
    }
}
