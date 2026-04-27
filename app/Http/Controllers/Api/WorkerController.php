<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Worker;
use App\Http\Requests\StoreWorkerRequest;
use App\Http\Requests\UpdateWorkerRequest;
use App\Http\Resources\Api\WorkerResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class WorkerController extends Controller
{
    /**
     * توليد معرف فريد مكون من 18 رقم
     */
    private function generateId(): string
    {
        return date('YmdHis') . str_pad((string) rand(0, 9999), 4, '0', STR_PAD_LEFT);
    }

   public function index(\Illuminate\Http\Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Worker::class);

        $query = Worker::query();

        // تطبيق فلتر البحث السريع (بالاسم أو رقم الهاتف)
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        // جلب البيانات مقسمة لصفحات (15 سجل في الصفحة افتراضياً) بدلاً من get()
        $workers = $query->latest()->paginate($request->integer('per_page', 15));

        return WorkerResource::collection($workers);
    }

    public function store(StoreWorkerRequest $request): WorkerResource
    {
        Gate::authorize('create', Worker::class);

        $data = $request->validated();
        $data['id'] = $this->generateId();
        $data['balance'] = 0; // الرصيد الافتراضي عند الإنشاء

        $worker = Worker::create($data);

        return new WorkerResource($worker);
    }

    public function show(Worker $worker): WorkerResource
    {
        Gate::authorize('view', $worker);

        return new WorkerResource($worker);
    }

    public function update(UpdateWorkerRequest $request, Worker $worker): WorkerResource
    {
        Gate::authorize('update', $worker);

        $worker->update($request->validated());

        return new WorkerResource($worker->fresh());
    }

    public function destroy(Worker $worker): Response
    {
        Gate::authorize('delete', $worker);

        $worker->delete();

        return response()->noContent();
    }
}
