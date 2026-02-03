<style>
    #menu-search {
        margin-bottom: 1.5rem;
    }

    .search-bar {
        display: flex;
        align-items: center;
        background-color: #fff;
        border: 2px solid #ddd;
        border-radius: 999px;
        padding: 0.5rem 1rem;
        box-shadow: 0 1px 4px rgba(0, 0, 0, 0.05);
        transition: border-color 0.2s ease;
    }

    .search-bar:focus-within {
        border-color: #111;
    }

    .search-icon,
    .clear-icon {
        color: #888;
        font-size: 1rem;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .search-icon {
        margin-right: 0.5rem;
    }

    .search-input {
        flex-grow: 1;
        border: none;
        outline: none;
        padding: 0.5rem 0;
        font-size: 0.95rem;
        background: transparent;
    }

    .clear-icon {
        margin-left: 0.5rem;
        cursor: pointer;
        background: transparent;
        border: none;
        padding: 0.25rem;
    }

    .clear-icon:hover {
        color: #e3342f;
    }
</style>

<x-igniter-orange::forms.form
    id="menu-search"
    wire:submit="$refresh"
>
    <div class="search-bar">
        <span class="search-icon">
            <i class="fa fa-search"></i>
        </span>

        <input
            wire:model.live.debounce="menuSearchTerm"
            type="search"
            class="search-input"
            placeholder="@lang('igniter.local::default.label_menu_search')"
            autocomplete="off"
        >

        @if (strlen($menuSearchTerm))
            <button
                wire:click="$set('menuSearchTerm', '')"
                type="button"
                class="clear-icon"
            >
                <i class="fa fa-times"></i>
            </button>
        @endif
    </div>
</x-igniter-orange::forms.form>
