<div {{ $attributes->class(['w-full overflow-x-auto']) }}>
    <table class="w-full min-w-[800px] border-collapse text-left">
        {{ $slot }}
    </table>
</div>
