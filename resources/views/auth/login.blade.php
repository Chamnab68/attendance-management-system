<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ __('ចូលប្រព័ន្ធ · BELTEI Attendance') }}</title>
<link href="https://fonts.googleapis.com/css2?family=Kantumruy+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<div class="login">
  <section class="art">
    <div class="brand"><img class="logo" src="{{ asset('images/beltei-logo.png') }}" alt="BELTEI International University"><div><b>BELTEI International University</b><small>Attendance Management System</small></div></div>
    <div style="position:relative;z-index:1">
      <h1>{{ __('កត់វត្តមាន ឲ្យលឿន ច្បាស់ និងមិនអាចក្លែងបាន') }}</h1>
      <p>{{ __('QR Code ដែលផ្លាស់ប្តូរគ្រប់ ៣០ វិនាទី ការត្រួតពិនិត្យទីតាំង និងឧបករណ៍ ជំនួសការចុះហត្ថលេខាលើក្រដាស។') }}</p>
    </div>
    <small style="color:#8ea5cb">Laravel · MySQL · Bachelor Thesis Project</small>
  </section>
  <section class="pane">
    <form method="post" action="/language" class="language-switch login-language">@csrf<input type="hidden" name="return_to" value="{{ request()->getRequestUri() }}">
      <label for="login-locale" class="sr-only">{{ __('ជ្រើសរើសភាសា') }}</label>
      <img class="language-flag" src="{{ asset('images/flags/'.(app()->getLocale() === 'en' ? 'en' : 'kh').'.png') }}" alt="">
      <select id="login-locale" name="locale" onchange="this.form.submit()" aria-label="{{ __('ជ្រើសរើសភាសា') }}">
        <option value="km" @selected(app()->getLocale() === 'km')>ខ្មែរ</option>
        <option value="en" @selected(app()->getLocale() === 'en')>English</option>
      </select>
    </form>
    <form method="post" action="/login">
      @csrf
      <div><h1>{{ __('ចូលប្រើប្រាស់') }}</h1><p class="muted" style="margin:4px 0 0">{{ __('បញ្ចូលអ៊ីមែល និងពាក្យសម្ងាត់របស់អ្នក') }}</p></div>
      @if($errors->any())<div class="alert err" style="margin:0" role="alert">{{ $errors->first() }}</div>@endif
      <div><label for="email">{{ __('អ៊ីមែល') }}</label><input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"></div>
      <div><label for="password">{{ __('ពាក្យសម្ងាត់') }}</label><input id="password" type="password" name="password" required autocomplete="current-password"></div>
      <label style="display:flex;gap:8px;align-items:center;font-weight:500;margin:0"><input type="checkbox" name="remember" value="1" style="width:auto"> {{ __('ចងចាំខ្ញុំ') }}</label>
      <button class="btn gold" type="submit" style="justify-content:center">{{ __('ចូលប្រព័ន្ធ') }}</button>
      <div class="demo"><b>{{ __('គណនីសាកល្បង') }}</b> ({{ __('ពាក្យសម្ងាត់') }} <code>password</code>)<br>admin@beltei.edu.kh · lecturer@beltei.edu.kh · student1@beltei.edu.kh · staff@beltei.edu.kh</div>
    </form>
  </section>
</div>
</body>
</html>
