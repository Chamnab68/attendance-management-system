@extends('layouts.app')
@section('title',__('កំណត់ត្រាសុវត្ថិភាព'))
@section('content')
<div class="head"><div><h1>{{ __('កំណត់ត្រាសុវត្ថិភាព') }}</h1><p>{{ __('រាល់ការចូល ការកត់វត្តមាន ការកែប្រែ និងការសង្ស័យថាកត់ជំនួស') }}</p></div>
  <div class="row"><a class="btn ghost" href="/audit">{{ __('ទាំងអស់') }}</a><a class="btn danger" href="/audit?suspect=1">{{ __('ករណីសង្ស័យ') }}</a></div></div>
<div class="card"><div class="scroll"><table>
  <tr><th>{{ __('ពេលវេលា') }}</th><th>{{ __('អ្នកប្រើ') }}</th><th>{{ __('សកម្មភាព') }}</th><th>{{ __('ព័ត៌មាន') }}</th><th>IP</th></tr>
  @forelse($logs as $l)
  <tr><td style="white-space:nowrap">{{ $l->created_at->format('d/m H:i:s') }}</td><td>{{ $l->user->name ?? '—' }}</td>
    <td><span class="pill {{ str_starts_with($l->action,'proxy_suspect') || $l->action==='login_failed' ? 'absent' : '' }}">{{ $l->action }}</span></td><td>{{ $l->details }}</td><td>{{ $l->ip }}</td></tr>
  @empty<tr><td colspan="5" class="empty">{{ __('មិនទាន់មានកំណត់ត្រា') }}</td></tr>@endforelse
</table></div><div class="paginate">{{ $logs->links() }}</div></div>
@endsection
