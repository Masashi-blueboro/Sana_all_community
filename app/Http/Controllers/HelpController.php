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
                // Show published Help listings to everyone if their event date has not passed
                $visibilityQuery->where(function ($publishedQuery) {
                    $publishedQuery
                        ->where('status', 'published')
                        ->whereDate('event_start_at', '>=', today());
                });

                // Show cancelled Help listings only to their owner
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
            // Site-wide search rules (title, company name, description, location, and category; all split terms must match)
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
            // Approved applications only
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
            // Pending or rejected applications only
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

        // Exclude image because it is not a database column
        unset($data['image']);

        $oldImagePath = $help->image_path;
        $newImagePath = null;

        if ($request->hasFile('image')) {
            $newImagePath = $request
                ->file('image')
                ->store('helps', 'public');

            $data['image_path'] = $newImagePath;
        }

        // Check which fields changed before saving
        $help->fill($data);
        $changedFields = array_diff(array_keys($help->getDirty()), ['image_crop']);
        $help->save();

        // Notify applicants with pending or approved applications if any field other than the image crop changes
        if ($changedFields !== []) {
            $owner = Auth::user();

            $applicantIds = $help->applications()
                ->whereIn('status', ['accepted', 'pending'])
                ->where('user_id', '!=', $help->user_id)
                ->whereHas('user', fn ($user) => $user->interactableWith($owner))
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

        // Delete the old image after updating the database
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
                ->whereHas('user', fn ($user) => $user->interactableWith($owner))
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
