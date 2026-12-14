<?php

namespace App\Http\Controllers\Admin;

use App\Helper;
use App\Http\Controllers\Controller;
use App\Models\Insight;
use App\Models\InsightCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Mews\Purifier\Facades\Purifier;

class InsightAdminController extends Controller
{
    private const PURIFIER_CONFIG = [
        'HTML.Doctype' => 'HTML 4.01 Transitional',
        'HTML.Allowed' => 'h1[style],h2[style],h3[style],h4[style],h5[style],h6[style],p[style],div[style],span[style],font[color],br,hr,b,strong,i,em,u,s,strike,sub,sup,blockquote[style],pre,code,ul[style],ol[style],li[style],a[href|title|target],img[src|alt|width|height|style],table[class|style],thead,tbody,tr,th[colspan|rowspan|style],td[colspan|rowspan|style],iframe[src|width|height|frameborder|allowfullscreen|class]',
        'CSS.AllowedProperties' => 'font-size,font-weight,font-style,font-family,text-decoration,text-align,color,background-color,width,height,float,margin-left,padding-left',
        'Attr.AllowedFrameTargets' => ['_blank'],
        'Attr.DefaultImageAlt' => '',
        'URI.AllowedSchemes' => ['http' => true, 'https' => true, 'mailto' => true, 'tel' => true, 'data' => true],
        'HTML.SafeIframe' => true,
        'URI.SafeIframeRegexp' => '%^(https?:)?//((www\.)?youtube(-nocookie)?\.com/embed/|player\.vimeo\.com/video/)%',
    ];

    public function index()
    {
        $insights = Insight::with('insightCategory')
            ->orderBy('sort_order')
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        $categories = InsightCategory::active()->orderBy('sort_order')->get();

        $homepageLimit = Insight::HOMEPAGE_LIMIT;
        $homepageCount = Insight::homepageFeaturedCount();
        $homepageInsights = Insight::published()->featured()
            ->orderBy('sort_order', 'asc')
            ->orderBy('published_at', 'desc')
            ->take($homepageLimit)
            ->get();

        return view('admin.insights.index', compact('insights', 'categories', 'homepageLimit', 'homepageCount', 'homepageInsights'));
    }

    public function create()
    {
        $categories = InsightCategory::active()->orderBy('sort_order')->get();

        $homepageLimit = Insight::HOMEPAGE_LIMIT;
        $homepageCount = Insight::homepageFeaturedCount();

        return view('admin.insights.create', compact('categories', 'homepageLimit', 'homepageCount'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:insights',
            'excerpt' => 'nullable|string|max:500',
            'content' => 'nullable|string',
            'pdf_file' => 'nullable|file|mimes:pdf|max:2048',
            'category_slug' => 'nullable|string|exists:insight_categories,slug',
            'type' => 'nullable|string|in:article,whitepaper,report,infographic,video,podcast,webinar',
            'author' => 'nullable|string|max:255',
            'published_at' => 'nullable|date',
            'featured_image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'status' => 'required|in:draft,published,archived',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'nullable|integer|min:0',
            'read_time' => 'nullable|integer|min:1',
            'meta_description' => 'nullable|string|max:500',
        ]);

        $data = $request->all();
        $data['slug'] = $data['slug'] ?: Str::slug($data['title']);
        $data['is_featured'] = $request->has('is_featured');
        $data['is_active'] = $request->has('is_active') ? true : false;
        $data['tags'] = null; // Tags are removed

        // Enforce homepage limit: only published + active featured insights occupy slots
        $wouldBeVisible = ($data['status'] ?? '') === 'published' && ! empty($data['is_active']);
        if (! empty($data['is_featured']) && $wouldBeVisible && ! Insight::canFeatureOnHomepage()) {
            return back()->withInput()
                ->with('error', 'Homepage slots are full ('.Insight::HOMEPAGE_LIMIT.'/'.Insight::HOMEPAGE_LIMIT.'). Unfeature an insight currently shown on the homepage first.');
        }

        // Set default values
        if (! isset($data['is_active'])) {
            $data['is_active'] = true;
        }
        if (! isset($data['sort_order'])) {
            $data['sort_order'] = Insight::max('sort_order') + 1;
        }

        // Sanitize Summernote HTML content
        $data['content'] = $this->sanitizeContent($request->input('content'));

        // Handle optional PDF upload
        if ($request->hasFile('pdf_file')) {
            $data['pdf_file'] = $request->file('pdf_file')->store('insights/pdfs', 'public');
        } else {
            unset($data['pdf_file']);
        }

        // Handle file upload
        if ($request->hasFile('featured_image')) {
            $data['featured_image'] = $request->file('featured_image')->store('insights', 'public');
        }

        Insight::create($data);
        Cache::forget('home_insights_list');
        $this->renderInsights();

        return redirect()->route('admin.insights.index')
            ->with('success', 'Insight created successfully.');
    }

    public function show(Insight $insight)
    {
        return view('admin.insights.show', compact('insight'));
    }

    public function edit(Insight $insight)
    {
        $categories = InsightCategory::active()->orderBy('sort_order')->get();

        $homepageLimit = Insight::HOMEPAGE_LIMIT;
        $homepageCount = Insight::homepageFeaturedCount();

        return view('admin.insights.edit', compact('insight', 'categories', 'homepageLimit', 'homepageCount'));
    }

    public function update(Request $request, Insight $insight)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:insights,slug,'.$insight->id,
            'excerpt' => 'nullable|string|max:500',
            'content' => 'nullable|string',
            'pdf_file' => 'nullable|file|mimes:pdf|max:2048',
            'category_slug' => 'nullable|string|exists:insight_categories,slug',
            'type' => 'nullable|string|in:article,whitepaper,report,infographic,video,podcast,webinar',
            'author' => 'nullable|string|max:255',
            'published_at' => 'nullable|date',
            'featured_image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'status' => 'required|in:draft,published,archived',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'nullable|integer|min:0',
            'read_time' => 'nullable|integer|min:1',
            'meta_description' => 'nullable|string|max:500',
        ]);

        $data = $request->all();
        $data['slug'] = $data['slug'] ?: Str::slug($data['title']);
        $data['is_featured'] = $request->has('is_featured');
        $data['is_active'] = $request->has('is_active') ? true : false;
        $data['tags'] = null; // Tags are removed

        // Enforce homepage limit (ignore this record when counting)
        $wouldBeVisible = ($data['status'] ?? '') === 'published' && ! empty($data['is_active']);
        if (! empty($data['is_featured']) && $wouldBeVisible && ! Insight::canFeatureOnHomepage($insight->id)) {
            return back()->withInput()
                ->with('error', 'Homepage slots are full ('.Insight::HOMEPAGE_LIMIT.'/'.Insight::HOMEPAGE_LIMIT.'). Unfeature an insight currently shown on the homepage first.');
        }

        // Sanitize Summernote HTML content
        $data['content'] = $this->sanitizeContent($request->input('content'));

        // Handle optional PDF upload / removal
        if ($request->hasFile('pdf_file')) {
            if ($insight->pdf_file) {
                Storage::disk('public')->delete($insight->pdf_file);
            }
            $data['pdf_file'] = $request->file('pdf_file')->store('insights/pdfs', 'public');
        } elseif ($request->boolean('remove_pdf')) {
            if ($insight->pdf_file) {
                Storage::disk('public')->delete($insight->pdf_file);
            }
            $data['pdf_file'] = null;
        } else {
            unset($data['pdf_file']);
        }

        // Handle file upload
        if ($request->hasFile('featured_image')) {
            if ($insight->featured_image) {
                Storage::disk('public')->delete($insight->featured_image);
            }
            $data['featured_image'] = $request->file('featured_image')->store('insights', 'public');
        }

        $insight->update($data);
        Cache::forget('home_insights_list');
        $this->renderInsights();

        return redirect()->route('admin.insights.index')
            ->with('success', 'Insight updated successfully.');
    }

    public function destroy(Insight $insight)
    {
        // Delete associated image
        if ($insight->featured_image) {
            Storage::disk('public')->delete($insight->featured_image);
        }

        // Delete associated PDF if exists
        if ($insight->pdf_file) {
            Storage::disk('public')->delete($insight->pdf_file);
        }

        $insight->delete();
        Cache::forget('home_insights_list');
        $this->renderInsights();

        return redirect()->route('admin.insights.index')
            ->with('success', 'Insight deleted successfully.');
    }

    // Category Management Methods
    public function categories()
    {
        $categories = InsightCategory::orderBy('sort_order')->get();

        return view('admin.insights.categories', compact('categories'));
    }

    public function storeCategory(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:insight_categories',
            'description' => 'nullable|string',
            'icon' => 'nullable|string',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        $data = $request->all();
        $data['slug'] = $data['slug'] ?: Str::slug($data['name']);
        $data['is_active'] = $request->has('is_active');

        InsightCategory::create($data);
        $this->renderCategories();

        return redirect()->route('admin.insights.categories')
            ->with('success', 'Category created successfully.');
    }

    public function updateCategory(Request $request, InsightCategory $category)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:insight_categories,slug,'.$category->id,
            'description' => 'nullable|string',
            'icon' => 'nullable|string',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        $data = $request->all();
        $data['slug'] = $data['slug'] ?: Str::slug($data['name']);
        $data['is_active'] = $request->has('is_active');

        $category->update($data);
        $this->renderCategories();

        return redirect()->route('admin.insights.categories')
            ->with('success', 'Category updated successfully.');
    }

    public function destroyCategory(InsightCategory $category)
    {
        // Check if category has insights
        if ($category->insights()->count() > 0) {
            return redirect()->route('admin.insights.categories')
                ->with('error', 'Cannot delete category that has insights associated with it.');
        }

        $category->delete();
        $this->renderCategories();

        return redirect()->route('admin.insights.categories')
            ->with('success', 'Category deleted successfully.');
    }

    public function toggleCategoryStatus(InsightCategory $category)
    {
        $category->update(['is_active' => ! $category->is_active]);

        return redirect()->route('admin.insights.categories')
            ->with('success', 'Category status updated successfully.');
    }

    public function toggleStatus(Insight $insight)
    {
        // Activating a featured + published insight occupies a homepage slot
        $activating = ! $insight->is_active;
        if ($activating && $insight->is_featured && $insight->status === 'published' && ! Insight::canFeatureOnHomepage($insight->id)) {
            return redirect()->route('admin.insights.index')
                ->with('error', 'Homepage slots are full ('.Insight::HOMEPAGE_LIMIT.'/'.Insight::HOMEPAGE_LIMIT.'). Unfeature an insight currently shown on the homepage first.');
        }

        $insight->update(['is_active' => ! $insight->is_active]);
        Cache::forget('home_insights_list');

        return redirect()->route('admin.insights.index')
            ->with('success', 'Insight status updated successfully.');
    }

    public function toggleFeatured(Insight $insight)
    {
        // Featuring a published + active insight occupies a homepage slot
        $featuring = ! $insight->is_featured;
        $occupiesSlot = $insight->status === 'published' && $insight->is_active;
        if ($featuring && $occupiesSlot && ! Insight::canFeatureOnHomepage($insight->id)) {
            return redirect()->route('admin.insights.index')
                ->with('error', 'Only '.Insight::HOMEPAGE_LIMIT.' insights can be shown on the homepage. Unfeature one first to feature this insight.');
        }

        $insight->update(['is_featured' => ! $insight->is_featured]);
        Cache::forget('home_insights_list');

        $message = $insight->fresh()->is_featured
            ? 'Insight will now be shown on the homepage.'
            : 'Insight removed from the homepage selection. Latest published insight will fill its place automatically.';

        return redirect()->route('admin.insights.index')
            ->with('success', $message);
    }

    public function renderInsights()
    {
        $featuredInsights = Insight::where('is_featured', true)
            ->where('status', 'published')
            ->take(3)
            ->get();
        $recentInsights = Insight::where('is_featured', false)
            ->orderBy('published_at', 'desc')
            ->limit(6)
            ->get();

        // Homepage fragment must mirror the live homepage: featured picks
        // first, then latest published insights as automatic fallback.
        $homepageInsights = Insight::getHomepageInsights(Insight::HOMEPAGE_LIMIT);

        Helper::putCache('insights.featured', view('admin.template.insights.featured', compact('featuredInsights'))->render());
        Helper::putCache('insights.recent', view('admin.template.insights.recent', compact('recentInsights'))->render());
        Helper::putCache('home.insights', view('admin.template.home.insights', ['recentInsights' => $homepageInsights])->render());
    }

    public function renderCategories()
    {
        $categories = InsightCategory::active()
            ->orderBy('sort_order')
            ->get()
            ->map(function ($category) {
                $category->insights_count = Insight::published()
                    ->byCategory($category->slug)
                    ->count();

                return $category;
            });
        Helper::putCache('insights.categories', view('admin.template.insights.categories', compact('categories'))->render());
    }

    private function sanitizeContent(?string $html): ?string
    {
        if ($html === null || $html === '') {
            return null;
        }

        $clean = Purifier::clean($html, self::PURIFIER_CONFIG);
        $text = strip_tags($clean, '<img><iframe>');
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = str_replace("\u{00A0}", '', $text);

        return trim($text) === '' ? null : $clean;
    }
}
