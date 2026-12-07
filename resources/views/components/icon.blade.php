{{-- Community icon (show the first two initials of the name when there is no image) --}}
@props(['community'])

@if ($community->icon)
    {{-- Use the position and zoom set on the create/edit form (same as the cover image; fit the entire photo in the frame if unset).
         Clip zoomed photos to the frame, and use isolation to prevent overflow in Safari. --}}
    <div {{ $attributes->merge(['class' => 'overflow-hidden', 'style' => 'isolation: isolate;']) }}>
        <img src="{{ asset('storage/' . $community->icon) }}" alt="{{ $community->name }} icon"
            class="d-block w-100 h-100" style="{{ $community->iconStyle() ?? 'object-fit: contain;' }}">
    </div>
@else
    <div {{ $attributes->merge(['class' => 'bg-light fw-bold text-secondary d-flex align-items-center justify-content-center']) }}>
        {{ strtoupper(substr($community->name, 0, 2)) }}
    </div>
@endif
