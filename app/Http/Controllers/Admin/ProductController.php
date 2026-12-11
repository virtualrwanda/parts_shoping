<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Category;
use App\Traits\ImageUploadTrait;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    use ImageUploadTrait;

    public function index(Request $request)
    {
        return \App\Support\AdminListing::render($request, Product::with('category'), 'admin.products.index', 'products',
            ['name', 'sku', 'category.name'],
            ['created_at' => 'Newest', 'name' => 'Product name', 'price' => 'Price', 'stock' => 'Stock'],
            ['ID' => fn ($p) => $p->id, 'Product' => fn ($p) => $p->name, 'SKU' => fn ($p) => $p->sku,
             'Category' => fn ($p) => $p->category?->name, 'Price (RWF)' => fn ($p) => $p->sale_price ?? $p->price,
             'Stock' => fn ($p) => $p->stock, 'Status' => fn ($p) => $p->is_active ? 'Active' : 'Inactive'],
            ['field' => 'is_active', 'label' => 'Visibility', 'options' => ['1' => 'Active', '0' => 'Inactive']],
            ['Stock units' => 'stock']);
    }

    public function create()
    {
        $categories = Category::where('type', 'product')->get();
        return view('admin.products.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $request->merge(['description' => is_string($request->description) ? trim(strip_tags($request->description)) : $request->description]);
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'required|string|max:10000',
            'price' => 'required|numeric|min:0',
            'sale_price' => 'nullable|numeric|min:0',
            'sku' => 'required|string|unique:products',
            'stock' => 'required|integer|min:0',
            'category_id' => 'nullable|exists:categories,id',
            'category_type' => 'required|in:vehicle-parts,construction',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
            'images' => 'required|array|size:2',
            'images.*' => 'image|mimes:jpeg,png,jpg,gif|max:2048',  // Max 2MB per image
        ]);

        // Handle image upload
        $uploadedImages = [];
        if ($request->hasFile('images')) {
            $uploadedImages = $this->uploadImages($request->file('images'), 'products');
        }

        $validated['slug'] = Str::slug($validated['name']);
        $validated['is_active'] = $request->boolean('is_active');
        $validated['is_featured'] = $request->boolean('is_featured');
        $validated['images'] = $uploadedImages;

        try {
            \Illuminate\Support\Facades\DB::transaction(fn () => Product::create($validated));
        } catch (\Throwable $e) {
            $this->deleteImages($uploadedImages);
            throw $e;
        }

        return redirect()->route('admin.products.index')
            ->with('success', 'Product created successfully with ' . count($uploadedImages) . ' images.');
    }

    public function show(Product $product)
    {
        return redirect()->route('admin.products.edit', $product);
    }

    public function edit(Product $product)
    {
        $categories = Category::where('type', 'product')->get();
        return view('admin.products.edit', compact('product', 'categories'));
    }

    public function update(Request $request, Product $product)
    {
        $request->merge(['description' => is_string($request->description) ? trim(strip_tags($request->description)) : $request->description]);
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'required|string|max:10000',
            'price' => 'required|numeric|min:0',
            'sale_price' => 'nullable|numeric|min:0',
            'sku' => 'required|string|unique:products,sku,' . $product->id,
            'stock' => 'required|integer|min:0',
            'category_id' => 'nullable|exists:categories,id',
            'category_type' => 'required|in:vehicle-parts,construction',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
            'images' => 'nullable|array|size:2',
            'images.*' => 'image|mimes:jpeg,png,jpg,gif|max:2048',
            'remove_images' => 'nullable|array',
            'remove_images.*' => ['string', \Illuminate\Validation\Rule::in($product->images ?? [])],
        ]);

        // Handle new image uploads
        $currentImages = $product->images ?? [];
        
        $removeImages = $validated['remove_images'] ?? [];
        unset($validated['remove_images']);
        if (!$request->hasFile('images') && count(array_diff($currentImages, $removeImages)) !== 2) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'images' => 'Every product must have exactly two images. Upload two replacement images.',
            ]);
        }

        if ($request->hasFile('images')) {
            // Upload new images
            $newImages = $this->uploadImages($request->file('images'), 'products');
            $validated['images'] = $newImages;
        } else {
            // Keep existing images
            $validated['images'] = $currentImages;
        }

        // Handle removal of specific images (if checkbox checked)
        if (!$request->hasFile('images') && !empty($removeImages)) {
            $remainingImages = array_diff($currentImages, $removeImages);
            
            $validated['images'] = array_values($remainingImages);
        }

        $validated['slug'] = Str::slug($validated['name']);
        $validated['is_active'] = $request->boolean('is_active');
        $validated['is_featured'] = $request->boolean('is_featured');

        try {
            \Illuminate\Support\Facades\DB::transaction(fn () => $product->update($validated));
        } catch (\Throwable $e) {
            if (isset($newImages)) { $this->deleteImages($newImages); }
            throw $e;
        }
        $this->deleteImages(array_values(array_diff($currentImages, $validated['images'])));

        return redirect()->route('admin.products.index')
            ->with('success', 'Product updated successfully.');
    }

    public function destroy(Product $product)
    {
        // Delete all associated images
        if ($product->images) {
            $this->deleteImages($product->images);
        }
        
        $product->delete();
        
        return redirect()->route('admin.products.index')
            ->with('success', 'Product and its images deleted successfully.');
    }
}
