<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Applies the Tri Dharma role rules without changing access to academic or
 * accreditation modules.
 */
class EnsureTridharmaAccess
{
    private const ADMIN_ROLES = ['admin', 'administrator', 'superadmin'];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->session()->get('user', []);
        $roles = $this->roles($user);

        if (array_intersect($roles, self::ADMIN_ROLES) !== []) {
            return $next($request);
        }

        $isRead = in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true);
        $path = trim($request->path(), '/');
        $isAssessor = array_intersect($roles, ['assessor', 'asesor', 'assesor', 'reviewer']) !== [];
        $isLecturer = in_array('dosen', $roles, true);

        if ($isAssessor && $isRead && $this->isTriDharmaDataPath($path)) {
            return $next($request);
        }

        if ($isLecturer && (($isRead && $this->isLecturerDataPath($path)) || $this->isLecturerCertificationWritePath($path, $request->method()))) {
            return $next($request);
        }

        // Luaran & Evidence hanya untuk dibaca Dosen; aksi tulis tetap dibatasi.
        if ($isLecturer && $isRead && preg_match('#^(?:luaran|evidence)(?:/.*)?$#', $path) === 1) {
            return $next($request);
        }

        // Preserve existing behavior for roles outside the three roles covered here.
        if (! $isAssessor && ! $isLecturer) {
            return $next($request);
        }

        abort(403, 'Anda tidak memiliki hak akses untuk tindakan Tri Dharma ini.');
    }

    private function roles(mixed $user): array
    {
        if (! is_array($user)) {
            return [];
        }

        $nestedRoles = is_array($user['roles'] ?? null) ? $user['roles'] : [];
        $roles = array_filter([
            $user['role'] ?? null,
            $user['role_name'] ?? null,
            ...array_map(static fn ($role) => is_array($role) ? ($role['name'] ?? null) : $role, $nestedRoles),
        ], static fn ($role) => is_string($role) && trim($role) !== '');

        return array_values(array_unique(array_map(static fn ($role) => strtolower(trim($role)), $roles)));
    }

    private function isLecturerDataPath(string $path): bool
    {
        return $path === 'dosen'
            || preg_match('#^dosen/\d+(?:/sertifikasi)?$#', $path) === 1
            || $path === 'dosen/my-assignments'
            || in_array($path, ['penelitian', 'pkm'], true)
            || preg_match('#^(?:penelitian|pkm)/(?:export|\d+)$#', $path) === 1
            || $path === 'penelitian-pkm'
            || $path === 'sertifikasi'
            || preg_match('#^sertifikasi/\d+$#', $path) === 1
            || $path === 'sertifikasi/create'
            || preg_match('#^sertifikasi/\d+/edit$#', $path) === 1;
    }

    private function isLecturerCertificationWritePath(string $path, string $method): bool
    {
        return ($path === 'sertifikasi' && $method === 'POST')
            || (preg_match('#^sertifikasi/\d+$#', $path) === 1 && in_array($method, ['PUT', 'PATCH', 'DELETE'], true));
    }

    private function isTriDharmaDataPath(string $path): bool
    {
        if ($path === 'dosen/my-assignments' || preg_match('#(?:^|/)(?:create|edit)(?:/|$)#', $path) === 1) {
            return false;
        }

        return $this->isLecturerDataPath($path)
            || preg_match('#^luaran(?:/.*)?$#', $path) === 1
            || preg_match('#^kerja-sama(?:/.*)?$#', $path) === 1
            || preg_match('#^evidence(?:/.*)?$#', $path) === 1;
    }
}
