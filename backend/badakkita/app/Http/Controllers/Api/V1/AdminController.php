<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Adoption;
use App\Models\AdoptionPackage;
use App\Models\Article;
use App\Models\FieldNote;
use App\Models\Program;
use App\Models\ProgramStage;
use App\Models\Rhino;
use App\Models\Species;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function dashboard(): JsonResponse
    {
        return response()->json(['data' => ['donations_by_month' => Transaction::where('status', 'succeeded')->whereNotNull('paid_at')->get(['amount', 'paid_at'])->groupBy(fn ($transaction) => $transaction->paid_at->format('Y-m'))->map(fn ($transactions, $month) => ['month' => $month, 'total' => $transactions->sum('amount')])->values(), 'new_adoptions' => Adoption::whereMonth('created_at', now()->month)->count(), 'pending_transactions' => Transaction::where('status', 'pending')->count(), 'quiz_completions' => 0]]);
    }

    public function transactions(Request $request): JsonResponse
    {
        return response()->json(Transaction::with('adoption.user', 'adoption.rhino')->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))->latest()->paginate(25));
    }

    public function verifyTransaction(Request $request, Transaction $transaction): JsonResponse
    {
        $d = $request->validate(['status' => 'required|in:succeeded,failed']);
        if ($transaction->status !== 'pending') {
            return response()->json(['message' => 'Only pending transactions can be reviewed.'], 409);
        } app(AdoptionController::class)->manualComplete($transaction, $d['status']);

        return response()->json(['data' => $transaction->fresh()->load('adoption.certificate')]);
    }

    public function upsert(Request $request, string $resource, ?int $id = null): JsonResponse
    {
        $map = ['species' => [Species::class, ['name' => 'required|string|max:120', 'latin_name' => 'required|string|max:160', 'iucn_status' => 'required|string', 'traits' => 'nullable|string', 'habitat' => 'nullable|string', 'threats' => 'nullable|string', 'population' => 'nullable|string', 'data_source' => 'nullable|string']], 'articles' => [Article::class, ['category' => 'required|in:Species,Relocation,Protection', 'title' => 'required|string|max:200', 'slug' => 'required|string|max:220|unique:articles,slug'.($id ? ','.$id : ''), 'body' => 'required|string', 'thumbnail' => 'nullable|string', 'image_source' => 'nullable|string', 'published_at' => 'nullable|date']], 'rhinos' => [Rhino::class, ['species_id' => 'required|exists:species,id', 'name' => 'required|string|max:120', 'sex' => 'nullable|string', 'estimated_age' => 'nullable|integer|min:0|max:100', 'story' => 'nullable|string', 'photo' => 'nullable|string', 'photo_source' => 'nullable|string', 'is_available' => 'boolean']], 'packages' => [AdoptionPackage::class, ['name' => 'required|string|max:120', 'price' => 'required|integer|min:1', 'duration_months' => 'required|integer|min:1|max:36', 'benefits' => 'nullable|array', 'is_active' => 'boolean']], 'programs' => [Program::class, ['name' => 'required|string|max:160', 'origin_area' => 'nullable|string', 'destination_area' => 'nullable|string', 'description' => 'required|string', 'protection_efforts' => 'nullable|array']], 'field-notes' => [FieldNote::class, ['program_id' => 'required|exists:programs,id', 'title' => 'required|string|max:200', 'body' => 'required|string', 'photo' => 'nullable|string', 'date' => 'required|date', 'team' => 'nullable|string|max:120']], 'stages' => [ProgramStage::class, ['program_id' => 'required|exists:programs,id', 'order' => 'required|integer|min:1|max:5', 'title' => 'required|string', 'period' => 'nullable|string', 'status' => 'required|in:completed,in_progress,waiting', 'description' => 'nullable|string']]];
        abort_unless(isset($map[$resource]), 404);
        [$model,$rules] = $map[$resource];
        $data = $request->validate($rules);
        $record = $id ? $model::findOrFail($id) : new $model;
        $record->fill($data)->save();

        return response()->json(['data' => $record], $id ? 200 : 201);
    }

    public function index(Request $request, string $resource): JsonResponse
    {
        $model = $this->resourceModel($resource);

        return response()->json($model::query()->latest()->paginate(25));
    }

    public function show(string $resource, int $id): JsonResponse
    {
        $model = $this->resourceModel($resource);

        return response()->json(['data' => $model::findOrFail($id)]);
    }

    public function destroy(string $resource, int $id): JsonResponse
    {
        $model = $this->resourceModel($resource);
        $model::findOrFail($id)->delete();

        return response()->json(['message' => 'Resource deleted.']);
    }

    private function resourceModel(string $resource): string
    {
        $models = ['species' => Species::class, 'articles' => Article::class, 'rhinos' => Rhino::class, 'packages' => AdoptionPackage::class, 'programs' => Program::class, 'stages' => ProgramStage::class, 'field-notes' => FieldNote::class];
        abort_unless(isset($models[$resource]), 404);

        return $models[$resource];
    }

    public function users(Request $request): JsonResponse
    {
        return response()->json(User::select('id', 'name', 'email', 'role', 'created_at')->paginate(25));
    }

    public function updateRole(Request $request, User $user): JsonResponse
    {
        $d = $request->validate(['role' => 'required|in:adopter,content_admin,finance_admin']);
        $user->update($d);

        return response()->json(['data' => $user->only('id', 'name', 'email', 'role')]);
    }
}
