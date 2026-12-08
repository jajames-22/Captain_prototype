<?php

namespace App\Http\Controllers;

use App\Models\ChatChannel;
use App\Models\ChatMessage;
use App\Models\ResearchGroup;
use App\Services\PaperStructureService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ChatController extends Controller
{
    public function discussionsHub(Request $request): RedirectResponse
    {
        $user = $request->user();
        $groupId = $user->active_group_id ?: $user->memberships()->value('group_id');

        if (! $groupId) {
            return redirect()->route('groups.index')->with('status', 'Create or join a research group first to access Group Discussions.');
        }

        return redirect()->route('chat.index', ['group' => $groupId]);
    }

    public function index(
        Request $request,
        ResearchGroup $group,
        PaperStructureService $structure,
        ?ChatChannel $channel = null
    ): View {
        $user = $request->user();
        $role = $user->roleInGroup($group);
        abort_unless($role !== null || $user->is_system_admin, 403);

        $user->updateQuietly(['active_group_id' => $group->id]);

        if ($group->chatChannels()->doesntExist()) {
            $structure->initializeDefaultChannels($group);
        }

        $channels = $group->chatChannels()->get();
        $activeChannel = $channel && $channel->group_id === $group->id
            ? $channel
            : $channels->first();

        $messages = $activeChannel
            ? $activeChannel->messages()->with('sender')->limit(100)->get()
            : collect();

        $group->load(['tasks.assignee', 'chapters', 'researchers']);

        return view('chat.index', [
            'group' => $group,
            'role' => $role ?? 'admin',
            'channels' => $channels,
            'activeChannel' => $activeChannel,
            'messages' => $messages,
        ]);
    }

    public function storeChannel(Request $request, ResearchGroup $group): RedirectResponse
    {
        abort_unless($request->user()->isMemberOf($group), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'description' => ['nullable', 'string', 'max:200'],
        ]);

        $slug = Str::slug($validated['name']) ?: 'channel-'.time();

        $channel = ChatChannel::firstOrCreate(
            ['group_id' => $group->id, 'slug' => $slug],
            [
                'name' => Str::lower($validated['name']),
                'description' => $validated['description'] ?? null,
            ]
        );

        return redirect()->route('chat.index', ['group' => $group->id, 'channel' => $channel->id]);
    }

    public function storeMessage(
        Request $request,
        ResearchGroup $group,
        ChatChannel $channel
    ): RedirectResponse|JsonResponse {
        $user = $request->user();
        abort_unless($user->roleInGroup($group) !== null, 403);
        abort_unless($channel->group_id === $group->id, 404);

        $validated = $request->validate([
            'content' => ['required', 'string', 'max:2500'],
        ]);

        $message = ChatMessage::create([
            'channel_id' => $channel->id,
            'sender_id' => $user->id,
            'content' => $validated['content'],
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'id' => $message->id,
                'sender_name' => $user->name,
                'sender_initials' => $user->initials(),
                'content' => $message->content,
                'time' => $message->created_at?->format('h:i A'),
            ]);
        }

        return back();
    }

    public function pollMessages(
        Request $request,
        ResearchGroup $group,
        ChatChannel $channel
    ): JsonResponse {
        abort_unless($request->user()->roleInGroup($group) !== null, 403);
        abort_unless($channel->group_id === $group->id, 404);

        $afterId = $request->integer('after_id', 0);

        $messages = $channel->messages()
            ->with('sender')
            ->where('id', '>', $afterId)
            ->limit(50)
            ->get()
            ->map(fn (ChatMessage $m) => [
                'id' => $m->id,
                'sender_id' => $m->sender_id,
                'sender_name' => $m->sender->name,
                'sender_initials' => $m->sender->initials(),
                'content' => $m->content,
                'time' => $m->created_at?->format('h:i A'),
            ]);

        return response()->json(['messages' => $messages]);
    }
}
