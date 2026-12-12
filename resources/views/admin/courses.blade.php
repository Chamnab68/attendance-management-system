@extends('layouts.app')
@section('title',__('មុខវិជ្ជា'))
@section('content')
@php
$u = auth()->user();
$shiftLabels = app()->getLocale() === 'km'
    ? ['morning' => 'វេនព្រឹក', 'afternoon' => 'វេនថ្ងៃ', 'evening' => 'វេនយប់']
    : ['morning' => 'Morning shift', 'afternoon' => 'Afternoon shift', 'evening' => 'Evening shift'];
@endphp
<div class="head"><div><h1>{{ $u->isStudent() ? __('មុខវិជ្ជារបស់ខ្ញុំ') : ($u->isAdmin() ? __('មុខវិជ្ជា') : __('ថ្នាក់របស់ខ្ញុំ')) }}</h1></div></div>
@if($u->isAdmin())
<div class="card"><h2 style="margin-bottom:14px">{{ __('បង្កើតមុខវិជ្ជា') }}</h2>
  <form method="post" action="/courses" class="form">@csrf
    <div><label>{{ __('កូដ') }}</label><input name="code" id="course-code" value="{{ \App\Models\Course::nextCode() }}" readonly></div>
    <div><label>{{ __('ឈ្មោះមុខវិជ្ជា') }}</label><input name="name" required></div>
    <div><label>{{ __('សាស្ត្រាចារ្យ') }}</label><select name="lecturer_id" required>@foreach($lecturers as $l)<option value="{{ $l->id }}">{{ $l->name }}</option>@endforeach</select></div>
    <div><label>{{ __('បន្ទប់') }}</label><input name="room"></div>
    <div><label>{{ __('មហាវិទ្យាល័យ') }}</label><select name="faculty" id="course-faculty" required><option value="">- {{ __('ជ្រើសរើសមហាវិទ្យាល័យ') }} -</option>@foreach(\App\Models\User::FACULTIES as $faculty)<option value="{{ $faculty }}">{{ $faculty }}</option>@endforeach</select></div>
    <div><label>{{ __('ជំនាញ') }}</label><select name="major" id="course-major" required><option value="">- {{ __('ជ្រើសរើសជំនាញ') }} -</option></select></div>
    <div><label>{{ __('ថ្ងៃសិក្សា') }}</label><select name="day_of_week" required><option value="1">{{ __('ចន្ទ') }}</option><option value="2">{{ __('អង្គារ') }}</option><option value="3">{{ __('ពុធ') }}</option><option value="4">{{ __('ព្រហស្បតិ៍') }}</option><option value="5">{{ __('សុក្រ') }}</option><option value="6">{{ __('សៅរ៍') }}</option><option value="0">{{ __('អាទិត្យ') }}</option></select></div>
    <div><label>{{ __('ថ្ងៃចាប់ផ្តើមឆមាស') }}</label><input type="date" name="start_date" required value="{{ now()->toDateString() }}"></div>
    <div><label>Shift</label><select name="shift" id="course-shift" required><option value="morning">{{ __('វេនព្រឹក') }}</option><option value="afternoon">{{ __('វេនថ្ងៃ') }}</option><option value="evening">{{ __('វេនយប់') }}</option></select></div>
    <div><label>{{ __('ម៉ោងចាប់ផ្តើម') }}</label><input type="time" name="start_time" required value="08:00"></div>
    <div><label>{{ __('ម៉ោងបញ្ចប់') }}</label><input type="time" name="end_time" required value="10:00"></div>
    <div><label>{{ __('ចំនួនសប្តាហ៍ក្នុងឆមាស') }}</label><select name="total_weeks" required><option value="15">15 {{ __('សប្តាហ៍') }}</option><option value="16" selected>16 {{ __('សប្តាហ៍') }}</option></select></div>
    <div><label>{{ __('ឆមាស') }}</label><input name="semester" placeholder="2026-S1"></div>
    <div><button class="btn">{{ __('បន្ថែម') }}</button></div>
  </form></div>
@endif
<div class="card"><div class="scroll"><table>
  <tr><th>{{ __('កូដ') }}</th><th>{{ __('មុខវិជ្ជា') }}</th><th>{{ __('មហាវិទ្យាល័យ') }}</th><th>{{ __('ជំនាញ') }}</th><th>{{ __('សាស្ត្រាចារ្យ') }}</th><th>{{ __('បន្ទប់ / Shift / ម៉ោង') }}</th><th>{{ __('និស្សិត') }}</th><th></th></tr>
  @forelse($courses as $c)
  <tr><td><b>{{ $c->code }}</b></td><td>{{ $c->name }}</td><td>{{ $c->faculty ?: '—' }}</td><td><small>{{ $c->major ?: '—' }}</small></td><td>{{ $c->lecturer->name }}</td><td>{{ $c->room }} <span class="muted">{{ $c->shift ? ($shiftLabels[$c->shift] ?? $c->shift) : '' }} · {{ $c->schedule }}</span></td><td>{{ $c->students_count }}</td>
    <td>@unless($u->isStudent())<a class="btn sm" href="/courses/{{ $c->id }}">{{ __('បើក') }}</a>@endunless</td></tr>
  @empty<tr><td colspan="8" class="empty">{{ __('មិនទាន់មានមុខវិជ្ជា') }}</td></tr>@endforelse
</table></div></div>
@push('scripts')
<script>
const majorGroups = @json(\App\Models\User::MAJOR_GROUPS);
const facultySelect = document.getElementById('course-faculty');
const majorSelect = document.getElementById('course-major');
const shiftSelect = document.getElementById('course-shift');
const startTimeInput = document.querySelector('[name="start_time"]');
const endTimeInput = document.querySelector('[name="end_time"]');
const shiftTimes = {
  morning: ['08:00', '10:00'],
  afternoon: ['13:00', '15:00'],
  evening: ['17:15', '20:30']
};
facultySelect?.addEventListener('change', function () {
  const codeInput = document.getElementById('course-code');
  codeInput.value = '...';
  fetch('/courses/next-code?faculty=' + encodeURIComponent(this.value), {headers: {'Accept':'application/json'}})
    .then(response => response.ok ? response.json() : Promise.reject())
    .then(data => { codeInput.value = data.code; })
    .catch(() => { codeInput.value = ''; });
  majorSelect.innerHTML = '<option value="">- {{ __('ជ្រើសរើសជំនាញ') }} -</option>';
  (majorGroups[this.value] || []).forEach(function (major) {
    const option = document.createElement('option');
    option.value = major;
    option.textContent = major;
    majorSelect.appendChild(option);
  });
});
shiftSelect?.addEventListener('change', function () {
  const times = shiftTimes[this.value];
  if (times) {
    startTimeInput.value = times[0];
    endTimeInput.value = times[1];
  }
});
</script>
@endpush
@endsection
