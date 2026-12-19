@extends('layout')
@section('content')<div class="panel form"><h2>Administrator sign in</h2><form method="post" action="/admin/login">@csrf<label>Email<input type="email" name="email" required autocomplete="username"></label><label>Password<input type="password" name="password" required autocomplete="current-password"></label><p></p><button>Sign in</button></form></div>@endsection
