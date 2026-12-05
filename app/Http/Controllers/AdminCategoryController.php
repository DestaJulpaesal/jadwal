<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Support\Feedback;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminCategoryController extends Controller
{
    public function index()
    {
        $categories = Category::query()->withCount(['tasks', 'habits', 'goals'])->orderBy('name')->get();

        return view('admin.categories.index', compact('categories'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request, checkUnique: false);
        $trashedCategory = Category::onlyTrashed()->where('name', $data['name'])->first();
        if ($trashedCategory) {
            $trashedCategory->restore();
            $trashedCategory->update(['color' => $data['color']]);

            return Feedback::success(back(), __('ui.feedback.record_restored'));
        }

        $request->validate(['name' => [Rule::unique('categories', 'name')]]);
        Category::create(['user_id' => null, ...$data]);

        return Feedback::success(back(), __('ui.feedback.category_created'));
    }

    public function update(Request $request, Category $category)
    {
        $category->update($this->validated($request));

        return Feedback::success(back(), __('ui.feedback.category_updated'));
    }

    public function destroy(Category $category)
    {
        $usageCount = $category->tasks()->count()
            + $category->habits()->count()
            + $category->goals()->count();

        $category->delete();

        $message = $usageCount > 0
            ? __('ui.feedback.category_deleted_with_items', ['count' => $usageCount])
            : __('ui.feedback.category_deleted');

        return Feedback::success(back(), $message, [
            'label' => 'Urungkan',
            'url' => route('admin.categories.restore', $category->id),
            'method' => 'POST',
        ]);
    }

    public function restore(int $categoryId)
    {
        $category = Category::withTrashed()->findOrFail($categoryId);
        abort_unless($category->trashed(), 404);
        $category->restore();

        return Feedback::success(back(), __('ui.feedback.record_restored'));
    }

    private function validated(Request $request, bool $checkUnique = true): array
    {
        $nameRules = ['required', 'string', 'max:60'];
        if ($checkUnique) {
            $nameRules[] = Rule::unique('categories', 'name')->ignore($request->route('category'));
        }

        return $request->validate([
            'name' => $nameRules,
            'color' => ['required', 'regex:/\A#[0-9a-fA-F]{6}\z/'],
        ]);
    }
}
