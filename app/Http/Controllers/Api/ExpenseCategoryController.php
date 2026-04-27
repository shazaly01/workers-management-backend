<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ExpenseCategory;
use App\Http\Requests\StoreExpenseCategoryRequest;
use App\Http\Requests\UpdateExpenseCategoryRequest;
use App\Http\Resources\Api\ExpenseCategoryResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class ExpenseCategoryController extends Controller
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
        Gate::authorize('viewAny', ExpenseCategory::class);

        return ExpenseCategoryResource::collection(ExpenseCategory::latest()->get());
    }

    public function store(StoreExpenseCategoryRequest $request): ExpenseCategoryResource
    {
        Gate::authorize('create', ExpenseCategory::class);

        $data = $request->validated();
        $data['id'] = $this->generateId();

        $expenseCategory = ExpenseCategory::create($data);

        return new ExpenseCategoryResource($expenseCategory);
    }

    public function show(ExpenseCategory $expenseCategory): ExpenseCategoryResource
    {
        Gate::authorize('view', $expenseCategory);

        return new ExpenseCategoryResource($expenseCategory);
    }

    public function update(UpdateExpenseCategoryRequest $request, ExpenseCategory $expenseCategory): ExpenseCategoryResource
    {
        Gate::authorize('update', $expenseCategory);

        $expenseCategory->update($request->validated());

        return new ExpenseCategoryResource($expenseCategory->fresh());
    }

    public function destroy(ExpenseCategory $expenseCategory): Response
    {
        Gate::authorize('delete', $expenseCategory);

        $expenseCategory->delete();

        return response()->noContent();
    }
}
