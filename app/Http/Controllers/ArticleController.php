<?php

namespace App\Http\Controllers;

use App\Models\Article;
use Illuminate\Http\Request;
use Inertia\Inertia;
use PhpOffice\PhpWord\IOFactory;

class ArticleController extends Controller
{
    public function index()
    {
        return Inertia::render('Articles/Index', [
            'articles' => Article::latest()->get(),
        ]);
    }

    public function create()
    {
        return Inertia::render('Articles/Create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string',
            'file' => 'required|file|mimes:doc,docx',
        ]);

        $file = $request->file('file');
        $path = $file->store('articles');

        // Convert DOCX → HTML using PHPWord
        $phpWord = IOFactory::load($file->getRealPath());
        $htmlWriter = IOFactory::createWriter($phpWord, 'HTML');

        ob_start();
        $htmlWriter->save('php://output');
        $convertedHtml = ob_get_clean();

        $article = Article::create([
            'title' => $request->title,
            'file_path' => $path,
            'content_html' => $convertedHtml,
        ]);

        return redirect()->route('articles.show', $article->id);
    }

    public function show(Article $article)
    {
        return Inertia::render('Articles/Show', [
            'article' => $article,
        ]);
    }
}
