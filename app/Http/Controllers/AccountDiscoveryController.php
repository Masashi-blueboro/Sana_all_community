<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\UserBlock;
use App\Rules\PhoneNumber;
use Illuminate\Http\Request;

class AccountDiscoveryController extends Controller
{
    public function index()
    {
        return view('people.index', [
            'people' => collect(),
            'query' => '',
            'searched' => false,
        ]);
    }

    public function search(Request $request)
    {
        $validated = $request->validate([
            'query' => ['required', 'string', 'max:255'],
        ]);

        $term = trim($validated['query']);
        if ($term === '') {
            return view('people.index', [
                'people' => collect(),
                'query' => '',
                'searched' => true,
            ]);
        }

        $viewerId = (int) $request->user()->id;
        $email = filter_var($term, FILTER_VALIDATE_EMAIL) ? mb_strtolower($term) : null;
        $phone = PhoneNumber::isSearchInput($term) ? PhoneNumber::normalize($term) : null;

        $blockedIds = UserBlock::query()
            ->active()
            ->where(fn ($block) => $block->where('blocked_by', $viewerId)->orWhere('user_id', $viewerId))
            ->get(['blocked_by', 'user_id'])
            ->map(fn (UserBlock $block) => (int) $block->blocked_by === $viewerId
                ? (int) $block->user_id
                : (int) $block->blocked_by)
            ->all();

        $people = User::query()
            ->select(['id', 'name', 'username'])
            ->where('id', '!=', $viewerId)
            ->interactableWith($request->user())
            ->whereNotIn('id', $blockedIds)
            ->where(function ($users) use ($term, $email, $phone) {
                if ($email !== null) {
                    $users->where('allow_email_lookup', true)
                        ->where('email', $email);

                    return;
                }

                $users->search($term);
                if ($phone !== null) {
                    $users->orWhere(fn ($query) => $query
                        ->where('allow_phone_lookup', true)
                        ->where('phone_number_normalized', $phone));
                }
            })
            ->with('profile:id,user_id,avatar')
            ->withExists(['followers as is_followed_by_viewer' => fn ($followers) => $followers->where('users.id', $viewerId)])
            ->orderBy('name')
            ->limit(20)
            ->get();

        return view('people.index', [
            'people' => $people,
            'query' => $term,
            'searched' => true,
        ]);
    }
}
