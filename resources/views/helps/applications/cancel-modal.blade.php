<div class="modal fade" id="cancelApplicationModal-{{ $application->id }}" tabindex="-1"
    aria-labelledby="cancelApplicationModalLabel-{{ $application->id }}" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title" id="cancelApplicationModalLabel-{{ $application->id }}">
                    {{ __('Cancel application') }}
                </h5>

                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                    aria-label="{{ __('Close') }}"></button>
            </div>

            <div class="modal-body">
                <p class="text-danger mb-2">
                    {{ __('Are you sure you want to cancel this application?') }}
                </p>

                <p class="small mb-0">
                    {{ __('You cannot apply again after cancellation.') }}
                </p>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
                    {{ __('Keep application') }}
                </button>

                <form
                    action="{{ route('helps.applications.cancel', [
                        'help' => $help,
                        'application' => $application,
                    ]) }}"
                    method="POST">
                    @csrf
                    @method('PATCH')

                    <button type="submit" class="btn btn-danger">
                        {{ __('Cancel application') }}
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
