<?php
namespace App;
use Illuminate\Support\ServiceProvider;
class AppServiceProvider extends ServiceProvider {
 public function boot(): void { \Illuminate\Pagination\Paginator::useTailwind(); }
}
