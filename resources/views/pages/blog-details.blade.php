@extends('layouts.public')

@section('meta_title', $blog->meta_title ?: ($blog->title . ' | ProjectAttendance.com'))
@section('meta_description', $blog->meta_description ?: ($blog->excerpt ?: \Illuminate\Support\Str::limit(strip_tags($blog->content), 155)))
@section('meta_keywords', $blog->meta_keywords ?: ('geofence attendance, ' . strtolower($blog->category ?? 'workforce') . ', location based tracking, projectattendance.com'))
@section('og_type', 'article')
@section('og_image', $blog->image_url)

@section('title', ($blog->meta_title ?: $blog->title) . ' - ProjectAttendance')

@section('schema')
<script type="application/ld+json">
{!! json_encode([
  '@context' => 'https://schema.org',
  '@type' => 'BlogPosting',
  'mainEntityOfPage' => [
    '@type' => 'WebPage',
    '@id' => url()->current(),
  ],
  'headline' => $blog->title,
  'description' => $blog->meta_description ?: ($blog->excerpt ?: \Illuminate\Support\Str::limit(strip_tags($blog->content), 155)),
  'image' => [
    $blog->image_url,
  ],
  'datePublished' => $blog->published_at ? $blog->published_at->toIso8601String() : $blog->created_at->toIso8601String(),
  'dateModified' => $blog->updated_at->toIso8601String(),
  'author' => [
    '@type' => 'Person',
    'name' => $blog->author_name,
    'url' => 'https://projectattendance.com',
  ],
  'publisher' => [
    '@type' => 'Organization',
    'name' => 'ProjectAttendance.com',
    'logo' => [
      '@type' => 'ImageObject',
      'url' => asset('logo.png'),
    ],
  ],
], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) !!}
</script>
@endsection

@section('content')
<!-- Breadcrumb Bar -->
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
                        <a href="{{ route('blogs.index') }}" class="ml-1 text-blue-800 hover:text-blue-900 hover:underline font-medium md:ml-2">Articles</a>
                    </div>
                </li>
                @if($blog->category)
                <li>
                    <div class="flex items-center">
                        <span class="mx-1 text-gray-400">»</span>
                        <a href="{{ route('blogs.index', ['category' => $blog->category]) }}" class="ml-1 text-gray-600 hover:text-gray-900 font-medium md:ml-2">{{ $blog->category }}</a>
                    </div>
                </li>
                @endif
                <li aria-current="page">
                    <div class="flex items-center">
                        <span class="mx-1 text-gray-400">»</span>
                        <span class="ml-1 text-gray-500 truncate max-w-xs md:max-w-md font-medium md:ml-2">{{ $blog->title }}</span>
                    </div>
                </li>
            </ol>
        </nav>
    </div>
</div>

<!-- Main Article Container -->
<div class="container mx-auto px-4 py-10 max-w-6xl">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-10">

        <!-- Article Content Column (8 cols) -->
        <article class="lg:col-span-8 bg-white p-6 sm:p-10 rounded-2xl border border-gray-200 shadow-xs">

            <!-- Meta Top Info -->
            <header class="mb-6">
                <div class="flex flex-wrap items-center gap-2 mb-4">
                    @if($blog->category)
                        <a href="{{ route('blogs.index', ['category' => $blog->category]) }}" class="bg-navy text-white text-xs font-bold uppercase tracking-wider px-3 py-1 rounded-md hover:bg-saffron transition">
                            {{ $blog->category }}
                        </a>
                    @endif
                    <span class="text-xs text-gray-500 flex items-center">
                        <svg class="w-3.5 h-3.5 mr-1 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                        <time datetime="{{ $blog->published_at ? $blog->published_at->toIso8601String() : $blog->created_at->toIso8601String() }}">
                            {{ $blog->published_at ? $blog->published_at->format('F d, Y') : $blog->created_at->format('F d, Y') }}
                        </time>
                    </span>
                    <span class="text-gray-300">•</span>
                    <span class="text-xs text-gray-500 flex items-center">
                        <svg class="w-3.5 h-3.5 mr-1 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        {{ $blog->reading_time }} min read
                    </span>
                    <span class="text-gray-300">•</span>
                    <span class="text-xs text-gray-500 flex items-center">
                        <svg class="w-3.5 h-3.5 mr-1 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                        {{ number_format($blog->views_count) }} views
                    </span>
                </div>

                <!-- Main H1 Article Title -->
                <h1 class="text-2xl sm:text-3xl md:text-4xl font-extrabold text-navy leading-tight mb-4 tracking-tight">
                    {{ $blog->title }}
                </h1>

                <!-- Author info bar -->
                <div class="flex items-center space-x-3 py-3 border-y border-gray-100">
                    <div class="w-10 h-10 rounded-full bg-navy text-white flex items-center justify-center font-bold text-sm shadow-xs">
                        {{ strtoupper(substr($blog->author_name, 0, 2)) }}
                    </div>
                    <div>
                        <p class="text-sm font-semibold text-gray-900 leading-none">{{ $blog->author_name }}</p>
                        <p class="text-xs text-gray-500 mt-1">Verified Editorial &bull; ProjectAttendance.com</p>
                    </div>
                </div>
            </header>

            <!-- Featured Image -->
            <div class="mb-8 rounded-xl overflow-hidden border border-gray-200 shadow-sm bg-gray-50">
                <img src="{{ $blog->image_url }}" alt="{{ $blog->image_alt ?: $blog->title }}" class="w-full h-auto max-h-[460px] object-cover" priority>
            </div>

            <!-- Excerpt Callout (Lead Paragraph) -->
            @if($blog->excerpt)
                <div class="bg-blue-50/70 border-l-4 border-navy p-4 sm:p-5 rounded-r-xl mb-8">
                    <p class="text-base sm:text-lg text-gray-800 font-medium leading-relaxed italic">
                        {{ $blog->excerpt }}
                    </p>
                </div>
            @endif

            <!-- Full Article Body -->
            <div class="blog-body text-gray-800 leading-relaxed text-base sm:text-lg space-y-6">
                {!! $blog->content !!}
            </div>

            <style>
                .blog-body h2 {
                    font-size: 1.75rem;
                    font-weight: 700;
                    color: #000080;
                    margin-top: 2rem;
                    margin-bottom: 0.75rem;
                    line-height: 1.3;
                    border-bottom: 2px solid #F4F6F9;
                    padding-bottom: 0.5rem;
                }
                .blog-body h3 {
                    font-size: 1.35rem;
                    font-weight: 700;
                    color: #1a2639;
                    margin-top: 1.5rem;
                    margin-bottom: 0.5rem;
                    line-height: 1.35;
                }
                .blog-body p {
                    margin-bottom: 1.25rem;
                    line-height: 1.8;
                    color: #374151;
                }
                .blog-body ul {
                    list-style-type: disc;
                    padding-left: 1.75rem;
                    margin-bottom: 1.5rem;
                    space-y: 0.5rem;
                }
                .blog-body ol {
                    list-style-type: decimal;
                    padding-left: 1.75rem;
                    margin-bottom: 1.5rem;
                }
                .blog-body li {
                    margin-bottom: 0.5rem;
                    line-height: 1.7;
                }
                .blog-body strong {
                    font-weight: 700;
                    color: #111827;
                }
                .blog-body a {
                    color: #000080;
                    text-decoration: underline;
                    font-weight: 600;
                }
                .blog-body a:hover {
                    color: #FF9933;
                }
                .blog-body blockquote {
                    border-left: 4px solid #FF9933;
                    padding-left: 1rem;
                    font-style: italic;
                    color: #4B5563;
                    margin: 1.5rem 0;
                    background-color: #FFFDF9;
                    padding-top: 0.5rem;
                    padding-bottom: 0.5rem;
                }
                .blog-body img {
                    border-radius: 0.75rem;
                    margin: 1.5rem 0;
                    width: 100%;
                    box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1);
                }
            </style>

            <!-- Tags Section -->
            @if($blog->tags)
                @php
                    $tagsArray = array_filter(array_map('trim', explode(',', $blog->tags)));
                @endphp
                @if(count($tagsArray) > 0)
                    <div class="mt-10 pt-6 border-t border-gray-100 flex flex-wrap items-center gap-2">
                        <span class="text-xs font-bold text-gray-500 uppercase tracking-wider mr-1">Related Tags:</span>
                        @foreach($tagsArray as $tag)
                            <a href="{{ route('blogs.index', ['search' => $tag]) }}" class="bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs px-3 py-1.5 rounded-full transition font-medium">
                                #{{ $tag }}
                            </a>
                        @endforeach
                    </div>
                @endif
            @endif

            <!-- Social Sharing & Bookmark Bar -->
            <div class="mt-8 pt-6 border-t border-gray-100 flex flex-col sm:flex-row items-center justify-between gap-4">
                <span class="text-sm font-semibold text-gray-800 flex items-center">
                    <svg class="w-4 h-4 mr-2 text-saffron" fill="currentColor" viewBox="0 0 20 20"><path d="M15 8a3 3 0 10-2.977-2.63l-4.94 2.47a3 3 0 100 4.319l4.94 2.47a3 3 0 10.895-1.789l-4.94-2.47a3.027 3.027 0 000-.74l4.94-2.47C13.456 7.68 14.19 8 15 8z"></path></svg>
                    Share this article:
                </span>
                <div class="flex items-center space-x-2">
                    <!-- WhatsApp -->
                    <a href="https://api.whatsapp.com/send?text={{ urlencode($blog->title . ' ' . url()->current()) }}" target="_blank" rel="noopener noreferrer" class="w-9 h-9 rounded-full bg-green-500 text-white flex items-center justify-center hover:bg-green-600 transition shadow-xs" title="Share on WhatsApp">
                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M12.031 6.172c-3.181 0-5.767 2.586-5.768 5.766-.001 1.298.38 2.27 1.019 3.287l-.582 2.128 2.182-.573c.978.58 1.911.928 3.145.929 3.178 0 5.767-2.587 5.768-5.766.001-3.187-2.575-5.77-5.764-5.771zm3.392 8.244c-.144.405-.837.774-1.17.824-.299.045-.677.063-1.092-.069-.252-.08-.575-.187-.988-.365-1.739-.751-2.874-2.502-2.961-2.617-.087-.116-.708-.94-.708-1.793s.448-1.273.607-1.446c.159-.173.346-.217.462-.217l.332.006c.106.005.249-.04.39.298.144.347.491 1.2.534 1.287.043.087.072.188.014.304-.058.116-.087.188-.173.289l-.26.304c-.087.086-.177.18-.076.354.101.174.449.741.964 1.201.662.591 1.221.774 1.394.86s.275.072.376-.044c.101-.116.433-.506.549-.68.116-.173.231-.145.39-.086s1.011.477 1.184.564.289.13.332.202c.045.072.045.419-.1.824zm-3.423-14.416c-6.627 0-12 5.373-12 12 0 2.153.57 4.175 1.565 5.922l-1.665 6.082 6.257-1.641c1.706.929 3.659 1.462 5.733 1.462 6.627 0 12-5.373 12-12s-5.373-12-12-12z"/></svg>
                    </a>
                    <!-- Twitter / X -->
                    <a href="https://twitter.com/intent/tweet?text={{ urlencode($blog->title) }}&url={{ urlencode(url()->current()) }}" target="_blank" rel="noopener noreferrer" class="w-9 h-9 rounded-full bg-black text-white flex items-center justify-center hover:bg-gray-800 transition shadow-xs" title="Share on Twitter / X">
                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>
                    </a>
                    <!-- LinkedIn -->
                    <a href="https://www.linkedin.com/sharing/share-offsite/?url={{ urlencode(url()->current()) }}" target="_blank" rel="noopener noreferrer" class="w-9 h-9 rounded-full bg-blue-700 text-white flex items-center justify-center hover:bg-blue-800 transition shadow-xs" title="Share on LinkedIn">
                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M19 0h-14c-2.761 0-5 2.239-5 5v14c0 2.761 2.239 5 5 5h14c2.762 0 5-2.239 5-5v-14c0-2.761-2.238-5-5-5zm-11 19h-3v-11h3v11zm-1.5-12.268c-.966 0-1.75-.79-1.75-1.764s.784-1.764 1.75-1.764 1.75.79 1.75 1.764-.783 1.764-1.75 1.764zm13.5 12.268h-3v-5.604c0-3.368-4-3.113-4 0v5.604h-3v-11h3v1.765c1.396-2.586 7-2.777 7 2.476v6.759z"/></svg>
                    </a>
                    <!-- Facebook -->
                    <a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode(url()->current()) }}" target="_blank" rel="noopener noreferrer" class="w-9 h-9 rounded-full bg-blue-600 text-white flex items-center justify-center hover:bg-blue-700 transition shadow-xs" title="Share on Facebook">
                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M9 8H6v4h3v12h5V12h3.642L18 8h-4V6.333C14 5.374 14.5 5 15.5 5H18V0h-3.808C10.595 0 9 1.583 9 4.615V8z"/></svg>
                    </a>
                    <!-- Copy Link -->
                    <button onclick="navigator.clipboard.writeText('{{ url()->current() }}'); Swal.fire({toast: true, position: 'top-end', icon: 'success', title: 'Article link copied to clipboard!', showConfirmButton: false, timer: 2000})" class="w-9 h-9 rounded-full bg-gray-200 text-gray-700 flex items-center justify-center hover:bg-gray-300 transition shadow-xs" title="Copy Link">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"></path></svg>
                    </button>
                </div>
            </div>

        </article>

        <!-- Sidebar (4 cols) -->
        <aside class="lg:col-span-4 space-y-8">

            <!-- Search Widget -->
            <div class="bg-white p-6 rounded-2xl border border-gray-200 shadow-xs">
                <h3 class="text-base font-bold text-navy mb-4">Search Knowledge Base</h3>
                <form action="{{ route('blogs.index') }}" method="GET" class="relative">
                    <input type="text" name="search" placeholder="Type keywords..." class="w-full pl-10 pr-4 py-2.5 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-navy focus:border-navy">
                    <svg class="w-4 h-4 text-gray-400 absolute left-3.5 top-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                </form>
            </div>

            <!-- CTA Card (High conversion) -->
            <div class="bg-gradient-to-br from-navy to-blue-900 text-white p-6 rounded-2xl border-4 border-saffron shadow-lg relative overflow-hidden">
                <div class="relative z-10">
                    <span class="bg-saffron text-white text-[11px] font-extrabold uppercase px-2.5 py-0.5 rounded-full inline-block mb-3">
                        Zero Proxy Guarantee
                    </span>
                    <h3 class="text-xl font-bold leading-snug mb-3">
                        Stop Time Theft With Tamper-Proof Geofencing
                    </h3>
                    <p class="text-gray-300 text-xs leading-relaxed mb-5">
                        Track your field forces and on-site staff accurately without expensive biometric hardware.
                    </p>
                    <div class="space-y-2.5">
                        <a href="{{ route('pricing') }}" class="block w-full text-center bg-saffron hover:bg-orange-600 text-white font-bold py-2.5 px-4 rounded-lg text-sm transition shadow-md">
                            View Pricing & Plans
                        </a>
                        <a href="https://play.google.com/store/apps/details?id=smart.geofence.attendance&pcampaignid=web_share" target="_blank" rel="noopener noreferrer" class="block w-full text-center bg-white/10 hover:bg-white/20 text-white font-semibold py-2 px-4 rounded-lg text-xs transition border border-white/20">
                            Download Mobile App
                        </a>
                    </div>
                </div>
            </div>

            <!-- Recent Articles Widget -->
            @if(isset($recentBlogs) && $recentBlogs->count() > 0)
            <div class="bg-white p-6 rounded-2xl border border-gray-200 shadow-xs">
                <h3 class="text-base font-bold text-navy mb-4 border-b border-gray-100 pb-2">Recent Articles</h3>
                <div class="space-y-4">
                    @foreach($recentBlogs as $recent)
                        <div class="flex items-start space-x-3 group">
                            <a href="{{ route('blogs.show', $recent->slug) }}" class="w-16 h-16 rounded-lg overflow-hidden flex-shrink-0 bg-gray-100">
                                <img src="{{ $recent->image_url }}" alt="{{ $recent->image_alt ?: $recent->title }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300" loading="lazy">
                            </a>
                            <div class="min-w-0 flex-1">
                                <span class="text-[11px] font-semibold text-saffron uppercase tracking-wider block mb-1">{{ $recent->category ?: 'General' }}</span>
                                <h4 class="text-sm font-bold text-navy group-hover:text-saffron transition-colors line-clamp-2 leading-snug">
                                    <a href="{{ route('blogs.show', $recent->slug) }}">
                                        {{ $recent->title }}
                                    </a>
                                </h4>
                                <span class="text-[11px] text-gray-400 mt-1 block">
                                    {{ $recent->published_at ? $recent->published_at->format('M d, Y') : $recent->created_at->format('M d, Y') }}
                                </span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
            @endif

            <!-- Popular Categories Widget -->
            @if(isset($categories) && $categories->count() > 0)
            <div class="bg-white p-6 rounded-2xl border border-gray-200 shadow-xs">
                <h3 class="text-base font-bold text-navy mb-4 border-b border-gray-100 pb-2">Browse by Topic</h3>
                <div class="space-y-2">
                    @foreach($categories as $cat)
                        <a href="{{ route('blogs.index', ['category' => $cat->category]) }}" class="flex items-center justify-between py-1.5 text-sm text-gray-600 hover:text-navy hover:font-semibold transition">
                            <span>{{ $cat->category }}</span>
                            <span class="text-xs bg-gray-100 text-gray-500 px-2 py-0.5 rounded-full font-medium">{{ $cat->count }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
            @endif

        </aside>

    </div>

    <!-- Related Articles Section at bottom -->
    @if(isset($relatedBlogs) && $relatedBlogs->count() > 0)
    <section class="mt-16 pt-12 border-t border-gray-200">
        <div class="flex items-center justify-between mb-8">
            <div>
                <h3 class="text-2xl font-bold text-navy">Related Articles & Case Studies</h3>
                <p class="text-sm text-gray-500 mt-1">Continue exploring practical workforce management strategies.</p>
            </div>
            <a href="{{ route('blogs.index') }}" class="text-sm font-bold text-navy hover:text-saffron transition hidden sm:inline-flex items-center">
                All Articles &rarr;
            </a>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            @foreach($relatedBlogs as $rel)
                <article class="bg-white rounded-xl border border-gray-200 overflow-hidden shadow-xs hover:shadow-md transition flex flex-col group">
                    <a href="{{ route('blogs.show', $rel->slug) }}" class="relative aspect-video overflow-hidden block bg-gray-100">
                        <img src="{{ $rel->image_url }}" alt="{{ $rel->image_alt ?: $rel->title }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300" loading="lazy">
                        <span class="absolute top-2.5 left-2.5 bg-navy/90 text-white text-[10px] font-bold px-2 py-0.5 rounded">
                            {{ $rel->category ?: 'Guide' }}
                        </span>
                    </a>
                    <div class="p-5 flex-1 flex flex-col justify-between">
                        <div>
                            <span class="text-xs text-gray-400 block mb-1">
                                {{ $rel->published_at ? $rel->published_at->format('M d, Y') : $rel->created_at->format('M d, Y') }} &bull; {{ $rel->reading_time }} min read
                            </span>
                            <h4 class="text-base font-bold text-navy group-hover:text-saffron transition-colors line-clamp-2 leading-snug">
                                <a href="{{ route('blogs.show', $rel->slug) }}">
                                    {{ $rel->title }}
                                </a>
                            </h4>
                        </div>
                        <div class="mt-4 pt-3 border-t border-gray-100">
                            <a href="{{ route('blogs.show', $rel->slug) }}" class="text-xs font-bold text-navy group-hover:text-saffron transition flex items-center">
                                Read Guide
                                <svg class="w-3.5 h-3.5 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                            </a>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    </section>
    @endif

</div>
@endsection
