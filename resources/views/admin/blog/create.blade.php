@extends('superadmin.layouts.app')

@section('title', 'Create SEO Blog Post')
@section('page_title', 'Create New Blog Post')

@section('content')
<div class="max-w-7xl mx-auto">
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">New SEO Blog Post</h1>
            <p class="text-sm text-gray-500">Draft and optimize a high-ranking article for search engines.</p>
        </div>
        <a href="{{ route('superadmin.blogs.index') }}" class="inline-flex items-center text-sm font-medium text-gray-600 hover:text-gray-900 transition">
            &larr; Back to All Posts
        </a>
    </div>

    @if ($errors->any())
        <div class="mb-6 bg-red-50 border-l-4 border-red-500 p-4 rounded-md">
            <div class="flex">
                <div class="flex-shrink-0">
                    <svg class="h-5 w-5 text-red-500" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
                    </svg>
                </div>
                <div class="ml-3">
                    <h3 class="text-sm font-medium text-red-800">Please correct the following errors:</h3>
                    <ul class="mt-2 list-disc pl-5 text-sm text-red-700 space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    @endif

    <form action="{{ route('superadmin.blogs.store') }}" method="POST" enctype="multipart/form-data" id="blogForm">
        @csrf
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

            <!-- Left Main Column (8 cols) -->
            <div class="lg:col-span-8 space-y-6">

                <!-- Article Core Details Card -->
                <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm space-y-5">
                    <div>
                        <label for="title" class="block text-sm font-semibold text-gray-800">Post Title <span class="text-red-500">*</span></label>
                        <input type="text" name="title" id="title" value="{{ old('title') }}" required placeholder="e.g. 10 Proven Benefits of Geofencing Attendance for Construction Sites" class="mt-1 block w-full px-4 py-2.5 text-base border border-gray-300 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-navy focus:border-navy">
                    </div>

                    <!-- SEO Slug URL -->
                    <div>
                        <div class="flex items-center justify-between">
                            <label for="slug" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider">URL Slug (SEO Friendly)</label>
                            <button type="button" id="toggleSlugLock" class="text-xs text-blue-600 hover:underline">Customize Slug</button>
                        </div>
                        <div class="mt-1 flex rounded-lg shadow-sm">
                            <span class="inline-flex items-center px-3 rounded-l-lg border border-r-0 border-gray-300 bg-gray-50 text-gray-500 text-xs sm:text-sm font-mono">
                                {{ url('/blogs') }}/
                            </span>
                            <input type="text" name="slug" id="slug" value="{{ old('slug') }}" placeholder="auto-generated-from-title" class="flex-1 min-w-0 block w-full px-3 py-2 text-sm border border-gray-300 rounded-none rounded-r-lg font-mono text-gray-700 focus:outline-none focus:ring-2 focus:ring-navy focus:border-navy">
                        </div>
                        <p class="text-xs text-gray-400 mt-1">Use lowercase words separated by hyphens (e.g. geofence-attendance-benefits).</p>
                    </div>

                    <!-- Excerpt -->
                    <div>
                        <div class="flex items-center justify-between">
                            <label for="excerpt" class="block text-sm font-semibold text-gray-800">Short Summary / Excerpt</label>
                            <span class="text-xs text-gray-400" id="excerptCount">0 / 250</span>
                        </div>
                        <textarea name="excerpt" id="excerpt" rows="3" maxlength="300" placeholder="A compelling 1-2 sentence overview of what the reader will learn. This will be shown on the blog card and search previews." class="mt-1 block w-full px-4 py-2 text-sm border border-gray-300 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-navy focus:border-navy">{{ old('excerpt') }}</textarea>
                    </div>

                    <!-- Featured Image Upload -->
                    <div>
                        <label class="block text-sm font-semibold text-gray-800">Featured Article Image</label>
                        <div class="mt-2 flex justify-center px-6 pt-5 pb-6 border-2 border-gray-300 border-dashed rounded-lg hover:border-navy transition relative group cursor-pointer bg-gray-50/50">
                            <div class="space-y-1 text-center">
                                <div id="imagePreviewContainer" class="hidden mb-3">
                                    <img id="imagePreview" src="" alt="Preview" class="max-h-56 mx-auto rounded-lg shadow-sm border border-gray-200">
                                </div>
                                <svg id="uploadIcon" class="mx-auto h-12 w-12 text-gray-400 group-hover:text-navy transition" stroke="currentColor" fill="none" viewBox="0 0 48 48">
                                    <path d="M28 8H12a4 4 0 00-4 4v20m32-12v8m0 0v8a4 4 0 01-4 4H12a4 4 0 01-4-4v-4m32-4l-3.172-3.172a4 4 0 00-5.656 0L28 28M8 32l9.172-9.172a4 4 0 015.656 0L28 28m0 0l4 4m4-24h8m-4-4v8m-12 4h.02" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                                <div class="flex text-sm text-gray-600 justify-center">
                                    <label for="image" class="relative cursor-pointer font-semibold text-navy hover:text-saffron focus-within:outline-none">
                                        <span>Click to upload an image</span>
                                        <input id="image" name="image" type="file" accept="image/*" class="sr-only">
                                    </label>
                                </div>
                                <p class="text-xs text-gray-500">PNG, JPG, WEBP up to 5MB. Recommended: 1200 x 630 px (16:9 ratio for SEO & social cards).</p>
                            </div>
                        </div>

                        <!-- Image Alt Text for SEO -->
                        <div class="mt-3">
                            <label for="image_alt" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider">Image Alt Text (Google Image SEO)</label>
                            <input type="text" name="image_alt" id="image_alt" value="{{ old('image_alt') }}" placeholder="Descriptive alt text for visually impaired users and Google image crawlers" class="mt-1 block w-full px-3 py-2 text-sm border border-gray-300 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-navy focus:border-navy">
                        </div>
                    </div>

                    <!-- Article Content (Rich HTML / Markdown) -->
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label for="content" class="block text-sm font-semibold text-gray-800">Article Body Content <span class="text-red-500">*</span></label>
                            <span class="text-xs text-gray-400">HTML tags supported (&lt;h2&gt;, &lt;p&gt;, &lt;ul&gt;, &lt;blockquote&gt;)</span>
                        </div>
                        <div class="flex gap-2 mb-2 p-2 bg-gray-100 rounded-t-lg border border-b-0 border-gray-300 text-xs">
                            <button type="button" onclick="insertTag('<h2>', '</h2>')" class="px-2 py-1 bg-white rounded border hover:bg-gray-50 font-bold">H2</button>
                            <button type="button" onclick="insertTag('<h3>', '</h3>')" class="px-2 py-1 bg-white rounded border hover:bg-gray-50 font-bold">H3</button>
                            <button type="button" onclick="insertTag('<strong>', '</strong>')" class="px-2 py-1 bg-white rounded border hover:bg-gray-50 font-bold">B</button>
                            <button type="button" onclick="insertTag('<em>', '</em>')" class="px-2 py-1 bg-white rounded border hover:bg-gray-50 italic">I</button>
                            <button type="button" onclick="insertTag('<ul>\n  <li>', '</li>\n</ul>')" class="px-2 py-1 bg-white rounded border hover:bg-gray-50">List</button>
                            <button type="button" onclick="insertTag('<blockquote class=\'border-l-4 border-saffron pl-4 italic my-4\'>', '</blockquote>')" class="px-2 py-1 bg-white rounded border hover:bg-gray-50">Quote</button>
                            <button type="button" onclick="insertTag('<a href=\'#\' class=\'text-blue-600 underline font-medium\'>', '</a>')" class="px-2 py-1 bg-white rounded border hover:bg-gray-50">Link</button>
                        </div>
                        <textarea name="content" id="content" rows="18" required placeholder="Write the full in-depth blog post here. Use headings (H2, H3), paragraphs, bullet points, and high-value industry tips." class="block w-full px-4 py-3 text-sm font-sans border border-gray-300 rounded-b-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-navy focus:border-navy">{{ old('content') }}</textarea>
                    </div>

                </div>

            </div>

            <!-- Right Sidebar Column (4 cols) -->
            <div class="lg:col-span-4 space-y-6">

                <!-- Publish Settings Box -->
                <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm space-y-5">
                    <h3 class="text-base font-bold text-gray-900 border-b border-gray-100 pb-3">Publish Settings</h3>

                    <!-- Status Toggle -->
                    <div>
                        <label class="flex items-center space-x-3 cursor-pointer">
                            <input type="checkbox" name="is_published" value="1" {{ old('is_published', '1') == '1' ? 'checked' : '' }} class="h-5 w-5 text-green-600 rounded focus:ring-green-500 border-gray-300">
                            <div>
                                <span class="text-sm font-semibold text-gray-800">Publish Immediately</span>
                                <p class="text-xs text-gray-500">Uncheck to save as a private draft.</p>
                            </div>
                        </label>
                    </div>

                    <!-- Category -->
                    <div>
                        <label for="category" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider">Category</label>
                        <input type="text" name="category" id="category" value="{{ old('category', 'Geofence Technology') }}" list="categoryList" placeholder="e.g. Geofence Attendance, HR Tips" class="mt-1 block w-full px-3 py-2 text-sm border border-gray-300 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-navy focus:border-navy">
                        <datalist id="categoryList">
                            <option value="Geofence Technology">
                            <option value="Workforce Management">
                            <option value="Field Sales Tracking">
                            <option value="Construction Management">
                            <option value="Healthcare Attendance">
                            <option value="Company News & Updates">
                        </datalist>
                    </div>

                    <!-- Author Name -->
                    <div>
                        <label for="author_name" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider">Author</label>
                        <input type="text" name="author_name" id="author_name" value="{{ old('author_name', 'ProjectAttendance Editorial Team') }}" class="mt-1 block w-full px-3 py-2 text-sm border border-gray-300 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-navy focus:border-navy">
                    </div>

                    <!-- Reading Time -->
                    <div>
                        <label for="reading_time" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider">Est. Reading Time (minutes)</label>
                        <input type="number" name="reading_time" id="reading_time" value="{{ old('reading_time') }}" min="1" placeholder="Auto-calculated from word count" class="mt-1 block w-full px-3 py-2 text-sm border border-gray-300 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-navy focus:border-navy">
                    </div>

                    <!-- Tags -->
                    <div>
                        <label for="tags" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider">Tags (Comma Separated)</label>
                        <input type="text" name="tags" id="tags" value="{{ old('tags') }}" placeholder="geofence, gps tracking, biometric alternative" class="mt-1 block w-full px-3 py-2 text-sm border border-gray-300 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-navy focus:border-navy">
                    </div>

                    <!-- Action Buttons -->
                    <div class="pt-3 border-t border-gray-100 flex gap-3">
                        <button type="submit" class="w-full bg-saffron hover:bg-orange-600 text-white font-bold py-2.5 px-4 rounded-lg shadow-md transition flex items-center justify-center">
                            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                            Save & Publish
                        </button>
                    </div>
                </div>

                <!-- Google SEO Optimizer Card -->
                <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm space-y-5">
                    <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                        <h3 class="text-base font-bold text-gray-900 flex items-center">
                            <svg class="w-5 h-5 text-blue-600 mr-2" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-1 17.93c-3.95-.49-7-3.85-7-7.93 0-.62.08-1.21.21-1.79L9 15v1c0 1.1.9 2 2 2v1.93zm6.9-2.54c-.26-.81-1-1.39-1.9-1.39h-1v-3c0-.55-.45-1-1-1H8v-2h2c.55 0 1-.45 1-1V7h2c1.1 0 2-.9 2-2v-.41c2.93 1.19 5 4.06 5 7.41 0 2.08-.8 3.97-2.1 5.39z"/></svg>
                            Google SEO Optimization
                        </h3>
                        <span class="px-2 py-0.5 text-xs font-semibold bg-green-100 text-green-800 rounded-full">SEO Engine</span>
                    </div>

                    <!-- Live Google SERP Card Preview -->
                    <div>
                        <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-2">Google Search Preview</p>
                        <div class="bg-white p-3.5 rounded-lg border border-gray-200 shadow-xs space-y-1">
                            <div class="flex items-center space-x-1.5 text-xs text-gray-500">
                                <span class="w-4 h-4 bg-navy rounded-full text-white text-[10px] flex items-center justify-center font-bold">PA</span>
                                <span class="text-gray-800 font-medium">ProjectAttendance</span>
                                <span class="text-gray-400">› blogs › <span id="serpSlugPreview">article-slug</span></span>
                            </div>
                            <h4 id="serpTitlePreview" class="text-blue-800 hover:underline text-base font-medium line-clamp-1 cursor-pointer">
                                Post Title will appear here...
                            </h4>
                            <p id="serpDescPreview" class="text-xs text-gray-600 line-clamp-2">
                                Meta description preview will show how this article appears in organic Google search results...
                            </p>
                        </div>
                    </div>

                    <!-- Meta Title -->
                    <div>
                        <div class="flex justify-between items-center">
                            <label for="meta_title" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider">SEO Title Tag</label>
                            <span id="metaTitleCount" class="text-xs text-gray-400">0 / 60</span>
                        </div>
                        <input type="text" name="meta_title" id="meta_title" value="{{ old('meta_title') }}" maxlength="70" placeholder="Ideal: 50-60 characters for maximum CTR" class="mt-1 block w-full px-3 py-2 text-sm border border-gray-300 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-navy focus:border-navy">
                        <p class="text-xs text-gray-400 mt-1">If blank, automatically uses the main post title.</p>
                    </div>

                    <!-- Meta Description -->
                    <div>
                        <div class="flex justify-between items-center">
                            <label for="meta_description" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider">SEO Meta Description</label>
                            <span id="metaDescCount" class="text-xs text-gray-400">0 / 160</span>
                        </div>
                        <textarea name="meta_description" id="meta_description" rows="3" maxlength="200" placeholder="Ideal: 150-160 characters describing the benefit of reading this guide." class="mt-1 block w-full px-3 py-2 text-sm border border-gray-300 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-navy focus:border-navy">{{ old('meta_description') }}</textarea>
                    </div>

                    <!-- Meta Keywords -->
                    <div>
                        <label for="meta_keywords" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider">Meta Keywords</label>
                        <input type="text" name="meta_keywords" id="meta_keywords" value="{{ old('meta_keywords') }}" placeholder="geofence attendance app, gps tracking staff" class="mt-1 block w-full px-3 py-2 text-sm border border-gray-300 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-navy focus:border-navy">
                    </div>

                    <!-- Canonical URL -->
                    <div>
                        <label for="canonical_url" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider">Custom Canonical URL (Optional)</label>
                        <input type="url" name="canonical_url" id="canonical_url" value="{{ old('canonical_url') }}" placeholder="Defaults to current page URL" class="mt-1 block w-full px-3 py-2 text-sm border border-gray-300 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-navy focus:border-navy">
                    </div>

                </div>

            </div>

        </div>
    </form>
</div>

@push('scripts')
<script>
    const titleInput = document.getElementById('title');
    const slugInput = document.getElementById('slug');
    const excerptInput = document.getElementById('excerpt');
    const metaTitleInput = document.getElementById('meta_title');
    const metaDescInput = document.getElementById('meta_description');
    const contentInput = document.getElementById('content');

    const serpTitlePreview = document.getElementById('serpTitlePreview');
    const serpSlugPreview = document.getElementById('serpSlugPreview');
    const serpDescPreview = document.getElementById('serpDescPreview');
    const metaTitleCount = document.getElementById('metaTitleCount');
    const metaDescCount = document.getElementById('metaDescCount');
    const excerptCount = document.getElementById('excerptCount');

    let isSlugCustomized = false;

    // Helper: Slugify
    function slugify(text) {
        return text.toString().toLowerCase()
            .replace(/\s+/g, '-')
            .replace(/[^\w\-]+/g, '')
            .replace(/\-\-+/g, '-')
            .replace(/^-+/, '')
            .replace(/-+$/, '');
    }

    // Auto update slug from title
    titleInput.addEventListener('input', function() {
        if (!isSlugCustomized) {
            const slug = slugify(this.value);
            slugInput.value = slug;
            serpSlugPreview.textContent = slug || 'article-slug';
        }
        updateSerpPreview();
    });

    slugInput.addEventListener('input', function() {
        isSlugCustomized = true;
        serpSlugPreview.textContent = slugify(this.value) || 'article-slug';
    });

    document.getElementById('toggleSlugLock').addEventListener('click', function() {
        slugInput.focus();
        isSlugCustomized = true;
    });

    // SERP Preview Updates
    function updateSerpPreview() {
        const titleVal = metaTitleInput.value.trim() || titleInput.value.trim() || 'Post Title will appear here...';
        serpTitlePreview.textContent = titleVal;
        metaTitleCount.textContent = `${metaTitleInput.value.length} / 60`;
        metaTitleCount.className = metaTitleInput.value.length > 60 ? 'text-xs text-orange-500 font-bold' : 'text-xs text-gray-400';

        const descVal = metaDescInput.value.trim() || excerptInput.value.trim() || 'Meta description preview will show how this article appears in organic Google search results...';
        serpDescPreview.textContent = descVal;
        metaDescCount.textContent = `${metaDescInput.value.length} / 160`;
        metaDescCount.className = metaDescInput.value.length > 160 ? 'text-xs text-orange-500 font-bold' : 'text-xs text-gray-400';

        excerptCount.textContent = `${excerptInput.value.length} / 250`;
    }

    metaTitleInput.addEventListener('input', updateSerpPreview);
    metaDescInput.addEventListener('input', updateSerpPreview);
    excerptInput.addEventListener('input', updateSerpPreview);

    // Image Upload Preview
    const imageInput = document.getElementById('image');
    const imagePreview = document.getElementById('imagePreview');
    const imagePreviewContainer = document.getElementById('imagePreviewContainer');
    const uploadIcon = document.getElementById('uploadIcon');

    imageInput.addEventListener('change', function() {
        const file = this.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(e) {
                imagePreview.src = e.target.result;
                imagePreviewContainer.classList.remove('hidden');
                uploadIcon.classList.add('hidden');
            };
            reader.readAsDataURL(file);
        }
    });

    // Content Toolbar insertion helper
    function insertTag(startTag, endTag) {
        const textarea = document.getElementById('content');
        const start = textarea.selectionStart;
        const end = textarea.selectionEnd;
        const selected = textarea.value.substring(start, end);
        const replacement = startTag + (selected || 'text here') + endTag;
        textarea.value = textarea.value.substring(0, start) + replacement + textarea.value.substring(end);
        textarea.focus();
        textarea.selectionStart = start + startTag.length;
        textarea.selectionEnd = start + startTag.length + (selected ? selected.length : 9);
    }
</script>
@endpush
@endsection
