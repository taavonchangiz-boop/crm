<?php

namespace Modules\Core\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Str;
use Modules\Core\Entities\KbArticle;
use Modules\Core\Entities\KbCategory;

class KnowledgeBaseController extends Controller
{
    public function index(Request $request)
    {
        $q = KbArticle::with('category');
        if ($s = trim((string)$request->get('search'))) {
            $q->where(fn($w) => $w->where('title','like',"%{$s}%")->orWhere('question','like',"%{$s}%")->orWhere('answer','like',"%{$s}%"));
        }
        if ($cat = $request->get('category_id')) $q->where('category_id', $cat);
        $articles = $q->latest('id')->paginate(20);
        $categories = KbCategory::orderBy('order')->get();
        return view('app.kb.index', compact('articles','categories'));
    }

    public function create()
    {
        $categories = KbCategory::orderBy('order')->get();
        return view('app.kb.form', ['article'=>new KbArticle(), 'categories'=>$categories]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['slug'] = $this->uniqueSlug($data['slug'] ?: $data['title']);
        $data['tags'] = $this->tags($request->input('tags_text'));
        KbArticle::create($data + ['is_active'=>true]);
        return redirect('/app/kb')->with('status','مقاله/سوال ثبت شد.');
    }

    public function edit(KbArticle $article)
    {
        $categories = KbCategory::orderBy('order')->get();
        return view('app.kb.form', compact('article','categories'));
    }

    public function update(Request $request, KbArticle $article)
    {
        $data = $this->validated($request);
        $data['slug'] = $article->slug === $data['slug'] ? $article->slug : $this->uniqueSlug($data['slug'] ?: $data['title'], $article->id);
        $data['tags'] = $this->tags($request->input('tags_text'));
        $article->update($data);
        return redirect('/app/kb')->with('status','مقاله به‌روزرسانی شد.');
    }

    public function destroy(KbArticle $article)
    {
        $article->delete();
        return back()->with('status','مقاله حذف شد.');
    }

    public function categories(Request $request)
    {
        $categories = KbCategory::withCount('articles')->orderBy('order')->get();
        return view('app.kb.categories', compact('categories'));
    }

    public function storeCategory(Request $request)
    {
        $data = $request->validate(['title'=>'required|string|max:120','slug'=>'nullable|string|max:140','description'=>'nullable|string|max:255','order'=>'nullable|integer']);
        $data['slug'] = $this->uniqueCategorySlug($data['slug'] ?: $data['title']);
        KbCategory::create($data + ['is_active'=>true]);
        return back()->with('status','دسته‌بندی ساخته شد.');
    }

    public function toggleCategory(KbCategory $category)
    {
        $category->update(['is_active'=>!$category->is_active]);
        return back();
    }

    public function portal(Request $request)
    {
        $categories = KbCategory::where('is_active', true)->with(['articles'=>fn($q)=>$q->where('is_active',true)->where('visibility','public')->latest('id')])->orderBy('order')->get();
        $articles = collect();
        if ($s = trim((string)$request->get('search'))) {
            $articles = KbArticle::with('category')->where('is_active',true)->where('visibility','public')
                ->where(fn($w)=>$w->where('title','like',"%{$s}%")->orWhere('question','like',"%{$s}%")->orWhere('answer','like',"%{$s}%"))->limit(30)->get();
        }
        return view('loyalty::portal.kb', compact('categories','articles'));
    }

    public function portalShow(KbArticle $article)
    {
        abort_unless($article->is_active && $article->visibility === 'public', 404);
        $article->increment('views');
        return view('loyalty::portal.kb_show', compact('article'));
    }

    public function ajax(Request $request)
    {
        $s = trim((string)$request->get('q'));
        if (mb_strlen($s) < 2) return response()->json(['items'=>[]]);
        $items = KbArticle::where('is_active',true)->where('visibility','public')
            ->where(fn($w)=>$w->where('title','like',"%{$s}%")->orWhere('question','like',"%{$s}%")->orWhere('answer','like',"%{$s}%"))->limit(10)->get()
            ->map(fn($a)=>['title'=>$a->title,'desc'=>Str::limit(strip_tags($a->answer),90),'url'=>route('club.kb.show',$a)]);
        return response()->json(['items'=>$items]);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'category_id'=>'nullable|exists:kb_categories,id','title'=>'required|string|max:191','slug'=>'nullable|string|max:191',
            'question'=>'nullable|string|max:500','answer'=>'required|string','visibility'=>'required|in:public,staff','is_active'=>'nullable|boolean',
        ]) + ['is_active'=>$request->boolean('is_active')];
    }
    private function tags(?string $s): array { return array_values(array_filter(array_map('trim', explode(',', (string)$s)))); }
    private function uniqueSlug(string $s, ?int $ignore=null): string
    { $base = Str::slug($s) ?: 'article'; $slug=$base; $i=2; while(KbArticle::where('slug',$slug)->when($ignore,fn($q)=>$q->where('id','!=',$ignore))->exists()) $slug=$base.'-'.$i++; return $slug; }
    private function uniqueCategorySlug(string $s): string
    { $base = Str::slug($s) ?: 'category'; $slug=$base; $i=2; while(KbCategory::where('slug',$slug)->exists()) $slug=$base.'-'.$i++; return $slug; }
}
