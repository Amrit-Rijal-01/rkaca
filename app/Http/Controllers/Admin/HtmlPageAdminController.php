<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HtmlPage;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class HtmlPageAdminController extends Controller
{
    public function index()
    {
        $htmlPages = HtmlPage::latest()->get();

        return view('admin.html-pages.index', compact('htmlPages'));
    }

    public function create()
    {
        return view('admin.html-pages.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'title' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:500',
            'file' => 'required|file|extensions:html,htm|max:2048',
        ]);

        $file = $request->file('file');
        $title = $request->input('title') ?: $this->titleFromFile($file);

        // Falls back to the page's own <meta name="description"> so cards are not left blank.
        $description = $request->input('description') ?: $this->descriptionFromFile($file);

        HtmlPage::create([
            'title' => $title,
            'description' => $description ?: null,
            'slug' => $this->uniqueSlug($title),
            'file_path' => $file->storeAs('other-pages', Str::uuid().'.html', 'public'),
        ]);

        return redirect()->route('admin.html-pages.index')
            ->with('success', 'HTML page uploaded successfully.');
    }

    public function edit(HtmlPage $htmlPage)
    {
        return view('admin.html-pages.edit', compact('htmlPage'));
    }

    public function update(Request $request, HtmlPage $htmlPage)
    {
        $request->validate([
            'title' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:500',
            'file' => 'nullable|file|extensions:html,htm|max:2048',
        ]);

        $title = $request->input('title') ?: $htmlPage->title;
        $data = [
            'title' => $title,
            'description' => $request->input('description') ?: null,
        ];

        // Keep the URL unless the title actually changes
        if ($title !== $htmlPage->title) {
            $data['slug'] = $this->uniqueSlug($title, $htmlPage);
        }

        $oldPath = $htmlPage->file_path;

        if ($file = $request->file('file')) {
            $data['file_path'] = $file->storeAs('other-pages', Str::uuid().'.html', 'public');
        }

        $htmlPage->update($data);

        if (isset($data['file_path'])) {
            Storage::disk('public')->delete($oldPath);
        }

        return redirect()->route('admin.html-pages.index')
            ->with('success', 'HTML page updated successfully.');
    }

    public function destroy(HtmlPage $htmlPage)
    {
        Storage::disk('public')->delete($htmlPage->file_path);
        $htmlPage->delete();

        return redirect()->route('admin.html-pages.index')
            ->with('success', 'HTML page deleted successfully.');
    }

    public function toggleStatus(HtmlPage $htmlPage)
    {
        $htmlPage->update(['is_active' => ! $htmlPage->is_active]);

        return back()->with('success', 'HTML page status updated.');
    }

    private function titleFromFile(UploadedFile $file): string
    {
        $node = HtmlPage::parseHtml($file->get())->getElementsByTagName('title')->item(0);
        $title = Str::squish($node?->textContent ?? '')
            ?: pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);

        return mb_substr($title, 0, 255);
    }

    /**
     * Use the uploaded page's <meta name="description"> as the card teaser when the
     * admin leaves the field empty, so listing cards still have some text.
     */
    private function descriptionFromFile(UploadedFile $file): ?string
    {
        foreach (HtmlPage::parseHtml($file->get())->getElementsByTagName('meta') as $meta) {
            if (strtolower($meta->getAttribute('name')) !== 'description') {
                continue;
            }

            $text = Str::squish($meta->getAttribute('content'));

            return $text === '' ? null : mb_substr($text, 0, 500);
        }

        return null;
    }

    private function uniqueSlug(string $title, ?HtmlPage $ignore = null): string
    {
        $slug = Str::slug($title);

        if ($slug === '') {
            throw ValidationException::withMessages([
                'title' => 'Could not build a URL from this title. Enter a title with Latin letters or numbers.',
            ]);
        }

        if (HtmlPage::where('slug', $slug)->whereKeyNot($ignore?->id)->exists()) {
            throw ValidationException::withMessages([
                'title' => "A page with the title \"{$title}\" already exists. Choose a different title.",
            ]);
        }

        return $slug;
    }
}
