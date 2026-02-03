<style>
    .menu-tabs {
        margin-top: 2rem;
    }

    .tab-nav {
        display: flex;
        overflow-x: auto;
        gap: 0.75rem;
        padding: 0 1rem 1rem;
        border-bottom: 1px solid #eee;
        scroll-snap-type: x mandatory;
    }

    .tab-nav::-webkit-scrollbar {
        display: none;
    }

    .tab-button {
        padding: 0.65rem 1.25rem;
        border-radius: 999px;
        background-color: #f0f0f0;
        color: #333;
        font-weight: 600;
        border: none;
        cursor: pointer;
        white-space: nowrap;
        transition: all 0.3s ease;
        scroll-snap-align: start;
    }

    .tab-button.active {
        background-color: #111;
        color: #fff;
    }

    .tab-content {
        padding: 2rem 1rem;
    }

    .tab-pane {
        display: none;
    }

    .tab-pane.active {
        display: block;
        animation: fadeIn 0.3s ease;
    }

    .menu-category img {
        width: 100%;
        border-radius: 0.75rem;
        margin-bottom: 1rem;
    }

    .menu-category p {
        font-size: 0.95rem;
        color: #666;
        margin-bottom: 1rem;
    }

    @keyframes fadeIn {
        from {
            opacity: 0;
            transform: translateY(8px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
</style>

<div class="menu-tabs">
    <!-- Tab Buttons -->
    <div class="tab-nav" id="menuTabNav">
        @php $firstAlias = null; @endphp
        @foreach ($groupedMenuItems as $categoryId => $menuList)
            @php
                $category = array_get($menuListCategories, $categoryId);
                if (!$category)
                    continue;
                $alias = strtolower(str_slug($category->name));
                if (!$firstAlias)
                    $firstAlias = $alias;
            @endphp
            <button type="button" class="tab-button {{ $loop->first ? 'active' : '' }}" data-tab-target="tab-{{ $alias }}">
                {{ $category->name }}
            </button>
        @endforeach
    </div>
    @unless($hideMenuSearch)
        <div class="menu-search pb-4">
            @include('igniter-orange::includes.menu.search')
        </div>
    @endunless

    <!-- Tab Panes -->
    <div class="tab-content" id="menuTabContent">
        @foreach ($groupedMenuItems as $categoryId => $menuList)
            @php
                $category = array_get($menuListCategories, $categoryId);
                if (!$category)
                    continue;
                $alias = strtolower(str_slug($category->name));
            @endphp
            <div id="tab-{{ $alias }}" class="tab-pane {{ $alias === $firstAlias ? 'active' : '' }}">
                <div class="menu-category mb-3">
                    @if (strlen($category->description))
                        <p>{!! nl2br($category->description) !!}</p>
                    @endif

                    @if ($showThumb && $category->hasMedia('thumb'))
                        <img src="{{ $category->getThumb(['width' => $categoryThumbWidth, 'height' => $categoryThumbHeight]) }}"
                            alt="{{ $category->name }}" />
                    @endif
                </div>

                @include('igniter-orange::includes.menu.items', ['menuItems' => $menuList])
            </div>
        @endforeach
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const tabs = document.querySelectorAll('.tab-button');
        const panes = document.querySelectorAll('.tab-pane');

        tabs.forEach(tab => {
            tab.addEventListener('click', () => {
                const targetId = tab.getAttribute('data-tab-target');

                // Remove active states
                tabs.forEach(t => t.classList.remove('active'));
                panes.forEach(p => p.classList.remove('active'));

                // Add new active tab and pane
                tab.classList.add('active');
                const targetPane = document.getElementById(targetId);
                if (targetPane) targetPane.classList.add('active');
            });
        });
    });
</script>