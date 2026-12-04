<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Country;
use App\Models\Product;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function __construct(protected AuditService $auditService)
    {
    }

    /**
     * Display a listing of commodity products for Admin/Operator.
     */
    public function index(Request $request): View
    {
        $query = Product::with(['category', 'originCountry'])->withCount('transactions');

        if ($request->filled('q')) {
            $kw = '%' . trim($request->q) . '%';
            $query->where(function ($q) use ($kw) {
                $q->where('name', 'like', $kw)
                  ->orWhere('grade', 'like', $kw)
                  ->orWhere('description', 'like', $kw);
            });
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->filled('status')) {
            $query->where('product_status', $request->status);
        }

        $products = $query->latest('id')->paginate(12)->withQueryString();
        $categories = Category::orderBy('name')->get();

        return view('products.index', compact('products', 'categories'));
    }

    /**
     * Show the form for creating a new commodity product.
     */
    public function create(): View
    {
        $categories = Category::orderBy('name')->get();
        $countries = Country::orderBy('name')->get();

        return view('products.create', compact('categories', 'countries'));
    }

    /**
     * Store a newly created product in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateProduct($request);

        $slug = Str::slug($validated['name']);
        if (Product::where('slug', $slug)->exists()) {
            $slug .= '-' . Str::lower(Str::random(5));
        }

        $product = Product::create([
            'category_id' => $validated['category_id'],
            'origin_country_id' => $validated['origin_country_id'],
            'name' => $validated['name'],
            'slug' => $slug,
            'grade' => $validated['grade'],
            'weight_per_unit' => 1.00,
            'unit' => $validated['unit'],
            'price' => $validated['price'],
            'currency' => 'USD',
            'stock_availability' => $validated['stock_availability'],
            'product_status' => $validated['product_status'],
            'description' => $validated['description'],
            'specifications' => $this->buildSpecifications($request),
            'is_featured' => $request->boolean('is_featured'),
        ]);

        $this->auditService->log(
            'PRODUCT_CREATED',
            'Product',
            $product->id,
            "Produk komoditas '{$product->name}' ditambahkan.",
            null,
            $product->toArray(),
            Auth::id()
        );

        return redirect()->route('products.index')
            ->with('success', "Produk komoditas '{$product->name}' berhasil ditambahkan.");
    }

    /**
     * Show the form for editing the specified product.
     */
    public function edit(Product $product): View
    {
        $categories = Category::orderBy('name')->get();
        $countries = Country::orderBy('name')->get();

        return view('products.edit', compact('product', 'categories', 'countries'));
    }

    /**
     * Update the specified product in storage.
     */
    public function update(Request $request, Product $product): RedirectResponse
    {
        $validated = $this->validateProduct($request);
        $oldValues = $product->toArray();

        $slug = $product->slug;
        if ($product->name !== $validated['name']) {
            $newSlug = Str::slug($validated['name']);
            if (Product::where('slug', $newSlug)->where('id', '!=', $product->id)->exists()) {
                $newSlug .= '-' . $product->id;
            }
            $slug = $newSlug;
        }

        $product->update([
            'category_id' => $validated['category_id'],
            'origin_country_id' => $validated['origin_country_id'],
            'name' => $validated['name'],
            'slug' => $slug,
            'grade' => $validated['grade'],
            'unit' => $validated['unit'],
            'price' => $validated['price'],
            'stock_availability' => $validated['stock_availability'],
            'product_status' => $validated['product_status'],
            'description' => $validated['description'],
            'specifications' => $this->buildSpecifications($request),
            'is_featured' => $request->boolean('is_featured'),
        ]);

        $this->auditService->log(
            'PRODUCT_UPDATED',
            'Product',
            $product->id,
            "Produk komoditas '{$product->name}' diperbarui.",
            $oldValues,
            $product->toArray(),
            Auth::id()
        );

        return redirect()->route('products.index')
            ->with('success', "Produk komoditas '{$product->name}' berhasil diperbarui.");
    }

    /**
     * Remove the specified product from storage.
     */
    public function destroy(Product $product): RedirectResponse
    {
        if ($product->transactions()->exists()) {
            return back()->with('error', "Produk '{$product->name}' tidak dapat dihapus karena sudah tercatat pada transaksi dagang. Ubah status menjadi 'Out of Stock'.");
        }

        $name = $product->name;
        $oldValues = $product->toArray();
        $id = $product->id;

        $product->delete();

        $this->auditService->log(
            'PRODUCT_DELETED',
            'Product',
            $id,
            "Produk komoditas '{$name}' dihapus.",
            $oldValues,
            null,
            Auth::id()
        );

        return redirect()->route('products.index')
            ->with('success', "Produk komoditas '{$name}' berhasil dihapus.");
    }

    private function validateProduct(Request $request): array
    {
        return $request->validate([
            'name' => 'required|string|max:255',
            'category_id' => 'required|exists:categories,id',
            'origin_country_id' => 'required|exists:countries,id',
            'grade' => 'required|string|max:100',
            'price' => 'required|numeric|min:1',
            'unit' => 'required|string|in:MT,KG,Bags',
            'stock_availability' => 'required|numeric|min:0',
            'product_status' => 'required|string|in:Available,Low Stock,Reserved,Out of Stock',
            'description' => 'nullable|string|max:2000',
            'moisture' => 'nullable|string|max:50',
            'defect_rate' => 'nullable|string|max:50',
            'screen_size' => 'nullable|string|max:50',
            'certifications' => 'nullable|string|max:255',
        ]);
    }

    private function buildSpecifications(Request $request): array
    {
        $certs = array_values(array_filter(array_map('trim', explode(',', (string) $request->input('certifications', '')))));

        return [
            'moisture' => $request->input('moisture') ?: '11.5%',
            'defect_rate' => $request->input('defect_rate') ?: '2.5%',
            'screen_size' => $request->input('screen_size') ?: '18/19',
            'certifications' => !empty($certs) ? $certs : ['Rainforest Alliance', 'Fairtrade'],
        ];
    }
}
