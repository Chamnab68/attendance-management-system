@extends('layouts.app')
@section('title',__('អ្នកប្រើប្រាស់'))
@section('content')
<div class="head"><div><h1>{{ __('អ្នកប្រើប្រាស់') }}</h1><p>{{ __('គ្រប់គ្រងគណនីអ្នកគ្រប់គ្រង សាស្ត្រាចារ្យ និស្សិត និងបុគ្គលិក') }}</p></div></div>
<div class="card">
  <h2 style="margin-bottom:14px">{{ __('បង្កើតគណនីថ្មី') }}</h2>
  <form method="post" action="/users" class="form">@csrf
    <div><label>{{ __('ឈ្មោះ') }}</label><input name="name" required value="{{ old('name') }}"></div>
    <div><label>{{ __('អ៊ីមែល') }}</label><input type="email" name="email" required value="{{ old('email') }}"></div>
    <div><label>{{ __('តួនាទី') }}</label><select name="role" id="new-user-role">@foreach(\App\Models\User::ROLES as $k=>$v)<option value="{{ $k }}">{{ __('roles.'.$k) }}</option>@endforeach</select></div>
    <div><label>{{ __('អត្តលេខ') }}</label><input name="code" id="new-user-code" value="" readonly></div>
    <div><label>{{ __('ដេប៉ាតឺម៉ង់') }}</label><input name="department"></div>
    <div><label>{{ __('មហាវិទ្យាល័យ') }}</label><select name="faculty" id="new-user-faculty"><option value="">- {{ __('ជ្រើសរើសមហាវិទ្យាល័យ') }} -</option>@foreach(\App\Models\User::FACULTIES as $faculty)<option value="{{ $faculty }}">{{ $faculty }}</option>@endforeach</select></div>
    <div><label>{{ __('ជំនាញ') }}</label><select name="major" id="new-user-major"><option value="">- {{ __('ជ្រើសរើសជំនាញ') }} -</option></select></div>
    <div><label>{{ __('ពាក្យសម្ងាត់ (≥ 8)') }}</label><input type="password" name="password" required minlength="8"></div>
    <div><button class="btn">{{ __('បន្ថែម') }}</button></div>
  </form>
</div>
<div class="card">
  <form class="form" method="get" style="margin-bottom:12px">
    <div><input name="q" placeholder="{{ __('ស្វែងរកឈ្មោះ អ៊ីមែល អត្តលេខ') }}" value="{{ request('q') }}"></div>
    <div><select name="role" required onchange="this.form.submit()"><option value="" disabled @selected(!request()->filled('role'))>{{ __('ជ្រើសរើសតួនាទី') }}</option>@foreach(\App\Models\User::ROLES as $k=>$v)<option value="{{ $k }}" @selected(request('role')===$k)>{{ __('roles.'.$k) }}</option>@endforeach</select></div>
    <div><button class="btn ghost">{{ __('ស្វែងរក') }}</button></div>
  </form>
  @if($users)
    <div class="scroll"><table>
      <tr><th>{{ __('រូប') }}</th><th>{{ __('អត្តលេខ') }}</th><th>{{ __('ឈ្មោះ') }}</th><th>{{ __('អ៊ីមែល') }}</th><th>{{ __('តួនាទី') }}</th><th>{{ __('មហាវិទ្យាល័យ / ជំនាញ') }}</th><th>{{ __('ឧបករណ៍') }}</th><th></th></tr>
      @forelse($users as $x)
      <tr>
        <td>
          @if($x->profile_photo_url)
            <img class="ava ava-photo" src="{{ $x->profile_photo_url }}" alt="{{ $x->name }}">
          @else
            <div class="ava">{{ $x->initials() }}</div>
          @endif
        </td>
        <td>{{ $x->code ?? '—' }}</td><td><b>{{ $x->name }}</b></td><td>{{ $x->email }}</td><td><span class="pill">{{ $x->roleLabel() }}</span></td>
        <td><small>{{ $x->faculty ?: '—' }}<br>{{ $x->major ?: '' }}</small></td>
        <td>{{ $x->device_hash ? __('ចងរួច') : '—' }}</td>
        <td class="row">
          @if($x->device_hash)<form method="post" action="/users/{{ $x->id }}/reset-device">@csrf<button class="btn sm ghost">{{ __('កំណត់ឧបករណ៍ឡើងវិញ') }}</button></form>@endif
          @if($x->id !== auth()->id())<form method="post" action="/users/{{ $x->id }}" data-confirm="{{ __('តើអ្នកចង់លុបគណនី :name មែនទេ?', ['name' => $x->name]) }}">@csrf @method('DELETE')<button class="btn sm danger">{{ __('លុប') }}</button></form>@endif
        </td></tr>
      @empty<tr><td class="empty" colspan="8">{{ __('មិនមានគណនីត្រូវនឹងការស្វែងរក') }}</td></tr>
      @endforelse
    </table></div>
    <div class="paginate">{{ $users->links() }}</div>
  @else
    <div class="empty">{{ __('ជ្រើសរើសតួនាទី ដើម្បីបង្ហាញគណនី') }}</div>
  @endif
</div>
@push('scripts')
<script>
const roleSelect = document.getElementById('new-user-role');
const codeInput = document.getElementById('new-user-code');
const facultySelect = document.getElementById('new-user-faculty');
const majorSelect = document.getElementById('new-user-major');
const majorGroups = @json(\App\Models\User::MAJOR_GROUPS);
function loadMajors(faculty) {
  majorSelect.innerHTML = '<option value="">- {{ __('ជ្រើសរើសជំនាញ') }} -</option>';
  (majorGroups[faculty] || []).forEach(function (major) {
    const option = document.createElement('option');
    option.value = major;
    option.textContent = major;
    majorSelect.appendChild(option);
  });
}
facultySelect?.addEventListener('change', function () { loadMajors(this.value); });
function loadNextCode(role) {
  codeInput.value = '...';
  fetch('/users/next-code/' + encodeURIComponent(role), {headers: {'Accept':'application/json'}})
    .then(response => response.ok ? response.json() : Promise.reject())
    .then(data => { codeInput.value = data.code; })
    .catch(() => { codeInput.value = ''; });
}
roleSelect?.addEventListener('change', function () { loadNextCode(this.value); });
if (roleSelect) loadNextCode(roleSelect.value);
</script>
@endpush
@endsection
