<?php

namespace App\Http\Controllers;

use App\Events\MessageDeleted;
use App\Events\MessageEdited;
use App\Events\MessageSent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redis;

class ChatController extends Controller
{
    //

    public function send(Request $request){
//        dd('cccccccccc');

        $messageData = [
            'id' => uniqid(),
            'username' => $request->username,
            'message'  => $request->message,
            'time'     => now()->toDateTimeString(),
        ];

        Redis::rpush('chat:room1', json_encode($messageData));
        Redis::ltrim('chat:room1', -50, -1);

//        dd($request->all());
        broadcast(new MessageSent($request->username, $request->message))->toOthers();
        return response()->json(['status' => 'Message sent']);
    }


    public function getMessages()
    {
       $messages = Redis::lrange('chat:room1', 0, -1);
       $messages = array_map(function ($msg) {
            return json_decode($msg, true);
       }, $messages);
       return response()->json($messages);
    }





    public function edit(Request $request){
        $messages = Redis::lrange('chat:room1', 0, -1);
        foreach ($messages as $index => $msgJson) {
            $msg = json_decode($msgJson, true);

            if ($msg['id'] === $request->id){
                $msg['message'] = $request->message;
                Redis::lset('chat:room1', $index, json_encode($msg));
                broadcast(new MessageEdited($request->id, $request->message))->toOthers();
                return response()->json($msg);

            }
        }
        return response()->json(['error' => 'Message not found'], 404);

    }



    public function delete(Request $request){
        $messages = Redis::lrange('chat:room1', 0, -1);
        foreach ($messages as $index => $msgJson){
            $msg = json_decode($msgJson, true);
            if ($msg['id'] === $request->id){
                Redis::lset('chat:room1', $index, '__deleted__');
                Redis::lrem('chat:room1', $index, '__deleted__');
                broadcast(new MessageDeleted($msg['id']))->toOthers();
                return response()->json(['success' => true]);
            }
        }
        return response()->json(['error' => 'Message not found'], 404);

    }




}
