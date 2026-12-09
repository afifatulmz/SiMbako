@props(['model' => null, 'attribute' => 'name', 'fallback' => '—'])

@if (! $model)
    <span>{{ $fallback }}</span>
@else
    <span>{{ data_get($model, $attribute) ?? $fallback }}</span>@if (method_exists($model, 'trashed') && $model->trashed()) <span class="text-[11px] font-normal text-stone-400">(Nonaktif)</span>@endif
@endif
