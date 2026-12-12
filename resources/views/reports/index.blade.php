@extends('layouts.app')
@section('title',__('របាយការណ៍'))
@section('content')
<div class="head"><div><h1>{{ __('របាយការណ៍វត្តមាន') }}</h1><p>{{ __('សង្ខេបតាមមុខវិជ្ជា និងនិស្សិត') }}</p></div>
  @if($course)<a class="btn gold" href="/reports/export?{{ http_build_query(request()->only('course_id','from','to','faculty','major') + ['course_id'=>$course->id]) }}">{{ __('ទាញយក CSV (Excel)') }}</a>@endif</div>
<div class="card">
  <form method="get" class="form">
    <div><label>{{ __('មហាវិទ្យាល័យ') }}</label><select name="faculty" onchange="this.form.submit()"><option value="">{{ __('ទាំងអស់') }}</option>@foreach($faculties as $faculty)<option value="{{ $faculty }}" @selected(request('faculty') === $faculty || (($u = auth()->user()) && ($u->isDean() || $u->isViceDean()) && $u->faculty === $faculty))>{{ $faculty }}</option>@endforeach</select></div>
    <div><label>{{ __('ជំនាញ') }}</label><select name="major" onchange="this.form.submit()"><option value="">{{ __('ទាំងអស់') }}</option>@foreach($majors as $major)<option value="{{ $major }}" @selected(request('major') === $major)>{{ $major }}</option>@endforeach</select></div>
    <div><label>{{ __('មុខវិជ្ជា') }}</label><select name="course_id" onchange="this.form.submit()">@foreach($courses as $c)<option value="{{ $c->id }}" @selected($course && $course->id===$c->id)>{{ $c->code }} · {{ $c->name }}</option>@endforeach</select></div>
    <div><label>{{ __('ចាប់ពី') }}</label><input type="date" name="from" value="{{ request('from') }}"></div>
    <div><label>{{ __('ដល់') }}</label><input type="date" name="to" value="{{ request('to') }}"></div>
    <div><button class="btn ghost">{{ __('តម្រង') }}</button></div>
  </form>
</div>
@if($course)
<div class="card">
  <div class="row sp" style="margin-bottom:8px"><h2>{{ $course->code }} · {{ $course->name }}</h2><span class="muted">{{ __('វគ្គដែលបានបិទ:') }} {{ $total }}</span></div>
  <div class="scroll"><table>
    <tr><th>{{ __('អត្តលេខ') }}</th><th>{{ __('ឈ្មោះ') }}</th><th>{{ __('វត្តមាន') }}</th><th>{{ __('យឺត') }}</th><th>{{ __('ច្បាប់') }}</th><th>{{ __('អវត្តមាន') }}</th><th style="min-width:150px">{{ __('អត្រា') }}</th></tr>
    @forelse($rows as $x)
    <tr><td>{{ $x['code'] }}</td><td><b>{{ $x['name'] }}</b></td><td>{{ $x['present'] }}</td><td>{{ $x['late'] }}</td><td>{{ $x['permission'] }}</td><td>{{ $x['absent'] }}</td>
      <td><div class="row"><div class="bar" style="flex:1"><i class="{{ $x['rate'] < 60 ? 'low' : ($x['rate'] < config('attendance.warn_below') ? 'mid' : '') }}" style="width:{{ $x['rate'] }}%"></i></div><b>{{ $x['rate'] }}%</b></div></td></tr>
    @empty<tr><td colspan="7" class="empty">{{ __('មិនទាន់មាននិស្សិតក្នុងថ្នាក់នេះ') }}</td></tr>@endforelse
  </table></div>
  <p class="muted" style="font-size:.85rem;margin:12px 0 0">{{ __('អត្រា = (វត្តមាន + យឺត + ច្បាប់) ÷ វគ្គសរុប') }}</p>
</div>
@else<div class="card"><div class="empty">{{ __('មិនទាន់មានមុខវិជ្ជា') }}</div></div>@endif
@endsection
