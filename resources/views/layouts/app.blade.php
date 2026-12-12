<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title', __('ប្រព័ន្ធគ្រប់គ្រងវត្តមាន')) · AMS</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Kantumruy+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
@php
  $u = auth()->user();
  $icons = [
    'home'=>'<path d="M3 11l9-8 9 8v9a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/>',
    'scan'=>'<path d="M4 8V5a1 1 0 0 1 1-1h3M16 4h3a1 1 0 0 1 1 1v3M20 16v3a1 1 0 0 1-1 1h-3M8 20H5a1 1 0 0 1-1-1v-3M4 12h16"/>',
    'book'=>'<path d="M4 5a2 2 0 0 1 2-2h13v16H6a2 2 0 0 0-2 2zM4 19V5"/>',
    'chart'=>'<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
    'mail'=>'<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>',
    'clock'=>'<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
    'users'=>'<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0M16 4.5a3.5 3.5 0 0 1 0 7M21.5 20a6.5 6.5 0 0 0-4-6"/>',
    'shield'=>'<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/>',
  ];
  $nav = [['/dashboard','home',__('ទំព័រដើម')]];
  if ($u->isStudent()) { $nav[] = ['/scan','scan',__('កត់វត្តមាន')]; $nav[] = ['/courses','book',__('មុខវិជ្ជារបស់ខ្ញុំ')]; $nav[] = ['/leaves','mail',__('សុំច្បាប់')]; }
  else {
    $nav[] = ['/courses','book',$u->isAdmin() ? __('មុខវិជ្ជា') : (($u->isDean() || $u->isViceDean()) ? __('ថ្នាក់/មហាវិទ្យាល័យ') : __('ថ្នាក់របស់ខ្ញុំ'))];
    if ($u->isAdmin() || $u->isLecturer() || $u->isDean() || $u->isViceDean()) { $nav[] = ['/reports','chart',__('របាយការណ៍')]; }
    $nav[] = ['/staff-attendance','clock',__('ម៉ោងចូល-ចេញ')];
    $nav[] = ['/leaves','mail', $u->isStudent() ? __('សុំច្បាប់') : __('ច្បាប់')];
    if ($u->isAdmin()) { $nav[] = ['/users','users',__('អ្នកប្រើប្រាស់')]; $nav[] = ['/audit','shield',__('កំណត់ត្រាសុវត្ថិភាព')]; }
  }
  if ($u->role === 'staff') { $nav = [['/dashboard','home',__('ទំព័រដើម')],['/staff-attendance','clock',__('ម៉ោងចូល-ចេញ')],['/leaves','mail',__('សុំច្បាប់')]]; }
@endphp
<div class="shell">
  <aside class="rail">
    <div class="brand"><img class="logo" src="{{ asset('images/beltei-logo.png') }}" alt="BELTEI International University"><div><b>BELTEI</b><small>{{ __('ប្រព័ន្ធគ្រប់គ្រងវត្តមាន') }}</small></div></div>
    @foreach($nav as [$href,$ic,$label])
      <a class="nav {{ request()->is(ltrim($href,'/').'*') ? 'on' : '' }}" href="{{ $href }}">
        <svg viewBox="0 0 24 24">{!! $icons[$ic] !!}</svg><span>{{ $label }}</span>
      </a>
    @endforeach
    <div class="me">
      <a href="/profile" class="profile-link" title="{{ __('កែប្រែរូបប្រូហ្វាល់') }}">
        @if($u->profile_photo_url)
          <img class="ava ava-photo" src="{{ $u->profile_photo_url }}" alt="{{ $u->name }}">
        @else
          <div class="ava">{{ $u->initials() }}</div>
        @endif
      </a>
      <a href="/profile" style="color:inherit;text-decoration:none"><b style="font-size:.9rem">{{ \Illuminate\Support\Str::limit($u->name, 16) }}</b><small>{{ __($u->roleLabel()) }}</small></a>
      <form method="post" action="/logout">@csrf<button type="submit">{{ __('ចាកចេញ') }}</button></form>
    </div>
  </aside>
  <main class="main">
    <header class="topbar">
      <form method="post" action="/language" class="language-switch">@csrf<input type="hidden" name="return_to" value="{{ request()->getRequestUri() }}">
        <label for="app-locale" class="sr-only">{{ __('ជ្រើសរើសភាសា') }}</label>
        <img class="language-flag" src="{{ asset('images/flags/'.(app()->getLocale() === 'en' ? 'en' : 'kh').'.png') }}" alt="">
        <select id="app-locale" name="locale" onchange="this.form.submit()" aria-label="{{ __('ជ្រើសរើសភាសា') }}">
          <option value="km" @selected(app()->getLocale() === 'km')>ខ្មែរ</option>
          <option value="en" @selected(app()->getLocale() === 'en')>English</option>
        </select>
      </form>
    </header>
    <div class="main-content">
      @if(session('ok'))<div class="alert ok" role="status">{{ session('ok') }}</div>@endif
      @if($errors->any())<div class="alert err" role="alert">{{ $errors->first() }}</div>@endif
      @yield('content')
    </div>
  </main>
</div>
<script>
document.addEventListener('submit', function (event) {
  const message = event.target.dataset.confirm;
  if (message && !window.confirm(message)) {
    event.preventDefault();
  }
}, true);
</script>
@stack('scripts')
</body>
</html>
