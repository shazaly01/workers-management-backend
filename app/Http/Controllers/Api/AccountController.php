<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Http\Requests\StoreAccountRequest;
use App\Http\Requests\UpdateAccountRequest;
use App\Http\Resources\Api\AccountResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class AccountController extends Controller
{
    /**
     * توليد معرف فريد مكون من 18 رقم
     */
    private function generateId(): string
    {
        return date('YmdHis') . str_pad((string) rand(0, 9999), 4, '0', STR_PAD_LEFT);
    }

    public function index(): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Account::class);

        return AccountResource::collection(Account::latest()->get());
    }

    public function store(StoreAccountRequest $request): AccountResource
    {
        Gate::authorize('create', Account::class);

        $data = $request->validated();
        $data['id'] = $this->generateId();
        $data['balance'] = 0; // الرصيد الافتراضي لحساب جديد

        $account = Account::create($data);

        return new AccountResource($account);
    }

    public function show(Account $account): AccountResource
    {
        Gate::authorize('view', $account);

        return new AccountResource($account);
    }

    public function update(UpdateAccountRequest $request, Account $account): AccountResource
    {
        Gate::authorize('update', $account);

        $account->update($request->validated());

        return new AccountResource($account->fresh());
    }

    public function destroy(Account $account): Response
    {
        Gate::authorize('delete', $account);

        $account->delete();

        return response()->noContent();
    }
}
