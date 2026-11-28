<div class="row g-4">
    <div class="col-md-6"><label class="form-label fw-bold">العنوان بالعربية</label><input name="title_ar" class="form-control" value="{{ old('title_ar', $article?->title_ar) }}" required></div>
    <div class="col-md-6"><label class="form-label fw-bold">Title in English</label><input name="title_en" class="form-control" value="{{ old('title_en', $article?->title_en) }}" required></div>
    <div class="col-md-6"><label class="form-label fw-bold">التصنيف بالعربية</label><input name="category_ar" class="form-control" value="{{ old('category_ar', $article?->category_ar) }}" placeholder="العناية بالبشرة"></div>
    <div class="col-md-6"><label class="form-label fw-bold">Category in English</label><input name="category_en" class="form-control" value="{{ old('category_en', $article?->category_en) }}" placeholder="Skin care"></div>
    <div class="col-md-6"><label class="form-label fw-bold">الملخص بالعربية</label><textarea name="excerpt_ar" class="form-control" rows="3">{{ old('excerpt_ar', $article?->excerpt_ar) }}</textarea></div>
    <div class="col-md-6"><label class="form-label fw-bold">English excerpt</label><textarea name="excerpt_en" class="form-control" rows="3">{{ old('excerpt_en', $article?->excerpt_en) }}</textarea></div>
    <div class="col-md-6"><label class="form-label fw-bold">محتوى المقال بالعربية</label><textarea name="body_ar" class="form-control" rows="14" required>{{ old('body_ar', $article?->body_ar) }}</textarea></div>
    <div class="col-md-6"><label class="form-label fw-bold">English article content</label><textarea name="body_en" class="form-control" rows="14" required>{{ old('body_en', $article?->body_en) }}</textarea></div>
    <div class="col-md-4"><label class="form-label fw-bold">صورة المقال</label><input type="file" name="image" class="form-control" accept="image/*"></div>
    <div class="col-md-4"><label class="form-label fw-bold">تاريخ النشر</label><input type="datetime-local" name="published_at" class="form-control" value="{{ old('published_at', $article?->published_at?->format('Y-m-d\TH:i')) }}"></div>
    <div class="col-md-4 d-flex align-items-end"><label class="form-check mb-2"><input type="hidden" name="is_published" value="0"><input class="form-check-input" type="checkbox" name="is_published" value="1" @checked(old('is_published', $article?->is_published ?? false))><span class="form-check-label fw-bold">منشور على الموقع</span></label></div>
</div>
