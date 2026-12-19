@extends('admin.layout')
@section('admin')<h2>System health</h2><div class="stats">@foreach($health as $label=>$value)<div class="stat"><strong>{{$value}}</strong><small>{{$label}}</small></div>@endforeach</div><p class="muted">Queue counts are a snapshot, not proof that a worker is running. Monitor service status and logs on the server.</p>@endsection
