<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\FormatHelper;
use App\Helpers\UploadHelper;
use App\Http\Controllers\Controller;
use App\Models\Download;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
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

    public function index()
    {
        $downloads = Download::latest()->get();

        return view('admin.downloads.index', compact('downloads'));
    }

    public function create()
    {
        return view('admin.downloads.create');
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['slug'] = $this->uniqueSlug($data['title']);
        $data['files'] = $this->buildFiles($data['files']);

        Download::create($data);

        return redirect()->route('admin.downloads.index')
            ->with('success', 'Download created successfully.');
    }

    public function edit(Download $download)
    {
        return view('admin.downloads.edit', compact('download'));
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

    private function validated(Request $request): array
    {
        $this->rejectOversizedUploads($request);

        $maxKb = UploadHelper::maxFileKb();

        $data = $request->validate([
            'title' => 'required|string|max:255',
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
            'description' => 'brief',
            'files.*.file' => 'file',
            'files.*.label' => 'button label',
            'files.*.note' => 'note',
        ]);

        $data['body'] = empty($data['body']) ? null : Purifier::clean($data['body'], self::PURIFIER_CONFIG);

        return $data;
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
