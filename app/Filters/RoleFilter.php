<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class RoleFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $allowedRoles = [];
        foreach (($arguments ?? []) as $argument) {
            foreach (explode('|', (string) $argument) as $role) {
                $allowedRoles[] = $role;
            }
        }
        $currentRole  = session()->get('role');

        if (! in_array($currentRole, $allowedRoles, true)) {
            // Answer in place with 403 so blocked GETs and direct POSTs both get a proper status.
            return service('response')
                ->setStatusCode(403)
                ->setBody(view('auth/access_denied', ['title' => 'Access denied']));
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // No post-processing required.
    }
}
