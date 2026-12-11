<?php

namespace App\Http\Controllers\Api\V1\Notification;

use App\Http\Controllers\Controller;
use App\Http\Requests\V1\Notification\StoreTokenRequest;
use App\Http\Requests\V1\Notification\UpdateNotificationRequest;
use Illuminate\Http\Request;
use App\Models\NotificationSetting;
class NotificationSettingController extends Controller
{
    //
    public function storeToken(StoreTokenRequest $request)
    {
        $data = $request->validated();
        $notificationSetting = NotificationSetting::firstOrCreate(
            ['member_id' => $request->user()->id],
            [
                'allow_all' => true,
                'account_updates' => true,
                'charging_updates' => true,
                'reservation_updates' => true,
            ]
        );
        $notificationSetting->device_token = $data['device_token'];
        $notificationSetting->save();

        return response()->json([
            'message' => 'Device token updated successfully.',
            'data' => $notificationSetting,
        ], 200);
    }
    
    public function getSetting()
    {
        $notificationSetting = NotificationSetting::where('member_id', auth()->id())->first();

        if (!$notificationSetting) {
            return response()->json([
                'message' => 'Notification setting not found for the specified member.',
            ], 404);
        }

        return response()->json($notificationSetting, 200);
    }

    public function updateSetting(UpdateNotificationRequest $request)
    {
        $request->validated();
        $request->merge(['member_id' => auth()->id()]);
        $notificationSetting = NotificationSetting::where('member_id', $request->member_id)->first();

        if (!$notificationSetting) {
            return response()->json([
                'message' => 'Notification setting not found for the specified member.',
            ], 404);
        }

        $notificationSetting->update($request->all());

        return response()->json([
            'message' => 'Notification setting updated successfully.',
            'data' => $notificationSetting,
        ], 200);
    }
    
    // public function createSetting($id)
    // {
    //     $notificationSetting = NotificationSetting::create([
    //         'member_id'             => $id,
    //         'device_token'          => null,
    //         'allow_all'             => true,
    //         'account_updates'       => true,
    //         'charging_updates'      => true,
    //         'reservation_updates'   => true,
    //     ]);

    //     return response()->json($notificationSetting, 200);
    // }

}
