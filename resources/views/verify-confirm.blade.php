@extends('layout')
@section('content')<div class="panel form"><h2>Confirm email verification</h2><p>Continue to establish your participant session.</p><form method="post" action="/verify/{{$token}}">@csrf<button>Confirm email</button></form></div>@endsection
