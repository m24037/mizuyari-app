<?php

namespace App\Http\Controllers;

use App\Services\LineNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;

class LineSettingController extends Controller
{
    /**
     * LINEユーザーIDを保存する（空欄なら連携解除）
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validateWithBag('lineSettings', [
            // LINEのユーザーIDは「U」＋英数字32文字
            'line_user_id' => ['nullable', 'string', 'regex:/^U[0-9a-f]{32}$/'],
        ], [
            'line_user_id.regex' => 'LINEユーザーIDは「U」で始まる33文字です。LINE Developersでコピーしたものを貼ってください。',
        ]);

        $request->user()->update([
            'line_user_id' => $validated['line_user_id'] ?? null,
        ]);

        return Redirect::route('profile.edit')->with('status', 'line-updated');
    }

    /**
     * 登録済みのLINEユーザーIDにテスト通知を送る
     */
    public function test(Request $request, LineNotifier $line): RedirectResponse
    {
        $user = $request->user();

        if (empty($user->line_user_id)) {
            return Redirect::route('profile.edit')->with('status', 'line-not-linked');
        }

        $sent = $line->push(
            $user->line_user_id,
            "{$user->name}さん、水やり記録の通知設定が完了しました！"
        );

        return Redirect::route('profile.edit')
            ->with('status', $sent ? 'line-test-sent' : 'line-test-failed');
    }
}
