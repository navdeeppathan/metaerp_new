<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\AccessGroup;
use App\Models\Company;
use App\Models\Permission;
use App\Services\TotpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class WebUserController extends Controller
{
    public function index(Request $request)
    {
        $query = User::with(['permissions.accessGroup', 'permissions.company']);

        $search = $request->input('q') ?? $request->input('search');
        if (!empty($search)) {
            $query->where(function($sub) use ($search) {
                $sub->where('name', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%")
                    ->orWhere('display_name', 'like', "%{$search}%");
            });
        }

        $perPage = (int) ($request->input('per_page') ?? $request->input('perPage') ?? $request->input('rowsPerPage') ?? $request->input('size') ?? 10);
        if (!in_array($perPage, [10, 25, 50, 100])) {
            $perPage = 10;
        }

        $allowedSorts = [
            'name' => 'name',
            'username' => 'username',
            'display_name' => 'display_name',
            'active' => 'active',
        ];
        $sort = $request->input('sort', 'name');
        $sortColumn = $allowedSorts[$sort] ?? 'name';
        if (!array_key_exists($sort, $allowedSorts)) {
            $sort = 'name';
        }
        $dir = strtolower((string) $request->input('dir', 'asc')) === 'desc' ? 'desc' : 'asc';

        $users = $query->orderBy($sortColumn, $dir)->paginate($perPage)->withQueryString();
        $accessGroups = AccessGroup::where('active', true)->orderBy('name')->get();
        $companies = Company::where('active', true)->orderBy('name')->get();
        $groups = $accessGroups;

        return view('users.index', compact('users', 'accessGroups', 'companies', 'groups', 'sort', 'dir'));
    }

    public function create()
    {
        $companies = Company::where('active', true)->orderBy('name')->get();
        $accessGroups = AccessGroup::where('active', true)->orderBy('name')->get();

        return view('users.create', compact('companies', 'accessGroups'));
    }

    public function show($id)
    {
        $user = User::with(['permissions.accessGroup', 'permissions.company'])->findOrFail($id);
        $companies = Company::where('active', true)->orderBy('name')->get();
        $accessGroups = AccessGroup::where('active', true)->orderBy('name')->get();

        return view('users.create', compact('user', 'companies', 'accessGroups'));
    }

    public function store(Request $request, TotpService $totp)
    {
        $username = $request->input('username');
        if (!$username && $request->filled('email_prefix')) {
            $domain = $request->input('domain', '@metaenterprices.co.uk');
            $username = $request->input('email_prefix') . (str_starts_with($domain, '@') ? $domain : '@' . $domain);
        }

        $validated = $request->validate([
            'name' => 'required|string|min:5|max:255',
            'displayName' => 'required_without:display_name|nullable|string|max:255',
            'display_name' => 'nullable|string|max:255',
            'occupation' => 'required|string|min:4|max:255',
            'email_prefix' => 'required_without:username|nullable|string|max:150',
            'username' => 'nullable|string|max:191',
            'password' => 'required|string|min:5|confirmed',
            'role' => 'nullable|string',
            'photo' => 'nullable|image|mimes:jpeg,jpg,png|max:5120',
        ], [
            'name.required' => 'You must enter an user name',
            'name.min' => 'The user name must be at least 5 characters',
            'displayName.required_without' => 'You must enter a display name',
            'occupation.required' => 'You must enter an occupation',
            'occupation.min' => 'The occupation must be at least 4 characters',
            'email_prefix.required_without' => 'You must enter an e-mail',
            'password.required' => 'You must enter a password',
            'password.min' => 'The password must be at least 5 characters',
            'password.confirmed' => 'Passwords must match',
        ]);

        $finalUsername = $username ?: ($validated['username'] ?? ($request->input('name') . rand(100, 999)));
        if (User::where('username', $finalUsername)->exists()) {
            return back()->withErrors(['email_prefix' => "User {$finalUsername} already exists."])->withInput();
        }

        $photoUrl = null;
        if ($request->hasFile('photo')) {
            $path = $request->file('photo')->store('avatars', 'public');
            $photoUrl = '/storage/' . $path;
        }

        $user = User::create([
            'name' => $validated['name'],
            'display_name' => $request->input('displayName') ?: $request->input('display_name') ?: $validated['name'],
            'username' => $finalUsername,
            'password' => Hash::make($validated['password']),
            'occupation' => $request->input('occupation', 'Staff'),
            'role' => $request->input('role', 'ROLE_USER'),
            'photo_url' => $photoUrl,
            'active' => $request->boolean('active', true),
            'secret' => $totp->generateSecret(),
            'enable2fa' => $request->boolean('enable2fa'),
        ]);

        if ($request->has('permissions_json')) {
            $perms = json_decode($request->input('permissions_json'), true);
            if (is_array($perms)) {
                foreach ($perms as $p) {
                    if (!empty($p['company_id']) && !empty($p['accessgroup_id'])) {
                        Permission::firstOrCreate([
                            'user_id' => $user->id,
                            'company_id' => $p['company_id'],
                            'accessgroup_id' => $p['accessgroup_id'],
                        ]);
                    }
                }
            }
        } elseif ($request->filled('accessgroup_id') && $request->filled('company_id')) {
            Permission::firstOrCreate([
                'user_id' => $user->id,
                'company_id' => $request->input('company_id'),
                'accessgroup_id' => $request->input('accessgroup_id'),
            ]);
        }

        return redirect()->route('users.index')->with('success', "User {$user->name} created successfully");
    }

    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);
        $request->validate([
            'name' => 'required|string|min:5|max:255',
            'displayName' => 'required_without:display_name|nullable|string|max:255',
            'display_name' => 'nullable|string|max:255',
            'occupation' => 'required|string|min:4|max:255',
            'email_prefix' => 'nullable|string|max:150',
            'password' => 'nullable|string|min:5|confirmed',
            'photo' => 'nullable|image|mimes:jpeg,jpg,png|max:5120',
        ], [
            'name.required' => 'You must enter an user name',
            'name.min' => 'The user name must be at least 5 characters',
            'displayName.required_without' => 'You must enter a display name',
            'occupation.required' => 'You must enter an occupation',
            'occupation.min' => 'The occupation must be at least 4 characters',
            'password.min' => 'The password must be at least 5 characters',
            'password.confirmed' => 'Passwords must match',
        ]);

        $data = $request->only(['name', 'occupation', 'role']);

        if ($request->filled('email_prefix')) {
            $domain = $request->input('domain', '@metaenterprices.co.uk');
            $newUsername = $request->input('email_prefix') . (str_starts_with($domain, '@') ? $domain : '@' . $domain);
            if ($newUsername !== $user->username && User::where('username', $newUsername)->where('id', '!=', $user->id)->exists()) {
                return back()->withErrors(['email_prefix' => "User {$newUsername} already exists."])->withInput();
            }
            $data['username'] = $newUsername;
        }

        if ($request->hasFile('photo')) {
            $path = $request->file('photo')->store('avatars', 'public');
            $data['photo_url'] = '/storage/' . $path;
        } elseif ($request->boolean('remove_photo')) {
            $data['photo_url'] = null;
        }

        // Handle active/status properly
        if ($request->has('status')) {
            $val = $request->input('status');
            $data['active'] = in_array(strtolower((string)$val), ['active', '1', 'true', 'on', 'yes'], true);
        } elseif ($request->has('active')) {
            $val = $request->input('active');
            $data['active'] = in_array(strtolower((string)$val), ['1', 'true', 'on', 'yes', 'active'], true) || $request->boolean('active');
        } else {
            $data['active'] = false;
        }

        // Handle enable2fa
        if ($request->has('enable2fa')) {
            $val = $request->input('enable2fa');
            $data['enable2fa'] = in_array(strtolower((string)$val), ['1', 'true', 'on', 'yes'], true) || $request->boolean('enable2fa');
        } else {
            $data['enable2fa'] = false;
        }

        if ($request->filled('displayName') || $request->filled('display_name')) {
            $data['display_name'] = $request->input('displayName') ?: $request->input('display_name');
        }

        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->input('password'));
        }

        $user->update($data);

        // Update permissions if provided
        if ($request->has('permissions_json')) {
            $perms = json_decode($request->input('permissions_json'), true);
            if (is_array($perms)) {
                Permission::where('user_id', $user->id)->delete();
                foreach ($perms as $p) {
                    if (!empty($p['company_id']) && !empty($p['accessgroup_id'])) {
                        Permission::create([
                            'user_id' => $user->id,
                            'company_id' => $p['company_id'],
                            'accessgroup_id' => $p['accessgroup_id'],
                        ]);
                    }
                }
            }
        }

        return redirect()->route('users.index')->with('success', 'User updated successfully');
    }

    public function uploadSignature(Request $request, $id)
    {
        $user = User::findOrFail($id);
        if ($request->hasFile('signature')) {
            $file = $request->file('signature');
            $b64 = base64_encode(file_get_contents($file->getRealPath()));
            $archive = \App\Models\Archive::create(['content' => $b64]);

            $user->signature_file = $b64;
            $user->archive_signature_id = $archive->id;
            $user->signature_file_name = $file->getClientOriginalName();
            $user->save();

            return back()->with('success', 'Digital signature uploaded');
        }
        return back()->with('error', 'No file was provided');
    }

    public function destroy($id)
    {
        $result = $this->deleteUsersByIds([(int) $id]);
        if ($result['error']) {
            return redirect()->route('users.index')->with('error', $result['error']);
        }
        return redirect()->route('users.index')->with('success', $result['message']);
    }

    public function bulkDestroy(Request $request)
    {
        $result = $this->deleteUsersByIds((array) $request->input('ids', []));
        if ($result['error']) {
            return redirect()->route('users.index')->with('error', $result['error']);
        }
        return redirect()->route('users.index')->with('success', $result['message']);
    }

    private function deleteUsersByIds(array $rawIds): array
    {
        $requested = array_values(array_unique(array_filter(array_map('intval', $rawIds))));
        if (empty($requested)) {
            return ['error' => 'No users were selected.', 'message' => ''];
        }

        $authId = auth()->id();
        $ids = array_values(array_diff($requested, $authId ? [(int) $authId] : []));
        if (empty($ids)) {
            return ['error' => 'You cannot delete your own account.', 'message' => ''];
        }

        Permission::whereIn('user_id', $ids)->delete();

        try {
            $deleted = User::whereIn('id', $ids)->delete();
            if ($deleted > 0) {
                return ['error' => null, 'message' => 'Selected users have been removed'];
            }
            return ['error' => 'Selected users could not be found or removed.', 'message' => ''];
        } catch (\Throwable $e) {
            User::whereIn('id', $ids)->update(['active' => 0]);
            return ['error' => 'Selected users have linked records and were deactivated instead.', 'message' => ''];
        }
    }
}
