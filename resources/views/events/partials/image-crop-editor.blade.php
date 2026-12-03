{{--
    イベントのカバー画像の位置調整（ドラッグ＋スライダー）
    使い方：@include('events.partials.image-crop-editor', ['imageUrl' => ..., 'crop' => ...])
    コミュニティなどで使うときは、ファイル欄の id（fileInputId）とプレビューの形（frameRatio）も渡せる
    （渡さなければイベントと同じ：id="image"・16:9）
    1つの画面で2つ使うとき（コミュニティのアイコンとカバー）は、部品の id の頭（prefix）・送る名前（field）・
    見出し（title）・プレビューの幅（frameWidth）も変える（渡さなければ crop・image_crop・カバーの見出し・横いっぱい）
--}}
@php
    $fileInputId = $fileInputId ?? 'image';
    $frameRatio = $frameRatio ?? '16 / 9';
    $prefix = $prefix ?? 'crop';
    $field = $field ?? 'image_crop';
    $title = $title ?? __('Adjust cover position');
    $frameWidth = $frameWidth ?? '100%';
    // true にすると、保存済みでまだ調整していない画像は「枠いっぱい」にせず、今の見え方（写真全体）のまま始める
    // （コミュニティは前から写真全体を出しているので、名前を直して保存しただけで見え方が変わらないように）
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

    {{-- プレビュー（詳細ページと同じ横長の形） --}}
    <div id="{{ $prefix }}-frame"
        style="position: relative; width: 100%; max-width: {{ $frameWidth }}; aspect-ratio: {{ $frameRatio }}; overflow: hidden; isolation: isolate; border-radius: 12px; background: #eee; cursor: grab; touch-action: none;">
        <img id="{{ $prefix }}-image" src="{{ $imageUrl }}" alt="" draggable="false"
            style="width: 100%; height: 100%; object-fit: contain; user-select: none; pointer-events: none;">
    </div>

    {{-- スライダー --}}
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

    {{-- 実際に送信される値 --}}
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

        // 「ちょうど枠が埋まる」倍率（全体表示 → 枠いっぱい）
        let fillZoom = 1;
        // 新しい画像を選んだときだけ、読み込み後にリセットする
        // （data-keep-whole="1" のときは、保存済みの画像を今の見え方＝写真全体のまま始める）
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

        // 画像を読み込んだら、縦横比から「枠が埋まる倍率」を計算する
        function onImageLoad() {
            // プレビューの形（例："16 / 9"）を数にする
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
        // 編集画面で、保存済みの画像がこの処理より先に読み込み終わっていたときも計算する
        if (img.complete && img.naturalWidth) {
            onImageLoad();
        }

        [zoomRange, xRange, yRange].forEach(function (range) {
            range.addEventListener('input', apply);
        });
        document.getElementById(prefix + '-reset').addEventListener('click', reset);

        // 新しい画像を選んだら、プレビューを出して「枠いっぱい」から始める
        if (fileInput) {
            fileInput.addEventListener('change', function () {
                const file = fileInput.files[0];
                if (!file) return;
                resetOnLoad = true;
                img.src = URL.createObjectURL(file);
                editor.classList.remove('d-none');
            });
        }

        // 画像を直接つかんで動かす（マウス・タッチ両対応）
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
            // 右に動かすと画像も右へ動く → 見せる位置は左（値を小さく）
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