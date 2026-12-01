<section>
    <header>
        <h2 class="text-lg font-medium text-gray-900">
            LINE通知
        </h2>

        <p class="mt-1 text-sm text-gray-600">
            水やりの予定日を過ぎた植物があると、毎朝LINEでお知らせします。
            公式アカウント「水やり記録」を友だち追加してから、LINEユーザーIDを登録してください。
        </p>
    </header>

    <form method="post" action="{{ route('line-settings.update') }}" class="mt-6 space-y-6">
        @csrf
        @method('patch')

        <div>
            <x-input-label for="line_user_id" value="LINEユーザーID" />
            <x-text-input
                id="line_user_id"
                name="line_user_id"
                type="text"
                class="mt-1 block w-full font-mono"
                :value="old('line_user_id', $user->line_user_id)"
                placeholder="U1234567890abcdef1234567890abcdef"
                autocomplete="off"
            />
            <x-input-error class="mt-2" :messages="$errors->lineSettings->get('line_user_id')" />
            <p class="mt-2 text-xs text-gray-500">
                空欄にして保存すると、LINE通知の連携を解除します。
            </p>
        </div>

        <div class="flex items-center gap-4">
            <x-primary-button>保存</x-primary-button>

            @if (session('status') === 'line-updated')
                <p
                    x-data="{ show: true }"
                    x-show="show"
                    x-transition
                    x-init="setTimeout(() => show = false, 2000)"
                    class="text-sm text-gray-600"
                >保存しました。</p>
            @endif
        </div>
    </form>

    @if ($user->line_user_id)
        <form method="post" action="{{ route('line-settings.test') }}" class="mt-4">
            @csrf
            <x-secondary-button type="submit">テスト通知を送る</x-secondary-button>
        </form>
    @endif

    @if (session('status') === 'line-test-sent')
        <p class="mt-2 text-sm text-green-600">テスト通知を送りました。LINEを確認してください。</p>
    @elseif (session('status') === 'line-test-failed')
        <p class="mt-2 text-sm text-red-600">送信に失敗しました。IDが正しいか、公式アカウントを友だち追加しているか確認してください。</p>
    @elseif (session('status') === 'line-not-linked')
        <p class="mt-2 text-sm text-red-600">先にLINEユーザーIDを登録してください。</p>
    @endif
</section>
