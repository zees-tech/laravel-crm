<div class="flex flex-col gap-3 px-4 pb-4">
    <div class="flex items-center gap-2 text-xs text-gray-500 dark:text-gray-400">
        <span class="h-px flex-1 bg-gray-200 dark:bg-gray-800"></span>

        @lang('noauth::app.login.or')

        <span class="h-px flex-1 bg-gray-200 dark:bg-gray-800"></span>
    </div>

    <a
        href="{{ route('admin.noauth.redirect') }}"
        class="secondary-button w-full"
    >
        {{ config('noauth.button_label') ?: trans('noauth::app.login.button') }}
    </a>
</div>
