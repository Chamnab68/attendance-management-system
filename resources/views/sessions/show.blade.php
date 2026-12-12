@extends('layouts.app')
@section('title',$session->title)
@section('content')
@php
  $c = $session->course;
  $statusLabels = [
    'present' => __('វត្តមាន'),
    'absent' => __('អវត្តមាន'),
    'late' => __('យឺត'),
    'permission' => __('ច្បាប់'),
  ];
  $statusMarks = ['present' => '✓', 'absent' => '×', 'late' => '◷', 'permission' => 'L'];
@endphp
<div class="head"><div><h1>{{ $c->code }} · {{ $session->title }}</h1><p>{{ $c->name }} · {{ $session->starts_at->format('d/m/Y H:i') }}</p></div>
  <div class="row"><a class="btn ghost" href="/courses/{{ $c->id }}">{{ __('ត្រឡប់') }}</a>
  @if($session->is_open)<form method="post" action="/sessions/{{ $session->id }}/close" onsubmit="return confirm(@json(__('បិទវគ្គ? អ្នកមិនទាន់កត់នឹងត្រូវកត់ជាអវត្តមាន')))">@csrf<button class="btn danger">{{ __('បិទវគ្គ') }}</button></form>@endif</div></div>

<div class="board">
  @if($session->is_open)
  <div class="qrbox">
    <div class="ring"><svg width="54" height="54" viewBox="0 0 54 54"><circle cx="27" cy="27" r="23" fill="none" stroke="rgba(255,255,255,.18)" stroke-width="5"/><circle id="arc" cx="27" cy="27" r="23" fill="none" stroke="#e9a820" stroke-width="5" stroke-linecap="round" stroke-dasharray="144.5" stroke-dashoffset="0"/></svg><span id="left">{{ \App\Models\AttendanceSession::step() }}</span></div>
    <div class="qr" id="qr"></div>
    <div class="digits" id="code">––– –––</div>
    <small style="color:#9fb3d3">{{ __('ស្កែន ឬបញ្ចូលកូដនេះ · ផ្លាស់ប្តូរគ្រប់ ') }}{{ \App\Models\AttendanceSession::step() }} {{ __('វិនាទី') }}</small>
    <small style="color:#e9a820">{{ __('វគ្គផុតពេល') }}: {{ $session->ends_at->format('d/m/Y H:i') }}</small>
  </div>
  @endif
  <div class="card" style="{{ $session->is_open ? '' : 'grid-column:1/-1' }}">
    <div class="row sp attendance-heading">
      <div><h2>{{ __('វត្តមាននិស្សិត') }}</h2><span class="muted">{{ $c->code }} · {{ $session->starts_at->format('d/m/Y') }}</span></div>
      <div class="row">
        @if($session->is_open)<span class="live">{{ __('ផ្ទាល់ · ') }}<span id="cnt">0</span>/{{ $c->students->count() }}</span>@else<span class="pill">{{ __('បានបិទ') }}</span>@endif
        @if($c->students->isNotEmpty())
          <form method="post" action="/sessions/{{ $session->id }}/mark-all-present" onsubmit="return confirm(@json(__('តើអ្នកចង់កត់វត្តមានជូននិស្សិតទាំងអស់មែនទេ?')))">
            @csrf
            <button type="submit" class="btn gold">{{ __('កត់វត្តមានជូននិស្សិតទាំងអស់') }}</button>
          </form>
        @endif
      </div>
    </div>
    <div class="scroll">
      <table class="attendance-table">
        <thead>
          <tr>
            <th>{{ __('និស្សិត') }}</th>
            <th>{{ __('អត្តលេខ') }}</th>
            <th>{{ __('ម៉ោងចុះវត្តមាន') }}</th>
            @foreach($statusLabels as $label)<th class="attendance-status-heading">{{ $label }}</th>@endforeach
          </tr>
        </thead>
        <tbody>
          @forelse($c->students as $s)
            @php $r = $records->get($s->id); @endphp
            <tr class="attendance-row status-{{ $r?->status ?? 'none' }}" data-id="{{ $s->id }}">
              <td><div class="student-cell">
                @if($s->profile_photo_url)<img class="ava ava-photo" src="{{ $s->profile_photo_url }}" alt="{{ $s->name }}">@else<div class="ava">{{ $s->initials() }}</div>@endif
                <b>{{ $s->name }}</b>
              </div></td>
              <td>{{ $s->code ?? '—' }}</td>
              <td class="attendance-time">{{ $r && $r->checked_at ? $r->checked_at->format('d/m/Y H:i') : '—' }}</td>
              @foreach($statusLabels as $status => $label)
                <td class="attendance-action-cell">
                  <form method="post" action="/sessions/{{ $session->id }}/mark" class="attendance-mark-form">
                    @csrf
                    <input type="hidden" name="user_id" value="{{ $s->id }}">
                    <button type="submit" name="status" value="{{ $status }}" data-status="{{ $status }}"
                      class="attendance-mark status-{{ $status }} {{ $r?->status === $status ? 'selected' : '' }}"
                      title="{{ $label }}"
                      aria-label="{{ __('កំណត់ស្ថានភាព :status ជូន :name', ['status' => $label, 'name' => $s->name]) }}">{{ $statusMarks[$status] }}</button>
                  </form>
                </td>
              @endforeach
            </tr>
          @empty
            <tr><td class="empty" colspan="7">{{ __('មិនទាន់មាននិស្សិត') }}</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    <p class="muted" style="font-size:.85rem;margin:14px 0 0">{{ __('ការកែវត្តមានដោយដៃត្រូវបានកត់ត្រាក្នុងកំណត់ត្រាសុវត្ថិភាព។') }}</p>
  </div>
</div>
@if($session->is_open)
@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
(function(){
  var qr=new QRCode(document.getElementById('qr'),{text:'init',width:260,height:260,correctLevel:QRCode.CorrectLevel.M});
  var last='',left={{ \App\Models\AttendanceSession::step() }},step={{ \App\Models\AttendanceSession::step() }};
  function tick(){ left=Math.max(0,left-1); document.getElementById('left').textContent=left;
    document.getElementById('arc').style.strokeDashoffset=144.5*(1-left/step); if(left<=0) poll(); }
  function poll(){
    fetch('/sessions/{{ $session->id }}/feed',{headers:{'Accept':'application/json'}}).then(r=>r.json()).then(function(d){
      if(!d.open){location.reload();return;}
      step=d.step; left=d.left;
      if(d.code!==last){last=d.code;qr.clear();qr.makeCode(d.url);document.getElementById('code').textContent=d.code.slice(0,3)+' '+d.code.slice(3);}
      var n=0;
      d.rows.forEach(function(x){ var el=document.querySelector('.attendance-row[data-id="'+x.id+'"]'); if(!el)return;
        el.className='attendance-row status-'+x.status; el.querySelector('.attendance-time').textContent=x.time||'—';
        el.querySelectorAll('.attendance-mark').forEach(function(button){button.classList.toggle('selected',button.dataset.status===x.status);});
        if(x.status==='present'||x.status==='late') n++; });
      document.getElementById('cnt').textContent=n;
    }).catch(function(){});
  }
  poll(); setInterval(tick,1000); setInterval(poll,4000);
})();
</script>
@endpush
@endif
@endsection
