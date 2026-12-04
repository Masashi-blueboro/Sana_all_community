<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use App\Services\ProfileImages;
use Illuminate\Support\Facades\DB;

class UsersController extends Controller
{
    private $user;

    public function __construct(User $user)
    {
        $this->user = $user;
    }

    //this function will return the view of the users index page
    public function index(Request $request)
    {
        $users = $this->user->withTrashed()->with('profile');

        if ($request->filled('search')) {
            $search = trim($request->query('search'));
            $users->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $sorts = [
            'latest' => ['created_at', 'desc'],
            'oldest' => ['created_at', 'asc'],
            'name_asc' => ['name', 'asc'],
            'name_desc' => ['name', 'desc'],
        ];
        $sort = $request->query('sort', 'latest');
        [$column, $direction] = $sorts[$sort] ?? $sorts['latest'];

        $all_users = $users->orderBy($column, $direction)->paginate(10)->withQueryString();
        $userIds = $all_users->getCollection()->modelKeys();

        $pageViewStats = DB::table('page_views')
            ->select('user_id', DB::raw('COUNT(*) as page_view_count'))
            ->whereIn('user_id', $userIds)
            ->groupBy('user_id')
            ->get()
            ->keyBy('user_id');

        $categoryAnalytics = DB::table('category_views')
            ->join('categories', 'category_views.category_id', '=', 'categories.id')
            ->select('category_views.user_id', 'categories.name', DB::raw('COUNT(*) as view_count'))
            ->whereIn('category_views.user_id', $userIds)
            ->groupBy('category_views.user_id', 'categories.id', 'categories.name')
            ->orderByDesc('view_count')
            ->get()
            ->groupBy('user_id');

        return view('admin.admin', compact(
            'all_users',
            'pageViewStats',
            'categoryAnalytics'
        ));
    }

    //this function will deactivate the user
    public function deactivate($id){
        $this->user->destroy($id);
        return redirect()->route('admin.users')->with('status', __('User deactivated.'));
    }

    //this function will activate user 
    public function activate($id){
        $this->user->onlyTrashed()->findOrFail($id)->restore();
        return redirect()->route('admin.users')->with('status', __('User activated.'));
    }

    public function changeRole(Request $request, $id)
    {
        abort_if((int) $id === (int) $request->user()->getKey(), 403);

        $validated = $request->validate([
            'role' => ['required', 'in:' . implode(',', User::ROLES)],
        ]);

        $this->user->withTrashed()->findOrFail($id)->update($validated);

        return redirect()->route('admin.users')->with('status', __('User role updated.'));
    }

    public function destroy(Request $request, ProfileImages $images, $id)
    {
        abort_if((int) $id === (int) $request->user()->getKey(), 403);

        $user = $this->user->withTrashed()->findOrFail($id);
        $userId = $user->getKey();
        $hasOwnedContent = DB::table('communities')->where('owner_id', $userId)->exists()
            || DB::table('events')->where('owner_id', $userId)->exists()
            || DB::table('helps')->where('user_id', $userId)->exists();

        if ($hasOwnedContent) {
            return redirect()->route('admin.users')->with(
                'error',
                __('Transfer or remove this user\'s communities, events, or help listings before deleting the account.')
            );
        }

        $profile = $user->profile()->withTrashed()->first();
        if ($profile) {
            $images->apply($profile, [
                'remove_avatar' => true,
                'remove_cover_image' => true,
            ]);
        }

        DB::transaction(function () use ($user, $userId) {
            DB::table('user_blocks')->where('blocked_by', $userId)->delete();
            DB::table('page_views')->where('user_id', $userId)->delete();
            DB::table('category_views')->where('user_id', $userId)->delete();
            DB::table('sessions')->where('user_id', $userId)->delete();
            DB::table('password_reset_tokens')->where('email', $user->email)->delete();
            $user->forceDelete();
        });

        $images->deleteObsoleteFiles();

        return redirect()->route('admin.users')->with('status', __('User permanently deleted.'));
    }

     // User details: show their activity status and preferred categories
    public function show(User $user)
    {
        // This user's cumulative category view statistics
        $userCategoryStats = DB::table('category_views')
            ->join('categories', 'category_views.category_id', '=', 'categories.id')
            ->select('categories.name', DB::raw('COUNT(*) as view_count'))
            ->where('category_views.user_id', $user->id)
            ->groupBy('categories.id', 'categories.name')
            ->orderBy('view_count', 'desc')
            ->get();

        // This user's recent activity log (such as page-view history)
        $recentPageViews = DB::table('page_views')
            ->where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return view('admin.users.show', compact('user', 'userCategoryStats', 'recentPageViews'));
    }
}
