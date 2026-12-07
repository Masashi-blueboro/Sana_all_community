<?php

namespace App\Http\Controllers;

use App\Models\Help;
use App\Models\HelpApplication;
use App\Models\UserNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class HelpApplicationController extends Controller
{
    public function store(Request $request, Help $help)
    {
        $validated = $request->validate([
            'cover_letter' => [
                'nullable',
                'string',
                'max:2000',
            ],
        ]);

        if ($help->status !== 'published') {
            abort(404);
        }

        if (
            $help->application_deadline &&
            $help->application_deadline->isBefore(today())
        ) {
            return back()
                ->withErrors([
                    'application' => 'Applications are closed.',
                ])
                ->withInput();
        }

        if ((int) $help->user_id === (int) Auth::id()) {
            return back()
                ->withErrors([
                    'application' => 'You cannot apply to your own job.',
                ])
                ->withInput();
        }
        abort_unless(
            $help->user && Auth::user()->canInteractWith($help->user),
            403,
            __('Interactions between teachers and students are disabled.')
        );

        $alreadyApplied = $help->applications()
            ->where('user_id', Auth::id())
            ->exists();

        if ($alreadyApplied) {
            return back()
                ->withErrors([
                    'application' => 'You have already applied for this job.',
                ])
                ->withInput();
        }

        $help->applications()->create([
            'user_id' => Auth::id(),
            'cover_letter' => $validated['cover_letter'] ?? null,
            'status' => 'pending',
            'applied_at' => now(),
        ]);

        UserNotification::create([
            'user_id' => $help->user_id,
            'sender_name' => Auth::user()->username ?: 'Unknown user',
            'type' => 'help_application',
            'title' => 'New help application',
            'message' => (Auth::user()->username ?: 'Unknown user') . ' applied to your help "' . $help->title . '".',
            'related_type' => Help::class,
            'related_id' => $help->id,
        ]);

        return redirect()
            ->route('helps.show', $help)
            ->with('success', 'Your application has been submitted.');
    }

    /**
     * List applicants for the listing owner
     */
    public function index(Help $help)
    {
        // Only the user who created the listing can view it
        abort_unless(
            Auth::id() === $help->user_id,
            403
        );

        $help->load('user');

        $applications = $help->applications()
            ->whereHas('user', fn ($query) => $query->interactableWith(Auth::user()))
            ->with('user')
            ->orderByDesc('applied_at')
            ->paginate(20);

        return view('helps.applications.index', [
            'help' => $help,
            'applications' => $applications,
        ]);
    }

    /**
     * Approve or reject an application
     */
    public function updateStatus(
        Request $request,
        Help $help,
        HelpApplication $application
    ) {
        abort_unless(
            Auth::id() === $help->user_id,
            403
        );

        // Prevent actions on applications for a different listing
        abort_unless(
            (int) $application->help_id === (int) $help->id,
            404
        );
        abort_unless(
            $application->user && Auth::user()->canInteractWith($application->user),
            403,
            __('Interactions between teachers and students are disabled.')
        );

        $validated = $request->validate([
            'status' => [
                'required',
                Rule::in([
                    'accepted',
                    'rejected',
                ]),
            ],
        ]);

        if ($application->status !== 'pending') {
            return back()->withErrors([
                'application' => 'This application has already been processed.',
            ]);
        }

        $application->update([
            'status' => $validated['status'],
        ]);

        $accepted = $validated['status'] === 'accepted';

        UserNotification::create([
            'user_id' => $application->user_id,
            'sender_name' => Auth::user()->username ?: 'Unknown user',
            'type' => $accepted ? 'help_application_accepted' : 'help_application_rejected',
            'title' => $accepted ? 'Help application accepted' : 'Help application rejected',
            'message' => $accepted
                ? "Your application for '{$help->title}' was accepted."
                : "Your application for '{$help->title}' was rejected.",
            'related_type' => Help::class,
            'related_id' => $help->id,
        ]);

        return back()->with(
            'success',
            $accepted
                ? 'Applicant accepted.'
                : 'Applicant rejected.'
        );
    }


    /**
     * Withdraw the current user's application
     */
    public function cancel(
        Help $help,
        HelpApplication $application
    ) {
        // Prevent actions on an application linked to a different Help
        abort_unless(
            (int) $application->help_id === (int) $help->id,
            404
        );

        // Users can withdraw only their own applications
        abort_unless(
            (int) $application->user_id === (int) Auth::id(),
            403
        );

        if (! $application->canBeCancelled()) {
            return back()->withErrors([
                'application' => 'This application cannot be cancelled.',
            ]);
        }

        $application->update([
            'status' => HelpApplication::STATUS_CANCELLED,
        ]);

        return redirect()
            ->route('helps.show', $help)
            ->with('success', 'Your application has been cancelled.');
    }
}
