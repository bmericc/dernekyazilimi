@extends('layouts.admin')

@section('content')
<div class="container-xl">
    <div class="page-header mb-3">
        <h2 class="page-title">Modüller</h2>
        <div class="text-secondary mt-1">Kapatılan modülün sayfaları ve menüleri kaybolur; verisi silinmez, yeniden açınca geri gelir. Bir modül başka bir modülü gerektiriyorsa o da kendiliğinden açılır.</div>
    </div>

    @include('admin::partials.status')

    <form method="POST" action="{{ route('admin.settings.modules.update') }}" class="card">
        @csrf @method('PUT')
        <div class="table-responsive">
            <table class="table table-vcenter card-table" data-no-datatable>
                <thead><tr><th class="w-1">Açık</th><th>Modül</th><th>Durum</th></tr></thead>
                <tbody>
                    @foreach ($modules->definitions() as $name => $module)
                        @php
                            $locked = $module['locked'] ?? false;
                            $effective = $modules->enabled($name);
                            $requiredBy = $modules->requiredBy($name);
                            [$label, $note] = $labels[$name] ?? [$name, ''];
                        @endphp
                        <tr>
                            <td>
                                <input type="checkbox" class="form-check-input" name="modules[]" value="{{ $name }}" id="module-{{ $name }}"
                                    @checked($locked || ($configured[$name] ?? false)) @disabled($locked)>
                            </td>
                            <td>
                                <label for="module-{{ $name }}" class="fw-medium">{{ $label }}</label>
                                <div class="text-secondary small">{{ $note }}</div>
                                @if (! empty($module['requires']))
                                    <div class="text-secondary small">Gerektirir: {{ collect($module['requires'])->map(fn ($key) => $labels[$key][0] ?? $key)->implode(', ') }}</div>
                                @endif
                            </td>
                            <td>
                                @if ($locked)
                                    <span class="badge bg-blue-lt">Her zaman açık</span>
                                @elseif ($effective && ! ($configured[$name] ?? false))
                                    <span class="badge bg-yellow-lt" title="Açık olan {{ collect($requiredBy)->map(fn ($key) => $labels[$key][0] ?? $key)->implode(', ') }} modülü gerektiriyor">Açık (gerekli)</span>
                                @elseif ($effective)
                                    <span class="badge bg-green-lt">Açık</span>
                                @else
                                    <span class="badge bg-secondary-lt">Kapalı</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="card-footer text-end">
            <button type="submit" class="btn btn-primary">Kaydet</button>
        </div>
    </form>
</div>
@endsection
