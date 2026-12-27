<?php

namespace App\Modules\Catalog\Http\Controllers;

use App\Enums\PlatformProductType;
use App\Http\Controllers\Controller;
use App\Models\PlatformCategory;
use App\Models\PlatformProduct;
use App\Modules\Catalog\Services\CatalogBrowseService;
use App\Modules\Catalog\Services\CatalogContentResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class ServiceController extends Controller
{
    /** @var array<string, string> legacy division slug → group slug (target must differ) */
    private const DIVISION_TO_GROUP = [
        'web-solutions' => 'website-services',
    ];

    /** Retired segments that permanently redirect to the services hub. */
    private const RETIRED_SEGMENTS = [
        'trust-escrow',
        'trust-protection',
        'escrow_service',
        'digital-services',
        'network-services',
        'vpn',
        'proxy',
        'smtp',
        'rdp',
        'vps',
    ];

    public function __construct(
        private CatalogBrowseService $browse,
        private CatalogContentResolver $content,
        private \App\Services\Analytics\UserActivityRecorder $activity,
    ) {}

    public function index(Request $request): View
    {
        $q = is_string($request->query('q')) ? trim($request->query('q')) : '';
        $terms = preg_split('/\s+/u', mb_strtolower($q), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        $products = PlatformProduct::query()
            ->visibleToPublic()
            ->ofTypeMany($this->browse->allGroupTypeValues())
            ->with(['productType.serviceCategory', 'activeVariants', 'heroMedia.variants'])
            ->orderByDesc('is_featured')
            ->orderBy('sort_order')
            ->orderBy('title')
            ->get()
            ->groupBy(fn (PlatformProduct $product) => $product->productType?->serviceCategory?->slug
                ?? $this->browse->groupForType((string) $product->typeSlug()));

        $searchIndex = [];
        $matchedIds = [];

        $groups = $this->browse->groupCards($this->content)->map(function (array $group) use ($products, $terms, &$searchIndex, &$matchedIds) {
            $label = (string) ($group['label'] ?? $group['slug']);
            $group['products'] = $products->get($group['slug'], collect())->values();
            $group['match_count'] = 0;

            foreach ($group['products'] as $product) {
                $haystack = mb_strtolower(implode(' ', array_filter([
                    $product->title,
                    $product->short_description,
                    strip_tags((string) $product->description),
                    $product->activeVariants->pluck('name')->implode(' '),
                    $label,
                ])));

                if ($terms === [] || collect($terms)->every(fn (string $term) => str_contains($haystack, $term))) {
                    $matchedIds[$product->id] = true;
                    $group['match_count']++;
                }

                $searchIndex[] = [
                    'id' => $product->id,
                    'title' => $product->title,
                    'service' => $label,
                    'section' => $group['slug'],
                    'url' => $this->browse->productUrl($product),
                    'price' => '₦'.number_format($product->displayPrice(), 0),
                    'image' => media_url($product->heroMedia, $product->hero_image, 'medium'),
                    'search' => $haystack,
                ];
            }

            return $group;
        });

        return view('pages.services', [
            'groups' => $groups,
            'searchIndex' => $searchIndex,
            'matchedIds' => $matchedIds,
            'q' => $q,
        ]);
    }

    public function group(Request $request, string $group): View
    {
        abort_unless($this->browse->isGroup($group), 404);

        $resolved = $this->content->forGroup($group);
        $typeKeys = $resolved['types'] ?? config('catalog.groups.'.$group.'.types', []);

        if ($this->browse->usesDbHierarchy()) {
            $category = $this->browse->findServiceCategory($group);
            abort_unless($category, 404);
            $typeKeys = $category->services()->active()->orderBy('sort_order')->pluck('slug')->all();
        }

        $typeFilter = $request->string('type')->toString();
        if ($typeFilter !== '' && ! in_array($typeFilter, $typeKeys, true)) {
            $typeFilter = '';
        }

        $activeTypes = $typeFilter !== '' ? [$typeFilter] : $typeKeys;
        $categoryId = $request->integer('category') ?: null;
        $q = $request->string('q')->toString();

        $categories = collect();
        if (Schema::hasTable('platform_categories')) {
            $categories = PlatformCategory::query()
                ->where('is_active', true)
                ->whereIn('product_type', $activeTypes)
                ->orderBy('sort_order')
                ->get();

            if ($categoryId && ! $categories->contains('id', $categoryId)) {
                $categoryId = null;
            }
        } else {
            $categoryId = null;
        }

        $products = PlatformProduct::query()
            ->visibleToPublic()
            ->ofTypeMany($activeTypes)
            ->with(['productType.serviceCategory', 'activeVariants'])
            ->when($categoryId, fn ($builder) => $builder->where('platform_category_id', $categoryId))
            ->when($q !== '', function ($builder) use ($q) {
                $builder->where(function ($inner) use ($q) {
                    $inner->where('title', 'like', "%{$q}%")
                        ->orWhere('short_description', 'like', "%{$q}%")
                        ->orWhere('description', 'like', "%{$q}%");
                });
            })
            ->orderByDesc('is_featured')
            ->orderBy('sort_order')
            ->orderBy('title')
            ->paginate(12)
            ->withQueryString();

        return view('pages.services-group', [
            'groupSlug' => $group,
            'content' => $resolved,
            'typeKeys' => $typeKeys,
            'categories' => $categories,
            'products' => $products,
            'filters' => [
                'q' => $q,
                'category' => $categoryId,
                'type' => $typeFilter !== '' ? $typeFilter : null,
            ],
        ]);
    }

    public function type(Request $request, string $type, ?string $preferGroupSlug = null): View
    {
        abort_unless($this->browse->isType($type), 404);

        $resolved = $this->content->forType($type);
        $groupSlug = $preferGroupSlug ?? $this->browse->groupForType($type);
        $groupContent = $groupSlug ? $this->content->forGroup($groupSlug) : null;

        if ($preferGroupSlug && $groupContent) {
            // Only inherit group hero when this is a single-service category (no service card layer).
            $groupTypeCount = count($groupContent['types'] ?? []);
            if ($this->browse->usesDbHierarchy()) {
                $cat = $this->browse->findServiceCategory($preferGroupSlug);
                $groupTypeCount = $cat
                    ? $cat->services()->active()->count()
                    : $groupTypeCount;
            }
            if ($groupTypeCount === 1) {
                $resolved = array_merge($resolved, [
                    'label' => $groupContent['label'] ?? $resolved['label'],
                    'hero_title' => $groupContent['hero_title'] ?? $resolved['hero_title'] ?? null,
                    'hero_subtitle' => $groupContent['hero_subtitle'] ?? $resolved['hero_subtitle'] ?? null,
                    'short_description' => $groupContent['short_description'] ?? $resolved['short_description'] ?? null,
                    'banner_image' => $groupContent['banner_image'] ?? $resolved['banner_image'] ?? null,
                ]);
            }
        }

        $categoryId = $request->integer('category') ?: null;
        $q = $request->string('q')->toString();

        $categories = collect();
        $activeCategory = null;
        if (Schema::hasTable('platform_categories')) {
            $categories = PlatformCategory::query()
                ->where('is_active', true)
                ->where('product_type', $type)
                ->orderBy('sort_order')
                ->get();

            if ($categoryId) {
                $activeCategory = $categories->firstWhere('id', $categoryId);
                if ($activeCategory) {
                    $resolved = $this->content->forCategory($activeCategory);
                } else {
                    $categoryId = null;
                }
            }
        } else {
            $categoryId = null;
        }

        $products = PlatformProduct::query()
            ->visibleToPublic()
            ->ofType($type)
            ->with(['productType.serviceCategory', 'activeVariants'])
            ->when($categoryId && Schema::hasColumn('platform_products', 'platform_category_id'), fn ($builder) => $builder->where('platform_category_id', $categoryId))
            ->when($q !== '', function ($builder) use ($q) {
                $builder->where(function ($inner) use ($q) {
                    $inner->where('title', 'like', "%{$q}%")
                        ->orWhere('short_description', 'like', "%{$q}%")
                        ->orWhere('description', 'like', "%{$q}%");
                });
            })
            ->orderByDesc('is_featured')
            ->orderBy('sort_order')
            ->orderBy('title')
            ->paginate(12)
            ->withQueryString();

        $featuredQuery = PlatformProduct::query()
            ->visibleToPublic()
            ->featured()
            ->ofType($type)
            ->with(['productType.serviceCategory', 'activeVariants'])
            ->when($categoryId && Schema::hasColumn('platform_products', 'platform_category_id'), fn ($builder) => $builder->where('platform_category_id', $categoryId))
            ->orderBy('sort_order')
            ->limit(6);

        $featured = $featuredQuery->get();

        $canonicalGroup = $groupSlug;
        $filterAction = $canonicalGroup
            ? route('services.type', ['category' => $canonicalGroup, 'service' => $type])
            : route('services.segment', $type);

        return view('pages.services-type', [
            'typeKey' => $type,
            'content' => $resolved,
            'groupSlug' => $groupSlug,
            'groupContent' => $groupContent,
            'preferGroupSlug' => $preferGroupSlug ?: $canonicalGroup,
            'filterAction' => $filterAction,
            'categories' => $categories,
            'activeCategory' => $activeCategory,
            'featured' => $featured,
            'products' => $products,
            'filters' => [
                'q' => $q,
                'category' => $categoryId,
            ],
        ]);
    }

    /**
     * Two-segment URL: /services/{category}/{service} OR legacy /services/{type}/{productSlug}.
     */
    public function pair(Request $request, string $category, string $service): View|RedirectResponse
    {
        if ($this->isRetiredSegment($category) || $this->isRetiredSegment($service)) {
            return redirect()->route('services', status: 301);
        }

        if ($redirect = $this->redirectLegacyReceipt($category, $service)) {
            return $redirect;
        }

        // Legacy middle listing: /services/{category}/{internal-type} → service page.
        if ($this->browse->isGroup($category) && $this->browse->isType($service)
            && $this->browse->typeBelongsToGroup($service, $category)) {
            return redirect()->route('services.segment', $category, 301);
        }

        // Canonical product detail: /services/{category}/{productSlug}.
        if ($this->browse->isGroup($category)) {
            $product = $this->publicProductInCategory($category, $service);
            if ($product) {
                return $this->show((string) $product->typeSlug(), $service);
            }

            abort(404);
        }

        // Legacy product detail: first segment is the internal type slug.
        if ($this->browse->isType($category)) {
            return $this->show($category, $service);
        }

        abort(404);
    }

    /**
     * Nested product: /services/{category}/{service}/{productSlug}.
     */
    public function nestedShow(string $category, string $service, string $productSlug): View|RedirectResponse
    {
        if ($this->isRetiredSegment($category) || $this->isRetiredSegment($service)) {
            return redirect()->route('services', status: 301);
        }

        if ($service === 'receipt' || $category === 'receipt') {
            return $this->redirectLegacyReceiptProduct($productSlug);
        }

        $product = PlatformProduct::query()
            ->visibleToPublic()
            ->where('slug', $productSlug)
            ->with(['productType.serviceCategory'])
            ->first();

        if ($product) {
            return $this->redirectToCanonicalProduct($product);
        }

        if ($this->browse->isGroup($category)) {
            return redirect()->route('services.segment', $category, 301);
        }

        abort(404);
    }

    public function show(string $type, string $productSlug): View|RedirectResponse
    {
        $product = PlatformProduct::query()
            ->visibleToPublic()
            ->where('slug', $productSlug)
            ->with(['productType.serviceCategory', 'images', 'activeVariants', 'heroMedia.variants'])
            ->firstOrFail();

        $typeSlug = $product->typeSlug();
        if ($typeSlug !== $type) {
            return $this->redirectToCanonicalProduct($product);
        }

        $enumType = null;
        try {
            $enumType = PlatformProductType::from($typeSlug);
        } catch (\ValueError) {
            // custom DB service slug
        }

        if (in_array($enumType, [PlatformProductType::WebsitePackage, PlatformProductType::WebsiteTemplate], true)) {
            if (auth()->check()) {
                return redirect()->route('dashboard.services.product', $product->slug);
            }

            $product->loadMissing('siteIntegration');
        }

        $groupSlug = $product->productType?->serviceCategory?->slug
            ?? $this->browse->groupForType($typeSlug);

        $request = request();
        $canonicalPath = $groupSlug
            ? 'services/'.$groupSlug.'/'.$product->slug
            : 'services/'.$typeSlug.'/'.$product->slug;
        if (trim($request->path(), '/') !== $canonicalPath) {
            return redirect()->to($this->browse->productUrl($product), 301);
        }

        if ($request->user()) {
            $this->activity->record($request->user()->id, 'viewed', $product, 'service.viewed');
        }

        return view('pages.services-show', [
            'product' => $product,
            'typeKey' => $typeSlug,
            'groupSlug' => $groupSlug,
            'groupContent' => $groupSlug ? $this->content->forGroup($groupSlug) : null,
            'typeContent' => $this->content->forType($typeSlug),
            'isFavorited' => $this->isFavorited($product),
        ]);
    }

    /**
     * Legacy /services/{slug}: group, type, old division, or product slug.
     */
    public function segment(string $segment): View|RedirectResponse
    {
        if ($this->isRetiredSegment($segment)) {
            return redirect()->route('services', status: 301);
        }

        if (isset(self::DIVISION_TO_GROUP[$segment])) {
            $target = self::DIVISION_TO_GROUP[$segment];
            if ($target !== $segment) {
                return redirect()->route('services.segment', $target, 301);
            }
        }

        if ($this->browse->isGroup($segment)) {
            return $this->group(request(), $segment);
        }

        if ($segment === 'receipt') {
            return redirect()->route('services.segment', 'business-documents', 301);
        }

        if ($this->browse->isType($segment)) {
            $categorySlug = $this->browse->groupForType($segment);
            if ($categorySlug) {
                return redirect()->route('services.segment', $categorySlug, 301);
            }

            return $this->type(request(), $segment);
        }

        $product = PlatformProduct::query()
            ->visibleToPublic()
            ->where('slug', $segment)
            ->with(['productType.serviceCategory'])
            ->first();

        if ($product) {
            return $this->redirectToCanonicalProduct($product);
        }

        abort(404);
    }

    private function isRetiredSegment(string $segment): bool
    {
        return in_array($segment, self::RETIRED_SEGMENTS, true);
    }

    private function redirectLegacyReceipt(string $category, string $service): ?RedirectResponse
    {
        if ($service === 'receipt' && in_array($category, ['business-documents', 'receipt'], true)) {
            return redirect()->route('services.segment', 'business-documents', 301);
        }

        if ($category === 'receipt') {
            return $this->redirectLegacyReceiptProduct($service);
        }

        return null;
    }

    private function redirectLegacyReceiptProduct(string $productSlug): RedirectResponse
    {
        $product = PlatformProduct::query()
            ->visibleToPublic()
            ->where('slug', $productSlug)
            ->with(['productType.serviceCategory'])
            ->first();

        if ($product) {
            return redirect()->to($this->browse->productUrl($product), 301);
        }

        return redirect()->route('services.segment', 'business-documents', 301);
    }

    private function publicProductInCategory(string $category, string $slug): ?PlatformProduct
    {
        return PlatformProduct::query()
            ->visibleToPublic()
            ->where('slug', $slug)
            ->whereHas('productType.serviceCategory', fn ($q) => $q->where('slug', $category)->system()->active())
            ->with(['productType.serviceCategory'])
            ->first();
    }

    private function redirectToCanonicalProduct(PlatformProduct $product): RedirectResponse
    {
        $typeSlug = $product->typeSlug() ?? 'email';

        try {
            $enumType = PlatformProductType::from($typeSlug);
        } catch (\ValueError) {
            $enumType = null;
        }

        if (in_array($enumType, [PlatformProductType::WebsitePackage, PlatformProductType::WebsiteTemplate], true)) {
            if (auth()->check()) {
                return redirect()->route('dashboard.services.product', $product->slug);
            }
        }

        return redirect()->to($this->browse->productUrl($product), 301);
    }

    private function isFavorited(PlatformProduct $product): bool
    {
        $user = auth()->user();
        if (! $user) {
            return false;
        }

        return $product->favorites()->where('user_id', $user->id)->exists();
    }
}
