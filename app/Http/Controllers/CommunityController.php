<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use App\Models\Category;
use App\Models\Community;
use App\Models\Event;

class CommunityController extends Controller
{
    /**
     * 1. コミュニティ一覧・発見ページ (Discover)
     */
    public function index(Request $request)
    {
        $keyword = trim((string) $request->input('search'));
        $sort = in_array($request->input('sort'), ['latest', 'oldest', 'name'], true)
            ? $request->input('sort')
            : 'latest';
        // サイドバーの絞り込み（joined: 参加中 / owned: 自分が作った）
        $filter = in_array($request->input('filter'), ['joined', 'owned'], true)
            ? $request->input('filter')
            : null;
        $userId = $request->user()->id;

        // 招待のみのコミュニティは、オーナー・メンバー・招待中の人の一覧にだけ出す
        $communities = Community::visibleTo($request->user())->when($filter === 'joined', function ($query) use ($userId) {
            $query->where(function ($query) use ($userId) {
                $query->where('owner_id', $userId)
                    ->orWhereHas('memberships', fn ($query) => $query->where('user_id', $userId)->where('status', 'approved'));
            });
        })->when($filter === 'owned', fn ($query) => $query->where('owner_id', $userId))
            // 名前・説明・場所・カテゴリー（どの言語の表示名でも）で探す
            ->when($keyword !== '', fn ($query) => $query->search($keyword))
            ->withCount([
                'memberships as approved_members_count' => fn ($query) => $query->where('status', 'approved'),
            ])->withExists([
                'memberships as owner_is_member' => fn ($query) => $query->where('status', 'approved')
                    ->whereColumn('user_id', 'communities.owner_id'),
            ])
            ->when($sort === 'latest', fn ($query) => $query->latest())
            ->when($sort === 'oldest', fn ($query) => $query->oldest())
            ->when($sort === 'name', fn ($query) => $query->orderBy('name'))
            ->get();
        $upcomingEvents = $this->withCardData(Event::with('community'))
            ->where('status', 'published')
            ->where('start_at', '>=', now())
            ->whereHas('community', fn ($query) => $query->visibleTo($request->user()))
            // 検索中・サイドバーで絞り込み中は、一覧に出ているコミュニティのイベントだけにする
            ->when($keyword !== '' || $filter !== null, fn ($query) => $query->whereIn('community_id', $communities->pluck('id')))
            ->orderBy('start_at')
            ->limit(10)
            ->get();

        return view('community.index', compact('communities', 'upcomingEvents', 'keyword', 'sort', 'filter'));
    }

    /**
     * イベントをカード（events.partials.card）で出すのに使う、カテゴリーと自分がブックマークしたかの情報を一緒に読む
     */
    private function withCardData($query)
    {
        return $query->with('categories')
            ->withExists(['bookmarkedBy as is_bookmarked' => fn ($query) => $query->where('users.id', Auth::id())]);
    }

    /**
     * 2. コミュニティ新規作成フォーム画面
     */
    public function create()
    {
        $editing = false;
        $title = 'Create Community';
        $categoryOptions = $this->categoryOptions();

        return view('community.create', compact('editing', 'title', 'categoryOptions'));
    }

    /**
     * カテゴリーの選択肢（管理画面で作ったカテゴリー。値は名前、表示は今の言語）
     * 編集のときは、管理画面に無い今のカテゴリー（以前の固定の 6 つなど）も残して、そのまま保存できるようにする
     */
    private function categoryOptions(?Community $community = null)
    {
        $options = Category::query()
            ->orderBy('name')
            ->get()
            ->mapWithKeys(fn (Category $category) => [$category->name => $category->localized_name]);

        if ($community?->category && ! $options->has($community->category)) {
            $options->put($community->category, Community::getLocalizedCategoryName($community->category));
        }

        return $options;
    }

    /**
     * 3. コミュニティ新規登録の保存処理
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            // 管理画面で作ったカテゴリーだけ選べる
            'category' => ['required', 'string', 'max:100', Rule::in($this->categoryOptions()->keys()->all())],
            'location' => 'nullable|string|max:255',
            'description' => 'required|string',
            'visibility' => 'required|in:public,approval,private',
            'guidelines' => 'nullable|string|max:5000',
            'icon' => 'nullable|image|mimes:jpeg,png,jpg|max:5120',
            'cover_image' => 'nullable|image|mimes:jpeg,png,jpg|max:5120',
            ...$this->coverCropRules(),
        ]);

        $community = $request->user()->communitiesOwned()->make(collect($validated)->except([
            'icon',
            'cover_image',
            'image_crop',
            'icon_crop',
        ])->all());

        if ($request->hasFile('icon')) {
            $community->icon = $request->file('icon')->store('communities/icons', 'public');
        }

        if ($request->hasFile('cover_image')) {
            $community->image = $request->file('cover_image')->store('communities/covers', 'public');
        }

        $community->image_crop = $this->coverCrop($community, $validated);
        $community->icon_crop = $this->coverCrop($community, $validated, 'icon_crop');
        $community->save();

        return redirect()->route('community.index');
    }

    /**
     * 4. コミュニティ詳細ページ
     */
    public function show(Request $request, $id)
    {
        $community = Community::with([
            'owner.profile',
            'owner',
            // 中止したイベントは Upcoming に出さない（一覧ページの Upcoming と同じく公開中だけ）
            'events' => fn ($query) => $this->withCardData($query)
                ->where('status', 'published')
                ->where('start_at', '>=', now())
                ->orderBy('start_at')
                ->limit(5),
            'members' => fn ($query) => $query->wherePivot('status', 'approved')->with('profile'),
        ])->findOrFail($id);
        // 招待のみのコミュニティは、関係ない人には存在しないものとして扱う
        abort_unless($community->isVisibleTo($request->user()), 404);
        $allEvents = $this->withCardData($community->events())
            ->where('status', 'published')
            ->where('start_at', '>=', now())
            ->orderBy('start_at')
            ->get();
        // 終了・中止したイベントは Events タブの下の欄に新しい順で出す（下書きは出さない）
        $pastEvents = $this->withCardData($community->events())
            ->where(fn ($query) => $query->where('status', 'cancelled')
                ->orWhere(fn ($query) => $query->where('status', 'published')->where('start_at', '<', now())))
            ->orderByDesc('start_at')
            ->get();
        // タブの横の数字は、画面に出しているイベントの合計にする
        $eventCount = $allEvents->count() + $pastEvents->count();
        $memberCount = $community->memberships()->where('status', 'approved')->count();
        if (! $community->memberships()->where('user_id', $community->owner_id)->where('status', 'approved')->exists()) {
            $memberCount++;
        }

        $canChat = $community->hasMember($request->user());
        $unreadCount = $canChat ? $community->unreadMessagesCountFor($request->user()) : 0;
        $unreadSenders = $canChat ? $community->unreadSenderNamesFor($request->user()) : [];
        // 自分の参加状況（null: 未参加 / pending: 申請中 / approved: 参加中）
        $membershipStatus = $community->memberships()->where('user_id', $request->user()->id)->value('status');
        // オーナーと副管理者に見せる参加申請の一覧
        $canManage = $community->canManage($request->user());
        $pendingMembers = $canManage
            ? $community->members()->wherePivot('status', 'pending')->with('profile')->get()
            : collect();
        // オーナーだけに見せる、承諾待ちの招待の一覧
        $invitedMembers = $request->user()->id === $community->owner_id
            ? $community->members()->wherePivot('status', 'invited')->with('profile')->get()
            : collect();

        return view('community.show', compact(
            'community', 'allEvents', 'pastEvents', 'eventCount', 'memberCount', 'canChat', 'unreadCount', 'unreadSenders', 'membershipStatus', 'pendingMembers', 'invitedMembers', 'canManage'
        ));
    }

    /**
     * 5. コミュニティ編集画面
     */
    public function edit($id)
    {
        $editing = true;
        $title = 'Edit Community';
        $community = Community::findOrFail($id);
        abort_unless($community->owner_id === Auth::id(), 403);

        $categoryOptions = $this->categoryOptions($community);

        return view('community.create', compact('editing', 'title', 'community', 'categoryOptions'));
    }

    /**
     * 6. コミュニティ更新処理
     */
    public function update(Request $request, $id)
    {
        $community = Community::findOrFail($id);
        abort_unless($community->owner_id === Auth::id(), 403);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            // 管理画面のカテゴリーに加えて、今のカテゴリーのままでも保存できる
            'category' => ['required', 'string', 'max:100', Rule::in($this->categoryOptions($community)->keys()->all())],
            'location' => 'nullable|string|max:255',
            'description' => 'required|string',
            'visibility' => 'required|in:public,approval,private',
            'guidelines' => 'nullable|string|max:5000',
            'icon' => 'nullable|image|mimes:jpeg,png,jpg|max:5120',
            'cover_image' => 'nullable|image|mimes:jpeg,png,jpg|max:5120',
            ...$this->coverCropRules(),
        ]);

        $community->fill(collect($validated)->except(['icon', 'cover_image', 'image_crop', 'icon_crop'])->all());

        // 画像を差し替えた場合は古いファイルを削除する
        if ($request->hasFile('icon')) {
            if ($community->icon) {
                Storage::disk('public')->delete($community->icon);
            }
            $community->icon = $request->file('icon')->store('communities/icons', 'public');
        }

        if ($request->hasFile('cover_image')) {
            if ($community->image) {
                Storage::disk('public')->delete($community->image);
            }
            $community->image = $request->file('cover_image')->store('communities/covers', 'public');
        }

        $community->image_crop = $this->coverCrop($community, $validated);
        $community->icon_crop = $this->coverCrop($community, $validated, 'icon_crop');
        $community->save();

        return redirect()->route('community.show', $community->id);
    }

    /**
     * カバー画像とアイコンの位置とズームの決まり（作成・編集で同じ。イベントと同じ決まり）
     * ズーム 1 = 写真全体が枠に入る大きさ。大きくすると写真の一部を大きく見せる
     */
    private function coverCropRules(): array
    {
        $rules = [];
        foreach (['image_crop', 'icon_crop'] as $field) {
            $rules[$field] = 'nullable|array';
            $rules[$field.'.zoom'] = 'nullable|numeric|min:1|max:10';
            $rules[$field.'.x'] = 'nullable|numeric|min:0|max:100';
            $rules[$field.'.y'] = 'nullable|numeric|min:0|max:100';
        }

        return $rules;
    }

    /**
     * 保存する画像の位置とズーム（$field は image_crop＝カバー画像 か icon_crop＝アイコン）。
     * 画像がないときは null。調整が送られていないときは今の値のまま。
     */
    private function coverCrop(Community $community, array $validated, string $field = 'image_crop'): ?array
    {
        $image = $field === 'icon_crop' ? $community->icon : $community->image;
        if (! $image) {
            return null;
        }

        $crop = $validated[$field] ?? null;

        if (! is_array($crop) || ! isset($crop['zoom'], $crop['x'], $crop['y'])) {
            return $community->{$field};
        }

        return [
            'zoom' => (float) $crop['zoom'],
            'x' => (float) $crop['x'],
            'y' => (float) $crop['y'],
        ];
    }

    public function destroy($id)
    {
        $community = Community::findOrFail($id);
        abort_unless($community->owner_id === Auth::id(), 403);

        $community->delete();

        return redirect()->route('community.index');
    }

}
