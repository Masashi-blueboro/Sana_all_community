@props(['online' => false])
<span {{ $attributes->merge(['class' => 'd-inline-flex align-items-center gap-1 small text-nowrap '.($online ? 'text-success' : 'text-muted')]) }}>
    <span class="d-inline-block rounded-circle {{ $online ? 'bg-success' : 'bg-secondary' }}" style="width: 6px; height: 6px;"></span>
    {{ $online ? __('Online') : __('Offline') }}
</span>
