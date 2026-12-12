@extends('layouts.app')
@section('title',__('សុំច្បាប់'))
@section('content')
@php
$u = auth()->user();
$reviewer = $u->isAdmin() || $u->isLecturer() || $u->isDean() || $u->isViceDean();
@endphp
<div class="head"><div><h1>{{ $reviewer ? __('សំណើច្បាប់') : __('សុំច្បាប់') }}</h1><p>{{ __('ច្បាប់ដែលបានអនុម័តនឹងកត់ជា «ច្បាប់» មិនមែនអវត្តមានទេ') }}</p></div></div>
@unless($u->isAdmin())
<div class="card"><h2 style="margin-bottom:14px">{{ __('ផ្ញើសំណើថ្មី') }}</h2>
  <form method="post" action="/leaves" class="form">@csrf
    @if($u->isStudent())<div><label>{{ __('មុខវិជ្ជា') }}</label><select name="course_id" required>@foreach($courses as $c)<option value="{{ $c->id }}">{{ $c->code }} · {{ $c->name }}</option>@endforeach</select></div>@endif
    <div><label>{{ __('ចាប់ពីថ្ងៃ') }}</label><input type="date" name="date_from" required></div>
    <div><label>{{ __('ដល់ថ្ងៃ') }}</label><input type="date" name="date_to" required></div>
    <div class="full"><label>{{ __('មូលហេតុ') }}</label><textarea name="reason" rows="2" required></textarea></div>
    <div><button class="btn">{{ __('ផ្ញើសំណើ') }}</button></div>
  </form></div>
@endunless
<div class="card"><div class="scroll"><table>
  <tr><th>{{ __('អ្នកស្នើ') }}</th><th>{{ __('មុខវិជ្ជា') }}</th><th>{{ __('កាលបរិច្ឆេទ') }}</th><th>{{ __('មូលហេតុ') }}</th><th>{{ __('ស្ថានភាព') }}</th><th></th></tr>
  @forelse($leaves as $l)
  <tr><td><b>{{ $l->user->name }}</b></td><td>{{ $l->course->code ?? '—' }}</td><td>{{ $l->date_from->format('d/m') }} – {{ $l->date_to->format('d/m/Y') }}</td><td style="max-width:260px">{{ $l->reason }}</td>
    <td><span class="pill {{ $l->status }}">{{ __(['pending'=>'រង់ចាំ','pending_admin'=>'បានបញ្ជូនទៅអ្នកគ្រប់គ្រង','approved'=>'អនុម័ត','rejected'=>'បដិសេធ'][$l->status] ?? $l->status) }}</span></td>
    <td>
      @php
        $duration = (int) $l->date_from->diffInDays($l->date_to) + 1;
        $canReview = $l->status === 'pending'
          && (($u->isDean() || $u->isViceDean()) && $duration <= 2)
          || ($u->isLecturer() && $l->course?->lecturer_id === $u->id && $duration <= 2)
          || ($u->isAdmin());
        $canReview = $canReview || ($u->isAdmin() && $l->status === 'pending_admin');
      @endphp
      @if($canReview)
      <form method="post" action="/leaves/{{ $l->id }}/review" class="row" data-confirm="{{ __('តើអ្នកចង់រក្សាទុកការសម្រេចសម្រាប់សំណើនេះមែនទេ?') }}">@csrf
        <button name="decision" value="approved" class="btn sm">{{ __('អនុម័ត') }}</button>
        <button name="decision" value="rejected" class="btn sm ghost">{{ __('បដិសេធ') }}</button>
      </form>
      @endif
    </td></tr>
  @empty<tr><td colspan="6" class="empty">{{ __('មិនទាន់មានសំណើ') }}</td></tr>@endforelse
</table></div></div>
@endsection
