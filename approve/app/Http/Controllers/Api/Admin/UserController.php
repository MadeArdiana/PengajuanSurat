<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Api\Concerns\Paginates;
use App\Http\Controllers\Concerns\RecordsAudit;
use App\Http\Controllers\Controller;
use App\Models\Pengajuan;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    use Paginates;
    use RecordsAudit;

    private const ROLES = ['user', 'atasan', 'direktur', 'admin'];

    public function index(Request $request): JsonResponse
    {
        $query = User::query();

        $search = trim((string) $request->input('search'));
        if ($search !== '') {
            $like = '%'.$search.'%';
            $query->where(function ($q) use ($like) {
                $q->where('users.name', 'like', $like)
                    ->orWhere('users.username', 'like', $like)
                    ->orWhere('users.email', 'like', $like)
                    ->orWhere('users.nip', 'like', $like);
            });
        }

        if (in_array($request->input('role'), self::ROLES, true)) {
            $query->where('users.role', $request->input('role'));
        }

        $users = $query->orderBy('users.role')->orderBy('users.name')
            ->paginate($this->perPage($request));

        return response()->json([
            'users' => collect($users->items())
                ->map(fn (User $user) => $this->serialize($user))
                ->values(),
            'meta' => $this->paginationMeta($users),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validateData($request, null);

        $user = User::create([
            'name' => $data['name'],
            'username' => $data['username'],
            'nik' => $data['nik'] ?? null,
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'nip' => $data['nip'] ?? null,
            'jabatan' => $data['jabatan'] ?? null,
            'departemen' => $data['departemen'] ?? null,
            'password' => $data['password'],
            'role' => $data['role'],
        ]);

        $this->audit('user.created', $user, ['role' => $data['role']]);

        return response()->json([
            'message' => 'Akun berhasil ditambahkan.',
            'user' => $this->serialize($user),
        ], 201);
    }

    public function update(Request $request, User $user): JsonResponse
    {
        $data = $this->validateData($request, $user->id);

        $payload = [
            'name' => $data['name'],
            'username' => $data['username'],
            'nik' => $data['nik'] ?? null,
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'nip' => $data['nip'] ?? null,
            'jabatan' => $data['jabatan'] ?? null,
            'departemen' => $data['departemen'] ?? null,
            'role' => $data['role'],
        ];

        if ($user->is(Auth::user()) && ($user->role !== $data['role'] || $user->email !== $data['email'])) {
            return response()->json([
                'message' => 'Role dan email akun sendiri tidak dapat diubah.',
            ], 422);
        }

        if (! empty($data['password'])) {
            $payload['password'] = $data['password'];
        }

        $user->update($payload);

        $this->audit('user.updated', $user->fresh(), ['role' => $data['role']]);

        return response()->json([
            'message' => 'Akun berhasil diperbarui.',
            'user' => $this->serialize($user->fresh()),
        ]);
    }

    public function destroy(User $user): JsonResponse
    {
        if ($user->is(Auth::user())) {
            return response()->json([
                'message' => 'Akun sendiri tidak dapat dihapus.',
            ], 422);
        }

        $hasHistory = Pengajuan::where('user_id', $user->id)
            ->orWhere('direktur_id', $user->id)
            ->exists();

        if ($hasHistory) {
            return response()->json([
                'message' => 'Akun memiliki riwayat pengajuan dan tidak dapat dihapus.',
            ], 422);
        }

        $user->delete();

        $this->audit('user.deleted', $user, ['role' => $user->role]);

        return response()->json(['message' => 'Akun dihapus.']);
    }

    /**
     * @return array<string, string>
     */
    private function validateData(Request $request, ?int $ignoreId): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255', Rule::unique('users', 'username')->ignore($ignoreId)],
            'nik' => ['nullable', 'string', 'max:50'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($ignoreId)],
            'phone' => ['nullable', 'string', 'max:50'],
            'nip' => ['nullable', 'string', 'max:50'],
            'jabatan' => ['nullable', 'string', 'max:255'],
            'departemen' => ['nullable', 'string', 'max:255'],
            'role' => ['required', Rule::in(self::ROLES)],
            'password' => $ignoreId === null
                ? ['required', 'string', 'min:8']
                : ['nullable', 'string', 'min:8'],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function serialize(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'username' => $user->username,
            'nik' => $user->nik,
            'email' => $user->email,
            'phone' => $user->phone,
            'nip' => $user->nip,
            'jabatan' => $user->jabatan,
            'departemen' => $user->departemen,
            'role' => $user->role,
            'created_at' => $user->created_at?->toISOString(),
        ];
    }
}
