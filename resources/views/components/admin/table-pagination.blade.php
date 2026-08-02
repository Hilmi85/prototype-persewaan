@props([
    'paginator',
])

@if(
    method_exists($paginator, 'hasPages')
    && $paginator->hasPages()
)
    <div class="admin-table-pagination mt-3">
        {{ $paginator->onEachSide(1)->links() }}
    </div>
@endif
