<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Bus\DispatchesJobs;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;

/**
 * @OA\Info(title="API AVI", version="1.0")
 * @OA\SecurityScheme(
 *     type="http",
 *     scheme="bearer",
 *     bearerFormat="JWT",
 *     securityScheme="bearerAuth",
 *     in="header",
 *     name="Authorization"
 * )
 */

class Controller extends BaseController
{
    use AuthorizesRequests, DispatchesJobs, ValidatesRequests;
   protected function getResourceName(bool $plural = false): string
    {
         $key = strtolower(str_replace('Controller', '', class_basename(static::class)));
          $name = __('resources.' . $key);

        if ($plural) {
            $name = \Str::plural($name);
        }

        return $name;
    }

    protected function successMessage(string $action, bool $plural = false): string
    {
        $key = $plural ? $action . '_plural' : $action;

        return __('messages.' . $key . '_successfully', [
            'resource' => $this->getResourceName($plural)
        ]);
    }
}
