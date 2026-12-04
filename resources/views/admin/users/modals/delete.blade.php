<div class="modal fade" id="delete-user-{{ $user->id }}" tabindex="-1" aria-hidden="true"
    aria-labelledby="delete-user-title-{{ $user->id }}" aria-describedby="delete-user-message-{{ $user->id }}">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-danger">
            <div class="modal-header border-danger">
                <h3 class="h5 modal-title text-danger" id="delete-user-title-{{ $user->id }}">
                    <i class="fa-solid fa-trash me-1"></i>{{ __('Delete') }}: {{ $user->username ?: __('Unknown user') }}
                </h3>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
            </div>
            <div class="modal-body" id="delete-user-message-{{ $user->id }}">
                <p class="mb-2">
                    {{ __('Are you sure you want to delete') }}
                    <span class="fw-bold">{{ $user->username ?: __('Unknown user') }}</span>?
                </p>
                <p class="text-danger mb-0">{{ __('This action cannot be undone.') }}</p>
            </div>
            <div class="modal-footer border-0">
                <form action="{{ route('admin.users.destroy', $user->id) }}" method="post">
                    @csrf
                    @method('DELETE')

                    <button type="button" class="btn btn-outline-warning btn-sm" data-bs-dismiss="modal">
                        {{ __('Cancel') }}
                    </button>
                    <button type="submit" class="btn btn-danger btn-sm">{{ __('Delete') }}</button>
                </form>
            </div>
        </div>
    </div>
</div>
