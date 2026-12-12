@extends('layouts.app')
@section('title',__('ម៉ោងចូល-ចេញ'))
@section('content')
<div class="head"><div><h1>{{ __('ម៉ោងចូល-ចេញ') }}</h1><p>{{ now()->format('d/m/Y') }}</p></div></div>
<div class="card row sp">
  <div><h2>{{ $today?->check_in ? __('ចូលម៉ោង').' '.$today->check_in->format('H:i') : __('អ្នកមិនទាន់ចូលធ្វើការថ្ងៃនេះ') }}</h2>
    <p class="muted" style="margin:2px 0 0">{{ $today?->check_out ? __('ចេញម៉ោង').' '.$today->check_out->format('H:i') : '' }}</p></div>
  <div class="row"><form method="post" action="/staff-attendance/in">@csrf<button class="btn gold" @disabled($today?->check_in)>{{ __('ចូលធ្វើការ') }}</button></form>
  <form method="post" action="/staff-attendance/out">@csrf<button class="btn" @disabled(!$today?->check_in || $today?->check_out)>{{ __('ចេញពីការងារ') }}</button></form></div>
</div>
<div class="grid g2" style="margin-top:18px">
  <div class="card"><h2 style="margin-bottom:8px">{{ __('ប្រវត្តិរបស់ខ្ញុំ') }}</h2><div class="scroll"><table>
    <tr><th>{{ __('ថ្ងៃ') }}</th><th>{{ __('ចូល') }}</th><th>{{ __('ចេញ') }}</th></tr>
    @forelse($mine as $m)<tr><td>{{ $m->work_date->format('d/m/Y') }}</td><td>{{ $m->check_in?->format('H:i') ?? '—' }}</td><td>{{ $m->check_out?->format('H:i') ?? '—' }}</td></tr>
    @empty<tr><td colspan="3" class="empty">{{ __('មិនទាន់មានប្រវត្តិ') }}</td></tr>@endforelse</table></div></div>
  @if(auth()->user()->isAdmin())
  <div class="card"><h2 style="margin-bottom:8px">{{ __('បុគ្គលិកថ្ងៃនេះ') }}</h2><div class="scroll"><table>
    <tr><th>{{ __('ឈ្មោះ') }}</th><th>{{ __('ចូល') }}</th><th>{{ __('ចេញ') }}</th></tr>
    @forelse($all as $m)<tr><td>{{ $m->user->name }}</td><td>{{ $m->check_in?->format('H:i') ?? '—' }}</td><td>{{ $m->check_out?->format('H:i') ?? '—' }}</td></tr>
    @empty<tr><td colspan="3" class="empty">{{ __('មិនទាន់មានអ្នកចូល') }}</td></tr>@endforelse</table></div></div>
  @endif
</div>
@endsection
