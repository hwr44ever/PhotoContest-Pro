<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\{PublicController as P,IdentityController as I,ParticipantController as U,AdminController as A};
Route::get('/',[P::class,'home'])->name('home');
Route::get('/gallery',[P::class,'gallery']);Route::get('/results',[P::class,'archive']);Route::get('/contest-banner/{slug}',[P::class,'contestBanner']);
Route::get('/contests/{slug}',[P::class,'gallery']);
Route::get('/contests/{contest}/photos/{slug}',[P::class,'photo'])->name('photo');
Route::get('/media/{id}/{size}',[P::class,'media'])->whereNumber('id')->whereIn('size',['thumb','full']);
Route::get('/branding/{kind}',[P::class,'branding']);
Route::post('/photos/{id}/report',[P::class,'report'])->middleware('throttle:5,10');
Route::post('/photos/{id}/share',[P::class,'share'])->middleware('throttle:20,1');
Route::view('/verify','verify');Route::post('/verify',[I::class,'request'])->middleware('throttle:5,15');
Route::get('/verify/{token}',[I::class,'confirm'])->middleware('throttle:20,1');
Route::post('/verify/{token}',[I::class,'verify'])->middleware('throttle:10,1');
Route::post('/participant/logout',[I::class,'logout']);
Route::middleware('verified.email')->group(function(){
 Route::get('/participant',[U::class,'dashboard']);
 Route::post('/contests/{id}/submit',[U::class,'submit'])->middleware('throttle:10,10');
 Route::post('/photos/{id}/vote',[U::class,'vote'])->middleware('throttle:60,1');
});
Route::view('/admin/login','admin.login')->name('login');
Route::post('/admin/login',[A::class,'login'])->middleware('throttle:5,15');
Route::prefix('admin')->middleware(['auth','admin'])->group(function(){
 Route::post('/logout',[A::class,'logout']);Route::get('/',[A::class,'index']);
 Route::get('/contests/create',[A::class,'contest']);Route::get('/contests/{id}/edit',[A::class,'contest']);Route::post('/contests/{id?}',[A::class,'saveContest']);Route::post('/contests/{id}/publish',[A::class,'publish']);
 Route::get('/photos',[A::class,'photos']);Route::get('/photos/{id}/preview',[A::class,'preview']);Route::post('/photos/{id}/review',[A::class,'review']);
 Route::get('/votes',[A::class,'votes']);Route::post('/votes/{id}',[A::class,'invalidate']);Route::get('/analytics',[A::class,'analytics']);Route::get('/export/{type}',[A::class,'export']);Route::get('/branding',[A::class,'branding']);Route::post('/branding',[A::class,'saveBranding']);Route::get('/reports',[A::class,'reports']);Route::post('/reports/{id}',[A::class,'resolve']);Route::get('/audit',[A::class,'audit']);Route::get('/participants',[A::class,'participants']);Route::get('/health',[A::class,'health']);Route::get('/users',[A::class,'users']);Route::post('/users',[A::class,'createUser']);
});
