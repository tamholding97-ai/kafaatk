<?php

namespace Modules\ApiVersion1\Http\Controllers;

use App\Models\User;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Str;
use Modules\ApiVersion1\Http\Resources\LiveChatFavoriteListResource;
use Modules\ApiVersion1\Http\Resources\LiveChatMessageResource;
use Modules\ApiVersion1\Http\Resources\LiveChatUserResource;
use Modules\LiveChat\Facades\LiveChat;
use Modules\LiveChat\Models\LiveChatFavorite;
use Modules\LiveChat\Models\LiveChatMessage;

class LiveChatController extends Controller
{
    public function getUsers(Request $request)
    {
        $authId = Auth::id();

        $latestMessageTime = LiveChatMessage::select('created_at')
            ->where(function ($q) {
                $q->whereColumn('from_id', 'users.id')
                    ->orWhereColumn('to_id', 'users.id');
            })
            ->where(function ($q) use ($authId) {
                $q->where('from_id', $authId)
                    ->orWhere('to_id', $authId);
            })
            ->latest()
            ->limit(1);
        $latestMessageText = LiveChatMessage::select('body')
            ->where(function ($q) {
                $q->whereColumn('from_id', 'users.id')
                    ->orWhereColumn('to_id', 'users.id');
            })
            ->where(function ($q) use ($authId) {
                $q->where('from_id', $authId)
                    ->orWhere('to_id', $authId);
            })
            ->latest()
            ->limit(1);

        $unseenMessages = LiveChatMessage::selectRaw('COUNT(*)')
            ->whereColumn('from_id', 'users.id')
            ->where('to_id', $authId)
            ->where('seen', 0);

        $users = User::where('id', '!=', $authId)
            ->isActive()
            ->companyBranchFilter()
            ->where(function ($q) use ($authId) {
                $q->whereHas('sentMessages', function ($q) use ($authId) {
                    $q->where('to_id', $authId);
                })
                    ->orWhereHas('receivedMessages', function ($q) use ($authId) {
                        $q->where('from_id', $authId);
                    });
            })
            ->select([
                'users.id',
                'users.name',
                'users.email',
                'users.image',
                'users.gender',
                'users.department_id',
                'users.designation_id',
                'users.employee_id',
                'users.active_status',
            ])
            ->selectSub($latestMessageTime, 'last_message_time')
            ->selectSub($latestMessageText, 'last_message')
            ->selectSub($unseenMessages, 'unseen_messages')
            ->orderBy('last_message_time', 'desc')
            ->paginate($request->per_page ?? 30);

        $data = LiveChatUserResource::collection($users);

        return successResponse('User List', $data);
    }

    public function userDetails(Request $request)
    {
        $user = User::where('id', $request['id'])->with(['designation', 'department'])->first();
        $data['user'] = new LiveChatUserResource($user);

        $query = LiveChat::fetchMessagesQuery($request['id'])->latest();
        $messages = $query->paginate($request->per_page ?? 30);
        $totalMessages = $messages->total();
        $lastPage = $messages->lastPage();

        $response = LiveChatMessageResource::collection($messages);
        $response['total'] = $totalMessages;
        $response['last_page'] = $lastPage;
        $response['last_message_id'] = collect($messages->items())->last()->id ?? null;

        $data['messages'] = $response;

        return successResponse('User details', $data);
    }

    public function userMessages(Request $request)
    {
        $query = LiveChat::fetchMessagesQuery($request['user_id'])->latest();
        $messages = $query->paginate($request->per_page ?? 30);
        $totalMessages = $messages->total();
        $lastPage = $messages->lastPage();

        $response = LiveChatMessageResource::collection($messages);
        $response['total'] = $totalMessages;
        $response['last_page'] = $lastPage;
        $response['last_message_id'] = collect($messages->items())->last()->id ?? null;

        return successResponse('User Messages', $response);
    }

    public function send(Request $request)
    {
        try {
            $attachment = null;
            $attachment_title = null;
            $to_id = $request->user_id;

            if ($request->hasFile('file')) {
                $allowed_images = LiveChat::getAllowedImages();
                $allowed_files = LiveChat::getAllowedFiles();
                $allowed = array_merge($allowed_images, $allowed_files);

                $file = $request->file('file');
                // check file size
                if ($file->getSize() < LiveChat::getMaxUploadSize()) {
                    if (in_array(strtolower($file->extension()), $allowed)) {
                        $attachment_title = $file->getClientOriginalName();
                        $attachment = Str::uuid().'.'.$file->extension();
                        $file->storeAs(config('livechat.attachments.folder'), $attachment, config('livechat.storage_disk_name'));
                    } else {
                        throwException('File extension not allowed!');
                    }
                } else {
                    throwException('File size you are trying to upload is too large!');
                }
            }

            $message = LiveChat::newMessage([
                'from_id' => Auth::user()->id,
                'to_id' => $to_id,
                'body' => htmlentities(trim($request['message']), ENT_QUOTES, 'UTF-8'),
                'attachment' => ($attachment) ? json_encode((object) [
                    'new_name' => $attachment,
                    'old_name' => htmlentities(trim($attachment_title), ENT_QUOTES, 'UTF-8'), // original name from user
                    'disk' => config('livechat.storage_disk_name'),
                    'folder' => config('livechat.attachments.folder'),
                    'uploaded' => now()->toDateTimeString(),
                ]) : null,
            ]);

            // fetch message to send it with the response
            $messageData = LiveChat::parseMessage($message);

            // send to user using pusher
            if (Auth::user()->id != $to_id) {
                LiveChat::push('private-livechat.'.$to_id, 'messaging', [
                    'from_id' => Auth::user()->id,
                    'to_id' => $to_id,
                    'message' => LiveChat::messageCard($messageData, true),
                ]);
            }
            $data = new LiveChatMessageResource($message);

            return successResponse('Message sent successfully', $data);
        } catch (Exception $exception) {
            errorResponse($exception->getMessage(), $exception->getCode());
        }
    }

    public function favoriteUsers(Request $request)
    {
        $favorites = LiveChatFavorite::with('user')->where('user_id', Auth::user()->id)->get();

        $data = LiveChatFavoriteListResource::collection($favorites);

        return successResponse('Favorite User List', $data);
    }

    public function makeFavorite(Request $request)
    {
        $request->validate([
            'user_id' => 'required|exists:users,id',
        ]);
        try {
            $userId = $request['user_id'];

            $favoriteStatus = LiveChat::inFavorite($userId) ? 0 : 1;
            LiveChat::makeInFavorite($userId, $favoriteStatus);

            return successResponse('Favorite status updated successfully!');
        } catch (Exception $exception) {
            errorResponse($exception->getMessage(), $exception->getCode());
        }
    }

    public function pusherConfig()
    {
        $data = [
            'app_id' => config('broadcasting.connections.pusher.app_id'),
            'app_key' => config('broadcasting.connections.pusher.key'),
            'app_secret' => config('broadcasting.connections.pusher.secret'),
            'cluster' => config('broadcasting.connections.pusher.options.cluster'),
            'channel_name' => 'private-livechat.'.Auth::id(),
            'listen_event_name' => 'private-livechat.'.Auth::id(),
        ];

        return successResponse('Pusher Config.', $data);
    }

    public function seen(Request $request)
    {
        try {
            LiveChat::makeSeen($request['user_id']);

            return successResponse('Message seen successfully');
        } catch (Exception $exception) {
            errorResponse($exception->getMessage(), $exception->getCode());
        }
    }

    /**
     * Search in messenger
     *
     * @return JsonResponse
     */
    public function search(Request $request)
    {
        $input = trim(filter_var($request['input']));
        $records = User::where('id', '!=', Auth::user()->id)
            ->isActive()
            ->companyBranchFilter()
            ->where('name', 'LIKE', "%{$input}%")
            ->with(['designation', 'department'])
            ->paginate($request->per_page ?? 30);

        // Avatar is already available through User model's avatar attribute
        return Response::json([
            'records' => $records->items(),
            'total' => $records->total(),
            'last_page' => $records->lastPage(),
        ], 200);
    }

    /**
     * Get shared photos
     *
     * @return JsonResponse
     */
    public function sharedPhotos(Request $request)
    {
        $images = LiveChat::getSharedPhotos($request['user_id']);

        foreach ($images as $image) {
            $image = asset(config('livechat.attachments.folder').$image);
        }

        // send the response
        return Response::json([
            'shared' => $images ?? [],
        ], 200);
    }

    public function updateActiveStatus(Request $request)
    {
        $activeStatus = $request['status'] > 0 ? 1 : 0;
        $status = User::where('id', Auth::user()->id)->update(['active_status' => $activeStatus]);

        return successResponse('Status updated successfully', $status);
    }

    public function broadcastingAuth(Request $request)
    {
        // LOG EVERYTHING
        Log::info('=== PUSHER AUTH REQUEST ===');
        Log::info('Headers:', $request->headers->all());
        Log::info('Method:', [$request->method()]);
        Log::info('Content-Type:', [$request->header('Content-Type')]);
        Log::info('Authorization:', [$request->header('Authorization')]);
        Log::info('All Input:', $request->all());
        Log::info('Raw Input:', [$request->getContent()]);
        Log::info('socket_id:', [$request->input('socket_id')]);
        Log::info('channel_name:', [$request->input('channel_name')]);
        Log::info('User:', [auth()->user()]);
        Log::info('===========================');

        $response = LiveChat::pusherAuth(
            $request->user(),
            Auth::user(),
            $request['channel_name'],
            $request['socket_id']
        );

        return successResponse('Broadcasting Auth', $response);
    }
}
