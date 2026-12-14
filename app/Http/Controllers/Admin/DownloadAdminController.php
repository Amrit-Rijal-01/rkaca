<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\FormatHelper;
use App\Helpers\UploadHelper;
use App\Http\Controllers\Controller;
use App\Models\Download;
use App\Models\DownloadCategory;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Mews\Purifier\Facades\Purifier;

class DownloadAdminController extends Controller
{
    // The default Purifier config strips headings and tables. "data" keeps images pasted into Summernote.
    private const PURIFIER_CONFIG = [
        'HTML.Doctype' => 'HTML 4.01 Transitional',
        'HTML.Allowed' => 'h1,h2,h3,h4,h5,h6,p[style],div[style],span[style],font[color],br,hr,b,strong,i,em,u,s,strike,sub,sup,blockquote,pre,code,ul,ol,li,a[href|title|target],img[src|alt|width|height|style],table[class],thead,tbody,tr,th[colspan|rowspan|style],td[colspan|rowspan|style]',
        'CSS.AllowedProperties' => 'font-size,font-weight,font-style,font-family,text-decoration,text-align,color,background-color,width,height,float,margin-left,padding-left',
        'Attr.AllowedFrameTargets' => ['_blank'],
        'Attr.DefaultImageAlt' => '', // otherwise pasted images get their base64 data as alt text
        'URI.AllowedSchemes' => ['http' => true, 'https' => true, 'mailto' => true, 'tel' => true, 'data' => true],
    ];

    public function index(Request $request)
    {
        $selectedCategory = $request->query('category');
        $allowedSorts = ['order', 'newest', 'oldest', 'title_asc', 'title_desc'];
        $selectedSort = in_array($request->query('sort'), $allowedSorts, true)
            ? $request->query('sort')
            : 'order';

        $query = Download::with('category');

        if ($selectedCategory === 'uncategorized') {
            $query->whereNull('download_category_id');
        } elseif (is_numeric($selectedCategory)) {
            $query->where('download_category_id', (int) $selectedCategory);
        }

        match ($selectedSort) {
            'newest' => $query->latest('created_at')->latest('id'),
            'oldest' => $query->oldest('created_at')->oldest('id'),
            'title_asc' => $query->orderBy('title'),
            'title_desc' => $query->orderByDesc('title'),
            default => $query->ordered(),
        };

        $downloads = $query->get();
        $categories = DownloadCategory::withCount('downloads')->orderBy('name')->get();

        return view('admin.downloads.index', compact('downloads', 'categories', 'selectedCategory', 'selectedSort'));
    }

    public function create()
    {
        $categories = DownloadCategory::orderBy('name')->get();
        $nextSortOrder = ((int) Download::max('sort_order')) + 1;

        return view('admin.downloads.create', compact('categories', 'nextSortOrder'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['slug'] = $this->uniqueSlug($data['title']);
        $data['files'] = $this->buildFiles($data['files']);
        $data['sort_order'] = $data['sort_order'] ?? (((int) Download::max('sort_order')) + 1);

        Download::create($data);

        return redirect()->route('admin.downloads.index')
            ->with('success', 'Download created successfully.');
    }

    public function edit(Download $download)
    {
        $categories = DownloadCategory::orderBy('name')->get();

        return view('admin.downloads.edit', compact('download', 'categories'));
    }

    public function update(Request $request, Download $download)
    {
        $data = $this->validated($request);

        // Keep the URL unless the title actually changes
        if ($data['title'] !== $download->title) {
            $data['slug'] = $this->uniqueSlug($data['title'], $download);
        }

        $oldPaths = array_column($download->files, 'path');
        $data['files'] = $this->buildFiles($data['files'], $download);
        $data['sort_order'] = $data['sort_order'] ?? $download->sort_order;

        $download->update($data);

        Storage::disk('public')->delete(array_values(array_diff($oldPaths, array_column($data['files'], 'path'))));

        return redirect()->route('admin.downloads.index')
            ->with('success', 'Download updated successfully.');
    }

    public function destroy(Download $download)
    {
        Storage::disk('public')->delete(array_column($download->files, 'path'));
        $download->delete();

        return redirect()->route('admin.downloads.index')
            ->with('success', 'Download deleted successfully.');
    }

    public function toggleStatus(Download $download)
    {
        $download->update(['is_active' => ! $download->is_active]);

        return back()->with('success', 'Download status updated.');
    }

    public function reorder(Request $request)
    {
        $data = $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer|distinct|exists:downloads,id',
        ]);

        $submittedIds = array_map('intval', $data['ids']);
        $allIds = Download::ordered()->pluck('id')->all();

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
                Download::whereKey($id)->update(['sort_order' => $position + 1]);
            }
        });

        Cache::forget('sidebar_other_nav');

        return response()->json(['success' => true]);
    }

    public function storeCategory(Request $request)
    {
        DownloadCategory::create($this->validatedCategory($request));

        return redirect()->route('admin.downloads.index')
            ->with('success', 'Download category added successfully.');
    }

    public function updateCategory(Request $request, DownloadCategory $category)
    {
        $category->update($this->validatedCategory($request, $category));

        return redirect()->route('admin.downloads.index')
            ->with('success', 'Download category updated successfully.');
    }

    public function destroyCategory(DownloadCategory $category)
    {
        $category->delete();

        return redirect()->route('admin.downloads.index')
            ->with('success', 'Download category deleted. Any downloads in it are now uncategorized.');
    }

    private function validated(Request $request): array
    {
        $this->rejectOversizedUploads($request);

        $maxKb = UploadHelper::maxFileKb();

        $data = $request->validate([
            'title' => 'required|string|max:255',
            'download_category_id' => 'nullable|exists:download_categories,id',
            'sort_order' => 'nullable|integer|min:0',
            'description' => 'required|string|max:2000',
            'body' => 'nullable|string',
            'files' => 'required|array|min:1',
            'files.*.existing' => 'nullable|string',
            'files.*.file' => "required_without:files.*.existing|file|extensions:xlsx,xls,csv,pdf,doc,docx,ppt,pptx,zip|max:{$maxKb}",
            'files.*.label' => 'required|string|max:255',
            'files.*.note' => 'nullable|string|max:255',
        ], [
            'files.required' => 'Add at least one file.',
            'files.*.file.max' => 'This file is bigger than the server allows. The maximum size per file is '
                .UploadHelper::maxFileLabel().' — compress it or upload a smaller one.',
        ], [
            'download_category_id' => 'category',
            'sort_order' => 'display order',
            'description' => 'brief',
            'files.*.file' => 'file',
            'files.*.label' => 'button label',
            'files.*.note' => 'note',
        ]);

        $data['body'] = empty($data['body']) ? null : Purifier::clean($data['body'], self::PURIFIER_CONFIG);

        return $data;
    }

    private function validatedCategory(Request $request, ?DownloadCategory $ignore = null): array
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

        if (DownloadCategory::where('slug', $slug)->whereKeyNot($ignore?->id)->exists()) {
            throw ValidationException::withMessages([
                'name' => "A category named \"{$name}\" already exists.",
            ]);
        }

        return [
            'name' => $name,
            'slug' => $slug,
        ];
    }

    /**
     * A file above upload_max_filesize arrives with an error code instead of a path, so the
     * "file" rule fails with "must be a file". Catch it first and say what actually went wrong.
     */
    private function rejectOversizedUploads(Request $request): void
    {
        $limit = UploadHelper::maxFileBytes();

        foreach ($request->file('files', []) as $i => $row) {
            $file = is_array($row) ? ($row['file'] ?? null) : null;

            if (! $file instanceof UploadedFile) {
                continue;
            }

            if (in_array($file->getError(), [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
                throw ValidationException::withMessages([
                    "files.{$i}.file" => sprintf(
                        'This file is bigger than the server allows. The maximum size per file is %s — compress it or upload a smaller one.',
                        FormatHelper::megabytes($limit)
                    ),
                ]);
            }
        }
    }

    /**
     * Turn the submitted rows into the stored list. Existing files are matched by
     * filename against the database, so stored paths never come from the request.
     */
    private function buildFiles(array $rows, ?Download $download = null): array
    {
        $existing = collect($download?->files)->keyBy(fn ($file) => basename($file['path']));

        // Check every row before storing anything, so a bad row leaves no orphan files
        foreach ($rows as $row) {
            if (empty($row['file']) && ! $existing->has($row['existing'] ?? '')) {
                throw ValidationException::withMessages([
                    'files' => 'A file no longer exists. Reload the page and try again.',
                ]);
            }
        }

        return array_values(array_map(function (array $row) use ($existing) {
            if ($upload = $row['file'] ?? null) {
                $stored = [
                    'path' => $upload->storeAs('downloads', Str::uuid().'.'.strtolower($upload->getClientOriginalExtension()), 'public'),
                    'name' => $upload->getClientOriginalName(),
                    'size' => $upload->getSize(),
                ];
            } else {
                $stored = $existing->get($row['existing']);
            }

            return array_merge($stored, ['label' => $row['label'], 'note' => $row['note'] ?? null]);
        }, $rows));
    }

    private function uniqueSlug(string $title, ?Download $ignore = null): string
    {
        $slug = Str::slug($title);

        if ($slug === '') {
            throw ValidationException::withMessages([
                'title' => 'Could not build a URL from this title. Enter a title with Latin letters or numbers.',
            ]);
        }

        if (Download::where('slug', $slug)->whereKeyNot($ignore?->id)->exists()) {
            throw ValidationException::withMessages([
                'title' => "A download with the title \"{$title}\" already exists. Choose a different title.",
            ]);
        }

        return $slug;
    }
}
