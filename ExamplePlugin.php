<?php

namespace Plugins\Example;

use App\Models\Role;
use App\Services\PluginManager;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Plugins\Plugin as BasePlugin;
use Throwable;

class ExamplePlugin extends BasePlugin
{
    public function getName(): string
    {
        return 'example';
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }

    public function getSlug(): string
    {
        return 'example';
    }

    public function getDescription(): ?string
    {
        return 'StuPoint 示例插件，展示插件系统的所有功能接口';
    }

    public function getAuthor(): ?string
    {
        return 'StuPoint';
    }

    /**
     * Define permissions this plugin provides.
     */
    public function getPermissions(): array
    {
        return [
            [
                'name' => '发布公告',
                'slug' => 'publish_notice',
                'description' => '创建和发布公告',
            ],
            [
                'name' => '管理公告',
                'slug' => 'manage_notice',
                'description' => '编辑、删除和置顶公告',
            ],
        ];
    }

    /**
     * Called when the plugin is booted (app startup).
     * Register routes, share data, set up hooks here.
     */
    public function boot(PluginManager $manager): void
    {
        // Register a custom hook for other plugins to extend
        $manager->addHook('plugins.booted', function () {
            if ($this->canManageRoles()) {
                Role::firstOrCreate(
                    ['slug' => 'notice_publisher'],
                    [
                        'name' => '公告发布员',
                        'description' => '可以发布公告的用户',
                        'is_system' => false,
                        'level' => 50,
                    ]
                );
            }
        });

        // Register routes
        $this->loadRoutes();
    }

    /**
     * Load plugin routes.
     */
    protected function loadRoutes(): void
    {
        Route::middleware(['web', 'auth', 'verified'])
            ->prefix('notices')
            ->name('notices.')
            ->group(function () {
                // Public: anyone can view notices
                Route::get('/', [ExampleController::class, 'index'])->name('index');
                Route::get('/{id}', [ExampleController::class, 'show'])->name('show');

                // Protected: only publishers can manage
                Route::middleware(['permission:example'])->group(function () {
                    Route::get('/create', [ExampleController::class, 'create'])->name('create');
                    Route::post('/', [ExampleController::class, 'store'])->name('store');
                    Route::put('/{id}', [ExampleController::class, 'update'])->name('update');
                    Route::delete('/{id}', [ExampleController::class, 'destroy'])->name('destroy');
                });
            });
    }

    protected function canManageRoles(): bool
    {
        if (! file_exists(storage_path('installed'))) {
            return false;
        }

        try {
            return Schema::hasTable('roles');
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * Called when the plugin is installed for the first time.
     * Use this to run migrations, seed data, etc.
     */
    public function install(): void
    {
        if (! Schema::hasTable('notices')) {
            \Schema::create('notices', function ($table) {
                $table->id();
                $table->string('title');
                $table->text('content')->nullable();
                $table->foreignId('author_id')->constrained('users')->cascadeOnDelete();
                $table->enum('status', ['draft', 'published', 'archived'])->default('draft');
                $table->boolean('is_pinned')->default(false);
                $table->timestamp('published_at')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Called when the plugin is enabled.
     */
    public function enable(): void
    {
        //
    }

    /**
     * Called when the plugin is disabled.
     */
    public function disable(): void
    {
        //
    }

    /**
     * Called when the plugin is uninstalled.
     * Clean up data, drop tables, etc.
     */
    public function uninstall(): void
    {
        if (Schema::hasTable('notices')) {
            Schema::dropIfExists('notices');
        }
    }
}
