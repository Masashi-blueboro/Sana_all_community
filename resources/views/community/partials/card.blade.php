{{-- Community card (same structure and class names as the event card in events/partials/card.blade.php) --}}
@php
    $isOwner = auth()->id() === $community->owner_id;
    $memberCount = $community->approved_members_count + ($community->owner_is_member ? 0 : 1);
    $visibilityClass = [
        'public' => 'status-info',
        'approval' => 'status-warning',
        'private' => 'status-closed',
    ][$community->visibility] ?? 'status-info';
@endphp

<article class="event-card">
    <div class="event-card-image-wrapper" style="overflow: hidden; isolation: isolate;">
        @if ($community->image)
            {{-- Use the position and zoom set on the create/edit form (same as events); fit the whole photo in the frame if unset --}}
            <img src="{{ asset('storage/' . $community->image) }}" alt="{{ $community->name }} cover image"
                class="event-card-image community-card-image" @if ($imageStyle = $community->imageStyle()) style="{{ $imageStyle }}" @endif>
        @else
            <div class="community-card-placeholder">{{ strtoupper(substr($community->name, 0, 2)) }}</div>
        @endif

        @if ($isOwner)
            {{-- My Community (same ⋮ menu as events) --}}
            <div class="event-actions dropdown">
                <button type="button" class="event-menu-button" id="communityMenu{{ $community->id }}"
                    data-bs-toggle="dropdown" aria-expanded="false" aria-label="community-menu">
                    <span aria-hidden="true">⋮</span>
                </button>

                <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="communityMenu{{ $community->id }}">
                    <li>
                        <a href="{{ route('community.edit', $community->id) }}" class="dropdown-item">{{ __("Edit")}}</a>
                    </li>
                    <li>
                        <hr class="dropdown-divider">
                    </li>
                    <li>
                        <button type="button" class="dropdown-item text-danger" data-bs-toggle="modal"
                            data-bs-target="#deleteCommunityModal{{ $community->id }}">
                            {{ __('Delete') }}
                        </button>
                    </li>
                </ul>
            </div>
        @endif
    </div>

    <div class="event-card-body">
        <div class="event-card-badges">
            @if ($community->category)
                <span class="badge event-category">{{ $community->localized_category }}</span>
            @endif
            <span class="badge event-status {{ $visibilityClass }}">{{ $community->visibility_label }}</span>
        </div>

        <div class="d-flex align-items-center gap-2 mb-2">
            <x-icon :community="$community" class="rounded-circle border flex-shrink-0" style="width: 28px; height: 28px; font-size: 11px;" />
            <h2 class="event-card-title mb-0 text-truncate">{{ $community->name }}</h2>
        </div>
        <p class="event-card-description">{{ $community->description }}</p>

        <div class="event-card-footer">
            <span>
                <i class="fa-solid fa-user-group me-1"></i>{{ $memberCount }} {{ $memberCount === 1 ? __('Member') : __('Members') }}
            </span>
            <a href="{{ route('community.show', $community->id) }}">{{ __('View details') }} &gt;</a>
        </div>
    </div>
</article>

@if ($isOwner)
    {{-- Delete confirmation modal (same structure as events) --}}
    <div class="modal fade" id="deleteCommunityModal{{ $community->id }}" tabindex="-1"
        aria-labelledby="deleteCommunityModalLabel{{ $community->id }}" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="deleteCommunityModalLabel{{ $community->id }}">{{ __('Delete community?')}}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
                </div>
                <div class="modal-body">
                    <p>{{ __('Are you sure you want to delete')}} <strong>"{{ $community->name }}"</strong>?</p>
                    <p class="text-danger mb-0">{{ __('This action cannot be undone.')}}</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('Cancel')}}</button>
                    <form method="POST" action="{{ route('community.destroy', $community->id) }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger">{{ __('Delete')}}</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endif
