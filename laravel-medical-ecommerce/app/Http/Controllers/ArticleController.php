<?php

namespace App\Http\Controllers;

use App\Models\Article;
use Illuminate\Contracts\View\View;

class ArticleController extends Controller
{
    public function index(): View
    {
        return view('articles.index', ['articles' => Article::published()->latest('published_at')->paginate(9)]);
    }

    public function show(Article $article): View
    {
        abort_unless($article->is_published && (!$article->published_at || $article->published_at->isPast()), 404);
        return view('articles.show', compact('article'));
    }
}
