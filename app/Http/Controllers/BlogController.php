<?php

namespace App\Http\Controllers;

use App\Models\Blog;
use Illuminate\Http\Request;

class BlogController extends Controller
{
    /**
     * Display all published blogs on the frontend.
     */
    public function index(Request $request)
    {
        $query = Blog::published()->latest('published_at')->latest('id');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('excerpt', 'like', "%{$search}%")
                  ->orWhere('content', 'like', "%{$search}%")
                  ->orWhere('tags', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        $blogs = $query->paginate(9)->withQueryString();
        
        $categories = Blog::published()
            ->whereNotNull('category')
            ->where('category', '!=', '')
            ->selectRaw('category, count(*) as count')
            ->groupBy('category')
            ->orderBy('count', 'desc')
            ->get();

        $featuredBlog = null;
        if (!$request->filled('page') || $request->page == 1) {
            $featuredBlog = Blog::published()->latest('published_at')->first();
        }

        $recentBlogs = Blog::published()
            ->latest('published_at')
            ->take(5)
            ->get();

        return view('pages.blogs', compact('blogs', 'categories', 'featuredBlog', 'recentBlogs'));
    }

    /**
     * Display a specific blog post by its SEO slug.
     */
    public function show(string $slug)
    {
        $blog = Blog::published()->where('slug', $slug)->firstOrFail();

        // Increment views count silently
        $blog->increment('views_count');

        // Fetch related blogs in same category
        $relatedBlogs = Blog::published()
            ->where('id', '!=', $blog->id)
            ->when($blog->category, function ($q) use ($blog) {
                $q->where('category', $blog->category);
            })
            ->latest('published_at')
            ->take(3)
            ->get();

        // Fallback if not enough related in same category
        if ($relatedBlogs->count() < 3) {
            $additionalBlogs = Blog::published()
                ->where('id', '!=', $blog->id)
                ->whereNotIn('id', $relatedBlogs->pluck('id'))
                ->latest('published_at')
                ->take(3 - $relatedBlogs->count())
                ->get();
            $relatedBlogs = $relatedBlogs->concat($additionalBlogs);
        }

        // Recent blogs for sidebar
        $recentBlogs = Blog::published()
            ->where('id', '!=', $blog->id)
            ->latest('published_at')
            ->take(5)
            ->get();

        $categories = Blog::published()
            ->whereNotNull('category')
            ->where('category', '!=', '')
            ->selectRaw('category, count(*) as count')
            ->groupBy('category')
            ->orderBy('count', 'desc')
            ->take(6)
            ->get();

        return view('pages.blog-details', compact('blog', 'relatedBlogs', 'recentBlogs', 'categories'));
    }
}
