<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HtmlPage;
use App\Models\HtmlPageCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class HtmlPageAdminController extends Controller
{
    public function index(Request $request)
    {
        $selectedCategory = $request->query('category');
        $allowedSorts = ['order', 'newest', 'oldest', 'title_asc', 'title_desc'];
        $selectedSort = in_array($request->query('sort'), $allowedSorts, true)
            ? $request->query('sort')
            : 'order';

        $query = HtmlPage::with('category');

        if ($selectedCategory === 'uncategorized') {
            $query->whereNull('html_page_category_id');
        } elseif (is_numeric($selectedCategory)) {
            $query->where('html_page_category_id', (int) $selectedCategory);
        }

        match ($selectedSort) {
            'newest' => $query->latest('created_at')->latest('id'),
            'oldest' => $query->oldest('created_at')->oldest('id'),
            'title_asc' => $query->orderBy('title'),
            'title_desc' => $query->orderByDesc('title'),
            default => $query->ordered(),
        };

        $htmlPages = $query->get();
        $categories = HtmlPageCategory::withCount('htmlPages')->orderBy('name')->get();

        return view('admin.html-pages.index', compact('htmlPages', 'categories', 'selectedCategory', 'selectedSort'));
    }

    public function create()
    {
        $categories = HtmlPageCategory::orderBy('name')->get();
        $nextSortOrder = ((int) HtmlPage::max('sort_order')) + 1;

        return view('admin.html-pages.create', compact('categories', 'nextSortOrder'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'title' => 'nullable|string|max:255',
            'slug' => 'nullable|string|max:255',
            'html_page_category_id' => 'nullable|exists:html_page_categories,id',
            'sort_order' => 'nullable|integer|min:0',
            'description' => 'nullable|string|max:500',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:500',
            'meta_keywords' => 'nullable|string|max:500',
            'og_image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'no_index' => 'nullable|boolean',
            'file' => 'required|file|extensions:html,htm|max:2048',
        ], [], [
            'html_page_category_id' => 'category',
            'sort_order' => 'display order',
            'og_image' => 'social share image',
        ]);

        $file = $request->file('file');
        $headMeta = HtmlPage::extractHeadMeta($file->get());
        $title = $request->input('title')
            ?: ($headMeta['title'] ?: mb_substr(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME), 0, 255));

        // Fall back to the uploaded page's own head tags so SEO fields and cards aren't left blank.
        $description = $request->input('description') ?: $headMeta['description'];
        $metaKeywords = $request->input('meta_keywords') ?: $headMeta['keywords'];
        $slug = $request->filled('slug')
            ? $this->uniqueSlug($request->input('slug'), null, 'slug')
            : $this->uniqueSlug($title, null, 'title');

        HtmlPage::create([
            'html_page_category_id' => $request->input('html_page_category_id') ?: null,
            'title' => $title,
            'description' => $description ?: null,
            'meta_title' => $request->input('meta_title') ?: null,
            'meta_description' => $request->input('meta_description') ?: null,
            'meta_keywords' => $metaKeywords ?: null,
            'og_image' => $request->hasFile('og_image')
                ? $request->file('og_image')->store('other-pages/og', 'public')
                : null,
            'slug' => $slug,
            'file_path' => $file->storeAs('other-pages', Str::uuid().'.html', 'public'),
            'no_index' => $request->boolean('no_index'),
            'sort_order' => $request->filled('sort_order')
                ? (int) $request->input('sort_order')
                : (((int) HtmlPage::max('sort_order')) + 1),
        ]);

        return redirect()->route('admin.html-pages.index')
            ->with('success', 'HTML page uploaded successfully.');
    }

    public function edit(HtmlPage $htmlPage)
    {
        $categories = HtmlPageCategory::orderBy('name')->get();

        return view('admin.html-pages.edit', compact('htmlPage', 'categories'));
    }

    public function update(Request $request, HtmlPage $htmlPage)
    {
        $request->validate([
            'title' => 'nullable|string|max:255',
            'slug' => 'nullable|string|max:255',
            'html_page_category_id' => 'nullable|exists:html_page_categories,id',
            'sort_order' => 'nullable|integer|min:0',
            'description' => 'nullable|string|max:500',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:500',
            'meta_keywords' => 'nullable|string|max:500',
            'og_image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'remove_og_image' => 'nullable|boolean',
            'no_index' => 'nullable|boolean',
            'file' => 'nullable|file|extensions:html,htm|max:2048',
        ], [], [
            'html_page_category_id' => 'category',
            'sort_order' => 'display order',
            'og_image' => 'social share image',
        ]);

        $title = $request->input('title') ?: $htmlPage->title;
        $data = [
            'html_page_category_id' => $request->input('html_page_category_id') ?: null,
            'title' => $title,
            'description' => $request->input('description') ?: null,
            'meta_title' => $request->input('meta_title') ?: null,
            'meta_description' => $request->input('meta_description') ?: null,
            'meta_keywords' => $request->input('meta_keywords') ?: null,
            'no_index' => $request->boolean('no_index'),
            'sort_order' => $request->filled('sort_order')
                ? (int) $request->input('sort_order')
                : $htmlPage->sort_order,
        ];

        // Keep existing URLs stable when editing the title; only update slug if explicitly changed.
        if ($request->filled('slug')) {
            $requestedSlug = Str::slug($request->input('slug'));
            if ($requestedSlug !== $htmlPage->slug) {
                $data['slug'] = $this->uniqueSlug($request->input('slug'), $htmlPage, 'slug');
            }
        }

        $oldPath = $htmlPage->file_path;
        $oldOgImage = $htmlPage->og_image;
        $deleteOldOgImage = false;

        if ($file = $request->file('file')) {
            $data['file_path'] = $file->storeAs('other-pages', Str::uuid().'.html', 'public');
        }

        if ($request->hasFile('og_image')) {
            $data['og_image'] = $request->file('og_image')->store('other-pages/og', 'public');
            $deleteOldOgImage = (bool) $oldOgImage;
        } elseif ($request->boolean('remove_og_image')) {
            $data['og_image'] = null;
            $deleteOldOgImage = (bool) $oldOgImage;
        }

        $htmlPage->update($data);

        if (isset($data['file_path'])) {
            Storage::disk('public')->delete($oldPath);
        }
        if ($deleteOldOgImage) {
            Storage::disk('public')->delete($oldOgImage);
        }

        return redirect()->route('admin.html-pages.index')
            ->with('success', 'HTML page updated successfully.');
    }

    public function destroy(HtmlPage $htmlPage)
    {
        Storage::disk('public')->delete($htmlPage->file_path);
        if ($htmlPage->og_image) {
            Storage::disk('public')->delete($htmlPage->og_image);
        }
        $htmlPage->delete();

        return redirect()->route('admin.html-pages.index')
            ->with('success', 'HTML page deleted successfully.');
    }

    public function toggleStatus(HtmlPage $htmlPage)
    {
        $htmlPage->update(['is_active' => ! $htmlPage->is_active]);

        return back()->with('success', 'HTML page status updated.');
    }

    public function reorder(Request $request)
    {
        $data = $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer|distinct|exists:html_pages,id',
        ]);

        $submittedIds = array_map('intval', $data['ids']);
        $allIds = HtmlPage::ordered()->pluck('id')->all();

        $submittedSet = array_flip($submittedIds);
        $slotIndices = [];
        foreach ($allIds as $index => $id) {
            if (isset($submittedSet[$id])) {
                $slotIndices[] = $index;
            }
        }

        $existingSet = array_flip($allIds);
        $reorderedSubset = array_values(array_filter(
            $submittedIds,
            fn (int $id) => isset($existingSet[$id])
        ));

        foreach ($slotIndices as $i => $slotIndex) {
            if (isset($reorderedSubset[$i])) {
                $allIds[$slotIndex] = $reorderedSubset[$i];
            }
        }

        // ponytail: one UPDATE per row is fine up to a few hundred rows; switch to a single CASE update if it grows.
        DB::transaction(function () use ($allIds) {
            foreach ($allIds as $position => $id) {
                HtmlPage::whereKey($id)->update(['sort_order' => $position + 1]);
            }
        });

        Cache::forget('sidebar_other_nav');

        return response()->json(['success' => true]);
    }

    public function storeCategory(Request $request)
    {
        HtmlPageCategory::create($this->validatedCategory($request));

        return redirect()->route('admin.html-pages.index')
            ->with('success', 'Page category added successfully.');
    }

    public function updateCategory(Request $request, HtmlPageCategory $category)
    {
        $category->update($this->validatedCategory($request, $category));

        return redirect()->route('admin.html-pages.index')
            ->with('success', 'Page category updated successfully.');
    }

    public function destroyCategory(HtmlPageCategory $category)
    {
        $category->delete();

        return redirect()->route('admin.html-pages.index')
            ->with('success', 'Page category deleted. Any pages in it are now uncategorized.');
    }

    private function validatedCategory(Request $request, ?HtmlPageCategory $ignore = null): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
        ]);

        $name = trim($data['name']);
        $slug = Str::slug($name);

        if ($slug === '') {
            throw ValidationException::withMessages([
                'name' => 'Enter a category name with letters or numbers.',
            ]);
        }

        if (HtmlPageCategory::where('slug', $slug)->whereKeyNot($ignore?->id)->exists()) {
            throw ValidationException::withMessages([
                'name' => "A category named \"{$name}\" already exists.",
            ]);
        }

        return [
            'name' => $name,
            'slug' => $slug,
        ];
    }

    private function uniqueSlug(string $source, ?HtmlPage $ignore = null, string $field = 'title'): string
    {
        $slug = Str::slug($source);

        if ($slug === '' || $slug === 'downloads') {
            $message = $slug === 'downloads'
                ? 'The slug "downloads" is reserved. Choose a different URL slug.'
                : 'Could not build a URL from this value. Enter Latin letters or numbers.';

            throw ValidationException::withMessages([$field => $message]);
        }

        if (HtmlPage::where('slug', $slug)->whereKeyNot($ignore?->id)->exists()) {
            throw ValidationException::withMessages([
                $field => "A page with the URL \"/resources/{$slug}\" already exists. Choose a different value.",
            ]);
        }

        return $slug;
    }
}
