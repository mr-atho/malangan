<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use App\Support\Search;
use App\Support\Sort;

class UserController extends Controller
{
    private const PER_PAGE = [20, 50, 100];

    private const FILTER_OPTIONS = [
        'verified' => ['Verifikasi', ['0' => 'Belum terverifikasi', '1' => 'Terverifikasi']],
        'orders' => ['Pesanan', ['0' => 'Tanpa pesanan', '1' => 'Punya pesanan']],
        'role' => ['Role', ['customer' => 'Customer', 'admin' => 'Admin']],
    ];

    private function activeFilters(Request $request): array
    {
        $text = fn (string $key) => is_string($request->input($key)) ? trim($request->input($key)) : '';

        return array_filter(['search' => Search::term($request)] + collect(self::FILTER_OPTIONS)
            ->map(fn ($option, $key) => isset($option[1][$text($key)]) ? $text($key) : '')->all(), fn ($v) => $v !== '');
    }

    public function index(Request $request)
    {
        $perPage = (int) $request->query('per_page');
        $perPage = in_array($perPage, self::PER_PAGE, true) ? $perPage : 20;

        $query = $this->filtered($request)->withCount('orders')->withSum('orders', 'total');
        [$sort, $dir] = Sort::apply($query, $request, [
            'name' => 'name', 'verified' => 'email_verified_at', 'role' => 'role',
            'orders' => 'orders_count', 'spent' => 'orders_sum_total', 'joined' => 'created_at',
        ]);
        $users = $query->paginate($perPage)->withQueryString();

        // Halaman terakhir bisa hilang setelah hapus massal.
        if ($users->isEmpty() && $users->currentPage() > 1) {
            return redirect($users->url($users->lastPage()));
        }

        return view('admin.users.index', [
            'users' => $users,
            'perPage' => $perPage,
            'perPageOptions' => self::PER_PAGE,
            'sort' => $sort,
            'dir' => $dir,
            'filterOptions' => self::FILTER_OPTIONS,
            'filters' => $this->activeFilters($request),
            'deletableCount' => $this->filtered($request)->deletableInBulk()->whereKeyNot(auth()->id())->count(),
        ]);
    }

    public function bulk(Request $request)
    {
        // Form mengirim id sebagai teks dipisah koma agar tidak kena batas max_input_vars.
        if (is_string($request->input('ids'))) {
            $request->merge(['ids' => array_values(array_filter(explode(',', $request->input('ids')), fn ($id) => $id !== ''))]);
        }

        $data = $request->validate([
            'action' => 'required|in:delete,delete_matching,verify,make_customer,make_admin',
            'ids' => 'required_unless:action,delete_matching|array|max:1000',
            'ids.*' => 'integer',
            'confirm_count' => 'required_if:action,delete_matching|integer',
        ], ['ids.required_unless' => 'Pilih minimal satu pengguna.', 'ids.max' => 'Maksimal 1.000 pengguna sekali proses.']);

        if ($data['action'] === 'delete_matching') {
            $query = $this->filtered($request)->deletableInBulk()->whereKeyNot(auth()->id());
            // Jumlah berubah sejak halaman dibuka: minta admin memeriksa ulang.
            if ($query->count() !== (int) $data['confirm_count']) {
                return back()->with('error', 'Jumlah pengguna berubah. Periksa daftar lalu ulangi.');
            }

            return back()->with('success', User::bulkDelete($query) . ' pengguna dihapus.')->with('bulk_done', true);
        }

        $selected = User::whereIn('id', $data['ids'])->whereKeyNot(auth()->id());

        if ($data['action'] === 'delete') {
            $done = User::bulkDelete((clone $selected)->deletableInBulk());
            $verb = 'dihapus';
        } else {
            $done = match ($data['action']) {
                'verify' => (clone $selected)->whereNull('email_verified_at')
                    ->update(['email_verified_at' => now(), 'otp_code' => null, 'otp_expires_at' => null]),
                'make_customer' => (clone $selected)->where('role', '!=', 'customer')->update(['role' => 'customer']),
                'make_admin' => (clone $selected)->where('role', '!=', 'admin')->whereNotNull('email_verified_at')->update(['role' => 'admin']),
            };
            $verb = 'diperbarui';
        }

        $skipped = count(array_unique($data['ids'])) - $done;

        return back()->with($done ? 'success' : 'error', "{$done} pengguna {$verb}." . ($skipped ? " {$skipped} dilewati." : ''))->with('bulk_done', $done > 0);
    }

    private function filtered(Request $request)
    {
        $text = fn (string $key) => is_string($request->input($key)) ? trim($request->input($key)) : '';

        return User::query()
            ->when($text('search') !== '', fn ($query) => $query->where(fn ($q) => $q
                ->tap(fn ($w) => Search::orWhere(Search::where($w, 'name', $text('search')), 'email', $text('search')))))
            ->when(in_array($text('role'), ['admin', 'customer'], true), fn ($q) => $q->where('role', $text('role')))
            ->when($text('verified') === '1', fn ($q) => $q->whereNotNull('email_verified_at'))
            ->when($text('verified') === '0', fn ($q) => $q->whereNull('email_verified_at'))
            ->when($text('orders') === '1', fn ($q) => $q->whereHas('orders'))
            ->when($text('orders') === '0', fn ($q) => $q->whereDoesntHave('orders'));
    }

    public function show(User $user)
    {
        $user->loadCount('orders');
        $user->loadSum('orders', 'total');
        $orders = $user->orders()->latest()->take(10)->get();

        return view('admin.users.show', compact('user', 'orders'));
    }

    public function edit(User $user)
    {
        return view('admin.users.edit', compact('user'));
    }

    public function update(Request $request, User $user)
    {
        $rules = [
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:users,email,' . $user->id,
            'phone'    => 'nullable|string|max:20',
            'address'  => 'nullable|string|max:500',
            'password' => 'nullable|string|min:8|confirmed',
        ];

        if ($user->id !== auth()->id()) {
            $rules['role'] = 'required|in:admin,customer';
        }

        $validated = $request->validate($rules);

        $emailChanged = $validated['email'] !== $user->email;

        $user->name    = $validated['name'];
        $user->phone   = $validated['phone'] ?? null;
        $user->address = $validated['address'] ?? null;

        if ($user->id !== auth()->id()) {
            $user->role = $validated['role'];
        }

        if ($emailChanged) {
            $user->email = $validated['email'];
            $user->email_verified_at = null;
        }

        if (!empty($validated['password'])) {
            $user->password = $validated['password'];
        }

        $user->save();

        return redirect()->route('admin.users.show', $user)
            ->with('success', 'Data pengguna berhasil diperbarui.');
    }

    public function toggleRole(User $user)
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', 'Tidak bisa mengubah role akun sendiri.');
        }

        $user->forceFill(['role' => $user->role === 'admin' ? 'customer' : 'admin'])->save();

        return back()->with('success', 'Role pengguna diperbarui.');
    }

    public function destroy(User $user)
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', 'Tidak bisa menghapus akun sendiri.');
        }

        if ($user->orders()->exists()) {
            return back()->with('error', 'Pengguna memiliki riwayat pesanan dan tidak bisa dihapus.');
        }

        $user->delete();

        return redirect()->route('admin.users.index')->with('success', 'Pengguna berhasil dihapus.');
    }
}
