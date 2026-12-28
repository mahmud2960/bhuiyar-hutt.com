<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Brand;
use App\Models\NittozSetting;
use App\Models\Product;
use App\Models\Subcategory;
use App\Services\NittozClient;
use App\Services\NittozImporter;
use App\Services\NittozTransfer;
use App\Services\NittozVariantPrices;
use DomainException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class NittozController extends Controller
{
    private function settings(): ?NittozSetting
    {
        abort_unless(Schema::hasTable('nittoz_settings') && Schema::hasTable('nittoz_products')
            && Schema::hasTable('nittoz_transfers'), 503, 'Install the Nittoz database tables first.');
        return NittozSetting::find(1);
    }

    public function edit()
    {
        $setting = $this->settings();
        return view('admin.nittoz.settings', ['host' => $setting?->host ?? NittozSetting::DEFAULT_HOST, 'configured' => $setting !== null]);
    }

    public function update(Request $request)
    {
        $existing = $this->settings();
        $input = $request->validate([
            'host' => ['required', 'string', fn ($attribute, $value, $fail) => NittozSetting::validHost(strtolower($value)) ?: $fail('Enter your assigned Nittoz subdomain, without https:// or a path.')],
            'nittoz_app_key' => ['nullable', 'string', 'max:500', 'regex:/\A[\x21-\x7e]+\z/'],
            'nittoz_app_secret' => ['nullable', 'string', 'max:500', 'regex:/\A[\x21-\x7e]+\z/'],
            'nittoz_username' => ['nullable', 'string', 'max:191', 'regex:/\A[\x21-\x7e]+\z/'],
        ]);
        $host = strtolower($input['host']);
        $credentials = [];
        foreach (['App-Key' => 'nittoz_app_key', 'App-Secret' => 'nittoz_app_secret', 'Username' => 'nittoz_username'] as $header => $field) {
            $credentials[$header] = $input[$field] ?? ($existing?->host === $host ? ($existing->credentials[$header] ?? null) : null);
            if (!$credentials[$header]) {
                throw ValidationException::withMessages([$field => 'Required when setting up or changing the Nittoz store.']);
            }
        }
        $setting = new NittozSetting();
        $setting->credentials = $credentials;
        NittozSetting::upsert([['id' => 1, 'host' => $host, 'credentials' => $setting->getAttributes()['credentials']]], ['id'], ['host', 'credentials']);
        return redirect()->route('admin.nittoz.settings')->with('success', 'Nittoz credentials saved. No order was submitted.');
    }

    public function index(Request $request, NittozClient $api)
    {
        $host = $this->settings()?->host ?? NittozSetting::DEFAULT_HOST;
        $query = $request->validate([
            'page' => 'nullable|integer|min:1|max:100000', 'search' => 'nullable|string|max:100',
            'category_id' => 'nullable|integer|min:1', 'subcategory_id' => 'nullable|integer|min:1',
            'in_stock' => 'nullable|in:true,false', 'has_variant' => 'nullable|in:true,false',
            'catalogue_category' => ['nullable', 'regex:/\A(?:category|subcategory):[1-9][0-9]{0,9}\z/'],
        ]);
        if (!empty($query['catalogue_category'])) {
            [$type, $category] = explode(':', $query['catalogue_category'], 2);
            $query[$type . '_id'] = $category;
        }
        unset($query['catalogue_category']);
        $error = null;
        $categories = $data = [];
        try {
            $data = $api->catalog($host, 'products', array_filter($query, fn ($value) => $value !== null) + ['per_page' => 24]);
            $categories = $api->catalog($host, 'categories');
        } catch (ConnectionException | DomainException) {
            $error = 'Could not load the Nittoz catalogue. Check the store domain or try again.';
        }
        $products = collect($data['products'] ?? [])->filter(fn ($product) => is_array($product) && filter_var($product['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]));
        $imported = DB::table('nittoz_products')->where('host', $host)->whereIn('external_id', $products->pluck('id'))->pluck('product_id', 'external_id');
        $catalogueFilters = array_filter(array_diff_key($query, ['page' => true]), fn ($value) => $value !== null);
        return view('admin.nittoz.catalogue', compact('error', 'products', 'imported', 'host', 'catalogueFilters') + ['supplierCategories' => $categories,
            'localCategories' => Category::orderBy('name')->get(['id', 'name']), 'pagination' => $data['pagination'] ?? []]);
    }

    public function product(int $id, NittozClient $api)
    {
        $host = $this->settings()?->host ?? NittozSetting::DEFAULT_HOST;
        if ($existing = $this->imported($host, $id)) {
            return $this->editDraft($existing);
        }
        try {
            $product = $this->fetchProduct($api, $host, $id);
            $variants = self::variantMap($product, true);
        } catch (ConnectionException | DomainException) {
            return redirect()->route('admin.nittoz.catalogue')->with('error', 'Could not load this Nittoz product.');
        }
        $preview = (new Product())->forceFill(NittozImporter::defaults($product));
        foreach (['sizes', 'colors', 'productImages'] as $relation) {
            $preview->setRelation($relation, collect());
        }
        return view('admin.products.edit', [
            'product' => $preview, 'nittozImportId' => $id, 'nittozVariants' => $variants,
            'nittozMedia' => array_values(array_filter(NittozImporter::media($product), [NittozImporter::class, 'trustedImage'])),
            'categories' => Category::orderBy('name')->get(), 'subcategories' => Subcategory::orderBy('name')->get(),
            'brands' => Brand::orderBy('name')->get(),
        ]);
    }

    public function import(Request $request, int $id, NittozClient $api, NittozImporter $importer)
    {
        $host = $this->settings()?->host ?? NittozSetting::DEFAULT_HOST;
        if ($existing = $this->imported($host, $id)) {
            return $this->editDraft($existing);
        }
        $request->merge(['regular_price' => $request->input('regular_price', $request->input('price'))]);
        $input = $request->validate([
            'name' => 'required|string|max:150', 'cat_id' => 'required|integer|exists:categories,id',
            'sub_cat_id' => 'nullable|integer|exists:subcategories,id', 'regular_price' => 'required|numeric|between:0.01,999999.99',
            'buy_price' => 'nullable|numeric|between:0,999999.99', 'discount_price' => 'nullable|numeric|between:0,999999.99|lte:regular_price',
            'qty' => 'sometimes|required|integer|min:0|max:1000000', 'priority' => 'nullable|integer|min:0|max:1000000',
            'product_code' => 'nullable|string|max:191', 'rating' => 'nullable|integer|between:1,5',
            'product_type' => 'nullable|in:feature,hot,discount,new', 'video_link' => 'nullable|url|max:191',
            'short_description' => 'nullable|string|max:10000', 'long_description' => 'nullable|string|max:60000', 'policy' => 'nullable|string|max:20000',
            'seo_title' => 'nullable|string|max:191', 'seo_description' => 'nullable|string|max:5000', 'seo_keyword' => 'nullable|string|max:5000',
            'image' => 'nullable|mimes:jpeg,png,webp,gif|max:5120', 'gallery_image' => 'nullable|array|max:12', 'gallery_image.*' => 'nullable|mimes:jpeg,png,webp,gif|max:5120',
            'color' => 'nullable|array|max:50', 'size' => 'nullable|array|max:50', 'color.*' => 'nullable|string|max:191', 'size.*' => 'nullable|string|max:191',
            'related_product_id' => 'nullable|array|max:50', 'related_product_id.*' => 'integer|exists:products,id',
        ] + NittozVariantPrices::rules());
        if (!empty($input['sub_cat_id']) && !Subcategory::where('id', $input['sub_cat_id'])->where('cat_id', $input['cat_id'])->exists()) {
            throw ValidationException::withMessages(['sub_cat_id' => 'Select a subcategory from the selected category.']);
        }
        $fields = array_diff_key($input, array_flip(['image', 'gallery_image', 'color', 'size', 'related_product_id', 'nittoz_variant_prices']));
        foreach (['priority', 'product_type'] as $field) {
            if (empty($fields[$field]) && ($fields[$field] ?? null) !== '0') unset($fields[$field]);
        }
        foreach (['long_description', 'policy'] as $field) {
            if (isset($fields[$field])) {
                $fields[$field] = nl2br(e(trim(html_entity_decode(strip_tags(preg_replace('/<\/?(?:br|p|div|li|h[1-6])\b[^>]*>/i', "\n", $fields[$field])), ENT_QUOTES | ENT_HTML5, 'UTF-8'))));
            }
        }
        try {
            $remote = $this->fetchProduct($api, $host, $id);
            $variants = NittozVariantPrices::apply(self::variantMap($remote, true), $input['nittoz_variant_prices'] ?? []);
            $product = $importer->save($host, $id, $remote, $fields, $variants, $request->file('image'),
                array_filter($request->file('gallery_image', [])), $input['color'] ?? [], $input['size'] ?? [], $input['related_product_id'] ?? []);
        } catch (ValidationException $e) {
            throw $e;
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['nittoz' => $e->getMessage()]);
        } catch (ConnectionException | \RuntimeException $e) {
            if ($existing = $this->imported($host, $id)) return $this->editDraft($existing);
            report($e);
            return back()->withInput()->withErrors(['nittoz' => 'Nittoz or its image server did not respond. Try again.']);
        } catch (\Throwable $e) {
            if ($existing = $this->imported($host, $id)) return $this->editDraft($existing);
            throw $e;
        }
        return $this->editDraft($product)->with('success', 'Nittoz product imported as an inactive draft.');
    }

    public function bulk(Request $request, NittozClient $api, NittozImporter $importer)
    {
        $host = $this->settings()?->host ?? NittozSetting::DEFAULT_HOST;
        $input = $request->validate([
            'cat_id' => 'required|integer|exists:categories,id', 'host' => 'nullable|string',
            'page' => 'required_without:product_id|prohibits:product_id|integer|between:1,100000',
            'product_id' => 'required_without:page|prohibits:filters|integer|min:1',
            'filters' => 'array:search,category_id,subcategory_id,in_stock,has_variant',
            'filters.search' => 'nullable|string|max:100',
            'filters.category_id' => 'nullable|integer|min:1', 'filters.subcategory_id' => 'nullable|integer|min:1',
            'filters.in_stock' => 'nullable|in:true,false', 'filters.has_variant' => 'nullable|in:true,false',
        ]);
        abort_if(isset($input['host']) && $input['host'] !== $host, 409, 'Nittoz store changed. Restart bulk import.');
        $id = (int) ($input['product_id'] ?? 0);
        $next = null;
        if (!$id) {
            $page = (int) $input['page'];
            $filters = array_filter($input['filters'] ?? [], fn ($value) => $value !== null);
            try {
                $data = $api->catalog($host, 'products', ['per_page' => 1, 'page' => $page] + $filters);
            } catch (ConnectionException | DomainException) {
                return response()->json(['message' => 'Could not load the next catalogue page. Retry to resume.'], 502);
            }
            $id = filter_var($data['products'][0]['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if (!empty($data['pagination']['has_more'])) {
                if (!$id || (int) ($data['pagination']['current_page'] ?? 0) !== $page) {
                    return response()->json(['message' => 'Nittoz returned an unexpected catalogue page. Import paused.'], 502);
                }
                $next = $page + 1;
            }
        }
        $result = ['host' => $host, 'next' => $next, 'id' => $id ?: null, 'status' => $id ? 'skipped' : 'empty'];
        if ($id && !$this->imported($host, $id)) {
            try {
                $remote = $this->fetchProduct($api, $host, $id);
                $importer->save($host, $id, $remote, ['cat_id' => $input['cat_id']], self::variantMap($remote, true));
                $result['status'] = 'imported';
            } catch (DomainException $e) {
                $result = array_merge($result, ['status' => 'failed', 'message' => $e->getMessage()]);
            } catch (\Throwable $e) {
                if (!$this->imported($host, $id)) {
                    report($e);
                    $result = array_merge($result, ['status' => 'failed', 'message' => 'Could not save this draft and its images. Try it individually.']);
                }
            }
        }
        return response()->json($result);
    }

    private function imported(string $host, int $id): ?Product
    {
        $localId = DB::table('nittoz_products')->where(['host' => $host, 'external_id' => $id])->value('product_id');
        return $localId ? Product::find($localId) : null;
    }

    private function editDraft(Product $product)
    {
        return redirect()->route('products.edit', ['id' => $product->id, 'slug' => $product->slug]);
    }

    private function fetchProduct(NittozClient $api, string $host, int $id): array
    {
        $product = $api->catalog($host, 'products/' . $id)['product'] ?? null;
        if (!is_array($product) || (string) ($product['id'] ?? '') !== (string) $id) {
            throw new DomainException('Nittoz returned the wrong product.');
        }
        return $product;
    }

    public static function variantMap(array $product, bool $includePrices = false): array
    {
        if (empty($product['has_variants'])) {
            return [];
        }
        $variants = [];
        foreach ($product['variants'] ?? [] as $group) {
            foreach ($group['values'] ?? [] as $variant) {
                $sku = trim((string) ($variant['sku'] ?? ''));
                if ($sku === '' || strlen($sku) > 150) {
                    throw new DomainException('Nittoz variant is missing its SKU.');
                }
                $label = Str::limit(trim(($group['name'] ?? 'Option') . ': ' . ($variant['key'] ?? '')), 35, '') . ' (' . $sku . ')';
                $variants[$label] = $includePrices
                    ? ['sku' => $sku, 'price' => NittozVariantPrices::price(['price' => $variant['regular_price'] ?? null])]
                    : $sku;
            }
        }
        if ($variants === []) {
            throw new DomainException('Nittoz product has no usable variants.');
        }
        return $variants;
    }

    public function saveOrder(Request $request, int $id, NittozTransfer $transfer)
    {
        $this->settings();
        $edits = $request->validate([
            'name' => ['required', 'string', 'max:191'],
            'phone' => ['required', 'string', 'max:20'],
            'address' => ['required', 'string', 'max:5000'],
            'nittoz_unit_prices' => ['required', 'array'],
            'nittoz_unit_prices.*' => ['required', 'numeric', 'min:0', 'max:999999.99', 'regex:/\A\d+(?:\.\d{1,2})?\z/'],
            'nittoz_quantities' => ['sometimes', 'required', 'array'],
            'nittoz_quantities.*' => ['required', 'integer', 'min:1', 'max:9999'],
            'nittoz_sizes' => ['sometimes', 'required', 'array'],
            'nittoz_sizes.*' => ['nullable', 'string', 'max:191'],
            'discount' => ['nullable', 'numeric', 'min:0', 'max:999999.99', 'regex:/\A\d+(?:\.\d{1,2})?\z/'],
            'area' => ['required', 'numeric', 'min:0', 'max:999999', 'regex:/\A\d+(?:\.0{1,2})?\z/'],
            'delivery_charge_type' => ['nullable', 'in:COD,Advance,Others'],
            'pathao_special_note' => ['nullable', 'string', 'max:5000'],
        ]);
        try {
            $transfer->saveOrder($id, $edits);
        } catch (DomainException $e) {
            return back()->withInput($edits)->withErrors(['order' => $e->getMessage()]);
        }
        return back()->with('nittozTransfer', ['ok' => true, 'message' => 'Order updated. The saved details will be used for Nittoz transfer.']);
    }

    public function transfer(Request $request, int $id, NittozTransfer $transfer)
    {
        $settings = $this->settings();
        if (!$settings) {
            $request->session()->flash('nittozTransfer', ['ok' => false, 'message' => 'Save the Nittoz credentials first.']);
            return back();
        }
        if ($request->only([
            'nittoz_unit_prices', 'nittoz_quantities', 'nittoz_sizes', 'discount', 'area',
            'pathao_special_note', 'name', 'phone', 'address', 'delivery_charge_type',
        ])) {
            return back()->withErrors(['order' => 'Reload this page and use Update Order to save changes before transferring.']);
        }
        try {
            $transfer->send($settings, $id);
            $request->session()->flash('nittozTransfer', ['ok' => true, 'message' => 'Order transferred to Nittoz.']);
        } catch (DomainException $e) {
            $request->session()->flash('nittozTransfer', ['ok' => false, 'message' => $e->getMessage()]);
            return back();
        }
        return back();
    }
}
