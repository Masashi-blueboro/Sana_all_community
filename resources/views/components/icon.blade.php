{{-- コミュニティアイコン（画像がなければ名前の頭文字2文字を表示） --}}
@props(['community'])

@if ($community->icon)
    {{-- 作成・編集画面で決めた位置とズームで出す（カバー画像と同じ出し方。決めていなければ写真全体を枠内に収める）。
         ズームした写真がはみ出さないように枠で切る（Safari でもはみ出さないよう isolation も付ける） --}}
    <div {{ $attributes->merge(['class' => 'overflow-hidden', 'style' => 'isolation: isolate;']) }}>
        <img src="{{ asset('storage/' . $community->icon) }}" alt="{{ $community->name }} icon"
            class="d-block w-100 h-100" style="{{ $community->iconStyle() ?? 'object-fit: contain;' }}">
    </div>
@else
    <div {{ $attributes->merge(['class' => 'bg-light fw-bold text-secondary d-flex align-items-center justify-content-center']) }}>
        {{ strtoupper(substr($community->name, 0, 2)) }}
    </div>
@endif
