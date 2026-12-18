<a class="account-work-link" href="{{ route($menuRoute) }}">
    <span>{{ $menuLabel }}</span>
    @if ($hasWork)
        <span class="account-work-dot" data-pending-work="{{ $workType }}" aria-hidden="true"></span>
        <span class="sr-only">Có công việc chưa xử lý xong</span>
    @endif
</a>
