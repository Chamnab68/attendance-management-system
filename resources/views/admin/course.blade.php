@extends('layouts.app')
@section('title',$course->code)
@section('content')
@php $open = $sessions->firstWhere('is_open', true); @endphp
<div class="head"><div><h1>{{ $course->code }} · {{ $course->name }}</h1><p>{{ $course->lecturer->name }} · {{ $course->room }} {{ $course->schedule }}</p></div>
  <div class="row"><a class="btn ghost" href="/reports?course_id={{ $course->id }}">{{ __('របាយការណ៍') }}</a>
  @if(auth()->user()->isAdmin())<form method="post" action="/courses/{{ $course->id }}" data-confirm="{{ __('លុបមុខវិជ្ជានេះ?') }}">@csrf @method('DELETE')<button class="btn danger">{{ __('លុប') }}</button></form>@endif</div></div>

<div class="card">
  @if($open)
    <div class="row sp"><div><span class="live">{{ __('វគ្គកំពុងបើក') }}</span><h2>{{ $open->title }}</h2></div><a class="btn gold" href="/sessions/{{ $open->id }}">{{ __('ចូលទៅអេក្រង់ QR') }}</a></div>
  @else
    <h2 style="margin-bottom:14px">{{ __('បើកវគ្គកត់វត្តមានថ្មី') }}</h2>
    <form method="post" action="/courses/{{ $course->id }}/sessions" class="form">@csrf
      <div><label>{{ __('សប្តាហ៍ទី') }}</label><select name="week_number" required>
        @for($week = 1; $week <= (int) ($course->total_weeks ?: 16); $week++)
          @php $weekSession = $sessions->firstWhere('week_number', $week); @endphp
          <option value="{{ $week }}">{{ __('សប្តាហ៍ទី') }} {{ $week }}{{ $weekSession ? ' · '.__('បានបង្កើត') : '' }}</option>
        @endfor
      </select></div>
      <div><label>{{ __('ចាត់ជាយឺតក្រោយ (នាទី)') }}</label><input type="number" name="late_after" value="15" min="0" required></div>
      <div><label>{{ __('រង្វង់ទីតាំង (ម៉ែត្រ) – ជាជម្រើស') }}</label><input type="number" name="radius" placeholder="100" id="radius"></div>
      <div><label>Latitude</label><input name="lat" id="lat" placeholder="11.5564"></div>
      <div><label>Longitude</label><input name="lng" id="lng" placeholder="104.9282"></div>
      <div><button type="button" class="btn ghost" id="here">{{ __('ប្រើទីតាំងខ្ញុំ') }}</button></div>
      <div class="full"><button class="btn gold">{{ __('បើកវគ្គ និងបង្ហាញ QR') }}</button></div>
    </form>
  @endif
</div>

<div class="grid g2" style="margin-top:18px">
  <div class="card"><h2 style="margin-bottom:8px">{{ __('និស្សិត') }} ({{ $course->students->count() }})</h2>
    <form method="get" class="row" style="margin-bottom:12px">
      <input type="text" name="student_q" value="{{ request('student_q') }}" placeholder="{{ __('ស្វែងរកឈ្មោះ អ៊ីមែល ឬអត្តលេខ') }}" style="flex:1">
      <button class="btn sm ghost">{{ __('ស្វែងរក') }}</button>
    </form>
    @if($candidates->count())
    <form method="post" action="/courses/{{ $course->id }}/enroll" id="bulk-enroll-form" style="margin-bottom:12px">@csrf
      <div class="scroll" style="max-height:260px;border:1px solid #dce3ef;border-radius:8px;margin-bottom:8px">
        @foreach($candidates as $s)
        <label style="display:flex;align-items:center;gap:8px;padding:8px;border-bottom:1px solid #edf0f5">
          <input type="checkbox" name="student_ids[]" value="{{ $s->id }}" class="bulk-student-check">
          <span><b>{{ $s->code }}</b> {{ $s->name }}</span>
        </label>
        @endforeach
      </div>
      <div class="row" style="justify-content:space-between">
        <small class="muted"><span id="selected-count">0</span>/30 {{ __('បានជ្រើស') }}</small>
        <button class="btn sm" id="bulk-enroll-button">{{ __('ចុះឈ្មោះសិស្សដែលបានជ្រើស') }}</button>
      </div>
    </form>
    <div class="paginate">{{ $candidates->links() }}</div>
    @elseif(request()->filled('student_q'))
      <div class="empty">{{ __('រកមិនឃើញនិស្សិត') }}</div>
    @else
      <div class="empty">{{ __('សូមស្វែងរកនិស្សិតមុនបន្ថែមទៅថ្នាក់') }}</div>
    @endif
    <div class="scroll"><table>
      @forelse($course->students as $s)
      <tr><td>{{ $s->code }}</td><td>{{ $s->name }}</td><td>@php $r=$course->rateFor($s->id); @endphp {{ $r===null?'—':$r.'%' }}</td>
        <td>@if(auth()->user()->isAdmin())<form method="post" action="/courses/{{ $course->id }}/students/{{ $s->id }}" data-confirm="{{ __('តើអ្នកចង់ដកនិស្សិត :name ចេញពីមុខវិជ្ជានេះមែនទេ?', ['name' => $s->name]) }}">@csrf @method('DELETE')<button class="btn sm ghost">{{ __('ដកចេញ') }}</button></form>@endif</td></tr>
      @empty<tr><td class="empty">{{ __('មិនទាន់មាននិស្សិត') }}</td></tr>@endforelse
    </table></div></div>
  <div class="card"><h2 style="margin-bottom:8px">{{ __('ប្រវត្តិវគ្គ') }}</h2>
    <div class="scroll"><table>
      @forelse($sessions as $s)
      <tr><td>{{ $s->title }}<br><small class="muted">{{ $s->starts_at->format('d/m/Y H:i') }}</small></td><td>{{ $s->present_count }}/{{ $course->students->count() }}</td><td><a class="btn sm ghost" href="/sessions/{{ $s->id }}">{{ __('មើល') }}</a></td></tr>
      @empty<tr><td class="empty">{{ __('មិនទាន់មានវគ្គ') }}</td></tr>@endforelse
    </table></div></div>
</div>
@push('scripts')
<script>
document.getElementById('here')?.addEventListener('click',function(){
  navigator.geolocation.getCurrentPosition(function(p){
    lat.value=p.coords.latitude.toFixed(7); lng.value=p.coords.longitude.toFixed(7); if(!radius.value) radius.value=100;
  },function(){alert(@json(__('មិនអាចទាញទីតាំងបាន')));});
});
const bulkChecks = document.querySelectorAll('.bulk-student-check');
const selectedCount = document.getElementById('selected-count');
const remainingSlots = {{ max(0, 30 - $course->students->count()) }};
bulkChecks.forEach(function (check) {
  check.addEventListener('change', function () {
    const selected = document.querySelectorAll('.bulk-student-check:checked');
    if (selected.length > remainingSlots) {
      this.checked = false;
      alert(@json(__('ថ្នាក់នេះនៅអាចទទួលបាន :count នាក់ទៀត', ['count' => max(0, 30 - $course->students->count())])));
    }
    if (selectedCount) selectedCount.textContent = document.querySelectorAll('.bulk-student-check:checked').length;
  });
});
document.getElementById('bulk-enroll-form')?.addEventListener('submit', function (event) {
  const selected = document.querySelectorAll('.bulk-student-check:checked');
  if (selected.length === 0) {
    event.preventDefault();
    alert(@json(__('សូមជ្រើសរើសយ៉ាងហោចណាស់មួយនាក់')));
  }
});
</script>
@endpush
@endsection
