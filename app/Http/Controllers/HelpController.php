<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreHelpRequest;
use App\Http\Requests\UpdateHelpRequest;
use App\Models\Help;
use App\Models\HelpCategory;
use App\Models\UserNotification;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class HelpController extends Controller
{
    public function index(Request $request)
    {
        ////////////////////// Validation ////////////////////////
        $request->validate([
            'keyword' => ['nullable', 'string', 'max:100'],
            'category_id' => [
                'nullable',
                'integer',
                Rule::exists('help_categories', 'id')
                    ->where('is_active', true),
            ],
            'event_date' => [
                'nullable',
                'date',
            ],
            'sort' => [
                'nullable',
                Rule::in([
                    'deadline_asc',
                    'deadline_desc',
                    'created_desc',
                ]),
            ],
            'bookmarked' => [
                'nullable',
                'boolean',
            ],
            'my_helps' => [
                'nullable',
                'boolean',
            ],
            'registered' => [
                'nullable',
                'boolean',
            ],

            'confirmed' => [
                'nullable',
                'boolean',
            ],
        ]);

        ////////////////////////// Carendar ////////////////////////////////
        $calendar = $this->getCalendarData($request);

        $selectedDate = $calendar['selectedDate'];

        //////////////////////////// Help Search ////////////////////////////
        $sort = $request->input('sort', 'created_desc');

        $bookmarkOnly = $request->boolean('bookmarked');
        $myHelpsOnly = $request->boolean('my_helps');
        $registeredOnly = $request->boolean('registered');
        $confirmedOnly = $request->boolean('confirmed');

        $query = Help::query()
            ->where(function ($visibilityQuery) {
                // 公開中かつ開催日が過ぎていないHelpは全員に表示
                $visibilityQuery->where(function ($publishedQuery) {
                    $publishedQuery
                        ->where('status', 'published')
                        ->whereDate('event_start_at', '>=', today());
                });

                // キャンセル済みHelpはオーナー本人だけに表示
                if (Auth::check()) {
                    $visibilityQuery->orWhere(function ($cancelledQuery) {
                        $cancelledQuery
                            ->where('status', 'cancelled')
                            ->where('user_id', Auth::id())
                            ->whereDate('event_start_at', '>=', today());
                    });
                }
            })
            ->with([
                'user',
                'category:id,name',
            ])
            // サイト共通の検索ルール（タイトル・会社名・説明・場所・カテゴリー名。言葉を分けると全部を含むもの）
            ->when($request->filled('keyword'), fn($query) => $query->search($request->input('keyword')))
            ->when($request->filled('category_id'), function ($query) use ($request) {
                $query->where(
                    'category_id',
                    $request->input('category_id')
                );
            })
            ->when(
                $selectedDate !== null,
                function ($query) use ($selectedDate) {
                    $query->whereDate(
                        'event_start_at',
                        $selectedDate
                    );
                }
            )
            ->when(
                $myHelpsOnly,
                function ($query) {
                    if (Auth::check()) {
                        $query->where('user_id', Auth::id());
                    } else {
                        $query->whereRaw('1 = 0');
                    }
                }
            );

        if (Auth::check()) {
            $query->with([
                'applications' => function ($applicationQuery) {
                    $applicationQuery
                        ->where('user_id', Auth::id())
                        ->select([
                            'id',
                            'help_id',
                            'user_id',
                            'status',
                        ]);
                },
            ]);
        }

        /////////////////////// Bookmark Filter ////////////////////////////
        if ($bookmarkOnly && ! $myHelpsOnly) {
            if (Auth::check()) {
                $query->whereHas('bookmarks', function ($bookmarkQuery) {
                    $bookmarkQuery->where('user_id', Auth::id());
                });
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        ///////////////////////// Application Filter /////////////////////////
        if ($confirmedOnly) {
            // 承認済みの応募だけ
            if (Auth::check()) {
                $query->whereHas('applications', function ($applicationQuery) {
                    $applicationQuery
                        ->where('user_id', Auth::id())
                        ->where('status', 'accepted');
                });
            } else {
                $query->whereRaw('1 = 0');
            }
        } elseif ($registeredOnly) {
            // 承認待ち、または却下済みの応募だけ
            if (Auth::check()) {
                $query->whereHas('applications', function ($applicationQuery) {
                    $applicationQuery
                        ->where('user_id', Auth::id())
                        ->whereIn('status', [
                            'pending',
                            'rejected',
                        ]);
                });
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        ///////////////////////// Bookmark Status //////////////////////////
        if (Auth::check()) {
            $query->withCount([
                'bookmarks as is_bookmarked' => function ($bookmarkQuery) {
                    $bookmarkQuery->where(
                        'user_id',
                        Auth::id()
                    );
                },
            ]);
        }

        ///////////////////////// Sort ///////////////////////////////////
        switch ($sort) {
            case 'deadline_asc':
                $query
                    ->orderByRaw('application_deadline IS NULL')
                    ->orderBy('application_deadline', 'asc');
                break;

            case 'deadline_desc':
                $query
                    ->orderByRaw('application_deadline IS NULL')
                    ->orderBy('application_deadline', 'desc');
                break;

            case 'created_desc':
            default:
                $query->orderByDesc('created_at');
                break;
        }

        //////////////////////// Categories /////////////////////////////
        $categories = HelpCategory::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $helps = $query->latest('event_start_at')->paginate(18)->withQueryString();

        return view('helps.index', array_merge([
            'helps' => $helps,
            'sort' => $sort,
            'categories' => $categories,
            'bookmarkOnly' => $bookmarkOnly,
            'myHelpsOnly' => $myHelpsOnly,
        ], $calendar));
    }

    private function getCalendarData(Request $request): array
    {
        $monthParam = $request->input(
            'month',
            now()->format('Y-m')
        );

        try {
            $month = Carbon::createFromFormat(
                'Y-m',
                $monthParam
            )->startOfMonth();
        } catch (\Throwable $e) {
            $month = now()->startOfMonth();
        }

        $selectedDate = null;

        if ($request->filled('event_date')) {
            try {
                $selectedDate = Carbon::createFromFormat(
                    'Y-m-d',
                    $request->input('event_date')
                )->toDateString();
            } catch (\Throwable $e) {
                $selectedDate = null;
            }
        }

        $calendarStart = $month
            ->copy()
            ->startOfMonth()
            ->startOfWeek(Carbon::SUNDAY);

        $calendarEnd = $month
            ->copy()
            ->endOfMonth()
            ->endOfWeek(Carbon::SATURDAY);

        $calendarDays = [];

        for (
            $date = $calendarStart->copy();
            $date->lte($calendarEnd);
            $date->addDay()
        ) {
            $dateString = $date->toDateString();

            $calendarDays[] = [
                'date' => $dateString,
                'is_other_month' => $date->format('Y-m') !== $month->format('Y-m'),
                'is_selected' => $selectedDate === $dateString,
            ];
        }

        $baseQuery = $request->except([
            'page',
            'month',
            'event_date',
        ]);

        $previousQuery = array_merge($baseQuery, [
            'month' => $month
                ->copy()
                ->subMonth()
                ->format('Y-m'),
        ]);

        $nextQuery = array_merge($baseQuery, [
            'month' => $month
                ->copy()
                ->addMonth()
                ->format('Y-m'),
        ]);

        return [
            'calendarDays' => $calendarDays,
            'displayMonth' => \App\Support\LocalizedValue::dateTime($month, 'month-year'),
            'previousMonthUrl' => route(
                'helps.index',
                $previousQuery
            ),
            'nextMonthUrl' => route(
                'helps.index',
                $nextQuery
            ),
            'selectedDate' => $selectedDate,
        ];
    }

    public function create(Request $request)
    {
        $categories = HelpCategory::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return view('helps.create', array_merge(
            [
                'categories' => $categories,
            ],
            $this->getCalendarData($request)
        ));
    }

    public function store(StoreHelpRequest $request)
    {
        $data = $request->validated();

        if ($request->hasFile('image')) {
            $data['image_path'] = $request
                ->file('image')
                ->store('helps', 'public');
        }

        unset($data['image']);

        $help = Help::create([
            ...$data,
            'user_id' => Auth::id(),
            'status' => 'published',
            'published_at' => now(),
        ]);

        return redirect()
            ->route('helps.show', $help)
            ->with('success', 'Help created successfully.');
    }

    public function show(Request $request, Help $help)
    {
        if (
            $help->status !== 'published'
            && Auth::id() !== $help->user_id
        ) {
            abort(404);
        }

        $help->load([
            'user',
            'category',
        ]);

        if (Auth::check()) {
            $help->load([
                'applications' => function ($applicationQuery) {
                    $applicationQuery
                        ->where('user_id', Auth::id())
                        ->select([
                            'id',
                            'help_id',
                            'user_id',
                            'status',
                        ]);
                },
            ]);
        }

        return view('helps.detail', array_merge(
            [
                'help' => $help,
            ],
            $this->getCalendarData($request)
        ));
    }

    public function edit(Request $request, Help $help)
    {
        abort_unless(
            Auth::id() === $help->user_id,
            403
        );

        $categories = HelpCategory::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return view('helps.edit', array_merge(
            [
                'help' => $help,
                'categories' => $categories,
            ],
            $this->getCalendarData($request)
        ));
    }

    public function update(UpdateHelpRequest $request, Help $help)
    {
        abort_unless(
            (int) Auth::id() === (int) $help->user_id,
            403
        );

        $data = $request->validated();

        // フォームの image はDBカラムではないため除外
        unset($data['image']);

        $oldImagePath = $help->image_path;
        $newImagePath = null;

        if ($request->hasFile('image')) {
            $newImagePath = $request
                ->file('image')
                ->store('helps', 'public');

            $data['image_path'] = $newImagePath;
        }

        // 変わった項目を調べてから保存する
        $help->fill($data);
        $changedFields = array_diff(array_keys($help->getDirty()), ['image_crop']);
        $help->save();

        // 画像の位置調整以外が変わっていたら、応募中・採用済みの人に通知する
        if ($changedFields !== []) {
            $owner = Auth::user();

            $applicantIds = $help->applications()
                ->whereIn('status', ['accepted', 'pending'])
                ->where('user_id', '!=', $help->user_id)
                ->pluck('user_id')
                ->unique();

            foreach ($applicantIds as $userId) {
                UserNotification::create([
                    'user_id' => $userId,
                    'sender_name' => $owner->username ?: $owner->name,
                    'type' => 'help_updated',
                    'title' => __('Help updated'),
                    'message' => __("The Help ':title' has been updated.", ['title' => $help->title]),
                    'related_type' => Help::class,
                    'related_id' => $help->id,
                ]);
            }
        }

        // DB更新後に古い画像を削除
        if ($newImagePath && $oldImagePath) {
            Storage::disk('public')->delete($oldImagePath);
        }

        return redirect()
            ->route('helps.show', $help)
            ->with('success', 'Help updated successfully.');
    }

    public function cancel(Request $request, Help $help)
{
    Log::info('Help cancel started', [
        'help_id' => $help->id,
        'status_before' => $help->status,
        'user_id' => $request->user()?->id,
        'owner_id' => $help->user_id,
    ]);

    if ((int) $help->user_id !== (int) $request->user()->id) {
        abort(403);
    }

    if ($help->status === 'cancelled') {
        return back()->with(
            'error',
            __('This Help has already been cancelled.')
        );
    }

    $validated = $request->validate([
        'cancel_reason' => [
            'required',
            'string',
            'max:500',
        ],
    ]);

    try {
        DB::transaction(function () use (
            $request,
            $help,
            $validated
        ): void {
            $owner = $request->user();

            $applicantIds = $help->applications()
                ->whereIn('status', [
                    'accepted',
                    'pending',
                ])
                ->where('user_id', '!=', $help->user_id)
                ->pluck('user_id')
                ->unique();

            $help->status = 'cancelled';
            $help->cancel_reason = $validated['cancel_reason'];
            $help->saveOrFail();

            Log::info('Help saved as cancelled', [
                'help_id' => $help->id,
                'status_after_save' => $help->fresh()->status,
                'applicant_ids' => $applicantIds->values()->all(),
            ]);

            foreach ($applicantIds as $userId) {
                UserNotification::create([
                    'user_id' => $userId,
                    'sender_name' => $owner->username ?: $owner->name,
                    'type' => 'help_cancelled',
                    'title' => __('Help cancelled'),
                    'message' => __(
                        "The Help ':title' has been cancelled.\nReason: :reason",
                        [
                            'title' => $help->title,
                            'reason' => $help->cancel_reason,
                        ]
                    ),
                    'related_type' => Help::class,
                    'related_id' => $help->id,
                ]);
            }
        });
    } catch (\Throwable $e) {
        Log::error('Help cancel failed', [
            'help_id' => $help->id,
            'exception' => $e,
        ]);

        return back()
            ->withInput()
            ->with('error', __('Failed to cancel the Help.'));
    }

    Log::info('Help cancel transaction completed', [
        'help_id' => $help->id,
        'status_after_transaction' => $help->fresh()->status,
    ]);

    return redirect()
        ->route('helps.index')
        ->with(
            'success',
            __('The Help has been cancelled.')
        );
}
}
