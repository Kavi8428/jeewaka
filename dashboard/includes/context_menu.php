<?php
// Global reusable right-click context menu component
?>
<!-- Context Menu UI -->
<div id="app-context-menu" class="fixed z-[9999] hidden bg-white rounded-xl shadow-2xl border border-gray-100 py-1.5 min-w-[180px] text-sm transform transition-all duration-100 ease-out origin-top-left">
    <ul id="app-context-menu-items" class="flex flex-col"></ul>
</div>

<style>
#app-context-menu {
    box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.12), 0 8px 10px -6px rgba(0, 0, 0, 0.05);
}
#app-context-menu li button {
    display: flex;
    align-items: center;
    gap: 10px;
    width: 100%;
    padding: 8px 16px;
    text-align: left;
    background: transparent;
    border: none;
    cursor: pointer;
    color: #374151;
    font-weight: 500;
    transition: all 120ms ease;
}
#app-context-menu li button:hover {
    background: #f0f9ff;
    color: #2563eb;
}
#app-context-menu li.danger button {
    color: #dc2626;
}
#app-context-menu li.danger button:hover {
    background: #fef2f2;
    color: #b91c1c;
}
#app-context-menu li.separator {
    height: 1px;
    background-color: #f3f4f6;
    margin: 4px 0;
}
</style>

<script>
const ContextMenu = (() => {
    const menu = document.getElementById('app-context-menu');
    const itemsList = document.getElementById('app-context-menu-items');
    let isOpen = false;

    function hide() {
        if (!menu) return;
        menu.classList.add('hidden');
        isOpen = false;
    }

    function show(x, y, items) {
        if (!menu || !itemsList) return;

        itemsList.innerHTML = '';
        let addedDangerSep = false;

        items.forEach(item => {
            if (item.separator) {
                const sep = document.createElement('li');
                sep.className = 'separator';
                itemsList.appendChild(sep);
                return;
            }

            if (item.danger && !addedDangerSep && itemsList.children.length > 0) {
                const sep = document.createElement('li');
                sep.className = 'separator';
                itemsList.appendChild(sep);
                addedDangerSep = true;
            }

            const li = document.createElement('li');
            if (item.danger) li.className = 'danger';

            const btn = document.createElement('button');
            const iconHtml = item.icon ? `<i data-lucide="${item.icon}" class="w-4 h-4 text-current"></i>` : '';
            btn.innerHTML = `${iconHtml}<span>${item.label}</span>`;
            
            btn.addEventListener('click', (e) => {
                e.preventDefault();
                e.stopPropagation();
                hide();
                if (typeof item.action === 'function') {
                    item.action();
                }
            });

            li.appendChild(btn);
            itemsList.appendChild(li);
        });

        if (typeof lucide !== 'undefined') {
            lucide.createIcons({ el: itemsList });
        }

        // Show menu to calculate rect
        menu.classList.remove('hidden');
        isOpen = true;

        // Viewport bounds handling
        const rect = menu.getBoundingClientRect();
        const winWidth = window.innerWidth;
        const winHeight = window.innerHeight;

        let posX = x;
        let posY = y;

        if (x + rect.width > winWidth) {
            posX = winWidth - rect.width - 10;
        }
        if (y + rect.height > winHeight) {
            posY = winHeight - rect.height - 10;
        }

        menu.style.left = `${Math.max(10, posX)}px`;
        menu.style.top = `${Math.max(10, posY)}px`;
    }

    function attach(selector, itemResolver) {
        document.addEventListener('contextmenu', (e) => {
            const target = e.target.closest(selector);
            if (target) {
                e.preventDefault();
                e.stopPropagation();
                const items = itemResolver(target, e);
                if (items && items.length > 0) {
                    show(e.clientX, e.clientY, items);
                }
            }
        });
    }

    // Global listeners to hide menu on outside click or escape
    document.addEventListener('click', (e) => { 
        if (isOpen && menu && !menu.contains(e.target)) hide(); 
    });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && isOpen) hide(); });

    return {
        show,
        hide,
        attach
    };
})();
</script>
