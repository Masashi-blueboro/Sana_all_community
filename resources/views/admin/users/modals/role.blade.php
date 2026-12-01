<div class="modal fade" id="change-role-user-{{ $user->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="h5 modal-title">{{ __('Change user role') }}</h3>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
            </div>
            <div class="modal-body">
                <form id="change-role-form-{{ $user->id }}" action="{{ route('admin.users.role', $user->id) }}" method="post">
                    @csrf
                    @method('PATCH')
                    <label class="form-label" for="role-{{ $user->id }}">{{ __('Role') }}</label>
                    <select class="form-select" id="role-{{ $user->id }}" name="role" required>
                        @foreach (\App\Models\User::ROLES as $role)
                            <option value="{{ $role }}" @selected($user->role === $role)>{{ \App\Support\LocalizedValue::role($role) }}</option>
                        @endforeach
                    </select>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-warning btn-sm btn-custom-outline" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                <button type="submit" form="change-role-form-{{ $user->id }}" class="btn btn-primary btn-sm">{{ __('Confirm') }}</button>
            </div>
        </div>
    </div>
</div>