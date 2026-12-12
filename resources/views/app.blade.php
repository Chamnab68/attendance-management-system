<!doctype html>
<html lang="km">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="theme-color" content="#10284a">
  <title>BELTEI Attendance</title>
  <link rel="manifest" href="/manifest.webmanifest">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Kantumruy+Pro:wght@400;500;600;700&display=swap" rel="stylesheet">
  @if (file_exists(public_path('hot')))
    @php
      $viteUrl = rtrim(trim(file_get_contents(public_path('hot'))), '/');
    @endphp
    <script type="module">
      import RefreshRuntime from "{{ $viteUrl }}/@react-refresh";
      RefreshRuntime.injectIntoGlobalHook(window);
      window.$RefreshReg$ = () => {};
      window.$RefreshSig$ = () => (type) => type;
      window.__vite_plugin_react_preamble_installed__ = true;
    </script>
  @endif
  @vite(['resources/css/app.css', 'resources/js/student/main.jsx'])
</head>
<body>
  <div id="student-app"></div>
</body>
</html>
