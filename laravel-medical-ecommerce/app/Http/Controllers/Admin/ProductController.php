<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Concern;
use App\Models\Product;
use App\Services\ProductService;
use App\Services\InventoryService;
use App\Models\InventoryMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProductController extends Controller
{
    protected ProductService $productService;

    public function __construct(ProductService $productService, private readonly InventoryService $inventoryService)
    {
        $this->productService = $productService;
    }

    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => 'nullable|string|max:100',
            'stock' => 'nullable|in:available,low,out,untracked',
            'catalog_type' => 'nullable|in:product,bundle,session,nutrition',
        ]);

        $productsQuery = Product::query()
            ->with('concerns')
            ->withCount('visibleReviews')
            ->withAvg('visibleReviews as visible_reviews_avg_rating', 'rating');

        if ($search = trim((string) ($filters['search'] ?? ''))) {
            $productsQuery->where(function ($query) use ($search) {
                $query->where('name_ar', 'like', "%{$search}%")
                    ->orWhere('name_en', 'like', "%{$search}%")
                    ->orWhere('brand', 'like', "%{$search}%");
            });
        }

        if (($filters['catalog_type'] ?? null) !== null) {
            $productsQuery->where('catalog_type', $filters['catalog_type']);
        }

        match ($filters['stock'] ?? null) {
            'available' => $productsQuery->where('track_inventory', true)->whereColumn('stock_quantity', '>', 'low_stock_threshold'),
            'low' => $productsQuery->where('track_inventory', true)->where('stock_quantity', '>', 0)->whereColumn('stock_quantity', '<=', 'low_stock_threshold'),
            'out' => $productsQuery->where('track_inventory', true)->where('stock_quantity', '<=', 0),
            'untracked' => $productsQuery->where('track_inventory', false),
            default => null,
        };

        $products = $productsQuery->latest()->paginate(10)->withQueryString();
        $trackedProducts = Product::query()->where('track_inventory', true);
        $inventorySummary = [
            'tracked' => (clone $trackedProducts)->count(),
            'available' => (clone $trackedProducts)
                ->whereColumn('stock_quantity', '>', 'low_stock_threshold')
                ->count(),
            'low' => (clone $trackedProducts)
                ->where('stock_quantity', '>', 0)
                ->whereColumn('stock_quantity', '<=', 'low_stock_threshold')
                ->count(),
            'out' => (clone $trackedProducts)->where('stock_quantity', '<=', 0)->count(),
        ];

        return view('admin.products.index', compact('products', 'inventorySummary', 'filters'));
    }

    public function create()
    {
        $concerns = Concern::where('is_active', true)->orderBy('name_ar')->get();
        $bundleProducts = Product::orderBy('name_ar')->get(['id', 'name_ar', 'name_en']);
        return view('admin.products.create', compact('concerns', 'bundleProducts'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name_ar' => 'required|string|max:255',
            'name_en' => 'required|string|max:255',
            'description_ar' => 'nullable|string',
            'description_en' => 'nullable|string',
            'usage_ar' => 'nullable|string', 'usage_en' => 'nullable|string',
            'suitable_for_ar' => 'nullable|string', 'suitable_for_en' => 'nullable|string',
            'active_ingredients_ar' => 'nullable|string', 'active_ingredients_en' => 'nullable|string',
            'warnings_ar' => 'nullable|string', 'warnings_en' => 'nullable|string',
            'price_syp' => 'required|numeric|min:0',
            'price_usd' => 'required|numeric|min:0',
            'cost_syp' => 'required|numeric|min:0',
            'cost_usd' => 'nullable|numeric|min:0',
            'category' => 'nullable|string|max:255',
            'brand' => 'nullable|string|max:100',
            'catalog_type' => 'nullable|in:product,bundle,session,nutrition',
            'bundle_product_ids' => 'nullable|array',
            'bundle_product_ids.*' => 'integer|exists:products,id',
            'track_inventory' => 'nullable|boolean',
            'stock_quantity' => 'nullable|integer|min:0|max:1000000',
            'low_stock_threshold' => 'nullable|integer|min:0|max:1000000',
            'concern_ids' => 'nullable|array',
            'concern_ids.*' => 'exists:concerns,id',
            'image' => 'nullable|image|max:10240',
        ]);

        $validated['track_inventory'] = $request->boolean('track_inventory');
        $validated['price'] = $validated['price_syp'];
        $validated['cost'] = $validated['cost_syp'];
        $validated['stock_quantity'] = (int) ($validated['stock_quantity'] ?? 0);
        $validated['low_stock_threshold'] = (int) ($validated['low_stock_threshold'] ?? 5);

        $product = $this->productService->createProduct($validated);
        if ($product->track_inventory && $product->stock_quantity > 0) {
            InventoryMovement::create([
                'product_id' => $product->id,
                'user_id' => auth()->id(),
                'type' => 'opening_balance',
                'quantity_change' => $product->stock_quantity,
                'stock_before' => 0,
                'stock_after' => $product->stock_quantity,
                'reason' => __('admin.opening_stock'),
            ]);
        }

        return redirect()->route('admin.products.index')
            ->with('success', __('admin.product_created'));
    }

    public function show($id)
    {
        // View not typically needed in dashboard unless for distinct preview, but we'll stick to basic CRUD
        $product = $this->productService->getProductById($id);
        $product->load(['inventoryMovements' => fn ($query) => $query->with(['user', 'order'])->latest()->limit(30)]);
        return view('admin.products.show', compact('product'));
    }

    public function edit($id)
    {
        $product = $this->productService->getProductById($id);
        $concerns = Concern::where('is_active', true)->orderBy('name_ar')->get();
        $bundleProducts = Product::where('id', '!=', $product->id)
            ->orderBy('name_ar')
            ->get(['id', 'name_ar', 'name_en']);
        return view('admin.products.edit', compact('product', 'concerns', 'bundleProducts'));
    }

    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'name_ar' => 'sometimes|string|max:255',
            'name_en' => 'sometimes|string|max:255',
            'description_ar' => 'nullable|string',
            'description_en' => 'nullable|string',
            'usage_ar' => 'nullable|string', 'usage_en' => 'nullable|string',
            'suitable_for_ar' => 'nullable|string', 'suitable_for_en' => 'nullable|string',
            'active_ingredients_ar' => 'nullable|string', 'active_ingredients_en' => 'nullable|string',
            'warnings_ar' => 'nullable|string', 'warnings_en' => 'nullable|string',
            'price_syp' => 'required|numeric|min:0',
            'price_usd' => 'required|numeric|min:0',
            'cost_syp' => 'required|numeric|min:0',
            'cost_usd' => 'nullable|numeric|min:0',
            'category' => 'nullable|string|max:255',
            'brand' => 'nullable|string|max:100',
            'catalog_type' => 'nullable|in:product,bundle,session,nutrition',
            'bundle_product_ids' => 'nullable|array',
            'bundle_product_ids.*' => 'integer|exists:products,id',
            'track_inventory' => 'nullable|boolean',
            'stock_quantity' => 'nullable|integer|min:0|max:1000000',
            'low_stock_threshold' => 'nullable|integer|min:0|max:1000000',
            'concern_ids' => 'nullable|array',
            'concern_ids.*' => 'exists:concerns,id',
            'image' => 'nullable|image|max:10240',
            'stock_adjustment_reason' => 'nullable|string|max:500',
        ]);

        $product = $this->productService->getProductById($id);
        $requestedStock = (int) ($validated['stock_quantity'] ?? $product->stock_quantity);
        $stockChanged = $requestedStock !== (int) $product->stock_quantity;
        if ($stockChanged && trim((string) ($validated['stock_adjustment_reason'] ?? '')) === '') {
            return back()->withErrors(['stock_adjustment_reason' => __('admin.stock_reason_required')])->withInput();
        }
        $stockReason = (string) ($validated['stock_adjustment_reason'] ?? '');
        unset($validated['stock_quantity'], $validated['stock_adjustment_reason']);
        $validated['price'] = $validated['price_syp'];
        $validated['cost'] = $validated['cost_syp'];
        $validated['concern_ids'] = $request->input('concern_ids', []);
        $validated['bundle_product_ids'] = $request->input('bundle_product_ids', []);
        $validated['track_inventory'] = $request->boolean('track_inventory');
        $validated['low_stock_threshold'] = (int) ($validated['low_stock_threshold'] ?? 5);
        $this->productService->updateProduct($product, $validated);
        if ($stockChanged) {
            $this->inventoryService->setStock($product, $requestedStock, $stockReason, auth()->id());
        }

        return redirect()->route('admin.products.index')
            ->with('success', __('admin.product_updated'));
    }

    public function destroy($id)
    {
        $product = $this->productService->getProductById($id);
        $this->productService->deleteProduct($product);

        return redirect()->route('admin.products.index')
            ->with('success', __('admin.product_deleted'));
    }

    public function updateStock(Request $request, $id)
    {
        $data = $request->validate([
            'stock_quantity' => ['required', 'integer', 'min:0', 'max:1000000'],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $product = $this->productService->getProductById($id);
        $this->inventoryService->setStock($product, (int) $data['stock_quantity'], $data['reason'], auth()->id());

        return back()->with('success', __('admin.stock_updated'));
    }

    public function import(Request $request)
    {
        $request->validate(['file' => ['required', 'file', 'mimes:csv,txt', 'max:5120']]);
        $handle = fopen($request->file('file')->getRealPath(), 'rb');
        $headers = array_map(fn ($value) => trim((string) $value), fgetcsv($handle) ?: []);
        $required = ['name_ar', 'name_en', 'price_syp', 'price_usd'];
        abort_unless(empty(array_diff($required, $headers)), 422, 'CSV headers must include: '.implode(', ', $required));
        $created = 0;
        $errors = [];

        DB::transaction(function () use ($handle, $headers, &$created, &$errors): void {
            $line = 1;
            while (($row = fgetcsv($handle)) !== false) {
                $line++;
                if (count($row) !== count($headers)) { $errors[] = "Line {$line}: invalid columns"; continue; }
                $item = array_combine($headers, $row);
                if (trim($item['name_ar']) === '' || trim($item['name_en']) === '' || ! is_numeric($item['price_syp']) || ! is_numeric($item['price_usd'])) {
                    $errors[] = "Line {$line}: missing name or invalid price"; continue;
                }
                Product::updateOrCreate(
                    ['name_en' => trim($item['name_en'])],
                    [
                        'name_ar' => trim($item['name_ar']),
                        'description_ar' => $item['description_ar'] ?? null,
                        'description_en' => $item['description_en'] ?? null,
                        'category' => $item['category'] ?? null,
                        'brand' => $item['brand'] ?? null,
                        'catalog_type' => in_array($item['catalog_type'] ?? 'product', ['product','bundle','session','nutrition'], true) ? $item['catalog_type'] : 'product',
                        'price' => (float) $item['price_syp'], 'price_syp' => (float) $item['price_syp'], 'price_usd' => (float) $item['price_usd'],
                        'cost' => (float) ($item['cost_syp'] ?? 0), 'cost_syp' => (float) ($item['cost_syp'] ?? 0), 'cost_usd' => (float) ($item['cost_usd'] ?? 0),
                        'track_inventory' => filter_var($item['track_inventory'] ?? true, FILTER_VALIDATE_BOOL),
                        'stock_quantity' => max(0, (int) ($item['stock_quantity'] ?? 0)),
                        'low_stock_threshold' => max(0, (int) ($item['low_stock_threshold'] ?? 5)),
                    ],
                );
                $created++;
            }
        });
        fclose($handle);

        return back()->with('success', "تم استيراد {$created} منتج. ".($errors ? 'أخطاء: '.implode(' | ', array_slice($errors, 0, 5)) : ''));
    }
}
