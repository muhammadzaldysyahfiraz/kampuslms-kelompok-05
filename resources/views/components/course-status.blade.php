@props(['status', 'archivedLabel' => 'Diarsipkan'])

@if ($status === 'active')
    <span class="status status-active whitespace-nowrap"><span class="status-dot" aria-hidden="true"></span>Aktif</span>
@elseif ($status === 'draft')
    <span class="status status-draft whitespace-nowrap"><span class="status-dot" aria-hidden="true"></span>Draft</span>
@else
    <span class="status status-archived whitespace-nowrap"><span class="status-dot" aria-hidden="true"></span>{{ $archivedLabel }}</span>
@endif
