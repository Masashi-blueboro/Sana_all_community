{{--
    Adjust the event cover-image crop by dragging or using the sliders.
    Usage: @include('events.partials.image-crop-editor', ['imageUrl' => ..., 'crop' => ...])
    For use in communities, you can also pass the file input id (fileInputId) and preview aspect ratio (frameRatio).
    If omitted, the event defaults are used: id="image" and 16:9.
    When using two editors on one page (community icon and cover), also customize the component ID prefix (prefix),
    submitted field name (field), heading (title), and preview width (frameWidth). Defaults are crop, image_crop,
    the cover-image heading, and full width.
--}}
@php
    $fileInputId = $fileInputId ?? 'image';
    $frameRatio = $frameRatio ?? '16 / 9';
    $prefix = $prefix ?? 'crop';
    $field = $field ?? 'image_crop';
    $title = $title ?? __('Adjust cover position');
    $frameWidth = $frameWidth ?? '100%';
    // When true, saved images without crop settings start with their current full-photo appearance instead of filling the frame
    // Community covers have always shown the full photo, so saving a name change alone does not alter their appearance.
    $keepWholeWhenUnset = $keepWholeWhenUnset ?? false;
    $crop = $crop ?? [];
    $hasCrop = ! empty($crop);
    $zoom = old($field.'.zoom', $crop['zoom'] ?? 1);
    $x = old($field.'.x', $crop['x'] ?? 50);
    $y = old($field.'.y', $crop['y'] ?? 50);
@endphp

<div id="{{ $prefix }}-editor" class="mt-3 {{ $imageUrl ? '' : 'd-none' }}" data-has-crop="{{ $hasCrop ? '1' : '0' }}"
    data-file-input="{{ $fileInputId }}" data-frame-ratio="{{ $frameRatio }}"
    data-keep-whole="{{ $keepWholeWhenUnset && $imageUrl && ! $hasCrop ? '1' : '0' }}">
    <div class="event-form-label mb-1">{{ $title }}</div>
    <small class="event-form-help d-block mb-2">{{ __('Drag the image to reposition it, or use the sliders below.')}}</small>

    {{-- Preview (same landscape aspect ratio as the details page) --}}
    <div id="{{ $prefix }}-frame"
        style="position: relative; width: 100%; max-width: {{ $frameWidth }}; aspect-ratio: {{ $frameRatio }}; overflow: hidden; isolation: isolate; border-radius: 12px; background: #eee; cursor: grab; touch-action: none;">
        <img id="{{ $prefix }}-image" src="{{ $imageUrl }}" alt="" draggable="false"
            style="width: 100%; height: 100%; object-fit: contain; user-select: none; pointer-events: none;">
    </div>

    {{-- Sliders --}}
    <div class="row g-2 align-items-center mt-3">
        <label for="{{ $prefix }}-zoom" class="col-4 col-md-3 mb-0">{{ __('Zoom')}}</label>
        <div class="col">
            <input type="range" id="{{ $prefix }}-zoom" class="form-range" min="1" max="10" step="0.01" value="{{ $zoom }}">
        </div>
    </div>
    <div class="row g-2 align-items-center">
        <label for="{{ $prefix }}-x" class="col-4 col-md-3 mb-0">{{ __('Horizontal position')}}</label>
        <div class="col">
            <input type="range" id="{{ $prefix }}-x" class="form-range" min="0" max="100" step="0.1" value="{{ $x }}">
        </div>
    </div>
    <div class="row g-2 align-items-center">
        <label for="{{ $prefix }}-y" class="col-4 col-md-3 mb-0">{{ __('Vertical position')}}</label>
        <div class="col">
            <input type="range" id="{{ $prefix }}-y" class="form-range" min="0" max="100" step="0.1" value="{{ $y }}">
        </div>
    </div>

    <button type="button" id="{{ $prefix }}-reset" class="btn btn-outline-secondary btn-sm mt-2">{{ __('Reset position')}}</button>

    {{-- Values submitted with the form --}}
    <input type="hidden" name="{{ $field }}[zoom]" id="{{ $prefix }}-zoom-input" value="{{ $zoom }}">
    <input type="hidden" name="{{ $field }}[x]" id="{{ $prefix }}-x-input" value="{{ $x }}">
    <input type="hidden" name="{{ $field }}[y]" id="{{ $prefix }}-y-input" value="{{ $y }}">
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const prefix = @json($prefix);
        const editor = document.getElementById(prefix + '-editor');
        if (!editor) return;

        const fileInput = document.getElementById(editor.dataset.fileInput || 'image');
        const frame = document.getElementById(prefix + '-frame');
        const img = document.getElementById(prefix + '-image');
        const zoomRange = document.getElementById(prefix + '-zoom');
        const xRange = document.getElementById(prefix + '-x');
        const yRange = document.getElementById(prefix + '-y');
        const zoomInput = document.getElementById(prefix + '-zoom-input');
        const xInput = document.getElementById(prefix + '-x-input');
        const yInput = document.getElementById(prefix + '-y-input');

        // Scale needed to fill the frame (from showing the full image to filling the frame)
        let fillZoom = 1;
        // Reset after loading only when a new image is selected
        // When data-keep-whole="1", keep saved images' current full-photo appearance on first render.
        let resetOnLoad = editor.dataset.hasCrop !== '1' && editor.dataset.keepWhole !== '1';

        function apply() {
            const zoom = parseFloat(zoomRange.value);
            const x = parseFloat(xRange.value);
            const y = parseFloat(yRange.value);
            img.style.objectPosition = `${x}% ${y}%`;
            img.style.transform = `scale(${zoom})`;
            img.style.transformOrigin = `${x}% ${y}%`;
            zoomInput.value = zoom;
            xInput.value = x;
            yInput.value = y;
        }

        function reset() {
            zoomRange.value = fillZoom;
            xRange.value = 50;
            yRange.value = 50;
            apply();
        }

        // Calculate the scale needed to fill the frame from the image's aspect ratio after it loads
        function onImageLoad() {
            // Parse the preview aspect ratio (for example, "16 / 9")
            const [ratioW, ratioH] = (editor.dataset.frameRatio || '16 / 9').split('/').map(parseFloat);
            const frameRatio = ratioW / ratioH;
            const imageRatio = img.naturalWidth / img.naturalHeight;
            fillZoom = imageRatio > frameRatio ? imageRatio / frameRatio : frameRatio / imageRatio;
            if (resetOnLoad) {
                reset();
                resetOnLoad = false;
            }
        }
        img.addEventListener('load', onImageLoad);
        // Also calculate this if the saved image finished loading before this handler was registered on the edit page
        if (img.complete && img.naturalWidth) {
            onImageLoad();
        }

        [zoomRange, xRange, yRange].forEach(function (range) {
            range.addEventListener('input', apply);
        });
        document.getElementById(prefix + '-reset').addEventListener('click', reset);

        // Show a preview and start with the frame filled when a new image is selected
        if (fileInput) {
            fileInput.addEventListener('change', function () {
                const file = fileInput.files[0];
                if (!file) return;
                resetOnLoad = true;
                img.src = URL.createObjectURL(file);
                editor.classList.remove('d-none');
            });
        }

        // Drag the image directly (supports mouse and touch)
        let dragging = false;
        let startX = 0, startY = 0, startPosX = 50, startPosY = 50;

        frame.addEventListener('pointerdown', function (e) {
            dragging = true;
            startX = e.clientX;
            startY = e.clientY;
            startPosX = parseFloat(xRange.value);
            startPosY = parseFloat(yRange.value);
            frame.setPointerCapture(e.pointerId);
            frame.style.cursor = 'grabbing';
        });

        frame.addEventListener('pointermove', function (e) {
            if (!dragging) return;
            const rect = frame.getBoundingClientRect();
            const zoom = parseFloat(zoomRange.value);
            // Dragging right moves the image right, so the visible position shifts left (decrease the value)
            const dx = (e.clientX - startX) / rect.width * 100 / zoom;
            const dy = (e.clientY - startY) / rect.height * 100 / zoom;
            xRange.value = Math.min(100, Math.max(0, startPosX - dx));
            yRange.value = Math.min(100, Math.max(0, startPosY - dy));
            apply();
        });

        ['pointerup', 'pointercancel'].forEach(function (type) {
            frame.addEventListener(type, function () {
                dragging = false;
                frame.style.cursor = 'grab';
            });
        });

        apply();
    });
</script>