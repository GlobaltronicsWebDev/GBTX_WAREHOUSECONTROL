# Enabling Assemblies Feature

## Problem
The "Assemblies" menu item was not appearing in the Operations → Inventory section.

## Root Cause
The assembly feature is controlled by the `ASSEMBLY_ENABLED` environment variable, which defaults to `false`.

The menu item in [resources/views/layouts/operations-dashboard.blade.php](C:/Users/marke/GBTX_WAREHOUSECONTROL/resources/views/layouts/operations-dashboard.blade.php) only shows when:
```blade
@if (config('assembly.enabled'))
    <a href="{{ route('admin.assemblies.index') }}">Assemblies</a>
@endif
```

## Solution

### Step 1: Update Your .env File
Add this line to your `.env` file (located in the project root):

```env
ASSEMBLY_ENABLED=true
```

### Step 2: Clear Configuration Cache (Optional but Recommended)
If you're running in production or have caching enabled, run:

```bash
php artisan config:clear
```

### Step 3: Reload Your Browser
Refresh the page - the "Assemblies" menu item should now appear under Operations → Inventory

## Verification

1. Navigate to Operations → Inventory in the sidebar
2. You should now see:
   - Dashboard
   - Inventory List
   - **Assemblies** ← New!

## Configuration Files

- **config/assembly.php** - Reads the environment variable
- **.env.example** - Template showing the default configuration
- **.env** - Your local configuration (not committed to git)

## What is the Assemblies Feature?

The Assemblies module allows you to:
- Create assemblies by combining multiple inventory items
- Track finished goods assembled from component parts
- Manage assembly stock in and stock out transactions
- Generate PDF reports of assemblies
- Audit assembly operations

## Related Routes

When enabled, the following routes become available:

```
GET    /admin/assemblies              # List all assemblies
GET    /admin/assemblies/create       # Create new assembly
POST   /admin/assemblies              # Store assembly
GET    /admin/assemblies/{id}         # View assembly details
GET    /admin/assemblies/{id}/edit    # Edit assembly
PUT    /admin/assemblies/{id}         # Update assembly
POST   /admin/assemblies/{id}/release # Release assembly
GET    /admin/assemblies/{id}/pdf     # Download PDF
DELETE /admin/assemblies/selected     # Delete selected assemblies
```

## Troubleshooting

### Assemblies still not showing
1. Make sure `ASSEMBLY_ENABLED=true` is in your `.env` file
2. Restart your PHP development server
3. Clear browser cache (Ctrl+Shift+Delete or Cmd+Shift+Delete)
4. Run `php artisan config:clear`

### Error accessing Assemblies page
- Check that the assembly migrations have been run
- Run `php artisan migrate` if needed
- Verify you have proper permissions to access the admin panel

## Related Documentation

- [config/assembly.php](C:/Users/marke/GBTX_WAREHOUSECONTROL/config/assembly.php)
- [app/Http/Controllers/Admin/AssemblyController.php](C:/Users/marke/GBTX_WAREHOUSECONTROL/app/Http/Controllers/Admin/AssemblyController.php)
- [app/Models/Assembly.php](C:/Users/marke/GBTX_WAREHOUSECONTROL/app/Models/Assembly.php)

