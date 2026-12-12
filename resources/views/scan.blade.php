@extends('layouts.app')
@section('title',__('កត់វត្តមាន'))
@section('content')
<div class="scanbox">
  <div class="head" style="display:block"><h1>{{ __('កត់វត្តមាន') }}</h1><p>{{ __('ស្កែន QR ពីអេក្រង់សាស្ត្រាចារ្យ ឬបញ្ចូលកូដ ៦ ខ្ទង់') }}</p></div>
  @if(!$session)
    <div class="card"><div class="empty">{{ __('មិនបានជ្រើសរើសវគ្គ។ សូមស្កែន QR Code នៅក្នុងថ្នាក់ ឬចុចពី') }} <a href="/dashboard">{{ __('ទំព័រដើម') }}</a>.</div></div>
  @else
    <form class="card" method="post" action="/scan" id="f" style="display:grid;gap:16px">
      @csrf
      <input type="hidden" name="session_id" value="{{ $session->id }}">
      <input type="hidden" name="lat" id="lat"><input type="hidden" name="lng" id="lng"><input type="hidden" name="fp" id="fp">
      <div><span class="pill">{{ $session->course->code }}</span><h2 style="margin-top:6px">{{ $session->course->name }}</h2><span class="muted">{{ $session->title }}</span></div>
      <div><label for="code">{{ __('កូដ ៦ ខ្ទង់') }}</label>
        <input id="code" class="codein" name="code" inputmode="numeric" maxlength="6" pattern="\d{6}" value="{{ old('code', $code) }}" required autocomplete="one-time-code"></div>
      <div class="muted" id="geo" style="font-size:.85rem">{{ __('កំពុងស្នើសុំទីតាំង…') }}</div>
      <button class="btn gold" style="justify-content:center">{{ __('បញ្ជាក់វត្តមាន') }}</button>
    </form>
  @endif
</div>
@endsection
@push('scripts')
<script>
(function(){
  var g=document.getElementById('geo'); if(!g) return;
  var raw=[navigator.userAgent,screen.width+'x'+screen.height,screen.colorDepth,navigator.language,Intl.DateTimeFormat().resolvedOptions().timeZone,navigator.hardwareConcurrency||''].join('|');
  var h=0; for(var i=0;i<raw.length;i++){h=((h<<5)-h)+raw.charCodeAt(i);h|=0;}
  var fp=localStorage.getItem('bfp'); if(!fp){fp=Math.random().toString(36).slice(2)+Date.now().toString(36);localStorage.setItem('bfp',fp);}
  document.getElementById('fp').value=fp+'.'+h;
  if(navigator.geolocation){navigator.geolocation.getCurrentPosition(function(p){
    document.getElementById('lat').value=p.coords.latitude;document.getElementById('lng').value=p.coords.longitude;g.textContent=@json(__('បានកំណត់ទីតាំងរួចរាល់ ✓'));
  },function(){g.textContent=@json(__('មិនអាចទាញទីតាំងបាន (ប្រសិនបើថ្នាក់តម្រូវ សូមអនុញ្ញាត Location)'));},{enableHighAccuracy:true,timeout:10000});}
  else g.textContent='';
})();
</script>
@endpush
