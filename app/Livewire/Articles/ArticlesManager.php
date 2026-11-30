<?php

namespace App\Livewire\Articles;

use App\Models\Article;
use App\Models\Project;
use Livewire\Component;
use Livewire\WithPagination;

class ArticlesManager extends Component
{
    use WithPagination;

    public string $search = '';

    public string $statusFilter = 'all';

    public ?int $projectFilter = null;

    public bool $showNewArticleModal = false;

    public ?int $selectedProjectId = null;

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingStatusFilter()
    {
        $this->resetPage();
    }

    public function startNewArticle()
    {
        $projects = Project::where('user_id', auth()->id())->get();

        if ($projects->isEmpty()) {
            session()->flash('warning', 'يرجى إنشاء مشروع / موقع أولاً قبل البدء في كتابة المقالات.');

            return redirect()->route('dashboard');
        }

        if ($projects->count() === 1) {
            return redirect()->route('articles.create', ['project' => $projects->first()->id]);
        }

        $this->selectedProjectId = $projects->first()->id;
        $this->showNewArticleModal = true;
    }

    public function proceedToEditor()
    {
        if ($this->selectedProjectId) {
            return redirect()->route('articles.create', ['project' => $this->selectedProjectId]);
        }
    }

    public function deleteArticle(int $articleId)
    {
        $article = Article::where('id', $articleId)
            ->where('user_id', auth()->id())
            ->first();

        if ($article) {
            $article->delete();
            session()->flash('success', 'تم حذف المقال بنجاح.');
        }
    }

    public function render()
    {
        $user = auth()->user();
        $projects = Project::where('user_id', $user->id)->get();

        $query = Article::where('user_id', $user->id)
            ->with(['project', 'keyword'])
            ->latest();

        if ($this->search) {
            $query->where('title', 'like', '%'.$this->search.'%');
        }

        if ($this->statusFilter !== 'all') {
            $query->where('status', $this->statusFilter);
        }

        if ($this->projectFilter) {
            $query->where('project_id', $this->projectFilter);
        }

        $articles = $query->paginate(10);

        // Calculate statistics
        $totalArticles = Article::where('user_id', $user->id)->count();
        $publishedArticles = Article::where('user_id', $user->id)->where('status', 'published')->count();
        $avgScore = round(Article::where('user_id', $user->id)->avg('seo_score') ?: 0);

        return view('livewire.articles.articles-manager', [
            'articles' => $articles,
            'projects' => $projects,
            'totalArticles' => $totalArticles,
            'publishedArticles' => $publishedArticles,
            'avgScore' => $avgScore,
        ])->layout('layouts.app', ['title' => 'مركز المقالات والمحرر الذكي']);
    }
}
