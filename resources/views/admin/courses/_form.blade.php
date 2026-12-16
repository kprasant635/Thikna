<div class="ac-form-grid">
    <div class="ac-field">
        <label for="title">Course Title *</label>
        <input id="title" name="title" class="ac-input" value="{{ old('title', $course->title) }}" required maxlength="255"
            placeholder="e.g. Yoga for Beginners">
    </div>
    <div class="ac-field">
        <label for="name">Short Name (checkout) *</label>
        <input id="name" name="name" class="ac-input" value="{{ old('name', $course->product?->name) }}" required maxlength="120"
            placeholder="e.g. Yoga">
    </div>
    <div class="ac-field">
        <label for="category">Category *</label>
        <select id="category" name="category" class="ac-input" required>
            @foreach (config('skopx.course_categories') as $category)
                <option value="{{ $category['name'] }}" @selected(old('category', $course->product?->category) === $category['name'])>
                    {{ $category['icon'] }} {{ $category['name'] }}
                </option>
            @endforeach
        </select>
    </div>
    <div class="ac-field">
        <label for="icon">Icon (emoji) *</label>
        <input id="icon" name="icon" class="ac-input" value="{{ old('icon', $course->product?->icon ?? '🎓') }}" required maxlength="16">
    </div>
    <div class="ac-field ac-field-wide">
        <label for="description">Description</label>
        <textarea id="description" name="description" class="ac-input" rows="3" maxlength="2000">{{ old('description', $course->description) }}</textarea>
    </div>
    <div class="ac-field">
        <label for="image">Course Image</label>
        @if ($course->exists && $course->imageUrl())
            <img src="{{ $course->imageUrl() }}" alt="" style="width: 100%; max-width: 260px; aspect-ratio: 16/9; object-fit: cover; border-radius: 8px;">
        @endif
        <input id="image" type="file" name="image" accept="image/*" class="ac-input">
        <span class="ac-hint">16:9 image, up to 5MB. Without one, the first YouTube video's thumbnail is used.</span>
    </div>
    <div class="ac-field" style="justify-content: flex-end;">
        <label class="ac-check">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $course->exists ? $course->is_active : true))
                style="width: 18px; height: 18px;">
            Show this course to members
        </label>
    </div>
</div>
