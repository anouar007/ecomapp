<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class CreateAdminUser extends Command
{
    protected $signature = 'make:admin 
                            {email=admin@speed.com : The admin email address} 
                            {password=password : The admin password}
                            {--name=Administrateur : The admin name}
                            {--super : Create a Super Admin with full access to every dashboard page}';

    protected $description = 'Create or update an admin user with full permissions and dashboard access';

    public function handle()
    {
        $email = $this->argument('email');
        $password = $this->argument('password');
        $super = (bool) $this->option('super');
        $name = $this->option('name') ?: ($super ? 'Super Administrateur' : 'Administrateur');

        // Ensure roles & permissions exist
        $limited = ['manage_products', 'manage_categories', 'manage_orders'];
        foreach ($limited as $p) {
            Permission::firstOrCreate(['name' => $p, 'guard_name' => 'web']);
        }
        $allPermissions = Permission::all();
        $superRole = Role::firstOrCreate(['name' => 'Super Admin']);
        $superRole->syncPermissions($allPermissions);
        $adminRole = Role::firstOrCreate(['name' => 'Admin']);
        $adminRole->syncPermissions($limited);
        $role = $super ? $superRole : $adminRole;

        $admin = User::where('email', $email)->first();

        if ($admin) {
            $admin->update([
                'name' => $name,
                'password' => Hash::make($password),
                'email_verified_at' => $admin->email_verified_at ?: now(),
            ]);
            $this->info("✓ Compte administrateur existant mis à jour avec succès !");
        } else {
            $admin = User::create([
                'name' => $name,
                'email' => $email,
                'password' => Hash::make($password),
                'email_verified_at' => now(),
            ]);
            $this->info("✓ Nouvel administrateur créé avec succès !");
        }

        $admin->syncRoles([$role]);
        $admin->syncPermissions($super ? $allPermissions : $limited);

        $this->table(
            ['Paramètre', 'Valeur'],
            [
                ['Nom', $admin->name],
                ['Email', $admin->email],
                ['Mot de passe', $password],
                ['Rôle', $super ? 'Super Admin (accès total)' : 'Admin (produits, catégories, commandes)'],
                ['Permissions', ($super ? $allPermissions->count() : count($limited)) . ' permissions accordées'],
                ['Connexion', url('/login')],
                ['Tableau de bord', url('/dashboard')],
            ]
        );

        return 0;
    }
}
