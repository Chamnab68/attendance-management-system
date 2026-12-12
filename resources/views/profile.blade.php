@extends('layouts.app')
@section('title', __('គណនី'))
@section('content')
<div class="head">
  <div><h1>{{ __('ប្រូហ្វាល់') }}</h1><p>{{ __('កែប្រែរូបភាពគណនីរបស់អ្នក') }}</p></div>
</div>

<div class="card profile-page-card">
  <div class="profile-photo-section">
    @if($user->profile_photo_url)
      <img id="profile-preview" class="profile-photo-large" src="{{ $user->profile_photo_url }}" alt="{{ $user->name }}">
    @else
      <div id="profile-preview-fallback" class="profile-photo-fallback">{{ $user->initials() }}</div>
      <img id="profile-preview" class="profile-photo-large" alt="{{ $user->name }}" style="display:none">
    @endif
  </div>
  <div class="profile-details">
    <h2>{{ $user->name }}</h2>
    <p class="muted">{{ $user->code ?: '—' }} · {{ $user->roleLabel() }}</p>
    <p>{{ $user->email }}</p>
  </div>

  <form method="post" action="/profile/photo" enctype="multipart/form-data" class="profile-upload-form">
    @csrf
    <label class="btn gold" for="profile-photo-input">{{ __('ជ្រើសរើសរូប') }}</label>
    <input id="profile-photo-input" name="photo" type="file" accept="image/jpeg,image/png,image/webp" required>
    <button class="btn" type="submit">{{ __('បញ្ចូល / ផ្លាស់ប្តូររូប') }}</button>
  </form>

  @if($user->profile_photo)
    <form method="post" action="/profile/photo" onsubmit="return confirm(@js(__('តើអ្នកចង់លុបរូបប្រូហ្វាល់មែនទេ?')))">
      @csrf
      @method('DELETE')
      <button class="btn danger" type="submit">{{ __('លុបរូបប្រូហ្វាល់') }}</button>
    </form>
  @endif
</div>
@push('scripts')
<script>
document.getElementById('profile-photo-input')?.addEventListener('change', function (event) {
  const file = event.target.files?.[0];
  if (!file) return;
  const preview = document.getElementById('profile-preview');
  const fallback = document.getElementById('profile-preview-fallback');
  preview.src = URL.createObjectURL(file);
  preview.style.display = 'block';
  if (fallback) fallback.style.display = 'none';
});
</script>
@endpush
@endsection
