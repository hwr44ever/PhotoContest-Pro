<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
 Schema::create('users',function(Blueprint $t){$t->id();$t->string('name');$t->string('email')->unique();$t->string('password');$t->string('role')->default('administrator');$t->rememberToken();$t->timestamps();});
 Schema::create('identities',function(Blueprint $t){$t->id();$t->string('email')->unique();$t->timestamp('verified_at')->nullable();$t->timestamps();});
 Schema::create('email_tokens',function(Blueprint $t){$t->id();$t->foreignId('identity_id')->constrained()->cascadeOnDelete();$t->string('digest',64)->unique();$t->timestamp('expires_at');$t->timestamp('used_at')->nullable();$t->timestamps();});
 Schema::create('settings',function(Blueprint $t){$t->string('key')->primary();$t->text('value')->nullable();});
 Schema::create('contests',function(Blueprint $t){$t->id();$t->string('title');$t->string('slug')->unique();$t->text('description');$t->text('rules');$t->string('category')->nullable();$t->string('banner')->nullable();foreach(['submission_start','submission_end','voting_start','voting_end','publication_at'] as $c)$t->dateTime($c);$t->unsignedTinyInteger('submission_limit')->default(10);$t->boolean('featured')->default(false);$t->string('status')->default('draft')->index();$t->timestamp('published_at')->nullable();$t->timestamps();});
 Schema::create('photos',function(Blueprint $t){$t->id();$t->foreignId('contest_id')->constrained();$t->foreignId('identity_id')->constrained();$t->string('name');$t->string('title');$t->string('slug');$t->text('description')->nullable();$t->string('category')->nullable();$t->string('original');$t->string('image')->nullable();$t->string('thumbnail')->nullable();$t->string('sha256',64);$t->string('status')->default('pending')->index();$t->string('moderation')->default('pending');$t->json('moderation_result')->nullable();$t->text('reason')->nullable();$t->boolean('slot_restored')->default(false);$t->boolean('featured')->default(false);$t->timestamp('approved_at')->nullable();$t->timestamps();$t->unique(['contest_id','sha256']);$t->unique(['contest_id','slug']);$t->index(['contest_id','identity_id','slot_restored']);});
 Schema::create('votes',function(Blueprint $t){$t->id();$t->foreignId('photo_id')->constrained();$t->foreignId('identity_id')->constrained();$t->boolean('valid')->default(true);$t->boolean('suspicious')->default(false);$t->string('network_hash',64)->nullable()->index();$t->timestamps();$t->unique(['photo_id','identity_id']);$t->index(['photo_id','valid']);});
 Schema::create('results',function(Blueprint $t){$t->id();$t->foreignId('contest_id')->constrained();$t->foreignId('photo_id')->constrained();$t->unsignedInteger('rank');$t->unsignedBigInteger('votes');$t->timestamps();$t->unique(['contest_id','photo_id']);});
 Schema::create('reports',function(Blueprint $t){$t->id();$t->foreignId('photo_id')->constrained();$t->text('reason');$t->string('status')->default('open');$t->timestamps();});
 Schema::create('audit_logs',function(Blueprint $t){$t->id();$t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();$t->string('action');$t->json('details')->nullable();$t->timestamp('created_at');});
 Schema::create('traffic_totals',function(Blueprint $t){$t->string('scope')->primary();$t->unsignedBigInteger('views')->default(0);$t->unsignedBigInteger('unique_visitors')->default(0);$t->unsignedBigInteger('shares')->default(0);});
 Schema::create('traffic_daily',function(Blueprint $t){$t->string('scope');$t->date('day');$t->unsignedBigInteger('views')->default(0);$t->primary(['scope','day']);});
 Schema::create('visitor_scopes',function(Blueprint $t){$t->string('scope');$t->string('visitor',64);$t->timestamp('last_seen')->index();$t->primary(['scope','visitor']);});
 Schema::create('sessions',function(Blueprint $t){$t->string('id')->primary();$t->foreignId('user_id')->nullable()->index();$t->string('ip_address',45)->nullable();$t->text('user_agent')->nullable();$t->longText('payload');$t->integer('last_activity')->index();});
 Schema::create('cache',function(Blueprint $t){$t->string('key')->primary();$t->mediumText('value');$t->integer('expiration');});
 Schema::create('cache_locks',function(Blueprint $t){$t->string('key')->primary();$t->string('owner');$t->integer('expiration');});
 Schema::create('jobs',function(Blueprint $t){$t->bigIncrements('id');$t->string('queue')->index();$t->longText('payload');$t->unsignedTinyInteger('attempts');$t->unsignedInteger('reserved_at')->nullable();$t->unsignedInteger('available_at');$t->unsignedInteger('created_at');});
 Schema::create('failed_jobs',function(Blueprint $t){$t->id();$t->string('uuid')->unique();$t->text('connection');$t->text('queue');$t->longText('payload');$t->longText('exception');$t->timestamp('failed_at')->useCurrent();});
 }
 public function down(): void {foreach(array_reverse(['users','identities','email_tokens','settings','contests','photos','votes','results','reports','audit_logs','traffic_totals','traffic_daily','visitor_scopes','sessions','cache','cache_locks','jobs','failed_jobs']) as $table)Schema::dropIfExists($table);}
};
