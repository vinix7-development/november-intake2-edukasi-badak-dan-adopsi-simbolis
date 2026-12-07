<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ArticleResource;
use App\Http\Resources\SpeciesResource;
use App\Models\Adoption;
use App\Models\AdoptionPackage;
use App\Models\Article;
use App\Models\FundAllocation;
use App\Models\Program;
use App\Models\Rhino;
use App\Models\Species;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class ContentController extends Controller
{
    public function species(): AnonymousResourceCollection
    {
        return SpeciesResource::collection(Species::all());
    }

    public function articles(Request $request): AnonymousResourceCollection
    {
        $articles = Article::whereNotNull('published_at')->where('published_at', '<=', now())->when($request->filled('category'), fn ($q) => $q->where('category', $request->string('category')))->when($request->filled('search'), fn ($q) => $q->where(fn ($s) => $s->where('title', 'like', '%'.$request->string('search').'%')->orWhere('body', 'like', '%'.$request->string('search').'%')))->latest('published_at')->paginate(12);

        return ArticleResource::collection($articles);
    }

    public function article(string $slug): ArticleResource
    {
        return new ArticleResource(Article::where('slug', $slug)->whereNotNull('published_at')->where('published_at', '<=', now())->firstOrFail());
    }

    public function programs(): JsonResponse
    {
        return response()->json(['data' => Program::with(['stages', 'fieldNotes'])->get()]);
    }

    public function rhinos(): JsonResponse
    {
        return response()->json(['data' => Rhino::where('is_available', true)->with('species')->get()]);
    }

    public function packages(): JsonResponse
    {
        return response()->json(['data' => AdoptionPackage::where('is_active', true)->get()]);
    }

    public function transparency(): JsonResponse
    {
        $total = (int) DB::table('transactions')->where('status', 'succeeded')->sum('amount');
        $allocated = (int) FundAllocation::sum('amount');

        return response()->json(['data' => ['total_collected' => $total, 'active_adopters' => Adoption::where('status', 'active')->count(), 'allocated_amount' => $allocated, 'allocation_percentage' => $total ? round(min(100, $allocated / $total * 100), 2) : 0, 'allocations' => FundAllocation::orderByDesc('period')->get()]]);
    }
}
