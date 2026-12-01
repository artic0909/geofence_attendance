<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\Blog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class BlogsController extends Controller
{
    /**
     * Display a listing of the blogs.
     */
    public function index(Request $request)
    {
        $query = Blog::query()->latest();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('category', 'like', "%{$search}%")
                  ->orWhere('excerpt', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        if ($request->filled('status')) {
            if ($request->status === 'published') {
                $query->where('is_published', true);
            } elseif ($request->status === 'draft') {
                $query->where('is_published', false);
            }
        }

        $blogs = $query->paginate(10)->withQueryString();
        $categories = Blog::whereNotNull('category')->distinct()->pluck('category');

        $view = view()->exists('superadmin.blog.index') ? 'superadmin.blog.index' : 'admin.blog.index';
        return view($view, compact('blogs', 'categories'));
    }

    /**
     * Show the form for creating a new blog.
     */
    public function create()
    {
        $view = view()->exists('superadmin.blog.create') ? 'superadmin.blog.create' : 'admin.blog.create';
        return view($view);
    }

    /**
     * Store a newly created blog in storage.
     */
    public function store(Request $request)
    {
        if ($errorResponse = $this->checkImageUploadError($request)) {
            return $errorResponse;
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:blogs,slug',
            'category' => 'nullable|string|max:100',
            'tags' => 'nullable|string|max:555',
            'excerpt' => 'nullable|string|max:1000',
            'content' => 'required|string',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,webp,gif|max:5120',
            'image_alt' => 'nullable|string|max:255',
            'author_name' => 'nullable|string|max:100',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:500',
            'meta_keywords' => 'nullable|string|max:500',
            'canonical_url' => 'nullable|url|max:255',
            'reading_time' => 'nullable|integer|min:1',
            'is_published' => 'nullable|boolean',
            'published_at' => 'nullable|date',
        ]);

        // Auto-generate slug if empty
        if (empty($validated['slug'])) {
            $validated['slug'] = Blog::generateUniqueSlug($validated['title']);
        } else {
            $validated['slug'] = Str::slug($validated['slug']);
        }

        // Auto-calculate reading time if not provided
        if (empty($validated['reading_time'])) {
            $validated['reading_time'] = Blog::calculateReadingTime($validated['content']);
        }

        // Auto-fill SEO metadata if left blank
        if (empty($validated['meta_title'])) {
            $validated['meta_title'] = Str::limit($validated['title'], 60);
        }
        if (empty($validated['meta_description'])) {
            $validated['meta_description'] = !empty($validated['excerpt']) 
                ? Str::limit(strip_tags($validated['excerpt']), 160) 
                : Str::limit(strip_tags($validated['content']), 160);
        }
        if (empty($validated['image_alt'])) {
            $validated['image_alt'] = $validated['title'];
        }

        // Default author
        if (empty($validated['author_name'])) {
            $validated['author_name'] = 'ProjectAttendance Team';
        }

        // Status and published_at
        $validated['is_published'] = $request->has('is_published') && $request->is_published ? true : false;
        if ($validated['is_published'] && empty($validated['published_at'])) {
            $validated['published_at'] = now();
        }

        // Handle Image upload
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('blogs', 'public');
            $validated['image'] = $imagePath;
        }

        Blog::create($validated);

        return redirect()->route('superadmin.blogs.index')->with('success', 'Blog post created successfully with SEO optimization!');
    }

    /**
     * Show the form for editing the specified blog.
     */
    public function edit(Blog $blog)
    {
        $view = view()->exists('superadmin.blog.edit') ? 'superadmin.blog.edit' : 'admin.blog.edit';
        return view($view, compact('blog'));
    }

    /**
     * Update the specified blog in storage.
     */
    public function update(Request $request, Blog $blog)
    {
        if ($errorResponse = $this->checkImageUploadError($request)) {
            return $errorResponse;
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'slug' => 'required|string|max:255|unique:blogs,slug,' . $blog->id,
            'category' => 'nullable|string|max:100',
            'tags' => 'nullable|string|max:555',
            'excerpt' => 'nullable|string|max:1000',
            'content' => 'required|string',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,webp,gif|max:5120',
            'image_alt' => 'nullable|string|max:255',
            'author_name' => 'nullable|string|max:100',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:500',
            'meta_keywords' => 'nullable|string|max:500',
            'canonical_url' => 'nullable|url|max:255',
            'reading_time' => 'nullable|integer|min:1',
            'is_published' => 'nullable|boolean',
            'published_at' => 'nullable|date',
        ]);

        $validated['slug'] = Str::slug($validated['slug']);

        if (empty($validated['reading_time'])) {
            $validated['reading_time'] = Blog::calculateReadingTime($validated['content']);
        }

        // Auto-fill SEO metadata if left blank
        if (empty($validated['meta_title'])) {
            $validated['meta_title'] = Str::limit($validated['title'], 60);
        }
        if (empty($validated['meta_description'])) {
            $validated['meta_description'] = !empty($validated['excerpt']) 
                ? Str::limit(strip_tags($validated['excerpt']), 160) 
                : Str::limit(strip_tags($validated['content']), 160);
        }
        if (empty($validated['image_alt'])) {
            $validated['image_alt'] = $validated['title'];
        }

        $validated['is_published'] = $request->has('is_published') && $request->is_published ? true : false;
        if ($validated['is_published'] && empty($blog->published_at) && empty($validated['published_at'])) {
            $validated['published_at'] = now();
        }

        // Handle Image upload
        if ($request->hasFile('image')) {
            // Delete old image if exists
            if ($blog->image && Storage::disk('public')->exists($blog->image)) {
                Storage::disk('public')->delete($blog->image);
            }
            $imagePath = $request->file('image')->store('blogs', 'public');
            $validated['image'] = $imagePath;
        }

        $blog->update($validated);

        return redirect()->route('superadmin.blogs.index')->with('success', 'Blog post updated successfully.');
    }

    /**
     * Remove the specified blog from storage.
     */
    public function destroy(Blog $blog)
    {
        if ($blog->image && Storage::disk('public')->exists($blog->image)) {
            Storage::disk('public')->delete($blog->image);
        }

        $blog->delete();

        return redirect()->route('superadmin.blogs.index')->with('success', 'Blog post deleted successfully.');
    }

    /**
     * Provide a clear error message if PHP rejected the uploaded file before validation.
     */
    private function checkImageUploadError(Request $request)
    {
        if ($request->hasFile('image')) {
            $file = $request->file('image');
            if (!$file->isValid()) {
                $maxSize = ini_get('upload_max_filesize');
                return back()->withInput()->withErrors([
                    'image' => 'Image upload failed: ' . $file->getErrorMessage() . " (Server upload_max_filesize limit: {$maxSize}).",
                ]);
            }
        }
        return null;
    }
}
