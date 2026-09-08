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

class InsightAdminController extends Controller
{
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
            'content' => 'required|file|mimes:pdf|max:2048',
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

        // Handle content (PDF) upload
        if ($request->hasFile('content')) {
            $data['content'] = $request->file('content')->store('insights/pdfs', 'public');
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
            'content' => 'nullable|file|mimes:pdf|max:2048',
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

        // Handle content (PDF) upload
        if ($request->hasFile('content')) {
            if ($insight->content && str_ends_with(strtolower($insight->content), '.pdf')) {
                Storage::disk('public')->delete($insight->content);
            }
            $data['content'] = $request->file('content')->store('insights/pdfs', 'public');
        } else {
            $data['content'] = $insight->content;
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
        if ($insight->content && str_ends_with(strtolower($insight->content), '.pdf')) {
            Storage::disk('public')->delete($insight->content);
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
}
