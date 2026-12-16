<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Clinic;
use App\Models\Device;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Administration of users, clinics and devices.
 */
class AdminController extends Controller
{
    public function users(Request $request, AuditLogger $audit): Response
    {
        $users = User::query()
            ->with('clinic:id,name')
            ->when($request->filled('role'), fn ($q) => $q->where('role', $request->string('role')))
            ->when($request->filled('clinic_id'), fn ($q) => $q->where('clinic_id', $request->integer('clinic_id')))
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%'.$request->string('q').'%';
                $q->where(fn ($sub) => $sub->where('name', 'like', $term)->orWhere('email', 'like', $term));
            })
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        $audit->log('admin.users.listed');

        return Inertia::render('Admin/Users', [
            'users' => $users->through(fn ($u) => [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'role' => $u->role,
                'clinic_id' => $u->clinic_id,
                'clinic_name' => $u->clinic?->name,
                'is_active' => $u->is_active,
                'created_at' => $u->created_at?->toIso8601String(),
            ]),
            'clinics' => Clinic::orderBy('name')->get(['id', 'name'])->all(),
            'filters' => [
                'role' => $request->string('role')->toString(),
                'clinic_id' => $request->string('clinic_id')->toString(),
                'q' => $request->string('q')->toString(),
            ],
        ]);
    }

    public function storeUser(Request $request, AuditLogger $audit): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', Rule::in([
                User::ROLE_ADMIN,
                User::ROLE_DOCTOR,
                User::ROLE_OPERATOR,
                User::ROLE_PATIENT,
            ])],
            'clinic_id' => ['nullable', 'exists:clinics,id'],
            'phone' => ['nullable', 'string', 'max:32'],
        ]);

        // Only staff roles need a clinic. Admins are platform-wide.
        if ($validated['role'] === User::ROLE_ADMIN) {
            $validated['clinic_id'] = null;
        }

        $user = User::create([
            ...$validated,
            'password' => Hash::make($validated['password']),
            'is_active' => true,
        ]);

        $audit->log('admin.user.created', $user, ['role' => $user->role]);

        return back()->with('success', 'User created.');
    }

    public function updateUser(Request $request, User $user, AuditLogger $audit): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'email' => ['sometimes', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['sometimes', Rule::in([
                User::ROLE_ADMIN,
                User::ROLE_DOCTOR,
                User::ROLE_OPERATOR,
                User::ROLE_PATIENT,
            ])],
            'clinic_id' => ['nullable', 'exists:clinics,id'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        if (($validated['role'] ?? $user->role) === User::ROLE_ADMIN) {
            $validated['clinic_id'] = null;
        }

        $user->fill($validated)->save();

        $audit->log('admin.user.updated', $user, array_keys($validated));

        return back()->with('success', 'User updated.');
    }

    public function clinics(Request $request, AuditLogger $audit): Response
    {
        $clinics = Clinic::query()
            ->withCount(['patients', 'devices', 'measurementSessions'])
            ->orderBy('name')
            ->get()
            ->map(fn ($c) => [
                'id' => $c->id,
                'name' => $c->name,
                'code' => $c->code,
                'address' => $c->address,
                'district' => $c->district,
                'contact_phone' => $c->contact_phone,
                'is_active' => $c->is_active,
                'patients_count' => $c->patients_count,
                'devices_count' => $c->devices_count,
                'sessions_count' => $c->measurement_sessions_count,
            ])
            ->all();

        $audit->log('admin.clinics.listed');

        return Inertia::render('Admin/Clinics', [
            'clinics' => $clinics,
        ]);
    }

    public function storeClinic(Request $request, AuditLogger $audit): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:32', 'unique:clinics,code'],
            'address' => ['nullable', 'string', 'max:255'],
            'district' => ['nullable', 'string', 'max:100'],
            'contact_phone' => ['nullable', 'string', 'max:32'],
        ]);

        $clinic = Clinic::create($validated);

        $audit->log('admin.clinic.created', $clinic);

        return back()->with('success', 'Clinic created.');
    }

    public function devices(Request $request, AuditLogger $audit): Response
    {
        $devices = Device::query()
            ->with('clinic:id,name')
            ->orderBy('name')
            ->get()
            ->map(fn ($d) => [
                'id' => $d->id,
                'name' => $d->name,
                'serial_number' => $d->serial_number,
                'clinic_id' => $d->clinic_id,
                'clinic_name' => $d->clinic?->name,
                'status' => $d->status,
                'firmware_version' => $d->firmware_version,
                'last_seen_at' => $d->last_seen_at?->toIso8601String(),
            ])
            ->all();

        $audit->log('admin.devices.listed');

        return Inertia::render('Admin/Devices', [
            'devices' => $devices,
            'clinics' => Clinic::orderBy('name')->get(['id', 'name'])->all(),
        ]);
    }

    public function storeDevice(Request $request, AuditLogger $audit): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'serial_number' => ['required', 'string', 'max:64', 'unique:devices,serial_number'],
            'clinic_id' => ['nullable', 'exists:clinics,id'],
            'firmware_version' => ['nullable', 'string', 'max:32'],
        ]);

        $apiKey = Device::generateApiKey();

        $device = Device::create([
            ...$validated,
            'api_key' => $apiKey,
            'status' => 'active',
        ]);

        $audit->log('admin.device.created', $device);

        // The API key is shown once so it can be copied into the device.
        return back()
            ->with('success', 'Device created.')
            ->with('device_api_key', $apiKey);
    }
}
