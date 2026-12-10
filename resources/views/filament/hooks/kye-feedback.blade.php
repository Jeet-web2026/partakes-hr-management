<div
    x-data
    x-init="$nextTick(() => {
        const item = [...document.querySelectorAll('.fi-sidebar-item')].find(
            (li) => li.querySelector('.fi-sidebar-item-label')?.textContent.trim() === 'KYE'
        );

        if (! item) return;

        item.querySelector('[data-kye-feedback]')?.remove();
        item.style.position = 'relative';
        item.appendChild($el.firstElementChild);
    })">
    <div
        data-kye-feedback
        x-data="{ open: false, x: 0, y: 0 }"
        x-show="$store.sidebar.isOpen"
        x-on:keydown.escape.window="open = false"
        x-on:resize.window="open = false"
        style="position: absolute; top: 50%; right: 0.5rem; transform: translateY(-50%); z-index: 20;">

        {{-- plus button --}}
        <button
            type="button"
            data-kye-plus
            x-on:click="
                const r = $el.getBoundingClientRect();
                x = Math.min(r.right + 16, window.innerWidth - 200);
                y = r.top + r.height / 2;
                open = ! open;
            "
            x-bind:aria-expanded="open"
            aria-label="KYE options"
            style="display: flex; align-items: center; justify-content: center; width: 1.5rem; height: 1.5rem; border: 1px solid rgba(255,255,255,0.15); border-radius: 0.375rem; color: #fff; font-size: 1rem; line-height: 1;">
            +
        </button>

        {{-- popup: teleported to body so the sidebar cannot clip it --}}
        <template x-teleport="body">
            <div
                x-show="open"
                x-on:click.outside="if (! $event.target.closest('[data-kye-plus]')) open = false"
                x-bind:style="{ left: x + 'px', top: y + 'px' }"
                style="display: none; position: fixed; transform: translateY(-50%); z-index: 50;">
                <div
                    x-on:click="if (! $event.target.closest('a, button')) $el.querySelector('a, button')?.click()"
                    style="display: flex; align-items: center; gap: 0.5rem; padding: 0.375rem 0.75rem; white-space: nowrap; cursor: pointer; background: #1e293b; border: 1px solid rgba(255,255,255,0.12); border-radius: 0.5rem; box-shadow: 0 8px 20px rgba(0,0,0,0.35);">
                    <x-feedback-button page="10000020" />
                    <span style="font-size: 0.875rem; color: #fff;">Give Feedback</span>
                </div>
            </div>
        </template>
    </div>
</div>