@extends('layouts.public')

@section('meta_title', 'Industry Insights & Geofence Attendance Blog | ProjectAttendance.com')
@section('meta_description', 'Read expert articles, technology guides, and workforce management case studies on GPS location-based attendance, geofence radius optimization, and employee tracking compliance.')
@section('meta_keywords', 'geofence attendance blog, location tracking guides, workforce management articles, gps attendance tips, projectattendance.com blog')

@section('title', 'Blogs & Insights - Geofence Attendance Portal')

@section('content')
<!-- Breadcrumbs -->
<div class="bg-gray-100 border-b border-gray-300 py-2.5">
    <div class="container mx-auto px-4 max-w-6xl">
        <nav class="flex text-sm text-gray-600" aria-label="Breadcrumb">
            <ol class="inline-flex items-center space-x-1 md:space-x-2">
                <li class="inline-flex items-center">
                    <a href="{{ url('/') }}" class="inline-flex items-center text-blue-800 hover:text-blue-900 hover:underline font-medium">
                        <svg class="w-4 h-4 mr-1.5" fill="currentColor" viewBox="0 0 20 20"><path d="M10.707 2.293a1 1 0 00-1.414 0l-7 7a1 1 0 001.414 1.414L4 10.414V17a1 1 0 001 1h2a1 1 0 001-1v-2a1 1 0 011-1h2a1 1 0 011 1v2a1 1 0 001 1h2a1 1 0 001-1v-6.586l.293.293a1 1 0 001.414-1.414l-7-7z"></path></svg>
                        Home
                    </a>
                </li>
                <li>
                    <div class="flex items-center">
                        <span class="mx-1 text-gray-400">»</span>
                        <span class="ml-1 text-gray-800 font-medium md:ml-2">Articles & Blog</span>
                    </div>
                </li>
                @if(request('category'))
                <li>
                    <div class="flex items-center">
                        <span class="mx-1 text-gray-400">»</span>
                        <span class="ml-1 text-saffron font-medium md:ml-2">{{ request('category') }}</span>
                    </div>
                </li>
                @endif
            </ol>
        </nav>
    </div>
</div>

<!-- Header Hero Banner -->
<div class="bg-navy py-12 md:py-16 border-b-4 border-saffron relative overflow-hidden">
    <div class="absolute right-0 top-0 opacity-10 pointer-events-none transform translate-x-12 -translate-y-8">
        <svg width="400" height="400" viewBox="0 0 24 24" fill="currentColor">
            <path d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z"></path>
        </svg>
    </div>
    <div class="container mx-auto px-4 text-center max-w-4xl relative z-10">
        <span class="inline-block bg-white/20 text-saffron px-3 py-1 rounded-full text-xs font-bold tracking-wider uppercase mb-3 border border-white/20">
            ProjectAttendance Knowledge Base
        </span>
        <h1 class="text-3xl md:text-5xl font-bold text-white mb-4 tracking-tight">Workforce & Geofencing Insights</h1>
        <p class="text-gray-300 text-base md:text-lg max-w-2xl mx-auto mb-8">
            Stay ahead with authoritative articles, expert tips, and technological breakthroughs in modern location-based attendance tracking.
        </p>

        <!-- Live Search Bar inside Hero -->
        <form method="GET" action="{{ route('blogs.index') }}" class="max-w-2xl mx-auto flex items-center bg-white rounded-xl p-1.5 shadow-2xl border border-gray-200">
            @if(request('category'))
                <input type="hidden" name="category" value="{{ request('category') }}">
            @endif
            <div class="relative flex-1">
                <svg class="w-5 h-5 text-gray-400 absolute left-3.5 top-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search articles by keyword, topic, or challenge..." class="w-full pl-11 pr-4 py-2.5 text-sm text-gray-800 placeholder-gray-400 rounded-lg focus:outline-none">
            </div>
            <button type="submit" class="bg-saffron hover:bg-orange-600 text-white font-bold px-6 py-2.5 rounded-lg text-sm transition shadow-sm flex items-center">
                Search
            </button>
        </form>
    </div>
</div>

<!-- Main Content Area -->
<div class="container mx-auto px-4 py-12 max-w-6xl">

    <!-- Categories Filter Chips -->
    @if(isset($categories) && $categories->count() > 0)
    <div class="flex items-center gap-2 overflow-x-auto pb-4 mb-8 hide-scrollbar">
        <a href="{{ route('blogs.index') }}" class="px-4 py-2 rounded-full text-xs md:text-sm font-semibold transition whitespace-nowrap {{ !request('category') ? 'bg-navy text-white shadow-sm' : 'bg-white text-gray-700 hover:bg-gray-100 border border-gray-200' }}">
            All Topics
        </a>
        @foreach($categories as $cat)
            <a href="{{ route('blogs.index', array_merge(request()->query(), ['category' => $cat->category, 'page' => 1])) }}" class="px-4 py-2 rounded-full text-xs md:text-sm font-semibold transition whitespace-nowrap {{ request('category') == $cat->category ? 'bg-navy text-white shadow-sm' : 'bg-white text-gray-700 hover:bg-gray-100 border border-gray-200' }}">
                {{ $cat->category }}
                <span class="ml-1 text-xs opacity-75">({{ $cat->count }})</span>
            </a>
        @endforeach
    </div>
    @endif

    <!-- Active Search Filter Badge -->
    @if(request('search') || request('category'))
    <div class="flex items-center justify-between bg-blue-50 border border-blue-200 text-blue-900 px-4 py-3 rounded-lg mb-8 text-sm">
        <div class="flex items-center space-x-2">
            <span class="font-medium">Filtering by:</span>
            @if(request('search'))
                <span class="bg-white border border-blue-200 px-2 py-0.5 rounded text-xs font-semibold">Keyword: "{{ request('search') }}"</span>
            @endif
            @if(request('category'))
                <span class="bg-white border border-blue-200 px-2 py-0.5 rounded text-xs font-semibold">Category: "{{ request('category') }}"</span>
            @endif
        </div>
        <a href="{{ route('blogs.index') }}" class="text-blue-700 hover:text-blue-900 font-semibold text-xs hover:underline">Clear Filters</a>
    </div>
    @endif

    <!-- Featured Top Article (only on first page when not filtering) -->
    @if(!request()->anyFilled(['search', 'category', 'page']) && isset($featuredBlog) && $featuredBlog)
    <div class="mb-12 bg-white rounded-2xl border border-gray-200 overflow-hidden shadow-sm hover:shadow-md transition">
        <div class="grid grid-cols-1 lg:grid-cols-12">
            <a href="{{ route('blogs.show', $featuredBlog->slug) }}" class="lg:col-span-7 relative aspect-video lg:aspect-auto overflow-hidden block group">
                <img src="{{ $featuredBlog->image_url }}" alt="{{ $featuredBlog->image_alt ?: $featuredBlog->title }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                <span class="absolute top-4 left-4 bg-saffron text-white text-xs font-bold px-3 py-1 rounded-md shadow-md uppercase tracking-wider">
                    Featured Guide
                </span>
            </a>
            <div class="lg:col-span-5 p-8 lg:p-10 flex flex-col justify-between">
                <div>
                    <div class="flex items-center text-xs text-gray-500 mb-3 space-x-2">
                        <span class="font-semibold text-navy uppercase tracking-wider">{{ $featuredBlog->category ?: 'Geofence Tech' }}</span>
                        <span>•</span>
                        <span>{{ $featuredBlog->published_at ? $featuredBlog->published_at->format('M d, Y') : $featuredBlog->created_at->format('M d, Y') }}</span>
                        <span>•</span>
                        <span>{{ $featuredBlog->reading_time }} min read</span>
                    </div>
                    <h2 class="text-2xl lg:text-3xl font-bold text-navy hover:text-saffron transition-colors leading-tight mb-4">
                        <a href="{{ route('blogs.show', $featuredBlog->slug) }}">
                            {{ $featuredBlog->title }}
                        </a>
                    </h2>
                    <p class="text-gray-600 text-sm leading-relaxed mb-6">
                        {{ $featuredBlog->excerpt ?: Str::limit(strip_tags($featuredBlog->content), 180) }}
                    </p>
                </div>
                <div class="flex items-center justify-between pt-6 border-t border-gray-100">
                    <span class="text-xs text-gray-500 font-medium">By {{ $featuredBlog->author_name }}</span>
                    <a href="{{ route('blogs.show', $featuredBlog->slug) }}" class="inline-flex items-center text-sm font-bold text-navy hover:text-saffron transition group">
                        Read Full Guide
                        <svg class="w-4 h-4 ml-1.5 transition-transform group-hover:translate-x-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
                    </a>
                </div>
            </div>
        </div>
    </div>
    @endif

    <!-- Articles Grid -->
    @if($blogs->count() > 0)
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
            @foreach($blogs as $blog)
                <article class="bg-white rounded-2xl border border-gray-200 overflow-hidden shadow-sm hover:shadow-lg transition-all duration-300 flex flex-col group">
                    <a href="{{ route('blogs.show', $blog->slug) }}" class="relative block overflow-hidden aspect-video bg-gray-100">
                        <img src="{{ $blog->image_url }}" alt="{{ $blog->image_alt ?: $blog->title }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" loading="lazy">
                        <span class="absolute top-3 left-3 bg-navy/90 backdrop-blur-sm text-white text-xs font-semibold px-2.5 py-1 rounded-md shadow-xs">
                            {{ $blog->category ?: 'General' }}
                        </span>
                    </a>

                    <div class="p-6 flex-1 flex flex-col justify-between">
                        <div>
                            <div class="flex items-center text-xs text-gray-500 mb-2.5 space-x-2">
                                <span class="flex items-center">
                                    <svg class="w-3.5 h-3.5 mr-1 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                                    {{ $blog->published_at ? $blog->published_at->format('M d, Y') : $blog->created_at->format('M d, Y') }}
                                </span>
                                <span>•</span>
                                <span class="flex items-center">
                                    <svg class="w-3.5 h-3.5 mr-1 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                    {{ $blog->reading_time }} min read
                                </span>
                            </div>

                            <h3 class="text-xl font-bold text-navy group-hover:text-saffron transition-colors line-clamp-2 mb-2.5 leading-snug">
                                <a href="{{ route('blogs.show', $blog->slug) }}">
                                    {{ $blog->title }}
                                </a>
                            </h3>

                            <p class="text-gray-600 text-sm line-clamp-3 leading-relaxed mb-4">
                                {{ $blog->excerpt ?: Str::limit(strip_tags($blog->content), 120) }}
                            </p>
                        </div>

                        <div class="pt-4 border-t border-gray-100 flex items-center justify-between text-xs font-semibold text-navy">
                            <span class="text-gray-500 font-normal">By {{ $blog->author_name }}</span>
                            <a href="{{ route('blogs.show', $blog->slug) }}" class="inline-flex items-center text-navy group-hover:text-saffron transition-colors">
                                Read Article
                                <svg class="w-3.5 h-3.5 ml-1 transition-transform group-hover:translate-x-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                            </a>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        <!-- Pagination -->
        @if($blogs->hasPages())
            <div class="mt-12 flex justify-center">
                {{ $blogs->links() }}
            </div>
        @endif

    @else
        <!-- Empty State -->
        <div class="bg-white rounded-2xl border border-gray-200 p-12 text-center max-w-lg mx-auto shadow-sm">
            <div class="w-16 h-16 bg-blue-50 text-navy rounded-full flex items-center justify-center mx-auto mb-4">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z"></path></svg>
            </div>
            <h3 class="text-xl font-bold text-gray-900">No Articles Found</h3>
            <p class="text-gray-500 text-sm mt-2">
                @if(request('search'))
                    We couldn't find any articles matching "<strong>{{ request('search') }}</strong>". Try searching with different terms or view all topics.
                @else
                    Our editorial team is currently drafting fresh case studies and guides. Check back soon!
                @endif
            </p>
            <div class="mt-6">
                <a href="{{ route('blogs.index') }}" class="inline-flex items-center px-5 py-2.5 bg-navy hover:bg-blue-900 text-white font-semibold text-sm rounded-lg transition shadow-sm">
                    View All Articles
                </a>
            </div>
        </div>
    @endif

</div>
@endsection
