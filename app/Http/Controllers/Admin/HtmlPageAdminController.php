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
            'file' => 'required|file|extensions:html,htm|max:2048',
        ]);

        $file = $request->file('file');
        $title = $request->input('title') ?: $this->titleFromFile($file);

        HtmlPage::create([
            'title' => $title,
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
            'file' => 'nullable|file|extensions:html,htm|max:2048',
        ]);

        $title = $request->input('title') ?: $htmlPage->title;
        $data = ['title' => $title];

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
