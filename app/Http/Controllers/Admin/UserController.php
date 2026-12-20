<?php

namespace Pterodactyl\Http\Controllers\Admin;

use Illuminate\View\View;
use Illuminate\Http\Request;
use Pterodactyl\Models\User;
use Pterodactyl\Models\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Validator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Auth\PasswordBroker;
use Prologue\Alerts\AlertsMessageBag;
use Spatie\QueryBuilder\QueryBuilder;
use Spatie\QueryBuilder\AllowedFilter;
use Illuminate\View\Factory as ViewFactory;
use Pterodactyl\Mail\UserInvite;
use Pterodactyl\Exceptions\DisplayException;
use Pterodactyl\Http\Controllers\Controller;
use Illuminate\Contracts\Translation\Translator;
use Pterodactyl\Services\Users\UserUpdateService;
use Pterodactyl\Traits\Helpers\AvailableLanguages;
use Pterodactyl\Services\Users\UserCreationService;
use Pterodactyl\Services\Users\UserDeletionService;
use Pterodactyl\Http\Requests\Admin\UserFormRequest;
use Pterodactyl\Http\Requests\Admin\NewUserFormRequest;
use Pterodactyl\Contracts\Repository\UserRepositoryInterface;

class UserController extends Controller
{
    use AvailableLanguages;

    /**
     * UserController constructor.
     */
    public function __construct(
        protected AlertsMessageBag $alert,
        protected UserCreationService $creationService,
        protected UserDeletionService $deletionService,
        protected Translator $translator,
        protected UserUpdateService $updateService,
        protected UserRepositoryInterface $repository,
        protected ViewFactory $view,
        protected PasswordBroker $passwordBroker,
    ) {
    }

    /**
     * Display user index page.
     */
    public function index(Request $request): View
    {
        $users = QueryBuilder::for(
            User::query()->select('users.*')
                ->selectRaw('COUNT(DISTINCT(subusers.id)) as subuser_of_count')
                ->selectRaw('COUNT(DISTINCT(servers.id)) as servers_count')
                ->leftJoin('subusers', 'subusers.user_id', '=', 'users.id')
                ->leftJoin('servers', 'servers.owner_id', '=', 'users.id')
                ->groupBy('users.id')
        )
            ->allowedFilters([
                AllowedFilter::callback('search', function (Builder $query, $value): void {
                    $term = '%' . $value . '%';

                    $query->where(function (Builder $query) use ($term): void {
                        $query->where('users.username', 'like', $term)
                            ->orWhere('users.email', 'like', $term)
                            ->orWhere('users.uuid', 'like', $term);
                    });
                }),
                'username',
                'email',
                'uuid',
                AllowedFilter::exact('root_admin'),
                AllowedFilter::exact('suspended'),
            ])
            ->defaultSort('-root_admin')
            ->allowedSorts(['id', 'uuid', 'username', 'email', 'last_login_at', 'root_admin', 'suspended', 'servers_count'])
            ->paginate(50);

        return view('admin.users.index', ['users' => $users]);
    }

    /**
     * Display new user page.
     */
    public function create(): View
    {
        return view('admin.users.new', [
            'languages' => $this->getAvailableLanguages(true),
        ]);
    }

    /**
     * Display user view page.
     */
    public function view(User $user): View
    {
        $servers = $user->servers()
            ->select(['id', 'uuid', 'name', 'status', 'cpu', 'memory', 'disk', 'created_at'])
            ->latest()
            ->limit(10)
            ->get();

        $apiKeys = $user->apiKeys()
            ->select(['id', 'identifier', 'memo', 'last_used_at', 'created_at'])
            ->latest()
            ->limit(10)
            ->get();

        $activity = $user->activity()
            ->select(['activity_logs.id', 'activity_logs.event', 'activity_logs.description', 'activity_logs.timestamp'])
            ->orderByDesc('activity_logs.timestamp')
            ->limit(10)
            ->get();

        return view('admin.users.view', [
            'user' => $user,
            'languages' => $this->getAvailableLanguages(true),
            'servers' => $servers,
            'apiKeys' => $apiKeys,
            'activity' => $activity,
        ]);
    }

    /**
     * Delete a user from the system.
     *
     * @throws \Exception
     * @throws DisplayException
     */
    public function delete(Request $request, User $user): RedirectResponse
    {
        if ($request->user()->is($user)) {
            throw new DisplayException(__('admin/user.exceptions.delete_self'));
        }

        $this->deletionService->handle($user);

        return redirect()->route('admin.users');
    }

    /**
     * Create a user.
     *
     * @throws \Exception
     * @throws \Throwable
     */
    public function store(NewUserFormRequest $request): RedirectResponse
    {
        $quota = Validator::make($request->all(), [
            'max_servers' => 'nullable|integer|min:0',
            'cpu_limit' => 'nullable|integer|min:0',
            'memory_limit' => 'nullable|integer|min:0',
            'disk_limit' => 'nullable|integer|min:0',
            'admin_notes' => 'nullable|string|max:5000',
        ])->validate();

        $user = $this->creationService->handle(array_merge($request->normalize(), $quota));
        $this->alert->success($this->translator->get('admin/user.notices.account_created'))->flash();

        if ($request->boolean('send_invite')) {
            $this->sendInvite($user, (int) $request->input('root_admin', User::USER_LEVEL_USER));
        }

        return redirect()->route('admin.users.view', $user->id);
    }

    /**
     * Update a user on the system.
     *
     * @throws \Pterodactyl\Exceptions\Model\DataValidationException
     * @throws \Pterodactyl\Exceptions\Repository\RecordNotFoundException
     */
    public function update(UserFormRequest $request, User $user): RedirectResponse
    {
        $quota = Validator::make($request->all(), [
            'max_servers' => 'nullable|integer|min:0',
            'cpu_limit' => 'nullable|integer|min:0',
            'memory_limit' => 'nullable|integer|min:0',
            'disk_limit' => 'nullable|integer|min:0',
            'admin_notes' => 'nullable|string|max:5000',
        ])->validate();

        $this->updateService
            ->setUserLevel(User::USER_LEVEL_ADMIN)
            ->handle($user, array_merge($request->normalize(), $quota));

        $this->alert->success(trans('admin/user.notices.account_updated'))->flash();

        return redirect()->route('admin.users.view', $user->id);
    }

    /**
     * Aktifkan atau tangguhkan satu pengguna.
     */
    public function setStatus(Request $request, User $user): RedirectResponse
    {
        $validated = Validator::make($request->all(), [
            'suspended' => 'required|boolean',
        ])->validate();

        if ($request->user()->is($user)) {
            $this->alert->error('Kamu tidak dapat mengubah status akunmu sendiri.')->flash();

            return redirect()->back();
        }

        $user->forceFill(['suspended' => (bool) $validated['suspended']])->save();

        Log::info('admin.users.status', [
            'admin_id' => $request->user()->id,
            'user_id' => $user->id,
            'suspended' => (bool) $validated['suspended'],
        ]);

        $this->alert->success((bool) $validated['suspended']
            ? 'Pengguna berhasil ditangguhkan.'
            : 'Pengguna berhasil diaktifkan.')->flash();

        return redirect()->back();
    }

    /**
     * Terapkan aksi massal pada beberapa pengguna sekaligus.
     */
    public function bulk(Request $request): RedirectResponse
    {
        $validated = Validator::make($request->all(), [
            'action' => 'required|in:activate,suspend,role,delete',
            'users' => 'required|array|min:1',
            'users.*' => 'integer|exists:users,id',
            'role' => 'required_if:action,role|boolean',
        ])->validate();

        $action = $validated['action'];
        $ids = array_values(array_unique(array_map('intval', $validated['users'])));

        // Lindungi akun admin yang sedang digunakan dari aksi massal.
        $ids = array_values(array_filter($ids, fn (int $id): bool => $id !== $request->user()->id));
        $users = User::query()->whereIn('id', $ids)->get();
        $skipped = count($ids) - $users->count();
        $affected = 0;

        if ($action === 'delete') {
            foreach ($users as $user) {
                if ($user->servers()->exists()) {
                    $skipped++;

                    continue;
                }

                try {
                    $this->deletionService->handle($user);
                    $affected++;
                } catch (\Throwable $exception) {
                    Log::warning('admin.users.bulk.delete_failed', [
                        'user_id' => $user->id,
                        'error' => $exception::class,
                    ]);
                    $skipped++;
                }
            }
        } else {
            $values = match ($action) {
                'activate' => ['suspended' => false],
                'suspend' => ['suspended' => true],
                'role' => ['root_admin' => (bool) $validated['role']],
            };

            $affected = User::query()->whereIn('id', $users->modelKeys())->update($values);
        }

        Log::info('admin.users.bulk', [
            'admin_id' => $request->user()->id,
            'action' => $action,
            'user_ids' => $ids,
            'affected' => $affected,
            'skipped' => $skipped,
        ]);

        $labels = [
            'activate' => 'diaktifkan',
            'suspend' => 'ditangguhkan',
            'role' => 'diperbarui perannya',
            'delete' => 'dihapus',
        ];

        $message = sprintf('%d pengguna berhasil %s.', $affected, $labels[$action]);
        if ($skipped > 0) {
            $message .= sprintf(' %d pengguna dilewati.', $skipped);
        }

        $this->alert->success($message)->flash();

        return redirect()->back();
    }

    /**
     * Kirim (atau kirim ulang) undangan akun dengan tautan bertanda tangan.
     */
    public function invite(Request $request, User $user): RedirectResponse
    {
        $this->sendInvite($user, (int) $user->root_admin);

        return redirect()->route('admin.users.view', $user->id);
    }

    /**
     * Terima undangan: validasi tanda tangan, lalu arahkan ke pembuatan kata sandi.
     */
    public function acceptInvite(Request $request): RedirectResponse
    {
        if (!$request->hasValidSignature()) {
            throw new AuthorizationException('Tautan undangan tidak valid atau sudah kedaluwarsa.');
        }

        $validated = Validator::make($request->only(['email', 'role', 'expires']), [
            'email' => 'required|email',
            'role' => 'required|integer|in:0,1',
            'expires' => 'required|integer',
        ])->validate();

        $user = User::query()->where('email', $validated['email'])->firstOrFail();

        // Peran pada undangan hanya informasi; tidak pernah menaikkan hak akses otomatis.
        $token = $this->passwordBroker->createToken($user);

        Log::info('admin.users.invite.accepted', [
            'user_id' => $user->id,
            'role' => (int) $validated['role'],
        ]);

        return redirect()->to(url('/auth/password/reset/' . $token . '?email=' . rawurlencode($user->email)));
    }

    /**
     * Masuk sebagai pengguna lain untuk keperluan dukungan.
     */
    public function impersonate(Request $request, User $user): RedirectResponse
    {
        if ($request->user()->is($user)) {
            $this->alert->error('Kamu sudah masuk menggunakan akun ini.')->flash();

            return redirect()->back();
        }

        $admin = $request->user();
        $request->session()->put('impersonated_by', $admin->id);
        Auth::login($user);

        Log::info('admin.users.impersonate.start', [
            'admin_id' => $admin->id,
            'user_id' => $user->id,
        ]);

        return redirect('/');
    }

    /**
     * Kembali ke akun administrator semula.
     */
    public function impersonateStop(Request $request): RedirectResponse
    {
        $originalId = $request->session()->pull('impersonated_by');
        $original = $originalId ? User::query()->find($originalId) : null;

        if ($original) {
            Auth::login($original);
        } else {
            Auth::logout();
        }

        $request->session()->forget('impersonated_by');

        Log::info('admin.users.impersonate.stop', [
            'restored_admin_id' => $original?->id,
        ]);

        $this->alert->success('Kamu telah kembali ke akun administrator.')->flash();

        return redirect()->route('admin.users');
    }

    /**
     * Get a JSON response of users on the system.
     */
    public function json(Request $request): Model|Collection
    {
        $users = QueryBuilder::for(User::query())->allowedFilters(['email'])->paginate(25);

        // Handle single user requests.
        if ($request->query('user_id')) {
            $user = User::query()->findOrFail($request->input('user_id'));
            // @phpstan-ignore-next-line property.notFound
            $user->md5 = md5(strtolower($user->email));

            return $user;
        }

        return $users->map(function ($item) {
            // @phpstan-ignore-next-line property.notFound
            $item->md5 = md5(strtolower($item->email));

            return $item;
        });
    }

    /**
     * Kirim email undangan dan catat hasilnya.
     */
    private function sendInvite(User $user, int $role): void
    {
        try {
            Mail::to($user->email)->send(new UserInvite($user, $role));

            Log::info('admin.users.invite.send', [
                'user_id' => $user->id,
                'role' => $role,
            ]);

            $this->alert->success('Undangan telah dikirim ke ' . $user->email . '.')->flash();
        } catch (\Throwable $exception) {
            Log::warning('admin.users.invite.failed', [
                'user_id' => $user->id,
                'error' => $exception::class,
            ]);

            $this->alert->error('Undangan gagal dikirim. Periksa konfigurasi email panel.')->flash();
        }
    }
}
