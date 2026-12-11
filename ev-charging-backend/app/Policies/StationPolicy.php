<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\Station;

class StationPolicy
{
    /**
     * Determine if the admin can view any stations.
     * - Root and Super Admin: can view all stations
     * - White Label Admin: can view only their own stations
     */
    public function viewAny(Admin $admin): bool
    {
        // All authenticated admins can access the station list
        // Filtering happens in the service layer
        return in_array($admin->role, ['root', 'super_admin', 'wl_admin']);
    }

    /**
     * Determine if the admin can view the station.
     * - Root and Super Admin: can view any station
     * - White Label Admin: can only view their own stations
     */
    public function view(Admin $admin, Station $station): bool
    {
        // Root and Super Admin can view any station
        if (in_array($admin->role, ['root', 'super_admin'])) {
            return true;
        }

        // White Label Admin can only view their own stations
        if ($admin->role === 'wl_admin') {
            return $station->admin_id === $admin->id;
        }

        return false;
    }

    /**
     * Determine if the admin can create stations.
     * All admin types can create stations
     */
    public function create(Admin $admin): bool
    {
        return in_array($admin->role, ['root', 'super_admin', 'wl_admin']);
    }

    /**
     * Determine if the admin can update the station.
     * - Root and Super Admin: can update any station
     * - White Label Admin: can only update their own stations
     */
    public function update(Admin $admin, Station $station): bool
    {
        // Root and Super Admin can update any station
        if (in_array($admin->role, ['root', 'super_admin'])) {
            return true;
        }

        // White Label Admin can only update their own stations
        if ($admin->role === 'wl_admin') {
            return $station->admin_id === $admin->id;
        }

        return false;
    }

    /**
     * Determine if the admin can delete the station.
     * - Root and Super Admin: can delete any station
     * - White Label Admin: can only delete their own stations
     */
    public function delete(Admin $admin, Station $station): bool
    {
        // Root and Super Admin can delete any station
        if (in_array($admin->role, ['root', 'super_admin'])) {
            return true;
        }

        // White Label Admin can only delete their own stations
        if ($admin->role === 'wl_admin') {
            return $station->admin_id === $admin->id;
        }

        return false;
    }
}
