<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\VerifiedUser;
use Illuminate\Http\Request;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->input('search', ''));

        $usersQuery = User::query()
            ->with('verifiedUser');

        // البحث بالاسم أو البريد أو الهاتف أو رقم الحساب
        if ($search !== '') {
            $usersQuery->where(function ($query) use ($search) {
                $query->where('name', 'like', '%' . $search . '%')
                    ->orWhere('email', 'like', '%' . $search . '%')
                    ->orWhere('phone', 'like', '%' . $search . '%');

                if (ctype_digit($search)) {
                    $query->orWhere('id', (int) $search);
                }
            });
        }

        // تصفية حسب نوع الحساب
        if ($request->filled('user_type')) {
            $usersQuery->where('user_type', $request->input('user_type'));
        }

        $users = $usersQuery
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        // إحصائيات مستقلة عن البحث والصفحات
        $totalUsers = User::count();

        $verificationRequests = VerifiedUser::count();

        // جميع أنواع الحسابات المسجلة، وليس أنواع الصفحة الحالية فقط
        $userTypes = User::query()
            ->whereNotNull('user_type')
            ->where('user_type', '!=', '')
            ->distinct()
            ->orderBy('user_type')
            ->pluck('user_type');

        return view('admin.users', compact(
            'users',
            'totalUsers',
            'verificationRequests',
            'userTypes'
        ));
    }

    public function show(User $user): View
    {
        $user->load([
            'customer',
            'carDealer.showrooms',
            'carDealer.cars.carModel',
            'serviceProvider.facilities',
            'stationOwner.stations',
            'stationOwner.branches',
            'verifiedUser.documents',
            'admin',
        ]);

        return view('admin.users.show', compact('user'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'phone' => ['nullable', 'string', 'max:20'],
        ]);

        // لا نسمح بتغيير نوع الحساب أو كلمة المرور من هذا النموذج.
        $user->update($data);

        return back()->with('success', 'تم تحديث بيانات المستخدم بنجاح.');
    }

    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        $newStatus = $request->input('status');

        if (!in_array($newStatus, ['active', 'suspended', 'blocked'], true)) {
            $newStatus = $user->isActive() ? 'suspended' : 'active';
        }

        $user->update(['status' => $newStatus]);

        $message = match ($newStatus) {
            'active' => 'تم تنشيط الحساب بنجاح.',
            'suspended' => 'تم تجميد / تعطيل الحساب مؤقتاً بنجاح.',
            'blocked' => 'تم حظر الحساب بنجاح.',
            default => 'تم تحديث حالة الحساب بنجاح.',
        };

        return back()->with('success', $message);
    }
}
