<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Article;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ArticleController extends Controller
{
    public function index() { return view('admin.articles.index', ['articles' => Article::latest()->paginate(20)]); }
    public function create() { return view('admin.articles.create', ['article' => null]); }
    public function edit(Article $article) { return view('admin.articles.edit', compact('article')); }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['slug'] = $this->uniqueSlug($data['title_en'] ?: $data['title_ar']);
        if ($request->hasFile('image')) $data['image'] = $request->file('image')->store('articles', 'public');
        Article::create($data);
        return redirect()->route('admin.articles.index')->with('success', 'تمت إضافة المقال.');
    }

    public function update(Request $request, Article $article)
    {
        $data = $this->validated($request);
        if ($request->hasFile('image')) {
            Storage::disk('public')->delete($article->image);
            $data['image'] = $request->file('image')->store('articles', 'public');
        }
        $article->update($data);
        return redirect()->route('admin.articles.index')->with('success', 'تم تحديث المقال.');
    }

    public function destroy(Article $article)
    {
        Storage::disk('public')->delete($article->image);
        $article->delete();
        return back()->with('success', 'تم حذف المقال.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title_ar' => ['required', 'string', 'max:200'], 'title_en' => ['required', 'string', 'max:200'],
            'category_ar' => ['nullable', 'string', 'max:100'], 'category_en' => ['nullable', 'string', 'max:100'],
            'excerpt_ar' => ['nullable', 'string', 'max:500'], 'excerpt_en' => ['nullable', 'string', 'max:500'],
            'body_ar' => ['required', 'string'], 'body_en' => ['required', 'string'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'is_published' => ['required', 'boolean'], 'published_at' => ['nullable', 'date'],
        ]);
        if ($data['is_published'] && empty($data['published_at'])) $data['published_at'] = now();
        return $data;
    }

    private function uniqueSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'article'; $slug = $base; $counter = 2;
        while (Article::where('slug', $slug)->exists()) $slug = $base.'-'.$counter++;
        return $slug;
    }
}
