<?php

namespace Config;

use CodeIgniter\Config\BaseService;

/**
 * Services Configuration file.
 *
 * Services are simply other classes/libraries that the system uses
 * to do its job. This is used by CodeIgniter to allow the core of the
 * framework to be swapped out easily without affecting the usage within
 * the rest of your application.
 *
 * This file holds any application-specific services, or service overrides
 * that you might need. An example has been included with the general
 * method format you should use for your service methods. For more examples,
 * see the core Services file at system/Config/Services.php.
 */
class Services extends BaseService
{
    /**
     * Otorisasi Myth Auth dengan alias peran (kbo setara pe). Lihat App\Libraries\AppAuthorization.
     */
    public static function authorization(?\CodeIgniter\Model $groupModel = null, ?\CodeIgniter\Model $permissionModel = null, ?\CodeIgniter\Model $userModel = null, bool $getShared = true)
    {
        if ($getShared) {
            return static::getSharedInstance('authorization', $groupModel, $permissionModel, $userModel);
        }

        $instance = new \App\Libraries\AppAuthorization(
            $groupModel ?? model(\Myth\Auth\Authorization\GroupModel::class),
            $permissionModel ?? model(\Myth\Auth\Authorization\PermissionModel::class)
        );

        return $instance->setUserModel($userModel ?? model(\Myth\Auth\Models\UserModel::class));
    }

    /*
     * public static function example($getShared = true)
     * {
     *     if ($getShared) {
     *         return static::getSharedInstance('example');
     *     }
     *
     *     return new \CodeIgniter\Example();
     * }
     */
}
