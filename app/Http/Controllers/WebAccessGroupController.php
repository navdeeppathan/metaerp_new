<?php

namespace App\Http\Controllers;

use App\Models\AccessGroup;
use App\Models\Access;
use Illuminate\Http\Request;

class WebAccessGroupController extends Controller
{
    public const MODULES = [
        'ACCESS_CONTROL' => 'Access Control',
        'COMPANY' => 'Company',
        'CONTACT' => 'Contact',
        'CONTRACT' => 'Contract',
        'CONTRACT_CHANGE_STATE' => 'Contract Change State',
        'COUNTRY' => 'Country',
        'DASHBOARD' => 'Dashboard',
        'GENERATED_FILE' => 'Delete documents',
        'DETACHED_NOTES' => 'Detached notes',
        'LOG' => 'Logs',
        'MOVE_BACKWARD' => 'Move backward',
        'OFFER' => 'Offers',
        'PRODUCT' => 'Products',
        'REACTIVATE_CONTRACT' => 'Reactivate contract',
        'SYSTEM_SETTINGS' => 'System Settings',
        'TEMPLATE' => 'Templates',
        'USERS' => 'Users',
    ];

    public const ACCESS_TYPES = [
        'READ' => 'Read',
        'FULL' => 'Full access',
    ];

    public function index(Request $request)
    {
        $query = AccessGroup::with('accessList')->where('active', true);

        $search = $request->input('q') ?? $request->input('search');
        if (!empty($search)) {
            $query->where('name', 'like', '%' . $search . '%');
        }

        $perPage = (int) ($request->input('per_page') ?? $request->input('perPage') ?? $request->input('rowsPerPage') ?? $request->input('size') ?? 10);
        if (!in_array($perPage, [10, 25, 50, 100])) {
            $perPage = 10;
        }

        $allowedSorts = [
            'id' => 'id',
            'name' => 'name',
            'active' => 'active',
        ];
        $sort = $request->input('sort', 'id');
        if (!array_key_exists($sort, $allowedSorts)) {
            $sort = 'id';
        }
        $dir = strtolower((string) $request->input('dir', 'asc')) === 'desc' ? 'desc' : 'asc';

        $groups = $query->orderBy($allowedSorts[$sort], $dir)->paginate($perPage)->withQueryString();

        return view('accessgroups.index', compact('groups', 'sort', 'dir'));
    }

    public function create()
    {
        $modules = self::MODULES;
        $accessTypes = self::ACCESS_TYPES;

        return view('accessgroups.create', compact('modules', 'accessTypes'));
    }

    public function show($id)
    {
        $group = AccessGroup::with('accessList')->findOrFail($id);
        $modules = self::MODULES;
        $accessTypes = self::ACCESS_TYPES;

        return view('accessgroups.create', compact('group', 'modules', 'accessTypes'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:5', 'max:255', 'regex:/^[A-Za-z\s\-_&().\/]+$/'],
        ], [
            'name.required' => 'You must enter an accessGroup name',
            'name.min' => 'The accessGroup name must be at least 5 characters',
            'name.regex' => 'The accessGroup name must contain only letters and valid name characters (no numbers)',
        ]);

        $group = AccessGroup::create([
            'name' => $validated['name'],
            'active' => true,
            'version' => 0,
        ]);

        $rules = $request->input('rules', []);
        if (is_string($rules)) {
            $rules = json_decode($rules, true) ?? [];
        }

        foreach ($rules as $r) {
            $mod = $this->normalizeModule($r['module'] ?? '');
            $type = $this->normalizeAccessType($r['accessType'] ?? $r['access_type'] ?? '');
            if ($mod && $type) {
                Access::create([
                    'accessgroup_id' => $group->id,
                    'module' => $mod,
                    'access_type' => $type,
                    'active' => true,
                    'version' => 0,
                ]);
            }
        }

        // Matrix fallback
        if ($request->has('matrix')) {
            foreach ($request->input('matrix', []) as $mod => $actions) {
                $normMod = $this->normalizeModule($mod);
                foreach ($actions as $act => $enabled) {
                    $normAct = $this->normalizeAccessType($act);
                    if ($enabled && $normMod && $normAct) {
                        Access::create([
                            'accessgroup_id' => $group->id,
                            'module' => $normMod,
                            'access_type' => $normAct,
                            'active' => true,
                            'version' => 0,
                        ]);
                    }
                }
            }
        }

        return redirect()->route('accessgroups.index')->with('success', 'AccessGroup data have been saved');
    }

    public function update(Request $request, $id)
    {
        $group = AccessGroup::findOrFail($id);
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:5', 'max:255', 'regex:/^[A-Za-z\s\-_&().\/]+$/'],
        ], [
            'name.required' => 'You must enter an accessGroup name',
            'name.min' => 'The accessGroup name must be at least 5 characters',
            'name.regex' => 'The accessGroup name must contain only letters and valid name characters (no numbers)',
        ]);
        $group->update(['name' => $validated['name']]);

        $group->accessList()->delete();

        $rules = $request->input('rules', []);
        if (is_string($rules)) {
            $rules = json_decode($rules, true) ?? [];
        }

        foreach ($rules as $r) {
            $mod = $this->normalizeModule($r['module'] ?? '');
            $type = $this->normalizeAccessType($r['accessType'] ?? $r['access_type'] ?? '');
            if ($mod && $type) {
                Access::create([
                    'accessgroup_id' => $group->id,
                    'module' => $mod,
                    'access_type' => $type,
                    'active' => true,
                    'version' => 0,
                ]);
            }
        }

        if ($request->has('matrix')) {
            foreach ($request->input('matrix', []) as $mod => $actions) {
                $normMod = $this->normalizeModule($mod);
                foreach ($actions as $act => $enabled) {
                    $normAct = $this->normalizeAccessType($act);
                    if ($enabled && $normMod && $normAct) {
                        Access::create([
                            'accessgroup_id' => $group->id,
                            'module' => $normMod,
                            'access_type' => $normAct,
                            'active' => true,
                            'version' => 0,
                        ]);
                    }
                }
            }
        }

        return redirect()->route('accessgroups.index')->with('success', 'AccessGroup data have been saved');
    }

    private function normalizeModule(?string $value): ?string
    {
        $val = trim((string) $value);
        if ($val === '') {
            return null;
        }
        if (array_key_exists(strtoupper($val), self::MODULES)) {
            return strtoupper($val);
        }
        foreach (self::MODULES as $enum => $label) {
            if (strcasecmp($val, $label) === 0) {
                return $enum;
            }
        }
        return null;
    }

    private function normalizeAccessType(?string $value): ?string
    {
        $val = trim((string) $value);
        if ($val === '') {
            return null;
        }
        if (array_key_exists(strtoupper($val), self::ACCESS_TYPES)) {
            return strtoupper($val);
        }
        foreach (self::ACCESS_TYPES as $enum => $label) {
            if (strcasecmp($val, $label) === 0) {
                return $enum;
            }
        }
        return null;
    }

    public function destroy($id)
    {
        $group = AccessGroup::findOrFail($id);
        $group->update(['active' => false]);

        return redirect()->route('accessgroups.index')->with('success', 'AccessGroup data have been removed');
    }

    public function bulkDestroy(Request $request)
    {
        $ids = array_filter(array_map('intval', (array) $request->input('ids', [])));
        if (!empty($ids)) {
            AccessGroup::whereIn('id', $ids)->update(['active' => 0]);
        }
        return redirect()->route('accessgroups.index')->with('success', 'Selected access groups have been removed');
    }
}
