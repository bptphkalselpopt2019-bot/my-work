<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Support\Authorization\PermissionCatalog;
use App\Support\Authorization\RoleCatalog;
use Illuminate\Database\Seeder;

class AuthorizationSeeder extends Seeder
{
    public function run(): void
    {
        foreach (RoleCatalog::all() as $roleData) {
            Role::query()->updateOrCreate(['slug' => $roleData['slug']], $roleData);
        }

        foreach (PermissionCatalog::all() as $permData) {
            Permission::query()->updateOrCreate(['slug' => $permData['slug']], $permData);
        }

        $permissionsBySlug = Permission::query()->pluck('id', 'slug');
        foreach (RoleCatalog::defaultPermissionSlugs() as $roleSlug => $slugs) {
            $role = Role::query()->where('slug', $roleSlug)->first();
            if (! $role) {
                continue;
            }
            $ids = collect($slugs)->map(fn ($slug) => $permissionsBySlug[$slug] ?? null)->filter()->values()->all();
            $role->permissions()->syncWithoutDetaching($ids);
        }
    }
}
