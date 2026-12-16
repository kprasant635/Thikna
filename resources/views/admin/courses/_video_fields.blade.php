<div class="ac-form-grid">
    <div class="ac-field">
        <label>Video Title *</label>
        <input name="title" class="ac-input" value="{{ $video?->title }}" required maxlength="255">
    </div>
    <div class="ac-field">
        <label>Video Link *</label>
        <input type="url" name="video_url" class="ac-input" value="{{ $video?->video_url }}" required maxlength="500"
            placeholder="https://www.youtube.com/watch?v=...">
    </div>
    <div class="ac-field">
        <label>Duration (minutes) *</label>
        <input type="number" name="duration_minutes" class="ac-input" step="0.1" min="0.1" max="600" required
            value="{{ $video ? round($video->duration_seconds / 60, 1) : 2 }}">
    </div>
    <div class="ac-field">
        <label>Order</label>
        <input type="number" name="sort_order" class="ac-input" min="1" value="{{ $video?->sort_order }}"
            placeholder="Next in list">
    </div>
    <div class="ac-field">
        <label>Watch % needed to complete</label>
        <input type="number" name="required_watch_percentage" class="ac-input" min="10" max="100"
            value="{{ $video?->required_watch_percentage ?? 80 }}">
    </div>
    <div class="ac-field" style="justify-content: flex-end;">
        <label class="ac-check">
            <input type="checkbox" name="is_active" value="1" @checked($video?->is_active ?? true) style="width: 18px; height: 18px;">
            Visible to members
        </label>
    </div>
    <div class="ac-field ac-field-wide">
        <label>Description</label>
        <textarea name="description" class="ac-input" rows="2" maxlength="1000">{{ $video?->description }}</textarea>
    </div>
</div>
