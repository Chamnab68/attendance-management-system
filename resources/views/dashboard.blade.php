@extends('layouts.app')
@section('title',__('ទំព័រដើម'))
@section('content')
@php $u = auth()->user(); $warn = config('attendance.warn_below'); @endphp
<div class="head">
  <div><h1>{{ __('សួស្តី') }} {{ $u->name }}</h1><p>{{ now()->format('d/m/Y') }} · {{ __($u->roleLabel()) }}</p></div>
</div>

@if($u->isStudent())
  @if($open->count())
    <div class="card" style="background:var(--gold-soft);border-color:#f2d58a;margin-bottom:18px">
      <div class="row sp"><div><span class="live">{{ __('កំពុងបើកកត់វត្តមាន') }}</span>
        @foreach($open as $s)<h2 style="margin-top:4px">{{ $s->course->code }} · {{ $s->course->name }}</h2>@endforeach</div>
        <a class="btn gold" href="/scan?s={{ $open->first()->id }}">{{ __('កត់វត្តមានឥឡូវនេះ') }}</a></div>
    </div>
  @endif
  <div class="grid g2">
    <div class="card">
      <h2 style="margin-bottom:14px">{{ __('វត្តមានតាមមុខវិជ្ជា') }}</h2>
      @forelse($courses as $c)
        <div style="margin-bottom:16px"><div class="row sp"><b>{{ $c->code }} · {{ $c->name }}</b><span>{{ $c->rate === null ? '—' : $c->rate.'%' }}</span></div>
          <div class="bar"><i class="{{ $c->rate !== null && $c->rate < $warn ? 'low' : '' }}" style="width:{{ $c->rate ?? 0 }}%"></i></div>
          @if($c->rate !== null && $c->rate < $warn)<small style="color:var(--bad)">{{ __('វត្តមានទាបជាង') }} {{ $warn }}% {{ __('សូមប្រយ័ត្ន') }}</small>@endif
        </div>
      @empty<div class="empty">{{ __('មិនទាន់មានមុខវិជ្ជា') }}</div>@endforelse
    </div>
    <div class="card">
      <h2 style="margin-bottom:8px">{{ __('ប្រវត្តិថ្មីៗ') }}</h2>
      <div class="scroll"><table>
        @forelse($recent as $a)
          <tr><td>{{ $a->session->course->code }}<br><small class="muted">{{ $a->session->title }}</small></td><td>{{ optional($a->checked_at)->format('d/m H:i') }}</td><td><span class="pill {{ $a->status }}">{{ $a->label() }}</span></td></tr>
        @empty<tr><td class="empty">{{ __('មិនទាន់មានប្រវត្តិ') }}</td></tr>@endforelse
      </table></div>
    </div>
  </div>

@elseif($u->isLecturer())
  <div class="grid g3" style="margin-bottom:18px">
    <div class="card stat hl"><b>{{ $courses->count() }}</b><span>{{ __('ថ្នាក់ដែលបង្រៀន') }}</span></div>
    <div class="card stat"><b>{{ $open->count() }}</b><span>{{ __('វគ្គកំពុងបើក') }}</span></div>
    <div class="card stat"><b>{{ $pending }}</b><span>{{ __('សំណើច្បាប់រង់ចាំ') }}</span></div>
  </div>
  @foreach($open as $s)
    <div class="card row sp" style="margin-bottom:18px"><div><span class="live">{{ __('កំពុងបើក') }}</span><h2>{{ $s->course->code }} · {{ $s->title }}</h2></div><a class="btn gold" href="/sessions/{{ $s->id }}">{{ __('ចូលទៅអេក្រង់ QR') }}</a></div>
  @endforeach
  <div class="card"><h2 style="margin-bottom:8px">{{ __('ថ្នាក់របស់ខ្ញុំ') }}</h2>
    <div class="scroll"><table>
      <tr><th>{{ __('កូដ') }}</th><th>{{ __('មុខវិជ្ជា') }}</th><th>{{ __('បន្ទប់') }}</th><th>{{ __('និស្សិត') }}</th><th></th></tr>
      @forelse($courses as $c)<tr><td><b>{{ $c->code }}</b></td><td>{{ $c->name }}</td><td>{{ $c->room ?? '—' }}</td><td>{{ $c->students_count }}</td><td><a class="btn sm" href="/courses/{{ $c->id }}">{{ __('បើកថ្នាក់') }}</a></td></tr>
      @empty<tr><td class="empty" colspan="5">{{ __('មិនទាន់មានថ្នាក់ណាត្រូវបានចាត់តាំង') }}</td></tr>@endforelse
    </table></div>
  </div>

@else
  @if($u->role === 'staff')
    <div class="card"><h2>{{ __('ម៉ោងចូល-ចេញ') }}</h2><p class="muted">{{ __('កត់ម៉ោងចូល និងចេញរបស់អ្នកនៅទំព័រ') }} <a href="/staff-attendance">{{ __('ម៉ោងចូល-ចេញ') }}</a>.</p></div>
  @else
  <div class="grid g3" style="margin-bottom:18px">
    <div class="card stat hl"><b>{{ $stats['today'] }}</b><span>{{ __('និស្សិតមានវត្តមានថ្ងៃនេះ') }}</span></div>
    <div class="card stat"><b>{{ $stats['students'] }}</b><span>{{ __('និស្សិតសរុប') }}</span></div>
    <div class="card stat"><b>{{ $stats['lecturers'] }}</b><span>{{ __('សាស្ត្រាចារ្យ') }}</span></div>
    <div class="card stat"><b>{{ $stats['courses'] }}</b><span>{{ __('មុខវិជ្ជា') }}</span></div>
    <div class="card stat"><b>{{ $stats['staff_in'] }}</b><span>{{ __('បុគ្គលិកចូលធ្វើការថ្ងៃនេះ') }}</span></div>
    <div class="card stat"><b>{{ $stats['pending'] }}</b><span>{{ __('សំណើច្បាប់រង់ចាំ') }}</span></div>
  </div>
  <div class="grid g2">
    <div class="card"><h2>{{ __('វត្តមាន ៧ ថ្ងៃចុងក្រោយ') }}</h2>
      @php $max = max(1, $days->max('n')); @endphp
      <div class="chart">@foreach($days as $d)<div><b>{{ $d['n'] }}</b><i style="height:{{ max(2,$d['n']/$max*100) }}%"></i>{{ $d['label'] }}</div>@endforeach</div>
    </div>
    <div class="card"><h2 style="margin-bottom:8px">{{ __('វគ្គកំពុងបើក') }}</h2>
      @forelse($open as $s)<div class="row sp" style="padding:8px 0"><span class="live">{{ $s->course->code }} · {{ $s->title }}</span><a class="btn sm ghost" href="/sessions/{{ $s->id }}">{{ __('មើល') }}</a></div>
      @empty<div class="empty">{{ __('មិនមានវគ្គកំពុងបើកទេ') }}</div>@endforelse
    </div>
  </div>
  @endif
@endif
@endsection
